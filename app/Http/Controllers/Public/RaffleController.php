<?php

namespace App\Http\Controllers\Public;

use App\Enums\RaffleStatus;
use App\Http\Controllers\Controller;
use App\Models\Raffle;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class RaffleController extends Controller
{
    public function index(): View
    {
        $raffles = $this->catalogRaffles();

        return view('public.home', [
            'raffles' => $raffles,
        ]);
    }

    public function show(int $raffle): View
    {
        $resolvedRaffle = $this->resolvePublicRaffle($raffle);
        $accountUser = Auth::guard('web')->user();

        session()->put($this->publicRaffleSessionKey($resolvedRaffle->getKey()), true);

        return view('public.raffles.show', [
            'raffle' => $resolvedRaffle,
            'accountUser' => $accountUser instanceof User ? $accountUser : null,
            'statusMessage' => $this->statusMessageFor($resolvedRaffle),
            'availabilityMessage' => $this->availabilityMessageFor($resolvedRaffle),
        ]);
    }

    public function storeParticipation(Request $request, int $raffle): RedirectResponse|JsonResponse
    {
        $allowsStaleUnavailableResponse = $request->session()->has($this->publicRaffleSessionKey($raffle));

        $resolvedRaffle = $this->resolveParticipationRaffle($raffle, $allowsStaleUnavailableResponse);

        if ($resolvedRaffle === null) {
            throw (new ModelNotFoundException)->setModel(Raffle::class, [$raffle]);
        }

        if ($this->shouldReturnUnavailableBeforeValidation($resolvedRaffle, $allowsStaleUnavailableResponse)) {
            return $this->redirectToUnavailableDestination($resolvedRaffle);
        }

        $accountUser = Auth::guard('web')->user();

        if (! $accountUser instanceof User) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __('public-raffles.participation.auth_required'),
                ], 401);
            }

            $request->session()->put('url.intended', route('public.raffles.show', $resolvedRaffle));

            return redirect()->route('public.login');
        }

        $identity = [
            'name' => (string) $accountUser->name,
            'email' => $this->normalizeEmail((string) $accountUser->email),
            'user_id' => (int) $accountUser->getAuthIdentifier(),
        ];

        $result = DB::transaction(function () use ($resolvedRaffle, $identity): array {
            $lockedRaffle = Raffle::query()
                ->lockForUpdate()
                ->findOrFail($resolvedRaffle->getKey());

            if ($lockedRaffle->status !== RaffleStatus::Published || ! $lockedRaffle->canAcceptParticipants()) {
                return [
                    'status' => 'unavailable',
                    'raffle' => $lockedRaffle,
                ];
            }

            $registration = $lockedRaffle->registrations()->createOrFirst(
                ['email' => $identity['email']],
                [
                    'user_id' => $identity['user_id'],
                    'name' => $identity['name'],
                ],
            );

            return [
                'status' => $registration->wasRecentlyCreated ? 'created' : 'duplicate',
                'raffle' => $lockedRaffle,
            ];
        });

        if ($result['status'] === 'unavailable') {
            return $this->redirectToUnavailableDestination($result['raffle']);
        }

        return redirect()
            ->route('public.raffles.show', $result['raffle'])
            ->with(
                $result['status'] === 'created'
                    ? 'public.raffles.participation_success'
                    : 'public.raffles.participation_duplicate',
                true,
            );
    }

    /**
     * @return Collection<int, Raffle>
     */
    private function catalogRaffles(): Collection
    {
        return Raffle::query()
            ->publiclyVisible()
            ->latest('id')
            ->get()
            ->each(function (Raffle $raffle): void {
                $raffle->setAttribute('status_message', $this->statusMessageFor($raffle));
                $raffle->setAttribute('availability_message', $this->availabilityMessageFor($raffle));
            });
    }

    private function statusMessageFor(Raffle $raffle): string
    {
        return match ($raffle->status) {
            RaffleStatus::Published => __('public-raffles.status.published'),
            default => __('public-raffles.status.unknown'),
        };
    }

    private function availabilityMessageFor(Raffle $raffle): string
    {
        return match (true) {
            $raffle->canAcceptParticipants() => __('public-raffles.availability.open'),
            $raffle->canOpenParticipation() => __('public-raffles.availability.not_open'),
            default => __('public-raffles.availability.closed'),
        };
    }

    private function resolvePublicRaffle(int $raffle): Raffle
    {
        return Raffle::query()
            ->publiclyVisible()
            ->withCount('registrations')
            ->findOrFail($raffle);
    }

    private function resolveParticipationRaffle(int $raffle, bool $allowsStaleUnavailableResponse): ?Raffle
    {
        $query = Raffle::query();

        if (! $allowsStaleUnavailableResponse) {
            $query->publiclyVisible();
        }

        return $query->find($raffle);
    }

    private function shouldReturnUnavailableBeforeValidation(Raffle $raffle, bool $allowsStaleUnavailableResponse): bool
    {
        if ($raffle->status === RaffleStatus::Published) {
            return ! $raffle->canAcceptParticipants();
        }

        return $allowsStaleUnavailableResponse;
    }

    private function redirectToUnavailableDestination(Raffle $raffle): RedirectResponse
    {
        return redirect()
            ->route(
                $raffle->status === RaffleStatus::Published
                    ? 'public.raffles.show'
                    : 'public.home',
                $raffle->status === RaffleStatus::Published ? $raffle : [],
            )
            ->with('public.raffles.participation_unavailable', true);
    }

    private function publicRaffleSessionKey(int $raffle): string
    {
        return "public.raffles.viewed.{$raffle}";
    }

    private function normalizeEmail(string $email): string
    {
        return Str::lower(trim($email));
    }
}
