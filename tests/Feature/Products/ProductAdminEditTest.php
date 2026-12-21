<?php

use App\Models\Admin;
use App\Models\Product;
use App\Models\Raffle;
use Illuminate\Foundation\Testing\RefreshDatabase;

require_once __DIR__.'/ProductTestSupport.php';

uses(RefreshDatabase::class);

function productEditFormResponse(Admin $admin, Product $product): \Illuminate\Testing\TestResponse
{
    return test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl("/products/{$product->id}/edit"));
}

it('shows the product edit form with linked labels, escaped values, and formatted price', function () {
    $admin = Admin::factory()->create();
    $name = '<script>alert("edit name")</script>';
    $description = '<script>alert("edit description")</script>';
    $product = Product::factory()->create([
        'name' => $name,
        'description' => $description,
        'price_cents' => 123456,
    ]);

    $response = productEditFormResponse($admin, $product)
        ->assertOk()
        ->assertSeeText('Editar producto')
        ->assertSeeText("ID: {$product->id}")
        ->assertSee('action="'.route('admin.products.update', $product).'"', escape: false)
        ->assertSee('enctype="multipart/form-data"', escape: false)
        ->assertSee('name="_method"', escape: false)
        ->assertSee('value="PATCH"', escape: false)
        ->assertSee('name="_token"', escape: false)
        ->assertSee('for="name"', escape: false)
        ->assertSee('id="name"', escape: false)
        ->assertSee('for="description"', escape: false)
        ->assertSee('id="description"', escape: false)
        ->assertSee('for="price"', escape: false)
        ->assertSee('id="price"', escape: false)
        ->assertSee('value="&lt;script&gt;alert(&quot;edit name&quot;)&lt;/script&gt;"', escape: false)
        ->assertSee('&lt;script&gt;alert(&quot;edit description&quot;)&lt;/script&gt;', escape: false)
        ->assertSee('value="1234.56"', escape: false)
        ->assertSee('inputmode="decimal"', escape: false)
        ->assertSee('for="image"', escape: false)
        ->assertSee('id="image"', escape: false)
        ->assertSee('name="image"', escape: false)
        ->assertSee('type="file"', escape: false)
        ->assertSee('accept="image/jpeg,image/png,image/webp"', escape: false)
        ->assertDontSee('type="number"', escape: false)
        ->assertDontSee($name, escape: false)
        ->assertDontSee($description, escape: false);

    expect($response->getContent())->toContain('required');
});

it('prefers old input over persisted values on the edit form', function () {
    $admin = Admin::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Nombre persistido',
        'description' => 'Descripción persistida',
        'price_cents' => 1000,
    ]);

    test()
        ->actingAs($admin, 'admin')
        ->withSession([
            '_old_input' => [
                'name' => '<script>alert("old")</script>',
                'description' => '<b>Old description</b>',
                'price' => '9.99',
            ],
        ])
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl("/products/{$product->id}/edit"))
        ->assertOk()
        ->assertSee('value="&lt;script&gt;alert(&quot;old&quot;)&lt;/script&gt;"', escape: false)
        ->assertSee('&lt;b&gt;Old description&lt;/b&gt;', escape: false)
        ->assertSee('value="9.99"', escape: false)
        ->assertDontSee('value="Nombre persistido"', escape: false)
        ->assertDontSee('value="10.00"', escape: false);
});

it('updates only approved fields and shows scoped update success feedback', function () {
    $admin = Admin::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Original',
        'description' => 'Descripción original',
        'price_cents' => 1000,
    ]);

    $response = test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->patch(productAdminUrl("/products/{$product->id}"), [
            'name' => 'Actualizado',
            'description' => 'Descripción actualizada',
            'price' => '9876.54',
        ]);

    $response->assertRedirect(route('admin.products.index'))
        ->assertSessionHas('admin.products.update_success', 'El producto se actualizó.')
        ->assertSessionMissing('admin.products.create_success');

    $product->refresh();

    expect($product->name)->toBe('Actualizado')
        ->and($product->description)->toBe('Descripción actualizada')
        ->and($product->price_cents)->toBe(987654);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products'))
        ->assertSeeText('El producto se actualizó.');
});

it('updates a description to null when blank', function () {
    $admin = Admin::factory()->create();
    $product = Product::factory()->create([
        'description' => 'Descripción anterior',
        'price_cents' => 1000,
    ]);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->patch(productAdminUrl("/products/{$product->id}"), [
            'name' => 'Nombre actualizado',
            'description' => '   ',
            'price' => '10.00',
        ])
        ->assertRedirect(route('admin.products.index'));

    expect($product->fresh()->description)->toBeNull();
});

it('allows renaming a product to a name already used by another product', function () {
    $admin = Admin::factory()->create();
    $other = Product::factory()->create(['name' => 'Nombre compartido']);
    $product = Product::factory()->create(['name' => 'Nombre original', 'price_cents' => 1000]);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->patch(productAdminUrl("/products/{$product->id}"), [
            'name' => 'Nombre compartido',
            'description' => '',
            'price' => '10.00',
        ])
        ->assertRedirect(route('admin.products.index'));

    expect($product->fresh()->name)->toBe('Nombre compartido')
        ->and($other->fresh()->name)->toBe('Nombre compartido')
        ->and(Product::query()->where('name', 'Nombre compartido')->count())->toBe(2);
});

it('accepts name and description limits on update', function () {
    $admin = Admin::factory()->create();
    $product = Product::factory()->create(['price_cents' => 1000]);
    $name = str_repeat('N', 100);
    $description = str_repeat('D', 5000);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->patch(productAdminUrl("/products/{$product->id}"), [
            'name' => $name,
            'description' => $description,
            'price' => '10.00',
        ])
        ->assertRedirect(route('admin.products.index'));

    $product->refresh();

    expect($product->name)->toBe($name)
        ->and($product->description)->toBe($description);
});

it('rejects an over-limit name on update without changing any product field', function () {
    $admin = Admin::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Original',
        'description' => 'Original description',
        'price_cents' => 123456,
    ]);
    $invalidName = str_repeat('N', 101);

    $response = test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->from(productAdminUrl("/products/{$product->id}/edit"))
        ->patch(productAdminUrl("/products/{$product->id}"), [
            'name' => $invalidName,
            'description' => 'Nueva descripción',
            'price' => '999.99',
        ]);

    $response->assertRedirect(productAdminUrl("/products/{$product->id}/edit"))
        ->assertSessionHasErrors('name')
        ->assertSessionHasInput('name', $invalidName)
        ->assertSessionHasInput('description', 'Nueva descripción')
        ->assertSessionHasInput('price', '999.99');

    expect($product->fresh()->only(['name', 'description', 'price_cents']))->toBe([
        'name' => 'Original',
        'description' => 'Original description',
        'price_cents' => 123456,
    ]);
});

it('rejects an over-limit description on update without changing any product field', function () {
    $admin = Admin::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Original',
        'description' => 'Original description',
        'price_cents' => 123456,
    ]);
    $invalidDescription = str_repeat('D', 5001);

    $response = test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->from(productAdminUrl("/products/{$product->id}/edit"))
        ->patch(productAdminUrl("/products/{$product->id}"), [
            'name' => 'Nuevo nombre',
            'description' => $invalidDescription,
            'price' => '999.99',
        ]);

    $response->assertRedirect(productAdminUrl("/products/{$product->id}/edit"))
        ->assertSessionHasErrors('description')
        ->assertSessionHasInput('description', $invalidDescription)
        ->assertSessionHasInput('name', 'Nuevo nombre')
        ->assertSessionHasInput('price', '999.99');

    expect($product->fresh()->only(['name', 'description', 'price_cents']))->toBe([
        'name' => 'Original',
        'description' => 'Original description',
        'price_cents' => 123456,
    ]);
});

it('rejects invalid reference prices on update leaving all stored fields unchanged', function (mixed $price) {
    $admin = Admin::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Original',
        'description' => 'Original description',
        'price_cents' => 123456,
    ]);

    $response = test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->from(productAdminUrl("/products/{$product->id}/edit"))
        ->patch(productAdminUrl("/products/{$product->id}"), [
            'name' => 'Nombre inválido',
            'description' => 'Descripción inválida',
            'price' => $price,
        ]);

    $response->assertRedirect(productAdminUrl("/products/{$product->id}/edit"))
        ->assertSessionHasErrors('price')
        ->assertSessionHasInput('price', $price)
        ->assertSessionHasInput('name', 'Nombre inválido')
        ->assertSessionHasInput('description', 'Descripción inválida');

    expect($product->fresh()->only(['name', 'description', 'price_cents']))->toBe([
        'name' => 'Original',
        'description' => 'Original description',
        'price_cents' => 123456,
    ]);
})->with([
    'empty' => [''],
    'zero' => ['0'],
    'zero decimals' => ['0.00'],
    'negative' => ['-1'],
    'negative decimals' => ['-0.01'],
    'scientific' => ['1e3'],
    'comma' => ['12,34'],
    'extra decimals' => ['1.234'],
    'over max extra decimals' => ['99999999.991'],
    'non-numeric' => ['abc'],
    'over maximum' => ['100000000'],
    'over maximum decimals' => ['100000000.00'],
]);

it('validates the required name on update without changing stored data', function () {
    $admin = Admin::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Original',
        'description' => 'Original description',
        'price_cents' => 123456,
    ]);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->from(productAdminUrl("/products/{$product->id}/edit"))
        ->patch(productAdminUrl("/products/{$product->id}"), [
            'name' => '   ',
            'description' => 'Nueva descripción',
            'price' => '999.99',
        ])
        ->assertRedirect(productAdminUrl("/products/{$product->id}/edit"))
        ->assertSessionHasErrors('name');

    expect($product->fresh()->only(['name', 'description', 'price_cents']))->toBe([
        'name' => 'Original',
        'description' => 'Original description',
        'price_cents' => 123456,
    ]);
});

it('ignores unapproved attributes when updating a product', function () {
    $admin = Admin::factory()->create();
    $raffle = Raffle::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Original',
        'description' => 'Original description',
        'price_cents' => 123456,
    ]);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->patch(productAdminUrl("/products/{$product->id}"), [
            'id' => 987654,
            'name' => 'Actualizado',
            'description' => 'Descripción actualizada',
            'price' => '50.00',
            'status' => 'published',
            'is_published' => true,
            'visibility' => 'public',
            'raffle_id' => $raffle->id,
            'stock' => 15,
            'currency' => 'EUR',
            'image_path' => 'client-supplied.png',
            'image_mime' => 'image/png',
        ])
        ->assertRedirect(route('admin.products.index'));

    $product->refresh();

    expect($product->id)->not->toBe(987654)
        ->and($product->getAttributes())->toHaveKeys(['id', 'name', 'description', 'price_cents', 'image_path', 'image_mime', 'created_at', 'updated_at'])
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
        ->and($product->name)->toBe('Actualizado')
        ->and($product->description)->toBe('Descripción actualizada')
        ->and($product->price_cents)->toBe(5000)
        ->and($product->image_path)->toBeNull()
        ->and($product->image_mime)->toBeNull()
        ->and($raffle->fresh()->title)->toBe($raffle->title)
        ->and($raffle->fresh()->status->value)->toBe('draft');
});

it('renders escaped authored markup after an update', function () {
    $admin = Admin::factory()->create();
    $product = Product::factory()->create(['name' => 'Original', 'price_cents' => 1000]);
    $name = '<script>alert("updated name")</script>';
    $description = '<script>alert("updated description")</script>';

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->patch(productAdminUrl("/products/{$product->id}"), [
            'name' => $name,
            'description' => $description,
            'price' => '10.00',
        ])
        ->assertRedirect(route('admin.products.index'));

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products'))
        ->assertSee('&lt;script&gt;alert(&quot;updated name&quot;)&lt;/script&gt;', escape: false)
        ->assertDontSee($name, escape: false);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl("/products/{$product->id}/edit"))
        ->assertSee('value="&lt;script&gt;alert(&quot;updated name&quot;)&lt;/script&gt;"', escape: false)
        ->assertSee('&lt;script&gt;alert(&quot;updated description&quot;)&lt;/script&gt;', escape: false)
        ->assertDontSee($description, escape: false);
});

it('returns validation errors and old input when an edit price is missing', function () {
    $admin = Admin::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Original',
        'description' => 'Original description',
        'price_cents' => 123456,
    ]);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->from(productAdminUrl("/products/{$product->id}/edit"))
        ->patch(productAdminUrl("/products/{$product->id}"), [
            'name' => 'Nombre nuevo',
            'description' => 'Descripción nueva',
        ])
        ->assertRedirect(productAdminUrl("/products/{$product->id}/edit"))
        ->assertSessionHasErrors('price')
        ->assertSessionHasInput('name', 'Nombre nuevo')
        ->assertSessionHasInput('description', 'Descripción nueva');

    expect($product->fresh()->only(['name', 'description', 'price_cents']))->toBe([
        'name' => 'Original',
        'description' => 'Original description',
        'price_cents' => 123456,
    ]);
});
