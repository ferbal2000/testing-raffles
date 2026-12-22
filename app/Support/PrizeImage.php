<?php

namespace App\Support;

use App\Exceptions\InvalidRafflePrize;
use App\Models\Product;

final class PrizeImage
{
    /** @return array{image_data: ?string, image_mime: ?string} */
    public static function snapshot(Product $product): array
    {
        if ($product->image_path === null && $product->image_mime === null) {
            return ['image_data' => null, 'image_mime' => null];
        }

        $path = $product->image_path;
        $contents = is_string($path) && preg_match('/\\A[a-f0-9]{40}\\.(jpg|png|webp)\\z/', $path)
            ? app(ProductImage::class)->read($path)
            : null;

        if (! self::valid($contents, $product->image_mime)) {
            throw new InvalidRafflePrize(__('raffle-prizes.image_failed'));
        }

        return ['image_data' => base64_encode($contents), 'image_mime' => $product->image_mime];
    }

    public static function valid(?string $contents, ?string $mime): bool
    {
        if ($contents === null || strlen($contents) > ProductImage::MAX_KILOBYTES * 1024
            || ! ProductImage::isSupportedMime($mime)) {
            return false;
        }

        $dimensions = @getimagesizefromstring($contents);

        return $dimensions !== false
            && ($dimensions['mime'] ?? null) === $mime
            && $dimensions[0] <= ProductImage::MAX_DIMENSION
            && $dimensions[1] <= ProductImage::MAX_DIMENSION;
    }
}
