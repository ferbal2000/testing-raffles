<?php

use App\Models\Admin;
use App\Models\Product;
use App\Support\ProductImage;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/ProductTestSupport.php';

uses(DatabaseMigrations::class);

beforeEach(function () {
    setUpProductImageTestStorage($this);
});

afterEach(function () {
    tearDownProductImageTestStorage($this);
    Product::flushEventListeners();
});

function productTransactionPatch(Admin $admin, Product $product, array $overrides = []): \Illuminate\Testing\TestResponse
{
    return test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->patch(productAdminUrl("/products/{$product->id}"), array_merge([
            'name' => 'Nombre actualizado',
            'description' => 'Descripción actualizada',
            'price' => '999.99',
        ], $overrides));
}

function productTransactionImageResponse(Admin $admin, Product $product): \Illuminate\Testing\TestResponse
{
    return test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl("/products/{$product->id}/image"));
}

it('keeps the old image readable before an outer commit and survives an outer rollback through HTTP', function () {
    $admin = Admin::factory()->create();
    $oldBytes = productImageBytes('png');
    $oldPath = productStoredImage($oldBytes);
    $newBytes = productImageBytes('jpg');
    $target = Product::factory()->create([
        'name' => 'Original',
        'description' => 'Descripción original',
        'price_cents' => 123456,
        'image_path' => $oldPath,
        'image_mime' => 'image/png',
    ]);
    $holder = Product::factory()->create([
        'name' => 'Referencia a la imagen anterior',
        'price_cents' => 1000,
        'image_path' => $oldPath,
        'image_mime' => 'image/png',
    ]);

    productTransactionImageResponse($admin, $target)
        ->assertOk()
        ->assertContent($oldBytes);

    DB::beginTransaction();
    $newPath = null;

    try {
        productTransactionPatch($admin, $target, [
            'image' => productImageUpload('foto.jpg', $newBytes),
        ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('admin.products.update_success');

        $newPath = DB::table('products')->where('id', $target->id)->value('image_path');

        expect($newPath)->not->toBe($oldPath);

        productTransactionImageResponse($admin, $holder)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertContent($oldBytes);

        productTransactionImageResponse($admin, $target)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertContent($newBytes);
    } finally {
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
    }

    $target->refresh();

    expect($target->image_path)->toBe($oldPath)
        ->and($target->image_mime)->toBe('image/png')
        ->and($newPath)->not->toBeNull()
        ->and(Storage::disk(ProductImage::DISK)->exists($oldPath))->toBeTrue()
        ->and(Storage::disk(ProductImage::DISK)->exists($newPath))->toBeFalse();

    productTransactionImageResponse($admin, $target)
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertContent($oldBytes);

    productTransactionImageResponse($admin, $holder)
        ->assertOk()
        ->assertContent($oldBytes);
});

it('removes the old image only after the outermost transaction commits through HTTP', function () {
    $admin = Admin::factory()->create();
    $oldBytes = productImageBytes('png');
    $oldPath = productStoredImage($oldBytes);
    $newBytes = productImageBytes('jpg');
    $target = Product::factory()->create([
        'name' => 'Original',
        'description' => 'Descripción original',
        'price_cents' => 123456,
        'image_path' => $oldPath,
        'image_mime' => 'image/png',
    ]);
    $holder = Product::factory()->create([
        'name' => 'Referencia a la imagen anterior',
        'price_cents' => 1000,
        'image_path' => $oldPath,
        'image_mime' => 'image/png',
    ]);

    DB::beginTransaction();
    $newPath = null;

    try {
        productTransactionPatch($admin, $target, [
            'image' => productImageUpload('foto.jpg', $newBytes),
        ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('admin.products.update_success');

        $newPath = DB::table('products')->where('id', $target->id)->value('image_path');

        expect($newPath)->not->toBe($oldPath);

        productTransactionImageResponse($admin, $holder)
            ->assertOk()
            ->assertContent($oldBytes);

        productTransactionImageResponse($admin, $target)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertContent($newBytes);

        DB::commit();
    } catch (Throwable $exception) {
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }

        throw $exception;
    }

    productTransactionImageResponse($admin, $holder)
        ->assertNotFound();

    productTransactionImageResponse($admin, $target)
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertContent($newBytes);

    expect($newPath)->not->toBeNull()
        ->and(Storage::disk(ProductImage::DISK)->exists($oldPath))->toBeFalse()
        ->and(Storage::disk(ProductImage::DISK)->exists($newPath))->toBeTrue();
});

it('keeps the old image until the database update succeeds and removes it only after commit', function () {
    $admin = productImageAdmin();
    $oldBytes = productImageBytes('png');
    $oldPath = productStoredImage($oldBytes);
    $product = Product::factory()->create([
        'name' => 'Original',
        'description' => 'Descripción original',
        'price_cents' => 123456,
        'image_path' => $oldPath,
        'image_mime' => 'image/png',
    ]);
    $observed = [];
    Product::updated(function (Product $updated) use (&$observed, $oldPath): void {
        $observed['old_present'] = Storage::disk(ProductImage::DISK)->exists($oldPath);
        $observed['files'] = Storage::disk(ProductImage::DISK)->allFiles();
    });

    try {
        productTransactionPatch($admin, $product, [
            'image' => productImageUpload('foto.png', productImageBytes('jpg')),
        ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('admin.products.update_success');
    } finally {
        Product::flushEventListeners();
    }

    $product->refresh();

    expect($observed['old_present'])->toBeTrue()
        ->and($observed['files'])->toHaveCount(2)
        ->and($observed['files'])->toContain($oldPath)
        ->and($product->image_path)->not->toBe($oldPath)
        ->and($product->image_path)->toBeIn($observed['files'])
        ->and(Storage::disk(ProductImage::DISK)->exists($oldPath))->toBeFalse()
        ->and(Storage::disk(ProductImage::DISK)->allFiles())->toBe([$product->image_path]);
});

it('keeps a committed image replacement when old image cleanup fails', function () {
    $admin = productImageAdmin();
    $oldBytes = productImageBytes('png');
    $oldPath = productStoredImage($oldBytes);
    $product = Product::factory()->create([
        'name' => 'Original',
        'description' => 'Descripción original',
        'price_cents' => 123456,
        'image_path' => $oldPath,
        'image_mime' => 'image/png',
    ]);
    $newBytes = productImageBytes('jpg');
    $realDisk = Storage::disk(ProductImage::DISK);
    $disk = Mockery::mock($realDisk)->makePartial();
    $disk->shouldReceive('delete')->once()->with($oldPath)->andThrow(new RuntimeException('cleanup failed'));
    Storage::set(ProductImage::DISK, $disk);

    productTransactionPatch($admin, $product, [
        'image' => productImageUpload('foto.jpg', $newBytes),
    ])
        ->assertRedirect(route('admin.products.index'))
        ->assertSessionHas('admin.products.update_success');

    $product->refresh();

    expect($product->image_path)->not->toBe($oldPath)
        ->and($product->image_mime)->toBe('image/jpeg')
        ->and($realDisk->exists($product->image_path))->toBeTrue()
        ->and($realDisk->get($product->image_path))->toBe($newBytes)
        ->and($realDisk->exists($oldPath))->toBeTrue();

    productTransactionImageResponse($admin, $product)
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertContent($newBytes);
});

it('handles concurrent replacement from a stale route-bound product without deleting the new image', function () {
    $admin = productImageAdmin();
    $oldBytes = productImageBytes('png');
    $oldPath = productStoredImage($oldBytes);
    $product = Product::factory()->create([
        'name' => 'Original',
        'description' => 'Descripción original',
        'price_cents' => 123456,
        'image_path' => $oldPath,
        'image_mime' => 'image/png',
    ]);
    $concurrentBytes = productImageBytes('jpg');
    $concurrentPath = 'concurrent-'.bin2hex(random_bytes(8)).'.jpg';
    $newBytes = productImageBytes('webp');
    $intercepted = false;

    Product::retrieved(function (Product $retrieved) use (
        &$intercepted,
        $product,
        $oldPath,
        $concurrentPath,
        $concurrentBytes,
    ): void {
        if ($intercepted || $retrieved->getKey() !== $product->id || $retrieved->image_path !== $oldPath) {
            return;
        }

        $intercepted = true;
        Storage::disk(ProductImage::DISK)->put($concurrentPath, $concurrentBytes);
        DB::table('products')->where('id', $product->id)->update([
            'image_path' => $concurrentPath,
            'image_mime' => 'image/jpeg',
            'updated_at' => now(),
        ]);
        Storage::disk(ProductImage::DISK)->delete($oldPath);
    });

    try {
        productTransactionPatch($admin, $product, [
            'image' => productImageUpload('foto.webp', $newBytes),
        ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('admin.products.update_success');
    } finally {
        Product::flushEventListeners();
    }

    $product->refresh();

    expect($intercepted)->toBeTrue()
        ->and($product->image_path)->not->toBe($concurrentPath)
        ->and($product->image_path)->toMatch('/^[a-f0-9]{40}\.webp$/')
        ->and(Storage::disk(ProductImage::DISK)->exists($concurrentPath))->toBeFalse()
        ->and(Storage::disk(ProductImage::DISK)->exists($oldPath))->toBeFalse()
        ->and(Storage::disk(ProductImage::DISK)->exists($product->image_path))->toBeTrue()
        ->and(Storage::disk(ProductImage::DISK)->allFiles())->toBe([$product->image_path])
        ->and(Storage::disk(ProductImage::DISK)->get($product->image_path))->toBe($newBytes);
});
