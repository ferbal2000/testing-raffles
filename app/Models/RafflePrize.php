<?php

namespace App\Models;

use App\Support\UsdReferencePrice;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['product_id', 'name', 'description', 'price_cents', 'image_data', 'image_mime'])]
final class RafflePrize extends Model
{
    protected $primaryKey = 'raffle_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $hidden = ['image_data', 'price_cents', 'product_id'];

    protected function casts(): array
    {
        return ['price_cents' => 'integer'];
    }

    public function formattedPrice(): string
    {
        return UsdReferencePrice::format($this->price_cents);
    }
}
