<?php

namespace App\Http\Controllers\Public;

use App\Enums\RaffleStatus;
use App\Http\Controllers\Controller;
use App\Models\RaffleRegistration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class AccountController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user('web');
        $rawPage = $request->query('page');
        $requestedPage = is_string($rawPage) && preg_match('/^[1-9][0-9]*$/', $rawPage) === 1
            ? (int) $rawPage
            : 1;

        $historyQuery = RaffleRegistration::query()
            ->where('user_id', $user->getKey())
            ->whereHas('raffle', fn (Builder $query): Builder => $query->whereIn('status', [
                RaffleStatus::Published->value,
                RaffleStatus::Closed->value,
            ]));
        $perPage = 25;
        $lastPage = max(1, (int) ceil((clone $historyQuery)->count() / $perPage));
        $currentPage = min($requestedPage, $lastPage);

        $registrations = $historyQuery
            ->with('raffle')
            ->latest('id')
            ->paginate($perPage, ['*'], 'page', $currentPage)
            ->withPath(route('public.account'));

        return view('public.account', [
            'user' => $user,
            'registrations' => $registrations,
        ]);
    }
}
