<?php

namespace App\Models;

use App\Support\UsdReferencePrice;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'name',
    'description',
    'price_cents',
    'image_path',
    'image_mime',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
        ];
    }

    public function formattedPrice(): string
    {
        return UsdReferencePrice::format($this->price_cents);
    }

    public function hasImage(): bool
    {
        return $this->image_path !== null && $this->image_mime !== null;
    }
}
