<?php

use App\Models\Raffle;

function createPrizeRaffle(array $attributes = []): Raffle
{
    test()->post(adminRaffleUrl('/raffles'), array_merge(['title' => 'Prize raffle'], $attributes))
        ->assertRedirect(route('admin.raffles.index'))
        ->assertSessionHasNoErrors();

    return Raffle::query()->latest('id')->firstOrFail();
}

function publishPrizeRaffle(Raffle $raffle): Illuminate\Testing\TestResponse
{
    return test()->post(adminRaffleUrl("/raffles/{$raffle->id}/publish"));
}
