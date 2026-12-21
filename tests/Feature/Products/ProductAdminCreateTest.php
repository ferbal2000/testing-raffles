<?php

use App\Models\Admin;
use App\Models\Product;
use App\Models\Raffle;
use Illuminate\Foundation\Testing\RefreshDatabase;

require_once __DIR__.'/ProductTestSupport.php';

uses(RefreshDatabase::class);

function productCreateFormResponse(Admin $admin): \Illuminate\Testing\TestResponse
{
    return test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products/create'));
}

it('shows the product create form with accessible fields including optional image', function () {
    $admin = Admin::factory()->create();

    $response = productCreateFormResponse($admin)
        ->assertOk()
        ->assertSeeText('Crear producto')
        ->assertSee('action="'.route('admin.products.store').'"', escape: false)
        ->assertSee('enctype="multipart/form-data"', escape: false)
        ->assertSee('name="_token"', escape: false)
        ->assertSee('for="name"', escape: false)
        ->assertSee('id="name"', escape: false)
        ->assertSee('name="name"', escape: false)
        ->assertSee('maxlength="100"', escape: false)
        ->assertSee('for="description"', escape: false)
        ->assertSee('id="description"', escape: false)
        ->assertSee('name="description"', escape: false)
        ->assertSee('maxlength="5000"', escape: false)
        ->assertSee('for="price"', escape: false)
        ->assertSee('id="price"', escape: false)
        ->assertSee('name="price"', escape: false)
        ->assertSee('type="text"', escape: false)
        ->assertSee('inputmode="decimal"', escape: false)
        ->assertSee('for="image"', escape: false)
        ->assertSee('id="image"', escape: false)
        ->assertSee('name="image"', escape: false)
        ->assertSee('type="file"', escape: false)
        ->assertSee('accept="image/jpeg,image/png,image/webp"', escape: false)
        ->assertDontSee('type="number"', escape: false)
        ->assertSeeText('Crear producto');

    expect($response->getContent())->toContain('required');
});

it('creates a product with approved fields and scoped success feedback', function () {
    $admin = Admin::factory()->create();

    $response = test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->post(productAdminUrl('/products'), [
            'name' => 'Celular',
            'description' => 'Teléfono nuevo',
            'price' => '1234.56',
        ]);

    $response->assertRedirect(route('admin.products.index'))
        ->assertSessionHas('admin.products.create_success', 'El producto se creó.')
        ->assertSessionMissing('admin.products.update_success');

    $product = Product::query()->sole();

    expect($product->name)->toBe('Celular')
        ->and($product->description)->toBe('Teléfono nuevo')
        ->and($product->price_cents)->toBe(123456);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products'))
        ->assertSeeText('El producto se creó.');
});

it('accepts a name of exactly 100 characters', function () {
    $admin = Admin::factory()->create();
    $name = str_repeat('N', 100);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->post(productAdminUrl('/products'), [
            'name' => $name,
            'description' => '',
            'price' => '1.00',
        ])
        ->assertRedirect(route('admin.products.index'));

    expect(Product::query()->sole()->name)->toBe($name);
});

it('stores omitted or blank descriptions as null', function (array $payload) {
    $admin = Admin::factory()->create();

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->post(productAdminUrl('/products'), array_merge([
            'name' => 'Producto sin descripción',
            'price' => '10.00',
        ], $payload))
        ->assertRedirect(route('admin.products.index'));

    expect(Product::query()->sole()->description)->toBeNull();
})->with([
    'omitted' => [[]],
    'empty string' => [['description' => '']],
    'whitespace only' => [['description' => '   ']],
]);

it('accepts a description of exactly 5000 characters', function () {
    $admin = Admin::factory()->create();
    $description = str_repeat('D', 5000);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->post(productAdminUrl('/products'), [
            'name' => 'Descripción larga',
            'description' => $description,
            'price' => '10.00',
        ])
        ->assertRedirect(route('admin.products.index'));

    expect(Product::query()->sole()->description)->toBe($description);
});

it('allows duplicate product names independently', function () {
    $admin = Admin::factory()->create();
    $existing = Product::factory()->create([
        'name' => 'Celular',
        'price_cents' => 10000,
    ]);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->post(productAdminUrl('/products'), [
            'name' => 'Celular',
            'description' => '',
            'price' => '150.00',
        ])
        ->assertRedirect(route('admin.products.index'));

    $products = Product::query()->where('name', 'Celular')->orderBy('id')->get();

    expect($products)->toHaveCount(2)
        ->and($products->pluck('id')->all())->toContain($existing->id)
        ->and($products->pluck('price_cents')->sort()->values()->all())->toBe([10000, 15000]);
});

it('persists valid reference prices as exact integer cents and displays them in USD', function (
    string $input,
    int $expectedCents,
    string $display,
) {
    $admin = Admin::factory()->create();

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->post(productAdminUrl('/products'), [
            'name' => "Producto {$input}",
            'description' => '',
            'price' => $input,
        ])
        ->assertRedirect(route('admin.products.index'));

    $product = Product::query()->sole();

    expect($product->price_cents)->toBe($expectedCents);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products'))
        ->assertOk()
        ->assertSeeText("USD {$display}");
})->with([
    'one cent' => ['0.01', 1, '0.01'],
    'whole dollar' => ['1', 100, '1.00'],
    'one decimal' => ['1.5', 150, '1.50'],
    'two decimals' => ['1234.56', 123456, '1234.56'],
    'maximum' => ['99999999.99', 9999999999, '99999999.99'],
]);

it('rejects invalid names without creating a product and keeps old input', function (mixed $name, mixed $expectedOldInput) {
    $admin = Admin::factory()->create();
    $payload = [
        'description' => 'Descripción válida',
        'price' => '10.00',
    ];

    if ($name !== '__missing__') {
        $payload['name'] = $name;
    }

    $response = test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->from(productAdminUrl('/products/create'))
        ->post(productAdminUrl('/products'), $payload);

    $response->assertRedirect(productAdminUrl('/products/create'))
        ->assertSessionHasErrors('name');

    if ($expectedOldInput !== '__missing__') {
        $response->assertSessionHasInput('name', $expectedOldInput);
    }

    expect(Product::query()->count())->toBe(0);
})->with([
    'missing' => ['__missing__', '__missing__'],
    'empty string' => ['', '__missing__'],
    'whitespace only' => ['   ', '__missing__'],
    'non-string' => [['invalid'], ['invalid']],
    '101 characters' => [str_repeat('N', 101), str_repeat('N', 101)],
]);

it('rejects descriptions longer than 5000 characters without creating a product', function () {
    $admin = Admin::factory()->create();
    $description = str_repeat('D', 5001);

    $response = test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->from(productAdminUrl('/products/create'))
        ->post(productAdminUrl('/products'), [
            'name' => 'Producto válido',
            'description' => $description,
            'price' => '10.00',
        ]);

    $response->assertRedirect(productAdminUrl('/products/create'))
        ->assertSessionHasErrors('description')
        ->assertSessionHasInput('description', $description);

    expect(Product::query()->count())->toBe(0);
});

it('rejects invalid reference prices without creating a product or partial data', function (mixed $price, mixed $expectedOldInput) {
    $admin = Admin::factory()->create();
    $payload = [
        'name' => 'Producto inválido',
        'description' => 'No debe guardarse',
    ];

    if ($price !== '__missing__') {
        $payload['price'] = $price;
    }

    $response = test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->from(productAdminUrl('/products/create'))
        ->post(productAdminUrl('/products'), $payload);

    $response->assertRedirect(productAdminUrl('/products/create'))
        ->assertSessionHasErrors('price');

    if ($expectedOldInput !== '__missing__') {
        $response->assertSessionHasInput('price', $expectedOldInput);
    }

    expect(Product::query()->count())->toBe(0);
})->with([
    'missing' => ['__missing__', '__missing__'],
    'empty' => ['', '__missing__'],
    'zero' => ['0', '0'],
    'zero decimals' => ['0.00', '0.00'],
    'negative' => ['-1', '-1'],
    'negative decimals' => ['-0.01', '-0.01'],
    'scientific' => ['1e3', '1e3'],
    'comma' => ['12,34', '12,34'],
    'thousands comma' => ['1,234.56', '1,234.56'],
    'extra decimals' => ['1.234', '1.234'],
    'over max extra decimals' => ['99999999.991', '99999999.991'],
    'non-numeric' => ['abc', 'abc'],
    'over maximum' => ['100000000', '100000000'],
    'over maximum decimals' => ['100000000.00', '100000000.00'],
    'trailing dot' => ['1.', '1.'],
    'leading plus' => ['+1', '+1'],
    'two dots' => ['1.2.3', '1.2.3'],
    'non-string' => [['10.00'], ['10.00']],
]);

it('shows a Spanish price validation message for invalid prices', function () {
    $admin = Admin::factory()->create();

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->from(productAdminUrl('/products/create'))
        ->post(productAdminUrl('/products'), [
            'name' => 'Producto inválido',
            'description' => '',
            'price' => '0',
        ])
        ->assertSessionHasErrors([
            'price' => 'Ingresá un precio de referencia válido en USD, mayor que cero y con hasta dos decimales.',
        ]);
});

it('stores authored markup as plain text and renders it escaped in list and form', function () {
    $admin = Admin::factory()->create();
    $name = '<script>alert("saved name")</script>';
    $description = '<b>Descripción</b> con <script>alert(1)</script>';

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->post(productAdminUrl('/products'), [
            'name' => $name,
            'description' => $description,
            'price' => '10.00',
        ])
        ->assertRedirect(route('admin.products.index'));

    $product = Product::query()->sole();

    expect($product->name)->toBe($name)
        ->and($product->description)->toBe($description);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products'))
        ->assertSee('&lt;script&gt;alert(&quot;saved name&quot;)&lt;/script&gt;', escape: false)
        ->assertDontSee($name, escape: false);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl("/products/{$product->id}/edit"))
        ->assertSee('value="&lt;script&gt;alert(&quot;saved name&quot;)&lt;/script&gt;"', escape: false)
        ->assertSee('&lt;b&gt;Descripción&lt;/b&gt; con &lt;script&gt;alert(1)&lt;/script&gt;', escape: false)
        ->assertDontSee($description, escape: false);
});

it('escapes old input when returning validation errors on create', function () {
    $admin = Admin::factory()->create();
    $oldName = '<script>alert("old name")</script>';
    $oldDescription = '<script>alert("old description")</script>';

    test()
        ->actingAs($admin, 'admin')
        ->withSession([
            '_old_input' => [
                'name' => $oldName,
                'description' => $oldDescription,
                'price' => 'not-a-price',
            ],
        ])
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products/create'))
        ->assertOk()
        ->assertSee('value="&lt;script&gt;alert(&quot;old name&quot;)&lt;/script&gt;"', escape: false)
        ->assertSee('&lt;script&gt;alert(&quot;old description&quot;)&lt;/script&gt;', escape: false)
        ->assertSee('value="not-a-price"', escape: false)
        ->assertDontSee($oldName, escape: false)
        ->assertDontSee($oldDescription, escape: false);
});

it('ignores unapproved request attributes when creating a product', function () {
    $admin = Admin::factory()->create();
    $raffle = Raffle::factory()->create();

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->post(productAdminUrl('/products'), [
            'id' => 987654,
            'name' => 'Producto seguro',
            'description' => '',
            'price' => '10.00',
            'status' => 'published',
            'is_published' => true,
            'visibility' => 'public',
            'raffle_id' => $raffle->id,
            'stock' => 10,
            'currency' => 'EUR',
            'image_path' => 'client-supplied.png',
            'image_mime' => 'image/png',
        ])
        ->assertRedirect(route('admin.products.index'));

    $product = Product::query()->sole();

    expect($product->getAttributes())->toHaveKeys(['id', 'name', 'description', 'price_cents', 'image_path', 'image_mime', 'created_at', 'updated_at'])
        ->and(array_keys($product->getAttributes()))->toEqualCanonicalizing([
            'id',
            'name',
            'description',
            'price_cents',
            'image_path',
            'image_mime',
            'created_at',
            'updated_at',
        ])
        ->and($product->id)->not->toBe(987654)
        ->and($product->price_cents)->toBe(1000)
        ->and($product->image_path)->toBeNull()
        ->and($product->image_mime)->toBeNull()
        ->and($raffle->fresh()->status->value)->toBe('draft')
        ->and($raffle->fresh()->title)->toBe($raffle->title);
});
