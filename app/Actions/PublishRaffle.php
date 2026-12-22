<?php

namespace App\Actions;

use App\Enums\RaffleStatus;
use App\Exceptions\InvalidRafflePrize;
use App\Exceptions\InvalidRaffleTransition;
use App\Models\Product;
use App\Models\Raffle;
use App\Support\PrizeImage;
use Illuminate\Support\Facades\DB;

final class PublishRaffle
{
    public function execute(Raffle $raffle): void
    {
        DB::transaction(function () use ($raffle): void {
            $locked = Raffle::query()->lockForUpdate()->findOrFail($raffle->getKey());

            if (! $locked->canPublish()) {
                throw InvalidRaffleTransition::from($locked->status->value, RaffleStatus::Published->value);
            }

            if ($locked->prize_product_id === null && $locked->prize_required) {
                throw new InvalidRafflePrize(__('raffle-prizes.required'));
            }

            if ($locked->prize_product_id !== null) {
                $product = Product::query()->lockForUpdate()->find($locked->prize_product_id);

                if ($product === null) {
                    throw new InvalidRafflePrize(__('raffle-prizes.required'));
                }

                $locked->prize()->create(array_merge([
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'description' => $product->description,
                    'price_cents' => $product->price_cents,
                ], PrizeImage::snapshot($product)));
            }

            $locked->forceFill(['status' => RaffleStatus::Published])->save();
        });

        $raffle->refresh();
    }
}
