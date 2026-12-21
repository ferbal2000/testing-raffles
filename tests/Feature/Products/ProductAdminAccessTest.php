<?php

use App\Models\Admin;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

require_once __DIR__.'/ProductTestSupport.php';

uses(RefreshDatabase::class);

function productRequestForAction(string $action, int $productId = 999999): \Illuminate\Testing\TestResponse
{
    $test = test()->withServerVariables(['HTTP_HOST' => productAdminHost()]);

    return match ($action) {
        'index' => $test->get(productAdminUrl('/products')),
        'create' => $test->get(productAdminUrl('/products/create')),
        'store' => $test->post(productAdminUrl('/products'), [
            'name' => 'Producto invitado',
            'description' => '',
            'price' => '10.00',
        ]),
        'edit' => $test->get(productAdminUrl("/products/{$productId}/edit")),
        'update' => $test->patch(productAdminUrl("/products/{$productId}"), [
            'name' => 'Producto invitado',
            'description' => '',
            'price' => '10.00',
        ]),
    };
}

function productJsonRequestForAction(string $action, int $productId = 999999): \Illuminate\Testing\TestResponse
{
    $test = test()->withServerVariables([
        'HTTP_HOST' => productAdminHost(),
        'HTTP_ACCEPT' => 'application/json',
    ]);

    return match ($action) {
        'index' => $test->getJson(productAdminUrl('/products')),
        'create' => $test->getJson(productAdminUrl('/products/create')),
        'store' => $test->postJson(productAdminUrl('/products'), [
            'name' => 'Producto invitado',
            'description' => '',
            'price' => '10.00',
        ]),
        'edit' => $test->getJson(productAdminUrl("/products/{$productId}/edit")),
        'update' => $test->patchJson(productAdminUrl("/products/{$productId}"), [
            'name' => 'Producto invitado',
            'description' => '',
            'price' => '10.00',
        ]),
    };
}

it('redirects guests to the admin login page for every html product route', function (string $action) {
    $product = Product::factory()->create([
        'name' => 'Existente',
        'price_cents' => 1000,
    ]);

    productRequestForAction($action, $product->id)
        ->assertRedirect(route('admin.login'));

    expect(Product::query()->count())->toBe(1)
        ->and($product->fresh()->only(['name', 'description', 'price_cents']))->toBe([
            'name' => 'Existente',
            'description' => $product->description,
            'price_cents' => 1000,
        ]);
})->with(['index', 'create', 'store', 'edit', 'update']);

it('returns 401 for unauthenticated json product requests on every route', function (string $action) {
    $product = Product::factory()->create([
        'name' => 'Existente',
        'price_cents' => 1000,
    ]);

    productJsonRequestForAction($action, $product->id)
        ->assertUnauthorized();

    expect(Product::query()->count())->toBe(1);
})->with(['index', 'create', 'store', 'edit', 'update']);

it('rejects a public identity from every product html route without writing or disclosing data', function (string $action) {
    $user = User::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Producto privado',
        'description' => 'Descripción privada',
        'price_cents' => 1000,
    ]);

    $response = test()
        ->actingAs($user, 'web')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()]);

    $response = match ($action) {
        'index' => $response->get(productAdminUrl('/products')),
        'create' => $response->get(productAdminUrl('/products/create')),
        'store' => $response->post(productAdminUrl('/products'), [
            'name' => 'Producto público',
            'description' => '',
            'price' => '10.00',
        ]),
        'edit' => $response->get(productAdminUrl("/products/{$product->id}/edit")),
        'update' => $response->patch(productAdminUrl("/products/{$product->id}"), [
            'name' => 'Producto modificado',
            'description' => '',
            'price' => '10.00',
        ]),
    };

    $response->assertRedirect(route('admin.login'))
        ->assertDontSee('Producto privado')
        ->assertDontSee('Descripción privada');

    expect(Product::query()->count())->toBe(1)
        ->and($product->fresh()->only(['name', 'description', 'price_cents']))->toBe([
            'name' => 'Producto privado',
            'description' => 'Descripción privada',
            'price_cents' => 1000,
        ]);
})->with(['index', 'create', 'store', 'edit', 'update']);

it('rejects a public identity from every product json route without writing or disclosing data', function (string $action) {
    $user = User::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Producto privado',
        'price_cents' => 1000,
    ]);

    $test = test()
        ->actingAs($user, 'web')
        ->withServerVariables([
            'HTTP_HOST' => productAdminHost(),
            'HTTP_ACCEPT' => 'application/json',
        ]);

    $response = match ($action) {
        'index' => $test->getJson(productAdminUrl('/products')),
        'create' => $test->getJson(productAdminUrl('/products/create')),
        'store' => $test->postJson(productAdminUrl('/products'), [
            'name' => 'Producto público',
            'description' => '',
            'price' => '10.00',
        ]),
        'edit' => $test->getJson(productAdminUrl("/products/{$product->id}/edit")),
        'update' => $test->patchJson(productAdminUrl("/products/{$product->id}"), [
            'name' => 'Producto modificado',
            'description' => '',
            'price' => '10.00',
        ]),
    };

    $response->assertUnauthorized()
        ->assertDontSee('Producto privado');

    expect(Product::query()->count())->toBe(1);
})->with(['index', 'create', 'store', 'edit', 'update']);

it('does not expose product management routes on the public host', function (string $action) {
    $admin = Admin::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Producto fuera de alcance',
        'price_cents' => 1000,
    ]);

    $test = test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productPublicHost()]);

    $response = match ($action) {
        'index' => $test->get(productPublicUrl('/products')),
        'create' => $test->get(productPublicUrl('/products/create')),
        'store' => $test->post(productPublicUrl('/products'), [
            'name' => 'Producto público',
            'description' => '',
            'price' => '10.00',
        ]),
        'edit' => $test->get(productPublicUrl("/products/{$product->id}/edit")),
        'update' => $test->patch(productPublicUrl("/products/{$product->id}"), [
            'name' => 'Producto público',
            'description' => '',
            'price' => '10.00',
        ]),
    };

    $response->assertNotFound()
        ->assertDontSee('Producto fuera de alcance');

    expect(Product::query()->count())->toBe(1)
        ->and($product->fresh()->name)->toBe('Producto fuera de alcance');
})->with(['index', 'create', 'store', 'edit', 'update']);

it('shows the product catalog to authenticated admins', function () {
    $admin = Admin::factory()->create();

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products'))
        ->assertOk()
        ->assertSeeText('Productos');
});

it('returns not found for missing or non-numeric product bindings', function () {
    $admin = Admin::factory()->create();

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products/999999/edit'))
        ->assertNotFound();

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->patch(productAdminUrl('/products/999999'), [
            'name' => 'Producto inexistente',
            'description' => '',
            'price' => '10.00',
        ])
        ->assertNotFound();

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products/not-a-number/edit'))
        ->assertNotFound();
});
