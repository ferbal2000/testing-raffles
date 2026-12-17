<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ExecuteRaffleDraw;
use App\Enums\RaffleRegistrationStatus;
use App\Enums\RaffleStatus;
use App\Exceptions\InvalidRaffleDraw;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Raffle;
use App\Models\RaffleDraw;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RaffleDrawController extends Controller
{
    public function show(Raffle $raffle): View
    {
        abort_unless($raffle->status === RaffleStatus::Closed, 404);

        $draw = RaffleDraw::on($raffle->getConnectionName())->useWritePdo()->find($raffle->getKey());

        if ($draw !== null) {
            $winner = $raffle->registrations()->useWritePdo()
                ->findOrFail($draw->winner_registration_id, ['name', 'email']);

            return view('admin.raffles.draw', compact('raffle', 'draw', 'winner'));
        }

        $counts = $raffle->registrations()->useWritePdo()
            ->selectRaw('status, count(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $eligible = (int) ($counts[RaffleRegistrationStatus::Active->value] ?? 0);
        $excluded = $counts->sum() - $eligible;

        return view('admin.raffles.draw', compact('raffle', 'draw', 'eligible', 'excluded'));
    }

    public function store(Request $request, Raffle $raffle, ExecuteRaffleDraw $execute): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 403);

        try {
            $execute->execute($raffle, $admin);
        } catch (InvalidRaffleDraw) {
            // Only send the administrator back to the preview if it is available.
            $current = $raffle->newQuery()->useWritePdo()->findOrFail($raffle->getKey());
            abort_unless($current->status === RaffleStatus::Closed, 404);

            return redirect()->route('admin.raffles.draw.show', $raffle, 303)
                ->withErrors(['draw' => trans('admin-raffles.draw.rejected')]);
        }

        return redirect()->route('admin.raffles.draw.show', $raffle, 303);
    }
}
