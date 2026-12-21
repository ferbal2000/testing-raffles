<?php

use App\Models\Admin;
use App\Models\Product;
use App\Models\Raffle;
use Illuminate\Foundation\Testing\RefreshDatabase;

require_once __DIR__.'/ProductTestSupport.php';

uses(RefreshDatabase::class);

it('keeps existing admin routes registered and their guest authentication behavior after product routes are added', function () {
    $raffle = Raffle::factory()->create([
        'title' => 'Sorteo existente',
        'starts_at' => null,
        'ends_at' => null,
    ]);
    $closedRaffle = Raffle::factory()->closed()->create();
    Product::factory()->create(['name' => 'Producto existente', 'price_cents' => 1000]);

    test()
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/login'))
        ->assertOk()
        ->assertSeeText('Administración de sorteos');

    $protectedHtmlRequests = [
        fn () => $this->get(productAdminUrl('/')),
        fn () => $this->get(productAdminUrl('/raffles')),
        fn () => $this->get(productAdminUrl('/raffles/create')),
        fn () => $this->get(productAdminUrl("/raffles/{$raffle->id}/edit")),
        fn () => $this->patch(productAdminUrl("/raffles/{$raffle->id}"), ['title' => 'No permitido']),
        fn () => $this->get(productAdminUrl("/raffles/{$raffle->id}/registrations")),
        fn () => $this->get(productAdminUrl("/raffles/{$closedRaffle->id}/draw")),
        fn () => $this->post(productAdminUrl('/logout')),
    ];

    foreach ($protectedHtmlRequests as $request) {
        $request()->assertRedirect(route('admin.login'));
    }

    $protectedJsonRequests = [
        fn () => $this->getJson(productAdminUrl('/')),
        fn () => $this->getJson(productAdminUrl('/raffles')),
        fn () => $this->getJson(productAdminUrl('/raffles/create')),
        fn () => $this->getJson(productAdminUrl("/raffles/{$raffle->id}/edit")),
        fn () => $this->getJson(productAdminUrl("/raffles/{$raffle->id}/registrations")),
        fn () => $this->getJson(productAdminUrl("/raffles/{$closedRaffle->id}/draw")),
        fn () => $this->getJson(productAdminUrl('/products')),
    ];

    foreach ($protectedJsonRequests as $request) {
        $request()->assertUnauthorized();
    }

    expect($raffle->fresh()->title)->toBe('Sorteo existente');
});

it('keeps existing admin pages and updates responsive for authenticated admins beside product routes', function () {
    $admin = Admin::factory()->create();
    $raffle = Raffle::factory()->create([
        'title' => 'Sorteo editable',
        'starts_at' => null,
        'ends_at' => null,
    ]);
    $closedRaffle = Raffle::factory()->closed()->create();
    $product = Product::factory()->create([
        'name' => 'Producto editable',
        'description' => null,
        'price_cents' => 1000,
    ]);

    $test = test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()]);

    $test->get(productAdminUrl('/'))->assertOk()->assertSeeText('Ver sorteos')->assertSeeText('Ver productos');
    $test->get(productAdminUrl('/raffles'))->assertOk()->assertSeeText('Sorteos');
    $test->get(productAdminUrl('/raffles/create'))->assertOk()->assertSeeText('Crear sorteo');
    $test->get(productAdminUrl("/raffles/{$raffle->id}/edit"))->assertOk()->assertSeeText('Editar sorteo');
    $test->get(productAdminUrl("/raffles/{$raffle->id}/registrations"))->assertOk();
    $test->get(productAdminUrl("/raffles/{$closedRaffle->id}/draw"))->assertOk();
    $test->get(productAdminUrl('/products'))->assertOk()->assertSeeText('Productos');
    $test->get(productAdminUrl('/products/create'))->assertOk()->assertSeeText('Crear producto');
    $test->get(productAdminUrl("/products/{$product->id}/edit"))->assertOk()->assertSeeText('Editar producto');

    $test->patch(productAdminUrl("/raffles/{$raffle->id}"), [
        'title' => 'Sorteo actualizado',
        'starts_at' => '',
        'ends_at' => '',
    ])->assertRedirect(route('admin.raffles.index'))
        ->assertSessionHas('admin.raffles.update_success');

    expect($raffle->fresh()->title)->toBe('Sorteo actualizado');
});

it('keeps admin login and logout working after product routes are registered', function () {
    $admin = Admin::factory()->create();

    $loginResponse = test()
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->from(productAdminUrl('/login'))
        ->post(productAdminUrl('/login'), [
            'email' => $admin->email,
            'password' => 'password',
        ]);

    $loginResponse->assertRedirect(route('admin.home'));
    $this->assertAuthenticatedAs($admin, 'admin');

    test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->post(productAdminUrl('/logout'))
        ->assertRedirect(route('admin.login'));

    $this->assertGuest('admin');

    test()
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/products'))
        ->assertRedirect(route('admin.login'));
});
