<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class ProductImage
{
    public const DISK = 'products_private';

    public const MAX_KILOBYTES = 2048;

    public const MAX_DIMENSION = 4096;

    /** @var array<string, string> */
    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * @return array<int, string>
     */
    public static function validationRules(): array
    {
        return [
            'nullable',
            'bail',
            'file',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'mimetypes:image/jpeg,image/png,image/webp',
            'max:'.self::MAX_KILOBYTES,
            'dimensions:max_width='.self::MAX_DIMENSION.',max_height='.self::MAX_DIMENSION,
        ];
    }

    public static function isSupportedMime(?string $mime): bool
    {
        return is_string($mime) && isset(self::MIME_EXTENSIONS[$mime]);
    }

    /**
     * @return array{image_path: string, image_mime: string}
     */
    public function write(UploadedFile $file): array
    {
        $mime = $file->getMimeType();
        $extension = is_string($mime) ? (self::MIME_EXTENSIONS[$mime] ?? null) : null;

        if ($extension === null) {
            throw new RuntimeException('Unsupported product image content type.');
        }

        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw new RuntimeException('Unable to read product image.');
        }

        $path = bin2hex(random_bytes(20)).'.'.$extension;

        try {
            $stored = Storage::disk(self::DISK)->put($path, $contents);
        } catch (Throwable $exception) {
            $this->delete($path);
            throw $exception;
        }

        if ($stored !== true) {
            $this->delete($path);
            throw new RuntimeException('Unable to store product image.');
        }

        return [
            'image_path' => $path,
            'image_mime' => $mime,
        ];
    }

    public function read(?string $path): ?string
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        try {
            $disk = Storage::disk(self::DISK);

            if (! $disk->exists($path)) {
                return null;
            }

            $contents = $disk->get($path);
        } catch (Throwable) {
            return null;
        }

        return is_string($contents) ? $contents : null;
    }

    public function delete(?string $path): void
    {
        if (! is_string($path) || $path === '') {
            return;
        }

        try {
            Storage::disk(self::DISK)->delete($path);
        } catch (Throwable) {
            // Best-effort cleanup; committed state must remain valid if cleanup fails.
        }
    }
}
