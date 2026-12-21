<?php

use App\Models\Admin;
use App\Models\Product;
use App\Models\User;
use App\Support\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/ProductTestSupport.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    setUpProductImageTestStorage($this);
});

afterEach(function () {
    tearDownProductImageTestStorage($this);
    Product::flushEventListeners();
});

it('creates a product without an image and adds one later through edit', function () {
    $admin = productImageAdmin();

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->post(productAdminUrl('/products'), [
            'name' => 'Sin imagen al crear',
            'description' => '',
            'price' => '10.00',
        ])
        ->assertRedirect(route('admin.products.index'));

    $product = Product::query()->sole();

    expect($product->image_path)->toBeNull()
        ->and($product->image_mime)->toBeNull()
        ->and(Storage::disk(ProductImage::DISK)->allFiles())->toBe([]);

    $bytes = productImageBytes('png');

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->patch(productAdminUrl("/products/{$product->id}"), [
            'name' => 'Con imagen agregada',
            'description' => 'Descripción actualizada',
            'price' => '10.00',
            'image' => productImageUpload('foto-original.png', $bytes, 'application/octet-stream'),
        ])
        ->assertRedirect(route('admin.products.index'))
        ->assertSessionHas('admin.products.update_success');

    $product->refresh();

    expect($product->name)->toBe('Con imagen agregada')
        ->and($product->image_mime)->toBe('image/png')
        ->and($product->image_path)->toMatch('/^[a-f0-9]{40}\.png$/')
        ->and($product->image_path)->not->toContain('foto-original')
        ->and(Storage::disk(ProductImage::DISK)->get($product->image_path))->toBe($bytes);
});

it('accepts valid JPG, PNG, and WebP content and derives storage metadata from content', function (
    string $contentType,
    string $expectedMime,
    string $expectedExtension,
    string $originalFilename,
) {
    $admin = productImageAdmin();
    $bytes = productImageBytes($contentType);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->post(productAdminUrl('/products'), [
            'name' => "Producto {$expectedExtension}",
            'description' => '',
            'price' => '10.00',
            'image' => productImageUpload($originalFilename, $bytes, 'image/gif'),
        ])
        ->assertRedirect(route('admin.products.index'));

    $product = Product::query()->sole();

    expect($product->image_mime)->toBe($expectedMime)
        ->and($product->image_path)->toMatch('/^[a-f0-9]{40}\.'.$expectedExtension.'$/')
        ->and($product->image_path)->not->toContain(pathinfo($originalFilename, PATHINFO_FILENAME))
        ->and(Storage::disk(ProductImage::DISK)->get($product->image_path))->toBe($bytes);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl("/products/{$product->id}/image"))
        ->assertOk()
        ->assertHeader('Content-Type', $expectedMime);
})->with([
    'png content with misleading gif filename' => ['png', 'image/png', 'png', 'producto.gif'],
    'jpg content with misleading png filename' => ['jpg', 'image/jpeg', 'jpg', 'producto.png'],
    'webp content with misleading text filename' => ['webp', 'image/webp', 'webp', 'producto.txt'],
]);

it('accepts images at the exact 2 MiB and 4096 pixel limits', function () {
    $admin = productImageAdmin();
    $maxSizeBytes = 2048 * 1024;
    $maxSizeContent = productPaddedImageBytes(productPngBytes(), $maxSizeBytes);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->post(productAdminUrl('/products'), [
            'name' => 'Imagen en límite de tamaño',
            'description' => '',
            'price' => '10.00',
            'image' => productImageUpload('limite.png', $maxSizeContent),
        ])
        ->assertRedirect(route('admin.products.index'));

    $sizeProduct = Product::query()->where('name', 'Imagen en límite de tamaño')->sole();

    expect($sizeProduct->image_path)->not->toBeNull()
        ->and(Storage::disk(ProductImage::DISK)->size($sizeProduct->image_path))->toBe($maxSizeBytes);

    foreach ([[4096, 1, 'Ancho límite'], [1, 4096, 'Alto límite']] as [$width, $height, $name]) {
        test()
            ->actingAs($admin, 'admin')
            ->withServerVariables(['HTTP_HOST' => productAdminHost()])
            ->post(productAdminUrl('/products'), [
                'name' => $name,
                'description' => '',
                'price' => '10.00',
                'image' => productImageUpload("{$name}.png", productPngBytes($width, $height)),
            ])
            ->assertRedirect(route('admin.products.index'));

        $product = Product::query()->where('name', $name)->sole();

        expect($product->image_path)->not->toBeNull()
            ->and(Storage::disk(ProductImage::DISK)->exists($product->image_path))->toBeTrue();
    }
});

it('rejects unsupported image content without creating a product or writing storage', function (
    string $filename,
    string $content,
    string $clientMime,
) {
    $admin = productImageAdmin();

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->from(productAdminUrl('/products/create'))
        ->post(productAdminUrl('/products'), [
            'name' => 'Producto inválido',
            'description' => 'No debe guardarse',
            'price' => '10.00',
            'image' => productImageUpload($filename, $content, $clientMime),
        ])
        ->assertRedirect(productAdminUrl('/products/create'))
        ->assertSessionHasErrors(['image' => 'La imagen debe ser un archivo JPG, PNG o WebP.'])
        ->assertSessionHasInput('name', 'Producto inválido')
        ->assertSessionMissing('admin.products.create_success');

    expect(Product::query()->count())->toBe(0)
        ->and(Storage::disk(ProductImage::DISK)->allFiles())->toBe([]);
})->with([
    'gif content named jpg' => ['foto.jpg', productImageBytes('gif'), 'image/jpeg'],
    'svg content named png' => ['foto.png', productImageBytes('svg'), 'image/png'],
    'text content named png' => ['foto.png', 'not an image', 'image/png'],
]);

it('rejects oversized and over-dimension images without creating a product or writing storage', function (
    string $filename,
    string $content,
    string $message,
) {
    $admin = productImageAdmin();

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->from(productAdminUrl('/products/create'))
        ->post(productAdminUrl('/products'), [
            'name' => 'Producto fuera de límites',
            'description' => '',
            'price' => '10.00',
            'image' => productImageUpload($filename, $content),
        ])
        ->assertRedirect(productAdminUrl('/products/create'))
        ->assertSessionHasErrors(['image' => $message])
        ->assertSessionMissing('admin.products.create_success');

    expect(Product::query()->count())->toBe(0)
        ->and(Storage::disk(ProductImage::DISK)->allFiles())->toBe([]);
})->with([
    'over 2 MiB' => [
        'grande.png',
        productPaddedImageBytes(productPngBytes(), 2049 * 1024),
        'La imagen no puede superar los 2 MiB (2048 KiB).',
    ],
    'width over 4096' => [
        'ancha.png',
        productPngBytes(4097, 1),
        'La imagen no puede superar los 4096 × 4096 píxeles.',
    ],
    'height over 4096' => [
        'alta.png',
        productPngBytes(1, 4097),
        'La imagen no puede superar los 4096 × 4096 píxeles.',
    ],
]);

it('rejects invalid replacement images on edit without changing product fields or existing image', function (
    string $filename,
    string $content,
    string $message,
) {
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

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->from(productAdminUrl("/products/{$product->id}/edit"))
        ->patch(productAdminUrl("/products/{$product->id}"), [
            'name' => 'Nombre inválido',
            'description' => 'Descripción inválida',
            'price' => '999.99',
            'image' => productImageUpload($filename, $content),
        ])
        ->assertRedirect(productAdminUrl("/products/{$product->id}/edit"))
        ->assertSessionHasErrors(['image' => $message])
        ->assertSessionMissing('admin.products.update_success');

    $product->refresh();

    expect($product->only(['name', 'description', 'price_cents', 'image_path', 'image_mime']))->toBe([
        'name' => 'Original',
        'description' => 'Descripción original',
        'price_cents' => 123456,
        'image_path' => $oldPath,
        'image_mime' => 'image/png',
    ])
        ->and(Storage::disk(ProductImage::DISK)->allFiles())->toBe([$oldPath])
        ->and(Storage::disk(ProductImage::DISK)->get($oldPath))->toBe($oldBytes);
})->with([
    'gif content' => [
        'reemplazo.jpg',
        productImageBytes('gif'),
        'La imagen debe ser un archivo JPG, PNG o WebP.',
    ],
    'over 2 MiB' => [
        'grande.png',
        productPaddedImageBytes(productPngBytes(), 2049 * 1024),
        'La imagen no puede superar los 2 MiB (2048 KiB).',
    ],
    'width over 4096' => [
        'ancha.png',
        productPngBytes(4097, 1),
        'La imagen no puede superar los 4096 × 4096 píxeles.',
    ],
    'height over 4096' => [
        'alta.png',
        productPngBytes(1, 4097),
        'La imagen no puede superar los 4096 × 4096 píxeles.',
    ],
]);

it('validates product fields before writing a new image on create and edit', function () {
    $admin = productImageAdmin();
    $png = productImageBytes('png');

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->from(productAdminUrl('/products/create'))
        ->post(productAdminUrl('/products'), [
            'name' => 'Precio inválido',
            'description' => '',
            'price' => '0',
            'image' => productImageUpload('foto.png', $png),
        ])
        ->assertRedirect(productAdminUrl('/products/create'))
        ->assertSessionHasErrors('price');

    expect(Product::query()->count())->toBe(0)
        ->and(Storage::disk(ProductImage::DISK)->allFiles())->toBe([]);

    $oldBytes = productImageBytes('png');
    $oldPath = productStoredImage($oldBytes);
    $product = Product::factory()->create([
        'name' => 'Original',
        'description' => 'Descripción original',
        'price_cents' => 123456,
        'image_path' => $oldPath,
        'image_mime' => 'image/png',
    ]);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->from(productAdminUrl("/products/{$product->id}/edit"))
        ->patch(productAdminUrl("/products/{$product->id}"), [
            'name' => '   ',
            'description' => 'Descripción nueva',
            'price' => '999.99',
            'image' => productImageUpload('foto.png', $png),
        ])
        ->assertRedirect(productAdminUrl("/products/{$product->id}/edit"))
        ->assertSessionHasErrors('name');

    $product->refresh();

    expect($product->only(['name', 'description', 'price_cents', 'image_path', 'image_mime']))->toBe([
        'name' => 'Original',
        'description' => 'Descripción original',
        'price_cents' => 123456,
        'image_path' => $oldPath,
        'image_mime' => 'image/png',
    ])
        ->and(Storage::disk(ProductImage::DISK)->allFiles())->toBe([$oldPath]);
});

it('reports storage write failure on create without persisting a product or writing a file', function () {
    $admin = productImageAdmin();
    $realDisk = Storage::disk(ProductImage::DISK);
    $failingDisk = Mockery::mock($realDisk)->makePartial();
    $failingDisk->shouldReceive('put')->once()->andThrow(new RuntimeException('storage unavailable'));
    Storage::set(ProductImage::DISK, $failingDisk);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->from(productAdminUrl('/products/create'))
        ->post(productAdminUrl('/products'), [
            'name' => 'Producto con error de almacenamiento',
            'description' => '',
            'price' => '10.00',
            'image' => productImageUpload('foto.png', productImageBytes('png')),
        ])
        ->assertRedirect(productAdminUrl('/products/create'))
        ->assertSessionHasErrors(['image' => 'No se pudo guardar la imagen del producto. Intentá nuevamente.'])
        ->assertSessionHasInput('name', 'Producto con error de almacenamiento')
        ->assertSessionMissing('admin.products.create_success');

    expect(Product::query()->count())->toBe(0)
        ->and($realDisk->allFiles())->toBe([]);
});

it('reports storage write failure on replacement and preserves fields and existing image', function () {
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
    $realDisk = Storage::disk(ProductImage::DISK);
    $failingDisk = Mockery::mock($realDisk)->makePartial();
    $failingDisk->shouldReceive('put')->once()->andThrow(new RuntimeException('storage unavailable'));
    Storage::set(ProductImage::DISK, $failingDisk);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->from(productAdminUrl("/products/{$product->id}/edit"))
        ->patch(productAdminUrl("/products/{$product->id}"), [
            'name' => 'Nombre actualizado',
            'description' => 'Descripción actualizada',
            'price' => '999.99',
            'image' => productImageUpload('foto.png', productImageBytes('jpg')),
        ])
        ->assertRedirect(productAdminUrl("/products/{$product->id}/edit"))
        ->assertSessionHasErrors(['image' => 'No se pudo guardar la imagen del producto. Intentá nuevamente.'])
        ->assertSessionMissing('admin.products.update_success');

    $product->refresh();

    expect($product->only(['name', 'description', 'price_cents', 'image_path', 'image_mime']))->toBe([
        'name' => 'Original',
        'description' => 'Descripción original',
        'price_cents' => 123456,
        'image_path' => $oldPath,
        'image_mime' => 'image/png',
    ])
        ->and($realDisk->allFiles())->toBe([$oldPath])
        ->and($realDisk->get($oldPath))->toBe($oldBytes);
});

it('cleans up a newly written image when creating the product fails in the database', function () {
    $admin = productImageAdmin();
    $filesDuringCreate = [];
    Product::creating(function () use (&$filesDuringCreate): void {
        $filesDuringCreate = Storage::disk(ProductImage::DISK)->allFiles();
        throw new RuntimeException('simulated database failure');
    });

    try {
        test()
            ->actingAs($admin, 'admin')
            ->withServerVariables(['HTTP_HOST' => productAdminHost()])
            ->from(productAdminUrl('/products/create'))
            ->post(productAdminUrl('/products'), [
                'name' => 'Producto con error de base',
                'description' => '',
                'price' => '10.00',
                'image' => productImageUpload('foto.png', productImageBytes('png')),
            ])
            ->assertRedirect(productAdminUrl('/products/create'))
            ->assertSessionHasErrors(['image' => 'No se pudo guardar la imagen del producto. Intentá nuevamente.'])
            ->assertSessionMissing('admin.products.create_success');
    } finally {
        Product::flushEventListeners();
    }

    expect($filesDuringCreate)->toHaveCount(1)
        ->and(Product::query()->count())->toBe(0)
        ->and(Storage::disk(ProductImage::DISK)->allFiles())->toBe([]);
});

it('rolls back product changes and cleans up the new image when the database update fails', function () {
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
    $filesDuringUpdate = [];
    Product::updated(function (Product $updated) use (&$filesDuringUpdate): void {
        $filesDuringUpdate = Storage::disk(ProductImage::DISK)->allFiles();
        throw new RuntimeException('simulated database failure');
    });

    try {
        test()
            ->actingAs($admin, 'admin')
            ->withServerVariables(['HTTP_HOST' => productAdminHost()])
            ->from(productAdminUrl("/products/{$product->id}/edit"))
            ->patch(productAdminUrl("/products/{$product->id}"), [
                'name' => 'Nombre actualizado',
                'description' => 'Descripción actualizada',
                'price' => '999.99',
                'image' => productImageUpload('foto.png', productImageBytes('jpg')),
            ])
            ->assertRedirect(productAdminUrl("/products/{$product->id}/edit"))
            ->assertSessionHasErrors(['image' => 'No se pudo guardar la imagen del producto. Intentá nuevamente.'])
            ->assertSessionMissing('admin.products.update_success');
    } finally {
        Product::flushEventListeners();
    }

    $newPath = collect($filesDuringUpdate)->first(fn (string $path): bool => $path !== $oldPath);
    $product->refresh();

    expect($filesDuringUpdate)->toHaveCount(2)
        ->and($newPath)->not->toBeNull()
        ->and(Storage::disk(ProductImage::DISK)->exists($newPath))->toBeFalse()
        ->and($product->only(['name', 'description', 'price_cents', 'image_path', 'image_mime']))->toBe([
            'name' => 'Original',
            'description' => 'Descripción original',
            'price_cents' => 123456,
            'image_path' => $oldPath,
            'image_mime' => 'image/png',
        ])
        ->and(Storage::disk(ProductImage::DISK)->allFiles())->toBe([$oldPath])
        ->and(Storage::disk(ProductImage::DISK)->get($oldPath))->toBe($oldBytes);
});

it('preserves the existing image and storage on a text-only edit', function () {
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
    $realDisk = Storage::disk(ProductImage::DISK);
    $spy = Mockery::mock($realDisk)->makePartial();
    $spy->shouldNotReceive('put');
    $spy->shouldNotReceive('delete');
    Storage::set(ProductImage::DISK, $spy);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->patch(productAdminUrl("/products/{$product->id}"), [
            'name' => 'Nombre actualizado',
            'description' => 'Descripción actualizada',
            'price' => '999.99',
        ])
        ->assertRedirect(route('admin.products.index'))
        ->assertSessionHas('admin.products.update_success');

    $product->refresh();

    expect($product->only(['name', 'description', 'price_cents', 'image_path', 'image_mime']))->toBe([
        'name' => 'Nombre actualizado',
        'description' => 'Descripción actualizada',
        'price_cents' => 99999,
        'image_path' => $oldPath,
        'image_mime' => 'image/png',
    ])
        ->and($realDisk->allFiles())->toBe([$oldPath])
        ->and($realDisk->get($oldPath))->toBe($oldBytes);
});

it('renders optional multipart image controls and an authenticated preview on edit without removal', function () {
    $admin = productImageAdmin();

    $createResponse = test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products/create'))
        ->assertOk()
        ->assertSee('enctype="multipart/form-data"', false)
        ->assertSee('name="image"', false)
        ->assertSee('type="file"', false)
        ->assertSee('accept="image/jpeg,image/png,image/webp"', false)
        ->assertSee('for="image"', false)
        ->assertSeeText('Imagen (opcional)')
        ->assertSeeText('Opcional. Formatos JPG, PNG o WebP de hasta 2 MiB y 4096 × 4096 píxeles.')
        ->assertDontSee('name="remove_image"', false)
        ->assertDontSeeText('Eliminar');

    $createDocument = new DOMDocument;
    $createDocument->loadHTML($createResponse->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $createXpath = new DOMXPath($createDocument);
    $imageInput = $createXpath->query('//input[@name="image"]')->item(0);

    expect($imageInput)->not->toBeNull()
        ->and($imageInput->hasAttribute('required'))->toBeFalse()
        ->and($createXpath->query('//label[@for="image"]')->length)->toBe(1);

    $noImage = Product::factory()->create(['name' => 'Sin imagen', 'price_cents' => 1000]);

    productImageTestForm($admin, $noImage)
        ->assertOk()
        ->assertSee('enctype="multipart/form-data"', false)
        ->assertSee('name="image"', false)
        ->assertDontSee(route('admin.products.image.show', $noImage), false);

    $bytes = productImageBytes('png');
    $path = productStoredImage($bytes);
    $withImage = Product::factory()->create([
        'name' => 'Con <imagen>',
        'price_cents' => 1000,
        'image_path' => $path,
        'image_mime' => 'image/png',
    ]);

    productImageTestForm($admin, $withImage)
        ->assertOk()
        ->assertSee('src="'.route('admin.products.image.show', $withImage).'"', false)
        ->assertSee('alt="Imagen actual de Con &lt;imagen&gt;"', false)
        ->assertSeeText('Imagen actual')
        ->assertDontSee($path, false)
        ->assertDontSee('name="remove_image"', false)
        ->assertDontSeeText('Eliminar');
});

it('serves a stored product image to an authenticated admin by product identity with safe headers', function () {
    $admin = productImageAdmin();
    $bytes = productImageBytes('png');
    $path = productStoredImage($bytes);
    $product = Product::factory()->create([
        'name' => 'Producto con imagen',
        'price_cents' => 1000,
        'image_path' => $path,
        'image_mime' => 'image/png',
    ]);

    $response = test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl("/products/{$product->id}/image"))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertDontSee($path, false);

    expect($response->headers->get('Cache-Control'))
        ->toContain('private')
        ->toContain('no-store')
        ->and($response->getContent())->toBe($bytes);
});

it('returns not found for missing or unreadable product images', function () {
    $admin = productImageAdmin();
    $withoutImage = Product::factory()->create(['price_cents' => 1000]);
    $unreadable = Product::factory()->create([
        'price_cents' => 1000,
        'image_path' => 'missing-'.bin2hex(random_bytes(8)).'.png',
        'image_mime' => 'image/png',
    ]);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl("/products/{$withoutImage->id}/image"))
        ->assertNotFound();

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl("/products/{$unreadable->id}/image"))
        ->assertNotFound();

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products/999999/image'))
        ->assertNotFound();

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products/not-a-number/image'))
        ->assertNotFound();
});

it('denies product image retrieval to guests, public identities, public hosts, and path-based requests', function () {
    $admin = productImageAdmin();
    $user = User::factory()->create();
    $bytes = productImageBytes('png');
    $path = productStoredImage($bytes);
    $product = Product::factory()->create([
        'name' => 'Producto privado',
        'price_cents' => 1000,
        'image_path' => $path,
        'image_mime' => 'image/png',
    ]);

    test()
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl("/products/{$product->id}/image"))
        ->assertRedirect(route('admin.login'));

    test()
        ->withServerVariables([
            'HTTP_HOST' => productAdminHost(),
            'HTTP_ACCEPT' => 'application/json',
        ])
        ->getJson(productAdminUrl("/products/{$product->id}/image"))
        ->assertUnauthorized();

    test()
        ->actingAs($user, 'web')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl("/products/{$product->id}/image"))
        ->assertRedirect(route('admin.login'));

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productPublicHost()])
        ->get(productPublicUrl("/products/{$product->id}/image"))
        ->assertNotFound();

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl("/products/{$product->id}/image/extra"))
        ->assertNotFound();

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl("/products/{$product->id}/image?path=../../secret.png&disk=public"))
        ->assertOk()
        ->assertContent($bytes);
});

it('does not serve product images through the baseline local or public storage roots', function () {
    $admin = productImageAdmin();
    $bytes = productImageBytes('png');
    $path = productStoredImage($bytes);
    $product = Product::factory()->create([
        'name' => 'Producto privado',
        'price_cents' => 1000,
        'image_path' => $path,
        'image_mime' => 'image/png',
    ]);

    expect(Storage::disk('local')->providesTemporaryUrls())->toBeTrue();

    $signedLocalUrl = Storage::disk('local')->temporaryUrl(
        'products/'.$product->image_path,
        now()->addMinute(),
    );

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get($signedLocalUrl)
        ->assertNotFound()
        ->assertDontSee($bytes);

    $publicUrl = Storage::disk('public')->url($product->image_path);
    $publicPath = (string) parse_url($publicUrl, PHP_URL_PATH);

    $publicResponse = test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productPublicHost()])
        ->get(productPublicUrl($publicPath));

    expect($publicResponse->getStatusCode())->toBeIn([403, 404])
        ->and($publicResponse->getContent())->not->toContain($bytes);
});

it('uses a dedicated private product image disk without public URLs or serving', function () {
    $config = config('filesystems.disks.products_private');
    $productRoot = (string) $config['root'];
    $localRoot = (string) config('filesystems.disks.local.root');
    $publicRoot = (string) config('filesystems.disks.public.root');

    expect($config)->toBeArray()
        ->and($config['driver'])->toBe('local')
        ->and($config['root'])->toBe(storage_path('app/product-images-private'))
        ->and($config['serve'] ?? false)->toBeFalse()
        ->and(array_key_exists('url', $config))->toBeFalse()
        ->and($config['visibility'] ?? 'private')->not->toBe('public')
        ->and(str_starts_with($productRoot, public_path()))->toBeFalse()
        ->and($productRoot)->not->toBe($localRoot)
        ->and($productRoot)->not->toStartWith(rtrim($localRoot, '/').'/')
        ->and($localRoot)->not->toStartWith(rtrim($productRoot, '/').'/')
        ->and($productRoot)->not->toBe($publicRoot)
        ->and($productRoot)->not->toStartWith(rtrim($publicRoot, '/').'/')
        ->and($publicRoot)->not->toStartWith(rtrim($productRoot, '/').'/')
        ->and(Storage::disk(ProductImage::DISK)->providesTemporaryUrls())->toBeFalse()
        ->and(Storage::disk(ProductImage::DISK)->providesTemporaryUploadUrls())->toBeFalse()
        ->and(collect(config('filesystems.links'))->flatten()->contains(
            fn ($target): bool => str_contains((string) $target, 'products')
        ))->toBeFalse();
});
