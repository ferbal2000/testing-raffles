<?php

use App\Models\Admin;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

require_once __DIR__.'/ProductTestSupport.php';

uses(RefreshDatabase::class);

it('shows an explicit empty state when no products exist', function () {
    $admin = Admin::factory()->create();

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products'))
        ->assertOk()
        ->assertSeeText('Todavía no hay productos.')
        ->assertSeeText('Aún no hay productos cargados.')
        ->assertSee(route('admin.products.create'), escape: false)
        ->assertSeeText('Crear producto');
});

it('lists persisted products with name, formatted USD price, description, and edit links', function () {
    $admin = Admin::factory()->create();
    $cheap = Product::factory()->create([
        'name' => 'Cargador',
        'description' => 'Cargador de pared',
        'price_cents' => 1,
    ]);
    $laptop = Product::factory()->create([
        'name' => 'Computadora',
        'description' => null,
        'price_cents' => 123456,
    ]);

    $response = test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products'))
        ->assertOk()
        ->assertSeeText('Nombre')
        ->assertSeeText('Descripción')
        ->assertSeeText('Precio de referencia (USD)')
        ->assertSeeText('Acciones')
        ->assertSeeText('Cargador')
        ->assertSeeText('Cargador de pared')
        ->assertSeeText('USD 0.01')
        ->assertSeeText('Computadora')
        ->assertSeeText('Sin descripción')
        ->assertSeeText('USD 1234.56')
        ->assertSee(route('admin.products.edit', $cheap), escape: false)
        ->assertSee(route('admin.products.edit', $laptop), escape: false)
        ->assertSeeText('Editar')
        ->assertDontSeeText('Eliminar')
        ->assertDontSeeText('Borrar')
        ->assertDontSee('value="DELETE"', escape: false);

    expect($response->getContent())->not->toContain('Eliminar');
});

it('displays maximum and minimum USD prices with two decimal places', function () {
    $admin = Admin::factory()->create();
    Product::factory()->create(['name' => 'Mínimo', 'price_cents' => 1]);
    Product::factory()->create(['name' => 'Máximo', 'price_cents' => 9999999999]);

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products'))
        ->assertOk()
        ->assertSeeText('USD 0.01')
        ->assertSeeText('USD 99999999.99');
});

it('renders authored markup in product list text as escaped literal text', function () {
    $admin = Admin::factory()->create();
    $name = '<script>alert("product name")</script>';
    $description = '<img src=x onerror="alert(1)"> Descripción';
    Product::factory()->create([
        'name' => $name,
        'description' => $description,
        'price_cents' => 100,
    ]);

    $response = test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products'))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(&quot;product name&quot;)&lt;/script&gt;', escape: false)
        ->assertSee('&lt;img src=x onerror=&quot;alert(1)&quot;&gt; Descripción', escape: false)
        ->assertDontSee($name, escape: false)
        ->assertDontSee($description, escape: false);

    expect($response->getContent())->not->toContain('<script>alert("product name")</script>');
});

it('shows scoped create success feedback on the product list without update feedback', function () {
    $admin = Admin::factory()->create();

    test()
        ->actingAs($admin, 'admin')
        ->withSession(['admin.products.create_success' => 'El producto se creó.'])
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products'))
        ->assertOk()
        ->assertSeeText('El producto se creó.')
        ->assertDontSeeText('El producto se actualizó.');
});

it('shows scoped update success feedback on the product list without create feedback', function () {
    $admin = Admin::factory()->create();

    test()
        ->actingAs($admin, 'admin')
        ->withSession(['admin.products.update_success' => 'El producto se actualizó.'])
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products'))
        ->assertOk()
        ->assertSeeText('El producto se actualizó.')
        ->assertDontSeeText('El producto se creó.');
});
