<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RaffleDraw extends Model
{
    protected $primaryKey = 'raffle_id';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'drawn_at' => 'immutable_datetime',
            'eligible_registration_ids' => 'array',
        ];
    }
}
