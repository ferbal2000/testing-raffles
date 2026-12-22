<?php

use App\Models\Admin;
use App\Models\Product;
use App\Models\Raffle;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function sectionNavigationDocument(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

it('provides the three existing destinations on every authenticated admin screen', function (string $screen, string $section) {
    $admin = Admin::factory()->create();
    $raffle = Raffle::factory()->closed()->create();
    $product = Product::factory()->create();
    $path = str_replace(['{raffle}', '{product}'], [(string) $raffle->id, (string) $product->id], $screen);

    $response = $this->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => adminRaffleHost()])
        ->get(adminRaffleUrl($path))
        ->assertOk();

    $xpath = sectionNavigationDocument($response->getContent());
    $nav = '//nav[@aria-label="Navegación del administrador"]';
    expect($xpath->query($nav))->toHaveCount(1)
        ->and($xpath->query($nav.'//a'))->toHaveCount(3)
        ->and($xpath->query($nav.'//a[@aria-current="page"]'))->toHaveCount(1);

    foreach (['Dashboard' => 'admin.home', 'Sorteos' => 'admin.raffles.index', 'Productos' => 'admin.products.index'] as $label => $route) {
        $link = $nav.'//a[normalize-space(.) = "'.$label.'"]';
        expect($xpath->evaluate('string('.$link.'/@href)'))->toBe(route($route))
            ->and($xpath->evaluate('string('.$link.'/@aria-current)'))->toBe($label === $section ? 'page' : '');
    }

    expect($xpath->query($nav.'//a[normalize-space(.) = "Premios"]'))->toHaveCount(0);
})->with([
    'dashboard' => ['/', 'Dashboard'],
    'raffle list' => ['/raffles', 'Sorteos'],
    'raffle create' => ['/raffles/create', 'Sorteos'],
    'raffle edit' => ['/raffles/{raffle}/edit', 'Sorteos'],
    'raffle draw' => ['/raffles/{raffle}/draw', 'Sorteos'],
    'raffle registrations' => ['/raffles/{raffle}/registrations', 'Sorteos'],
    'product list' => ['/products', 'Productos'],
    'product create' => ['/products/create', 'Productos'],
    'product edit' => ['/products/{product}/edit', 'Productos'],
]);

it('keeps navigation absent from public pages even with an authenticated admin', function (string $screen) {
    $raffle = Raffle::factory()->published()->create();
    $path = str_replace('{raffle}', (string) $raffle->id, $screen);
    $url = rtrim((string) config('app.public_url'), '/').$path;
    $host = (string) parse_url($url, PHP_URL_HOST);

    $response = $this->actingAs(Admin::factory()->create(), 'admin')
        ->withServerVariables(['HTTP_HOST' => $host])
        ->get($url)
        ->assertOk();

    expect(sectionNavigationDocument($response->getContent())->query('//nav[@aria-label="Navegación del administrador"]'))
        ->toHaveCount(0);
})->with(['public home' => ['/'], 'public raffle' => ['/raffles/{raffle}']]);

it('keeps the guest admin login unchanged without section navigation', function () {
    $response = $this->withServerVariables(['HTTP_HOST' => adminRaffleHost()])
        ->get(adminRaffleUrl('/login'))
        ->assertOk()
        ->assertSeeText('Correo electrónico')
        ->assertSeeText('Contraseña')
        ->assertSeeText('Ingresar');

    expect(sectionNavigationDocument($response->getContent())->query('//nav[@aria-label="Navegación del administrador"]'))
        ->toHaveCount(0);
});
