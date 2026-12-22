<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RaffleRegistrationStatus;
use App\Exceptions\InvalidRafflePrize;
use App\Exceptions\InvalidRaffleRegistrationTransition;
use App\Exceptions\InvalidRaffleTransition;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\RaffleRegistrationSnapshot;
use App\Models\Admin;
use App\Models\Product;
use App\Models\Raffle;
use App\Models\RaffleRegistration;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class RaffleController extends Controller
{
    public function index(): View
    {
        return view('admin.raffles.index', [
            'raffles' => Raffle::query()
                ->withCount('registrations')
                ->withExists('draw')
                ->latest('id')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.raffles.create', ['products' => Product::query()->orderBy('name')->orderBy('id')->get()]);
    }

    public function edit(Raffle $raffle): View
    {
        return view('admin.raffles.edit', [
            'raffle' => $raffle,
            'products' => $raffle->canPublish() ? Product::query()->orderBy('name')->orderBy('id')->get() : collect(),
        ]);
    }

    public function registrations(Request $request, Raffle $raffle): View|JsonResponse|RedirectResponse
    {
        $rawPage = $request->query('page');
        $validPage = is_string($rawPage) && preg_match('/^[1-9][0-9]*$/', $rawPage) === 1;
        $requestedPage = $validPage ? (int) $rawPage : 1;
        $status = $this->registrationStatusFilter($request->query('status'));
        $snapshot = $this->registrationSnapshot($raffle, $requestedPage, $status);
        $currentPage = $snapshot['pagination']['current'];
        $canonicalQuery = [];
        if ($status !== null) {
            $canonicalQuery['status'] = $status;
        }
        if ($currentPage !== 1) {
            $canonicalQuery['page'] = (string) $currentPage;
        }

        if ($request->expectsJson()) {
            return response()->json($snapshot);
        }

        if ($request->query() !== $canonicalQuery) {
            return redirect()->to($snapshot['pagination']['canonicalUrl']);
        }

        return view('admin.raffles.registrations', [
            'raffle' => $raffle,
            'snapshot' => $snapshot,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeTitle($request);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
        ]);

        $prize = $this->validatedPrizeSelection($request);

        Raffle::query()->create([
            'prize_product_id' => $prize['prize_product_id'] ?? null,
            'title' => $validated['title'],
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
        ]);

        return redirect()
            ->route('admin.raffles.index')
            ->with('admin.raffles.create_success', trans('admin-raffles.create.flash.success'));
    }

    public function update(Request $request, Raffle $raffle): RedirectResponse
    {
        $this->normalizeTitle($request);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
        ]);

        $prize = $this->validatedPrizeSelection($request);

        DB::transaction(function () use ($raffle, $validated, $prize, $request): void {
            $locked = Raffle::query()->lockForUpdate()->findOrFail($raffle->getKey());

            if ($request->exists('prize_product_id') && ! $locked->canPublish()) {
                throw ValidationException::withMessages(['prize_product_id' => __('raffle-prizes.locked')]);
            }

            $locked->update(array_merge([
                'title' => $validated['title'],
                'starts_at' => $validated['starts_at'] ?? null,
                'ends_at' => $validated['ends_at'] ?? null,
            ], $prize));
        });

        return redirect()
            ->route('admin.raffles.index')
            ->with('admin.raffles.update_success', trans('admin-raffles.edit.flash.success'));
    }

    public function openParticipation(Raffle $raffle): RedirectResponse
    {
        try {
            DB::transaction(function () use ($raffle): void {
                $lockedRaffle = Raffle::query()
                    ->lockForUpdate()
                    ->findOrFail($raffle->getKey());

                $lockedRaffle->openParticipation(CarbonImmutable::now());
            });
        } catch (InvalidRaffleTransition $exception) {
            return redirect()
                ->route('admin.raffles.index')
                ->withErrors(['participation' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.raffles.index')
            ->with('admin.raffles.participation_open_success', trans('admin-raffles.index.flash.participation_open_success'));
    }

    /** @return array{prize_product_id?: ?int} */
    private function validatedPrizeSelection(Request $request): array
    {
        $data = $request->validate([
            'prize_product_id' => ['sometimes', 'nullable', 'integer', 'exists:products,id'],
        ], [
            'prize_product_id.integer' => __('raffle-prizes.invalid'),
            'prize_product_id.exists' => __('raffle-prizes.invalid'),
        ]);

        return array_key_exists('prize_product_id', $data)
            ? ['prize_product_id' => $data['prize_product_id'] === null ? null : (int) $data['prize_product_id']]
            : [];
    }

    public function publish(Raffle $raffle): RedirectResponse
    {
        try {
            DB::transaction(function () use ($raffle): void {
                $lockedRaffle = Raffle::query()
                    ->lockForUpdate()
                    ->findOrFail($raffle->getKey());

                $lockedRaffle->publish();
            });
        } catch (InvalidRaffleTransition|InvalidRafflePrize $exception) {
            return redirect()
                ->route('admin.raffles.index')
                ->withErrors(['publish' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.raffles.index')
            ->with('admin.raffles.publish_success', trans('admin-raffles.index.flash.publish_success'));
    }

    public function closeParticipation(Request $request, Raffle $raffle): RedirectResponse
    {
        $admin = $this->adminActor($request);

        try {
            DB::transaction(function () use ($raffle, $admin): void {
                $lockedRaffle = Raffle::query()
                    ->lockForUpdate()
                    ->findOrFail($raffle->getKey());

                $lockedRaffle->closeParticipation(CarbonImmutable::now(), 'admin_closed', $admin);
            });
        } catch (InvalidRaffleTransition $exception) {
            return redirect()
                ->route('admin.raffles.index')
                ->withErrors(['participation' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.raffles.index')
            ->with('admin.raffles.participation_close_success', trans('admin-raffles.index.flash.participation_close_success'));
    }

    public function close(Request $request, Raffle $raffle): RedirectResponse
    {
        $admin = $this->adminActor($request);

        try {
            DB::transaction(function () use ($raffle, $admin): void {
                $lockedRaffle = Raffle::query()
                    ->lockForUpdate()
                    ->findOrFail($raffle->getKey());

                $lockedRaffle->close(CarbonImmutable::now(), 'raffle_closed', $admin);
            });
        } catch (InvalidRaffleTransition) {
            return redirect()
                ->route('admin.raffles.index')
                ->withErrors([
                    'close' => trans('admin-raffles.index.errors.close_unavailable'),
                ]);
        }

        return redirect()
            ->route('admin.raffles.index')
            ->with('admin.raffles.close_success', trans('admin-raffles.index.flash.close_success'));
    }

    public function flagRegistration(Request $request, Raffle $raffle, RaffleRegistration $registration): RedirectResponse|JsonResponse
    {
        return $this->transitionRegistration(
            $raffle,
            $registration->id,
            fn (RaffleRegistration $registration): null => $registration->markForReview(),
            'admin.raffles.registration_status_flag_success',
            trans('admin-raffles.registrations.flash.flag_success'),
            $request,
        );
    }

    public function cancelRegistration(Request $request, Raffle $raffle, RaffleRegistration $registration): RedirectResponse|JsonResponse
    {
        return $this->transitionRegistration(
            $raffle,
            $registration->id,
            fn (RaffleRegistration $registration): null => $registration->cancel(),
            'admin.raffles.registration_status_cancel_success',
            trans('admin-raffles.registrations.flash.cancel_success'),
            $request,
        );
    }

    public function restoreRegistration(Request $request, Raffle $raffle, RaffleRegistration $registration): RedirectResponse|JsonResponse
    {
        return $this->transitionRegistration(
            $raffle,
            $registration->id,
            fn (RaffleRegistration $registration): null => $registration->restoreToActive(),
            'admin.raffles.registration_status_restore_success',
            trans('admin-raffles.registrations.flash.restore_success'),
            $request,
        );
    }

    private function adminActor(Request $request): Admin
    {
        $admin = $request->user('admin');

        abort_unless($admin instanceof Admin, 403);

        return $admin;
    }

    private function normalizeTitle(Request $request): void
    {
        $title = $request->input('title');

        if (is_string($title)) {
            $request->merge(['title' => trim($title)]);
        }
    }

    private function transitionRegistration(
        Raffle $raffle,
        int|string $registrationId,
        callable $transition,
        string $flashKey,
        string $flashMessage,
        Request $request,
    ): RedirectResponse|JsonResponse {
        $page = $request->input('page');
        $status = $this->registrationStatusFilter($request->input('status'));
        $validPage = (is_int($page) && $page > 0)
            || (is_string($page) && preg_match('/^[1-9][0-9]*$/', $page) === 1);
        if ($request->expectsJson() && ! $validPage) {
            return response()->json(['errors' => ['page' => ['The page must be a positive integer.']]], 422);
        }

        try {
            DB::transaction(function () use ($raffle, $registrationId, $transition): void {
                $registration = $raffle->registrations()
                    ->whereKey($registrationId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $transition($registration);
                $registration->save();
            });
        } catch (InvalidRaffleRegistrationTransition) {
            if ($request->expectsJson()) {
                return response()->json([
                    'snapshot' => $this->registrationSnapshot($raffle, $page, $status),
                    'feedback' => trans('admin-raffles.registrations.errors.status_unavailable'),
                ], 409);
            }

            return redirect()
                ->to($this->registrationIndexUrl($raffle, $page, $status))
                ->withErrors([
                    'registration_status' => trans('admin-raffles.registrations.errors.status_unavailable'),
                ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'snapshot' => $this->registrationSnapshot($raffle, $page, $status),
                'feedback' => $flashMessage,
            ]);
        }

        return redirect()
            ->to($this->registrationIndexUrl($raffle, $page, $status))
            ->with($flashKey, $flashMessage);
    }

    private function registrationStatusFilter(mixed $value): ?string
    {
        return is_string($value) ? RaffleRegistrationStatus::tryFrom($value)?->value : null;
    }

    private function registrationIndexUrl(Raffle $raffle, mixed $page, ?string $status = null): string
    {
        $registrationsQuery = $raffle->registrations();
        if ($status !== null) {
            $registrationsQuery->where('status', $status);
        }
        $lastPage = max(1, (int) ceil((clone $registrationsQuery)->count() / RaffleRegistrationSnapshot::PER_PAGE));
        $validPage = (is_int($page) && $page > 0)
            || (is_string($page) && preg_match('/^[1-9][0-9]*$/', $page) === 1);
        $page = $validPage ? min((int) $page, $lastPage) : 1;
        $parameters = [$raffle];
        if ($status !== null) {
            $parameters['status'] = $status;
        }
        if ($page !== 1) {
            $parameters['page'] = $page;
        }

        return route('admin.raffles.registrations.index', $parameters);
    }

    /** @return array<string, mixed> */
    private function registrationSnapshot(Raffle $raffle, mixed $page, ?string $status = null): array
    {
        $registrationsQuery = $raffle->registrations();
        if ($status !== null) {
            $registrationsQuery->where('status', $status);
        }
        $lastPage = max(1, (int) ceil((clone $registrationsQuery)->count() / RaffleRegistrationSnapshot::PER_PAGE));
        $page = min(max((int) $page, 1), $lastPage);
        $registrations = $registrationsQuery
            ->select(['id', 'raffle_id', 'user_id', 'name', 'email', 'status', 'created_at'])
            ->latest('id')->paginate(RaffleRegistrationSnapshot::PER_PAGE, ['*'], 'page', $page);
        $raffle->loadCount([
            'registrations',
            'registrations as active_registrations_count' => fn ($query) => $query->where('status', RaffleRegistrationStatus::Active),
            'registrations as flagged_registrations_count' => fn ($query) => $query->where('status', RaffleRegistrationStatus::Flagged),
            'registrations as cancelled_registrations_count' => fn ($query) => $query->where('status', RaffleRegistrationStatus::Cancelled),
        ]);

        return RaffleRegistrationSnapshot::make($raffle, $registrations, $status);
    }
}
