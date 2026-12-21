<?php

use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\RaffleController;
use App\Http\Controllers\Admin\RaffleDrawController;
use App\Http\Controllers\Admin\Auth\AuthenticatedSessionController;
use Illuminate\Routing\Route as RoutingRoute;

function bootProductRouteApplication(string $adminUrl): void
{
    $_ENV['ADMIN_APP_URL'] = $adminUrl;
    $_SERVER['ADMIN_APP_URL'] = $adminUrl;
    putenv("ADMIN_APP_URL={$adminUrl}");
    test()->refreshApplication();
}

function productRouteNamed(string $name): ?RoutingRoute
{
    return collect(app('router')->getRoutes()->getRoutes())
        ->first(fn (RoutingRoute $route): bool => $route->getName() === $name);
}

afterEach(function () {
    $_ENV['ADMIN_APP_URL'] = 'http://admin.raffles.test';
    $_SERVER['ADMIN_APP_URL'] = 'http://admin.raffles.test';
    putenv('ADMIN_APP_URL=http://admin.raffles.test');
});

it('registers product routes in the authenticated admin group after a fresh configured-host or fallback boot', function (
    string $adminUrl,
    ?string $expectedDomain,
) {
    bootProductRouteApplication($adminUrl);

    $expectedRoutes = [
        'admin.products.index' => ['GET', '/products', ProductController::class.'@index'],
        'admin.products.create' => ['GET', '/products/create', ProductController::class.'@create'],
        'admin.products.store' => ['POST', '/products', ProductController::class.'@store'],
        'admin.products.edit' => ['GET', '/products/{product}/edit', ProductController::class.'@edit'],
        'admin.products.update' => ['PATCH', '/products/{product}', ProductController::class.'@update'],
        'admin.products.image.show' => ['GET', '/products/{product}/image', ProductController::class.'@image'],
    ];

    foreach ($expectedRoutes as $name => [$method, $uri, $action]) {
        $route = productRouteNamed($name);

        expect($route)->not->toBeNull()
            ->and($route?->methods())->toContain($method)
            ->and($route?->uri())->toBe(ltrim($uri, '/'))
            ->and($route?->getActionName())->toBe($action)
            ->and($route?->gatherMiddleware())->toContain('auth:admin')
            ->and($route?->getDomain())->toBe($expectedDomain);
    }

    $editRoute = productRouteNamed('admin.products.edit');
    $updateRoute = productRouteNamed('admin.products.update');
    $imageRoute = productRouteNamed('admin.products.image.show');

    expect($editRoute?->wheres['product'] ?? null)->toBe('[0-9]+')
        ->and($updateRoute?->wheres['product'] ?? null)->toBe('[0-9]+')
        ->and($imageRoute?->wheres['product'] ?? null)->toBe('[0-9]+');

    expect(productRouteNamed('admin.products.destroy'))->toBeNull();
})->with([
    'configured admin host' => ['http://admin.raffles.test', 'admin.raffles.test'],
    'fallback routes' => ['/', null],
]);

it('registers product routes beside unchanged existing admin routes in both admin route branches', function (
    string $adminUrl,
    ?string $expectedDomain,
) {
    bootProductRouteApplication($adminUrl);

    $expectedRoutes = [
        'admin.home' => [null, 'GET', 'auth:admin'],
        'admin.login' => [AuthenticatedSessionController::class.'@create', 'GET', 'guest:admin'],
        'admin.login.store' => [AuthenticatedSessionController::class.'@store', 'POST', 'guest:admin'],
        'admin.logout' => [AuthenticatedSessionController::class.'@destroy', 'POST', 'auth:admin'],
        'admin.raffles.index' => [RaffleController::class.'@index', 'GET', 'auth:admin'],
        'admin.raffles.create' => [RaffleController::class.'@create', 'GET', 'auth:admin'],
        'admin.raffles.store' => [RaffleController::class.'@store', 'POST', 'auth:admin'],
        'admin.raffles.edit' => [RaffleController::class.'@edit', 'GET', 'auth:admin'],
        'admin.raffles.update' => [RaffleController::class.'@update', 'PATCH', 'auth:admin'],
        'admin.raffles.registrations.index' => [RaffleController::class.'@registrations', 'GET', 'auth:admin'],
        'admin.raffles.draw.show' => [RaffleDrawController::class.'@show', 'GET', 'auth:admin'],
        'admin.raffles.draw.store' => [RaffleDrawController::class.'@store', 'POST', 'auth:admin'],
    ];

    foreach ($expectedRoutes as $name => [$action, $method, $middleware]) {
        $route = productRouteNamed($name);

        expect($route)->not->toBeNull()
            ->and($route?->methods())->toContain($method)
            ->and($route?->gatherMiddleware())->toContain($middleware)
            ->and($route?->getDomain())->toBe($expectedDomain);

        if (is_string($action)) {
            expect($route?->getActionName())->toBe($action);
        }
    }

    expect(productRouteNamed('admin.products.index'))->not->toBeNull()
        ->and(productRouteNamed('admin.raffles.index'))->not->toBeNull();
})->with([
    'configured admin host' => ['http://admin.raffles.test', 'admin.raffles.test'],
    'fallback routes' => ['/', null],
]);

it('keeps every product route behind admin authentication in both route modes', function (
    string $adminUrl,
    string $requestUrl,
    int $htmlStatus,
) {
    bootProductRouteApplication($adminUrl);

    $htmlRequests = [
        fn () => $this->get("{$requestUrl}/products"),
        fn () => $this->get("{$requestUrl}/products/create"),
        fn () => $this->post("{$requestUrl}/products", ['name' => 'Invitado', 'price' => '10.00']),
        fn () => $this->get("{$requestUrl}/products/999999/edit"),
        fn () => $this->patch("{$requestUrl}/products/999999", ['name' => 'Invitado', 'price' => '10.00']),
        fn () => $this->get("{$requestUrl}/products/999999/image"),
    ];

    foreach ($htmlRequests as $request) {
        $html = $request();

        if ($htmlStatus === 302) {
            $html->assertRedirect(route('admin.login'));
        } else {
            $html->assertStatus($htmlStatus);
        }
    }

    $jsonRequests = [
        fn () => $this->getJson("{$requestUrl}/products"),
        fn () => $this->getJson("{$requestUrl}/products/create"),
        fn () => $this->postJson("{$requestUrl}/products", ['name' => 'Invitado', 'price' => '10.00']),
        fn () => $this->getJson("{$requestUrl}/products/999999/edit"),
        fn () => $this->patchJson("{$requestUrl}/products/999999", ['name' => 'Invitado', 'price' => '10.00']),
        fn () => $this->getJson("{$requestUrl}/products/999999/image"),
    ];

    foreach ($jsonRequests as $request) {
        $request()->assertUnauthorized();
    }
})->with([
    'configured admin host' => ['http://admin.raffles.test', 'http://admin.raffles.test', 302],
    'fallback routes' => ['/', 'http://fallback-admin.test', 401],
]);

it('does not register public product routes or a product delete route', function () {
    $routes = app('router')->getRoutes()->getRoutes();

    $publicProductRoutes = collect($routes)->filter(
        fn (RoutingRoute $route): bool => str_starts_with((string) $route->getName(), 'public.products')
    );

    $productDeleteRoutes = collect($routes)->filter(
        fn (RoutingRoute $route): bool => in_array('DELETE', $route->methods(), true)
            && str_starts_with($route->uri(), 'products')
    );

    $productNamedRoutes = collect($routes)->filter(
        fn (RoutingRoute $route): bool => str_starts_with((string) $route->getName(), 'admin.products.')
    );

    expect($publicProductRoutes)->toHaveCount(0)
        ->and($productDeleteRoutes)->toHaveCount(0)
        ->and($productNamedRoutes->map(fn (RoutingRoute $route): string => (string) $route->getName())->sort()->values()->all())->toBe([
            'admin.products.create',
            'admin.products.edit',
            'admin.products.image.show',
            'admin.products.index',
            'admin.products.store',
            'admin.products.update',
        ]);
});
