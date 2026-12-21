<?php

use App\Models\Admin;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

function productImageAdmin(): Admin
{
    return Admin::factory()->create();
}

function productImageTestForm(Admin $admin, Product $product): \Illuminate\Testing\TestResponse
{
    return test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl("/products/{$product->id}/edit"));
}

function productAdminHost(): string
{
    return (string) parse_url((string) config('app.admin_url'), PHP_URL_HOST);
}

function productAdminUrl(string $path = '/'): string
{
    return rtrim((string) config('app.admin_url'), '/').$path;
}

function productPublicHost(): string
{
    return (string) parse_url((string) config('app.public_url'), PHP_URL_HOST);
}

function productPublicUrl(string $path = '/'): string
{
    return rtrim((string) config('app.public_url'), '/').$path;
}

function productImageUploadRoot(?string $root = null): string
{
    static $current = '';

    if ($root !== null) {
        $current = $root;
    }

    return $current;
}

function useProductImageTestStorage(string $root): void
{
    Storage::fake('products_private');
    Storage::set('products_private', Storage::build([
        'driver' => 'local',
        'root' => $root,
        'serve' => false,
        'throw' => true,
        'visibility' => 'private',
    ]));
}

function setUpProductImageTestStorage(object $test): void
{
    $test->imageTestRoot = sys_get_temp_dir().'/raffles-products-t3-'.bin2hex(random_bytes(8));
    mkdir($test->imageTestRoot.'/disk', 0700, true);
    mkdir($test->imageTestRoot.'/uploads', 0700, true);
    productImageUploadRoot($test->imageTestRoot.'/uploads');
    useProductImageTestStorage($test->imageTestRoot.'/disk');
}

function tearDownProductImageTestStorage(object $test): void
{
    if (isset($test->imageTestRoot)) {
        File::deleteDirectory($test->imageTestRoot);
    }

    File::deleteDirectory(storage_path('framework/testing/disks/products_private'));
    productImageUploadRoot('');
}

function productImageUpload(string $filename, string $content, string $clientMime = 'application/octet-stream'): UploadedFile
{
    $directory = productImageUploadRoot();
    $path = $directory.'/'.bin2hex(random_bytes(8));
    file_put_contents($path, $content);

    return new UploadedFile($path, $filename, $clientMime, null, true);
}

function productPngBytes(int $width = 1, int $height = 1): string
{
    $chunk = static function (string $type, string $data): string {
        return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
    };
    $ihdr = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);
    $row = "\x00".str_repeat("\x00", $width * 3);
    $raw = str_repeat($row, $height);

    return "\x89PNG\r\n\x1a\n".$chunk('IHDR', $ihdr).$chunk('IDAT', gzcompress($raw)).$chunk('IEND', '');
}

function productImageBytes(string $type): string
{
    return match ($type) {
        'png' => productPngBytes(),
        'jpg' => base64_decode('/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAf/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAABD/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAEDAQE/EB//xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAECAQE/EB//xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAE/EB//2Q==', true),
        'webp' => base64_decode('UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEADsD+JaQAA3AAAAAA', true),
        'gif' => base64_decode('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==', true),
        'svg' => '<svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"></svg>',
    };
}

function productPaddedImageBytes(string $bytes, int $totalBytes): string
{
    return $bytes.str_repeat("\0", max(0, $totalBytes - strlen($bytes)));
}

function productStoredImage(string $bytes, string $extension = 'png'): string
{
    $path = 'existing-'.bin2hex(random_bytes(8)).'.'.$extension;
    Storage::disk('products_private')->put($path, $bytes);

    return $path;
}
