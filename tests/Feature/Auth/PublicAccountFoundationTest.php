<?php

use App\Http\Controllers\Public\AccountController;
use App\Http\Controllers\Public\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Public\Auth\RegisteredUserController;
use App\Models\Admin;
use App\Models\Raffle;
use App\Models\RaffleRegistration;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

function publicAccountHost(): string
{
    return (string) parse_url((string) config('app.public_url'), PHP_URL_HOST);
}

function publicAccountUrl(string $path = ''): string
{
    return rtrim((string) config('app.public_url'), '/').$path;
}

function publicAccountAdminHost(): string
{
    return (string) parse_url((string) config('app.admin_url'), PHP_URL_HOST);
}

function publicAccountAdminUrl(string $path = '/'): string
{
    return rtrim((string) config('app.admin_url'), '/').$path;
}

function publicAccountCookieName(): string
{
    return (string) config('session.identity_boundary.cookies.public');
}

function publicAccountAdminCookieName(): string
{
    return (string) config('session.identity_boundary.cookies.admin');
}

function publicAccountResponseCookies(TestResponse $response): array
{
    $cookies = [];

    foreach ($response->headers->getCookies() as $cookie) {
        $cookies[$cookie->getName()] = $cookie->getValue();
    }

    return $cookies;
}

function publicAccountSessionId(TestResponse $response): string
{
    $cookie = $response->getCookie(publicAccountCookieName());

    expect($cookie)->not->toBeNull();

    return (string) $cookie?->getValue();
}

function publicAccountRouteNamed(string $name): ?RoutingRoute
{
    return collect(app('router')->getRoutes()->getRoutes())
        ->first(fn (RoutingRoute $route): bool => $route->getName() === $name);
}

function bootPublicAccountApplication(string $publicUrl): void
{
    $_ENV['PUBLIC_APP_URL'] = $publicUrl;
    $_SERVER['PUBLIC_APP_URL'] = $publicUrl;
    putenv("PUBLIC_APP_URL={$publicUrl}");
    test()->refreshApplication();
}

beforeEach(function () {
    app()->setLocale('es');
});

afterEach(function () {
    $_ENV['PUBLIC_APP_URL'] = 'http://www.raffles.test';
    $_SERVER['PUBLIC_APP_URL'] = 'http://www.raffles.test';
    putenv('PUBLIC_APP_URL=http://www.raffles.test');
});

it('registers public account routes in configured-host and fallback modes', function (
    string $publicUrl,
    ?string $expectedDomain,
) {
    bootPublicAccountApplication($publicUrl);

    $expectedRoutes = [
        'public.register' => [RegisteredUserController::class.'@create', 'GET', 'register', 'guest:web'],
        'public.register.store' => [RegisteredUserController::class.'@store', 'POST', 'register', 'guest:web'],
        'public.login' => [AuthenticatedSessionController::class.'@create', 'GET', 'login', 'guest:web'],
        'public.login.store' => [AuthenticatedSessionController::class.'@store', 'POST', 'login', 'guest:web'],
        'public.account' => [AccountController::class.'@show', 'GET', 'account', 'auth:web'],
        'public.logout' => [AuthenticatedSessionController::class.'@destroy', 'POST', 'logout', 'auth:web'],
    ];

    foreach ($expectedRoutes as $name => [$action, $method, $uri, $middleware]) {
        $route = publicAccountRouteNamed($name);

        expect($route)->not->toBeNull()
            ->and($route?->methods())->toContain($method)
            ->and($route?->uri())->toBe($uri)
            ->and($route?->getActionName())->toBe($action)
            ->and($route?->gatherMiddleware())->toContain($middleware)
            ->and($route?->getDomain())->toBe($expectedDomain);
    }
})->with([
    'configured public host' => ['http://www.raffles.test', 'www.raffles.test'],
    'fallback routes' => ['/', null],
]);

it('serves fallback public account routes and redirects guests explicitly on a hostless request', function () {
    bootPublicAccountApplication('/');

    $this->get('http://fallback-public.test/login')
        ->assertOk()
        ->assertSeeText('Ingresá a tu cuenta')
        ->assertSeeText('Correo electrónico')
        ->assertSeeText('Contraseña');

    $this->get('http://fallback-public.test/account')
        ->assertRedirect('http://fallback-public.test/login');

    $this->getJson('http://fallback-public.test/account')
        ->assertUnauthorized();
});

it('shows public login and signup forms to guests on the public host', function () {
    $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->get(publicAccountUrl('/login'))
        ->assertOk()
        ->assertSeeText('Ingresá a tu cuenta')
        ->assertSeeText('Correo electrónico')
        ->assertSeeText('Contraseña')
        ->assertSee('name="email"', false)
        ->assertSee('name="password"', false)
        ->assertDontSee('name="password_confirmation"', false)
        ->assertDontSee('name="remember"', false)
        ->assertDontSeeText('Administración de sorteos');

    $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->get(publicAccountUrl('/register'))
        ->assertOk()
        ->assertSeeText('Creá tu cuenta')
        ->assertSeeText('Nombre')
        ->assertSeeText('Correo electrónico')
        ->assertSeeText('Contraseña')
        ->assertSee('name="password_confirmation"', false)
        ->assertDontSee('name="remember"', false)
        ->assertDontSeeText('Administración de sorteos');
});

it('creates and signs in a normalized public account without verification mail or events', function () {
    Event::fake([Registered::class]);
    Mail::fake();
    Notification::fake();

    $registerPage = $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->get(publicAccountUrl('/register'))
        ->assertOk();

    $beforeSessionId = publicAccountSessionId($registerPage);

    $response = $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->withCookie(publicAccountCookieName(), $beforeSessionId)
        ->from(publicAccountUrl('/register'))
        ->post(publicAccountUrl('/register'), [
            'name' => '  Ada Lovelace  ',
            'email' => '  ADA@Example.COM ',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ]);

    $response->assertRedirect(route('public.account'));

    $user = User::query()->sole();

    expect($user->name)->toBe('Ada Lovelace')
        ->and($user->email)->toBe('ada@example.com')
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->password)->not->toBe('secret-password')
        ->and(Hash::check('secret-password', $user->password))->toBeTrue();

    $this->assertAuthenticatedAs($user, 'web');
    $this->assertGuest('admin');

    $afterSessionId = publicAccountSessionId($response);

    expect($afterSessionId)->not->toBe('')
        ->and($afterSessionId)->not->toBe($beforeSessionId);

    expect(publicAccountResponseCookies($response))
        ->toHaveKey(publicAccountCookieName())
        ->not->toHaveKey(publicAccountAdminCookieName());

    Event::assertNotDispatched(Registered::class);
    Mail::assertNothingSent();
    Notification::assertNothingSent();

    $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->withCookie(publicAccountCookieName(), $afterSessionId)
        ->get(publicAccountUrl('/account'))
        ->assertOk()
        ->assertSeeText('Ada Lovelace')
        ->assertSeeText('ada@example.com');
});

it('rejects invalid public signup input without creating a user or session', function (
    array $payload,
    string $errorField,
    string $errorMessage,
) {
    $response = $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->from(publicAccountUrl('/register'))
        ->post(publicAccountUrl('/register'), $payload);

    $response->assertRedirect(publicAccountUrl('/register'))
        ->assertSessionHasErrors([$errorField => $errorMessage])
        ->assertSessionMissingInput('password')
        ->assertSessionMissingInput('password_confirmation');

    if (is_string($payload['name'] ?? null)) {
        $response->assertSessionHasInput('name', trim($payload['name']));
    }

    if (is_string($payload['email'] ?? null)) {
        $response->assertSessionHasInput('email', strtolower(trim($payload['email'])));
    }

    $this->assertGuest('web');
    $this->assertGuest('admin');
    expect(User::query()->count())->toBe(0);
})->with([
    'missing name' => [[
        'name' => '',
        'email' => 'ada@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ], 'name', 'Ingresá tu nombre.'],
    'missing email' => [[
        'name' => 'Ada Lovelace',
        'email' => '',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ], 'email', 'Ingresá tu correo electrónico.'],
    'malformed email' => [[
        'name' => 'Ada Lovelace',
        'email' => 'not-an-email',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ], 'email', 'Ingresá un correo electrónico válido.'],
    'missing password' => [[
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => '',
        'password_confirmation' => '',
    ], 'password', 'Ingresá tu contraseña.'],
    'short password' => [[
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => '1234567',
        'password_confirmation' => '1234567',
    ], 'password', 'La contraseña debe tener al menos 8 caracteres.'],
    'mismatched confirmation' => [[
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'different-password',
    ], 'password', 'La confirmación de la contraseña no coincide.'],
]);

it('rejects duplicate normalized signup email without creating or signing in a user', function () {
    $existing = User::factory()->create([
        'name' => 'Existing Ada',
        'email' => 'ada@example.com',
        'password' => Hash::make('existing-password'),
    ]);

    $response = $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->from(publicAccountUrl('/register'))
        ->post(publicAccountUrl('/register'), [
            'name' => 'Another Ada',
            'email' => ' ADA@EXAMPLE.COM ',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response->assertRedirect(publicAccountUrl('/register'))
        ->assertSessionHasErrors(['email' => 'Ese correo electrónico ya está registrado.'])
        ->assertSessionMissingInput('password')
        ->assertSessionMissingInput('password_confirmation')
        ->assertSessionHasInput('email', 'ada@example.com');

    $this->assertGuest('web');
    $this->assertGuest('admin');

    expect(User::query()->count())->toBe(1)
        ->and($existing->fresh()->name)->toBe('Existing Ada')
        ->and($existing->fresh()->email)->toBe('ada@example.com');
});

it('creates a public web session for valid normalized login credentials and rotates the session', function () {
    $user = User::factory()->create([
        'email' => 'ada@example.com',
        'password' => Hash::make('secret-password'),
    ]);

    $loginPage = $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->get(publicAccountUrl('/login'))
        ->assertOk();

    $beforeSessionId = publicAccountSessionId($loginPage);

    $response = $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->withCookie(publicAccountCookieName(), $beforeSessionId)
        ->from(publicAccountUrl('/login'))
        ->post(publicAccountUrl('/login'), [
            'email' => '  ADA@EXAMPLE.COM ',
            'password' => 'secret-password',
            'remember' => '1',
        ]);

    $response->assertRedirect(route('public.account'));

    $this->assertAuthenticatedAs($user, 'web');
    $this->assertGuest('admin');

    $afterSessionId = publicAccountSessionId($response);

    expect($afterSessionId)->not->toBe('')
        ->and($afterSessionId)->not->toBe($beforeSessionId);

    $responseCookies = publicAccountResponseCookies($response);

    expect($responseCookies)
        ->toHaveKey(publicAccountCookieName())
        ->not->toHaveKey(publicAccountAdminCookieName());

    foreach (array_keys($responseCookies) as $cookieName) {
        expect(str_starts_with($cookieName, 'remember_web_'))->toBeFalse();
    }

    $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->withCookie(publicAccountCookieName(), $afterSessionId)
        ->get(publicAccountUrl('/account'))
        ->assertOk()
        ->assertSeeText('ada@example.com');
});

it('rejects invalid public login credentials with one generic message and no session', function (
    string $email,
    string $password,
    string $expectedOldEmail,
) {
    $user = User::factory()->create([
        'email' => 'ada@example.com',
        'password' => Hash::make('correct-password'),
    ]);

    $response = $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->from(publicAccountUrl('/login'))
        ->post(publicAccountUrl('/login'), [
            'email' => $email,
            'password' => $password,
            'remember' => '1',
        ]);

    $response->assertRedirect(publicAccountUrl('/login'))
        ->assertSessionHasErrors(['email' => 'Las credenciales ingresadas no son válidas.'])
        ->assertSessionMissingInput('password')
        ->assertSessionHasInput('email', $expectedOldEmail);

    $this->assertGuest('web');
    $this->assertGuest('admin');

    expect(User::query()->count())->toBe(1)
        ->and($user->fresh()->email)->toBe('ada@example.com');

    foreach (array_keys(publicAccountResponseCookies($response)) as $cookieName) {
        expect(str_starts_with($cookieName, 'remember_web_'))->toBeFalse();
    }
})->with([
    'wrong password' => ['ada@example.com', 'wrong-password', 'ada@example.com'],
    'unknown email' => ['  MISSING@Example.COM ', 'correct-password', 'missing@example.com'],
]);

it('redirects guest HTML account requests to public login and keeps JSON unauthenticated', function () {
    $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->get(publicAccountUrl('/account'))
        ->assertRedirect(route('public.login'));

    $this->withServerVariables([
        'HTTP_HOST' => publicAccountHost(),
        'HTTP_ACCEPT' => 'application/json',
    ])->getJson(publicAccountUrl('/account'))
        ->assertUnauthorized();

    $this->assertGuest('web');
    $this->assertGuest('admin');
});

it('shows an escaped private landing and logs out the public user cleanly', function () {
    $user = User::factory()->create([
        'name' => '<script>alert("account")</script> Ada',
        'email' => 'ada@example.com',
        'password' => Hash::make('secret-password'),
    ]);

    $loginResponse = $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->post(publicAccountUrl('/login'), [
            'email' => 'ada@example.com',
            'password' => 'secret-password',
        ]);

    $loginResponse->assertRedirect(route('public.account'));

    $sessionId = publicAccountSessionId($loginResponse);

    $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->withCookie(publicAccountCookieName(), $sessionId)
        ->get(publicAccountUrl('/account'))
        ->assertOk()
        ->assertSeeText('<script>alert("account")</script> Ada')
        ->assertSee('&lt;script&gt;alert(&quot;account&quot;)&lt;/script&gt; Ada', false)
        ->assertDontSee('<script>alert("account")</script>', false)
        ->assertSeeText('ada@example.com')
        ->assertSee('action="'.route('public.logout').'"', false);

    $logoutResponse = $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->withCookie(publicAccountCookieName(), $sessionId)
        ->post(publicAccountUrl('/logout'));

    $logoutResponse->assertRedirect(route('public.login'));

    $this->assertGuest('web');
    $this->assertGuest('admin');

    $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->withCookie(publicAccountCookieName(), $sessionId)
        ->get(publicAccountUrl('/account'))
        ->assertRedirect(route('public.login'));
});

it('redirects already-authenticated public visitors from guest forms to the private account', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'web')
        ->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->get(publicAccountUrl('/login'))
        ->assertRedirect(route('public.account'));

    $this->actingAs($user, 'web')
        ->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->get(publicAccountUrl('/register'))
        ->assertRedirect(route('public.account'));

    $this->actingAs($user, 'web')
        ->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->post(publicAccountUrl('/login'), [
            'email' => 'ignored@example.com',
            'password' => 'ignored-password',
        ])
        ->assertRedirect(route('public.account'));

    $this->actingAs($user, 'web')
        ->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->post(publicAccountUrl('/register'), [
            'name' => 'Ignored',
            'email' => 'ignored@example.com',
            'password' => 'ignored-password',
            'password_confirmation' => 'ignored-password',
        ])
        ->assertRedirect(route('public.account'));

    expect(route('public.account'))->not->toContain('/dashboard');
});

it('keeps admin sessions out of the public account landing', function () {
    $admin = Admin::factory()->create();

    $adminLogin = $this->withServerVariables(['HTTP_HOST' => publicAccountAdminHost()])
        ->post(publicAccountAdminUrl('/login'), [
            'email' => $admin->email,
            'password' => 'password',
        ]);

    $adminLogin->assertRedirect(route('admin.home'));

    $adminCookies = publicAccountResponseCookies($adminLogin);

    expect($adminCookies)->toHaveKey(publicAccountAdminCookieName());

    $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->withCookies($adminCookies)
        ->get(publicAccountUrl('/account'))
        ->assertRedirect(route('public.login'));

    $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->withCookies($adminCookies)
        ->get(publicAccountUrl('/login'))
        ->assertOk();

    $this->withServerVariables(['HTTP_HOST' => publicAccountAdminHost()])
        ->withCookies($adminCookies)
        ->get(publicAccountAdminUrl('/_test/auth/probe'))
        ->assertOk()
        ->assertJsonPath('boundary', 'admin')
        ->assertJsonPath('guard', 'admin')
        ->assertJsonPath('authenticated', true)
        ->assertJsonPath('user_type', 'Admin');
});

it('keeps public account sessions out of admin routes', function () {
    $user = User::factory()->create([
        'email' => 'ada@example.com',
        'password' => Hash::make('secret-password'),
    ]);

    $publicLogin = $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->post(publicAccountUrl('/login'), [
            'email' => 'ada@example.com',
            'password' => 'secret-password',
        ]);

    $publicLogin->assertRedirect(route('public.account'));

    $publicCookies = publicAccountResponseCookies($publicLogin);

    expect($publicCookies)
        ->toHaveKey(publicAccountCookieName())
        ->not->toHaveKey(publicAccountAdminCookieName());

    $this->withServerVariables(['HTTP_HOST' => publicAccountAdminHost()])
        ->withCookies($publicCookies)
        ->get(publicAccountAdminUrl('/_test/auth/probe'))
        ->assertOk()
        ->assertJsonPath('boundary', 'admin')
        ->assertJsonPath('guard', 'admin')
        ->assertJsonPath('authenticated', false)
        ->assertJsonPath('user_type', null);

    $this->withServerVariables(['HTTP_HOST' => publicAccountAdminHost()])
        ->withCookies($publicCookies)
        ->get(publicAccountAdminUrl('/'))
        ->assertRedirect(route('admin.login'));

    expect($user->fresh()->email)->toBe('ada@example.com');
});

it('requires an authenticated public account for participation and preserves duplicate rejection', function () {
    $user = User::factory()->create([
        'name' => 'Account Member',
        'email' => '  MEMBER@Example.COM ',
    ]);

    $raffle = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->create();

    $this->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->post(publicAccountUrl("/raffles/{$raffle->id}/participation"), [
            'name' => 'Guest Person',
            'email' => '  MEMBER@Example.COM ',
        ])
        ->assertRedirect(route('public.login'))
        ->assertSessionHas('url.intended', route('public.raffles.show', $raffle));

    expect(RaffleRegistration::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(1);

    $this->actingAs($user, 'web')
        ->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->post(publicAccountUrl("/raffles/{$raffle->id}/participation"), [
            'name' => 'Forged Member',
            'email' => 'forged@example.com',
        ])
        ->assertRedirect(route('public.raffles.show', $raffle))
        ->assertSessionHas('public.raffles.participation_success', true);

    $registration = RaffleRegistration::query()->sole();

    expect($registration->raffle_id)->toBe($raffle->id)
        ->and($registration->user_id)->toBe($user->id)
        ->and($registration->name)->toBe('Account Member')
        ->and($registration->email)->toBe('member@example.com')
        ->and(User::query()->count())->toBe(1)
        ->and($user->fresh()->email)->toBe('  MEMBER@Example.COM ');

    $this->actingAs($user, 'web')
        ->withServerVariables(['HTTP_HOST' => publicAccountHost()])
        ->post(publicAccountUrl("/raffles/{$raffle->id}/participation"), [
            'name' => 'Another Member',
            'email' => 'forged@example.com',
        ])
        ->assertRedirect(route('public.raffles.show', $raffle))
        ->assertSessionHas('public.raffles.participation_duplicate', true);

    expect(RaffleRegistration::query()->count())->toBe(1)
        ->and(User::query()->count())->toBe(1);
});
