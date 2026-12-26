<?php

use App\Enums\RaffleRegistrationStatus;
use App\Models\Admin;
use App\Models\Raffle;
use App\Models\RaffleRegistration;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function publicAccountHistoryHost(): string
{
    return (string) parse_url((string) config('app.public_url'), PHP_URL_HOST);
}

function publicAccountHistoryUrl(string $path = ''): string
{
    return rtrim((string) config('app.public_url'), '/').$path;
}

function publicAccountHistoryAdminHost(): string
{
    return (string) parse_url((string) config('app.admin_url'), PHP_URL_HOST);
}

function publicAccountHistoryAdminUrl(string $path = '/'): string
{
    return rtrim((string) config('app.admin_url'), '/').$path;
}

function publicAccountHistoryXpath(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

/**
 * @return array{registrations: array<int, mixed>, users: array<int, mixed>}
 */
function publicAccountHistorySnapshot(): array
{
    return [
        'registrations' => RaffleRegistration::query()->orderBy('id')->get()->toArray(),
        'users' => User::query()->orderBy('id')->get()->toArray(),
    ];
}

beforeEach(function () {
    app()->setLocale('es');
});

it('lists only registrations linked by user id and excludes other accounts and same-email historical guests', function () {
    $owner = User::factory()->create([
        'name' => 'Owner Account',
        'email' => 'owner@example.com',
    ]);
    $other = User::factory()->create([
        'name' => 'Other Account',
        'email' => 'other@example.com',
    ]);

    $ownerRaffle = Raffle::factory()->published()->create(['title' => 'Sorteo vinculado a mi cuenta']);
    $otherRaffle = Raffle::factory()->published()->create(['title' => 'Sorteo de otra cuenta']);
    $guestRaffle = Raffle::factory()->published()->create(['title' => 'Sorteo invitado mismo correo']);

    RaffleRegistration::factory()->create([
        'raffle_id' => $ownerRaffle->id,
        'user_id' => $owner->id,
        'name' => 'Owner Account',
        'email' => 'owner@example.com',
    ]);
    RaffleRegistration::factory()->create([
        'raffle_id' => $otherRaffle->id,
        'user_id' => $other->id,
        'name' => 'Other Account',
        'email' => 'other@example.com',
    ]);
    RaffleRegistration::factory()->create([
        'raffle_id' => $guestRaffle->id,
        'user_id' => null,
        'name' => 'Historical Guest',
        'email' => 'owner@example.com',
    ]);

    $before = publicAccountHistorySnapshot();

    $this->actingAs($owner, 'web')
        ->withServerVariables(['HTTP_HOST' => publicAccountHistoryHost()])
        ->get(publicAccountHistoryUrl('/account'))
        ->assertOk()
        ->assertSeeText('Sorteo vinculado a mi cuenta')
        ->assertSee('href="'.route('public.raffles.show', $ownerRaffle).'"', false)
        ->assertDontSeeText('Sorteo de otra cuenta')
        ->assertDontSeeText('Sorteo invitado mismo correo')
        ->assertDontSee('href="'.route('public.raffles.show', $otherRaffle).'"', false)
        ->assertDontSee('href="'.route('public.raffles.show', $guestRaffle).'"', false);

    expect(publicAccountHistorySnapshot())->toBe($before);
});

it('keeps account history behind the public account boundary for guests and admin sessions', function () {
    $owner = User::factory()->create(['email' => 'private@example.com']);
    $raffle = Raffle::factory()->published()->create(['title' => 'Historial privado de cuenta']);
    RaffleRegistration::factory()->create([
        'raffle_id' => $raffle->id,
        'user_id' => $owner->id,
        'email' => 'private@example.com',
    ]);

    $before = publicAccountHistorySnapshot();

    $this->withServerVariables(['HTTP_HOST' => publicAccountHistoryHost()])
        ->get(publicAccountHistoryUrl('/account'))
        ->assertRedirect(route('public.login'))
        ->assertDontSeeText('Historial privado de cuenta');

    $jsonResponse = $this->withServerVariables([
        'HTTP_HOST' => publicAccountHistoryHost(),
        'HTTP_ACCEPT' => 'application/json',
    ])->getJson(publicAccountHistoryUrl('/account'))
        ->assertUnauthorized();

    expect($jsonResponse->getContent())->not->toContain('Historial privado de cuenta');

    $admin = Admin::factory()->create();
    $adminLogin = $this->withServerVariables(['HTTP_HOST' => publicAccountHistoryAdminHost()])
        ->get(publicAccountHistoryAdminUrl("/_test/auth/admin/login/{$admin->getKey()}"));

    $adminLogin->assertOk()
        ->assertJsonPath('boundary', 'admin')
        ->assertJsonPath('authenticated', true);

    $adminCookies = [];
    foreach ($adminLogin->headers->getCookies() as $cookie) {
        $adminCookies[$cookie->getName()] = $cookie->getValue();
    }

    $this->withServerVariables(['HTTP_HOST' => publicAccountHistoryHost()])
        ->withCookies($adminCookies)
        ->get(publicAccountHistoryUrl('/account'))
        ->assertRedirect(route('public.login'))
        ->assertDontSeeText('Historial privado de cuenta');

    $this->actingAs($owner, 'web')
        ->withServerVariables(['HTTP_HOST' => publicAccountHistoryHost()])
        ->get(publicAccountHistoryUrl('/account'))
        ->assertOk()
        ->assertSeeText('Historial privado de cuenta');

    expect(publicAccountHistorySnapshot())->toBe($before);
});

it('renders published links, retains closed rows without links, hides drafts, and preserves public detail visibility', function () {
    $user = User::factory()->create(['email' => 'states@example.com']);
    $published = Raffle::factory()->published()->create(['title' => 'Sorteo publicado historial']);
    $closed = Raffle::factory()->closed()->create(['title' => 'Sorteo cerrado historial']);
    $draft = Raffle::factory()->create(['title' => 'Sorteo borrador historial']);

    foreach ([$published, $closed, $draft] as $raffle) {
        RaffleRegistration::factory()->create([
            'raffle_id' => $raffle->id,
            'user_id' => $user->id,
            'email' => 'states@example.com',
        ]);
    }

    $response = $this->actingAs($user, 'web')
        ->withServerVariables(['HTTP_HOST' => publicAccountHistoryHost()])
        ->get(publicAccountHistoryUrl('/account'))
        ->assertOk()
        ->assertSeeText('Sorteo publicado historial')
        ->assertSeeText('Sorteo cerrado historial')
        ->assertDontSeeText('Sorteo borrador historial')
        ->assertSee('href="'.route('public.raffles.show', $published).'"', false)
        ->assertDontSee('href="'.route('public.raffles.show', $closed).'"', false)
        ->assertDontSee('href="'.route('public.raffles.show', $draft).'"', false);

    $xpath = publicAccountHistoryXpath($response->getContent());
    $publishedLinks = $xpath->query('//a[@href="'.route('public.raffles.show', $published).'"]');
    $closedCells = $xpath->query('//tbody/tr/td[1][normalize-space(.)="Sorteo cerrado historial"]');

    expect($publishedLinks)->toHaveCount(1)
        ->and(trim($publishedLinks->item(0)->textContent))->toBe('Sorteo publicado historial')
        ->and($closedCells)->toHaveCount(1)
        ->and($xpath->query('ancestor::a', $closedCells->item(0)))->toHaveCount(0);

    $this->withServerVariables(['HTTP_HOST' => publicAccountHistoryHost()])
        ->get(publicAccountHistoryUrl("/raffles/{$published->id}"))
        ->assertOk();

    $this->withServerVariables(['HTTP_HOST' => publicAccountHistoryHost()])
        ->get(publicAccountHistoryUrl("/raffles/{$closed->id}"))
        ->assertNotFound();

    $this->withServerVariables(['HTTP_HOST' => publicAccountHistoryHost()])
        ->get(publicAccountHistoryUrl("/raffles/{$draft->id}"))
        ->assertNotFound();
});

it('shows escaped raffle titles and registration dates', function () {
    $user = User::factory()->create(['email' => 'escape@example.com']);
    $title = '<script>alert("history")</script> Premio seguro';
    $raffle = Raffle::factory()->published()->create(['title' => $title]);
    $registration = RaffleRegistration::factory()->create([
        'raffle_id' => $raffle->id,
        'user_id' => $user->id,
        'email' => 'escape@example.com',
    ]);
    $registration->forceFill([
        'created_at' => CarbonImmutable::parse('2026-07-05 14:30:00'),
    ])->save();

    $this->actingAs($user, 'web')
        ->withServerVariables(['HTTP_HOST' => publicAccountHistoryHost()])
        ->get(publicAccountHistoryUrl('/account'))
        ->assertOk()
        ->assertSeeText($title)
        ->assertSee('&lt;script&gt;alert(&quot;history&quot;)&lt;/script&gt; Premio seguro', false)
        ->assertDontSee('<script>alert("history")</script>', false)
        ->assertSeeText('Fecha de inscripción')
        ->assertSeeText('05/07/2026 14:30');
});

it('orders history by newest registration id and paginates 25 rows per page', function () {
    $user = User::factory()->create(['email' => 'pagination@example.com']);

    foreach (range(1, 26) as $position) {
        $raffle = Raffle::factory()->published()->create([
            'title' => sprintf('Sorteo historial %02d', $position),
        ]);
        RaffleRegistration::factory()->create([
            'raffle_id' => $raffle->id,
            'user_id' => $user->id,
            'email' => 'pagination@example.com',
        ]);
    }

    $pageOne = $this->actingAs($user, 'web')
        ->withServerVariables(['HTTP_HOST' => publicAccountHistoryHost()])
        ->get(publicAccountHistoryUrl('/account'))
        ->assertOk()
        ->assertSeeText('Sorteo historial 26')
        ->assertDontSeeText('Sorteo historial 01')
        ->assertSeeText('Página 1 de 2')
        ->assertSee('href="'.route('public.account', ['page' => 2]).'"', false);

    $pageOneXpath = publicAccountHistoryXpath($pageOne->getContent());
    $pageOneTitles = [];
    foreach ($pageOneXpath->query('//tbody/tr/td[1]') as $cell) {
        $pageOneTitles[] = trim($cell->textContent);
    }

    expect($pageOneXpath->query('//tbody/tr'))->toHaveCount(25)
        ->and($pageOneTitles)->toBe(array_map(
            fn (int $position): string => sprintf('Sorteo historial %02d', $position),
            range(26, 2),
        ));

    $pageTwo = $this->actingAs($user, 'web')
        ->withServerVariables(['HTTP_HOST' => publicAccountHistoryHost()])
        ->get(publicAccountHistoryUrl('/account?page=2'))
        ->assertOk()
        ->assertSeeText('Sorteo historial 01')
        ->assertDontSeeText('Sorteo historial 26')
        ->assertSeeText('Página 2 de 2')
        ->assertSee('href="'.route('public.account').'"', false);

    $pageTwoXpath = publicAccountHistoryXpath($pageTwo->getContent());

    expect($pageTwoXpath->query('//tbody/tr'))->toHaveCount(1)
        ->and(trim((string) $pageTwoXpath->evaluate('string(//tbody/tr/td[1])')))->toBe('Sorteo historial 01');
});

it('handles malformed and out-of-range page values safely', function () {
    $user = User::factory()->create(['email' => 'malformed@example.com']);

    foreach (range(1, 26) as $position) {
        $raffle = Raffle::factory()->published()->create([
            'title' => sprintf('Sorteo página %02d', $position),
        ]);
        RaffleRegistration::factory()->create([
            'raffle_id' => $raffle->id,
            'user_id' => $user->id,
            'email' => 'malformed@example.com',
        ]);
    }

    $cases = [
        '?page=nope' => 'Página 1 de 2',
        '?page%5B%5D=2' => 'Página 1 de 2',
        '?page=0' => 'Página 1 de 2',
        '?page=-2' => 'Página 1 de 2',
        '?page=99' => 'Página 2 de 2',
    ];

    foreach ($cases as $query => $expectedPageCopy) {
        $response = $this->actingAs($user, 'web')
            ->withServerVariables(['HTTP_HOST' => publicAccountHistoryHost()])
            ->get(publicAccountHistoryUrl('/account'.$query))
            ->assertOk()
            ->assertSeeText($expectedPageCopy);

        if ($expectedPageCopy === 'Página 1 de 2') {
            $response->assertSeeText('Sorteo página 26')
                ->assertDontSeeText('Sorteo página 01');
        } else {
            $response->assertSeeText('Sorteo página 01')
                ->assertDontSeeText('Sorteo página 26');
        }
    }
});

it('shows explicit Spanish empty copy when no visible participations exist', function () {
    $user = User::factory()->create(['email' => 'empty@example.com']);
    $draft = Raffle::factory()->create(['title' => 'Borrador oculto del historial']);
    RaffleRegistration::factory()->create([
        'raffle_id' => $draft->id,
        'user_id' => $user->id,
        'email' => 'empty@example.com',
    ]);

    $response = $this->actingAs($user, 'web')
        ->withServerVariables(['HTTP_HOST' => publicAccountHistoryHost()])
        ->get(publicAccountHistoryUrl('/account'))
        ->assertOk()
        ->assertSeeText('Todavía no tenés participaciones registradas.')
        ->assertDontSeeText('Borrador oculto del historial')
        ->assertDontSeeText('Página 1 de 1');

    $xpath = publicAccountHistoryXpath($response->getContent());

    expect($xpath->query('//tbody/tr'))->toHaveCount(0);
});

it('keeps all linked registration statuses read-only without exposing status or promising tickets', function () {
    $user = User::factory()->create(['email' => 'statuses@example.com']);
    $rows = [
        [RaffleRegistrationStatus::Active, 'Sorteo activo del historial'],
        [RaffleRegistrationStatus::Flagged, 'Sorteo en revisión del historial'],
        [RaffleRegistrationStatus::Cancelled, 'Sorteo dado de baja del historial'],
    ];

    foreach ($rows as [$status, $title]) {
        $raffle = Raffle::factory()->published()->create(['title' => $title]);
        RaffleRegistration::factory()->create([
            'raffle_id' => $raffle->id,
            'user_id' => $user->id,
            'email' => 'statuses@example.com',
            'status' => $status,
        ]);
    }

    $before = publicAccountHistorySnapshot();

    $response = $this->actingAs($user, 'web')
        ->withServerVariables(['HTTP_HOST' => publicAccountHistoryHost()])
        ->get(publicAccountHistoryUrl('/account'))
        ->assertOk()
        ->assertSeeText('Sorteo activo del historial')
        ->assertSeeText('Sorteo en revisión del historial')
        ->assertSeeText('Sorteo dado de baja del historial')
        ->assertSeeText('Cerrar sesión')
        ->assertDontSeeText('Activa')
        ->assertDontSeeText('Cancelada')
        ->assertDontSeeText('Para revisión')
        ->assertDontSeeText('Estado')
        ->assertDontSeeText('Filtrar por estado')
        ->assertDontSeeText('Todas')
        ->assertDontSeeText('Acciones')
        ->assertDontSeeText('ticket')
        ->assertDontSeeText('Ticket')
        ->assertDontSeeText('elegible')
        ->assertDontSeeText('elegibilidad')
        ->assertDontSeeText('garantía')
        ->assertDontSeeText('beneficio');

    $xpath = publicAccountHistoryXpath($response->getContent());
    $historyForms = $xpath->query('//section[@aria-labelledby="account-history-title"]//form');

    expect($historyForms)->toHaveCount(0)
        ->and($xpath->query('//form'))->toHaveCount(1)
        ->and($xpath->query('//form')->item(0)->getAttribute('action'))->toBe(route('public.logout'))
        ->and(publicAccountHistorySnapshot())->toBe($before);
});
