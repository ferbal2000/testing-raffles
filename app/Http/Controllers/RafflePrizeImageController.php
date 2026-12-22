<?php

namespace App\Http\Controllers;

use App\Models\Raffle;
use App\Support\PrizeImage;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

final class RafflePrizeImageController extends Controller
{
    public function show(int $raffle): Response
    {
        return $this->image(Raffle::query()->publiclyVisible()->findOrFail($raffle));
    }

    public function admin(Raffle $raffle): Response
    {
        return $this->image($raffle);
    }

    private function image(Raffle $raffle): Response
    {
        $prize = DB::table('raffle_prizes')->where('raffle_id', $raffle->id)
            ->first(['image_data', 'image_mime']);
        $encoded = $prize?->image_data;
        abort_unless(is_string($encoded) && strlen($encoded) <= 2796204, 404);
        $contents = base64_decode($encoded, true);
        abort_unless(is_string($contents) && PrizeImage::valid($contents, $prize->image_mime), 404);

        return response($contents, 200, [
            'Content-Type' => $prize->image_mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
