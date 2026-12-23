<?php

use App\Models\Raffle;
use App\Models\RaffleRegistration;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function publicRaffleHost(): string
{
    return (string) parse_url((string) config('app.public_url'), PHP_URL_HOST);
}

function publicRaffleUrl(string $path = ''): string
{
    return rtrim((string) config('app.public_url'), '/').$path;
}

function publicRaffleDetailXpath(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

beforeEach(function () {
    app()->setLocale('es');
});

it('shows the public raffle detail page for published raffles only', function () {
    $publishedRaffle = Raffle::factory()->published()->create(['title' => 'Premio principal']);
    $draftRaffle = Raffle::factory()->create();
    $closedRaffle = Raffle::factory()->closed()->create();

    $response = $this->withServerVariables(['HTTP_HOST' => publicRaffleHost()])
        ->get(publicRaffleUrl("/raffles/{$publishedRaffle->id}"))
        ->assertOk()
        ->assertSeeText('Premio principal')
        ->assertSeeText("ID del sorteo: {$publishedRaffle->id}")
        ->assertSeeText('Sorteo publicado');

    expect($response->getContent())->toMatch('/<h1[^>]*>Premio principal<\/h1>/');

    $this->withServerVariables(['HTTP_HOST' => publicRaffleHost()])
        ->get(publicRaffleUrl("/raffles/{$draftRaffle->id}"))
        ->assertNotFound();

    $this->withServerVariables(['HTTP_HOST' => publicRaffleHost()])
        ->get(publicRaffleUrl("/raffles/{$closedRaffle->id}"))
        ->assertNotFound();

    $this->withServerVariables(['HTTP_HOST' => publicRaffleHost()])
        ->get(publicRaffleUrl('/raffles/not-a-number'))
        ->assertNotFound();
});

it('renders authored markup in the detail title as escaped h1 text', function () {
    $title = '<script>alert("detail")</script> Premio final';
    $raffle = Raffle::factory()->published()->create(['title' => $title]);

    $response = $this->withServerVariables(['HTTP_HOST' => publicRaffleHost()])
        ->get(publicRaffleUrl("/raffles/{$raffle->id}"))
        ->assertOk()
        ->assertSeeText($title)
        ->assertSee('&lt;script&gt;alert(&quot;detail&quot;)&lt;/script&gt; Premio final', escape: false)
        ->assertDontSee('<script>alert("detail")</script>', escape: false)
        ->assertSeeText("ID del sorteo: {$raffle->id}")
        ->assertSeeText('Sorteo publicado');

    expect($response->getContent())
        ->toMatch('/<h1[^>]*>&lt;script&gt;alert\(&quot;detail&quot;\)&lt;\/script&gt; Premio final<\/h1>/');
});

it('keeps backfilled title, numeric id, and lifecycle status separately visible', function () {
    $raffle = Raffle::factory()->published()->create([
        'id' => 42,
        'title' => 'Sorteo #42',
    ]);

    $response = $this->withServerVariables(['HTTP_HOST' => publicRaffleHost()])
        ->get(publicRaffleUrl('/raffles/42'))
        ->assertOk()
        ->assertSeeText('Sorteo #42')
        ->assertSeeText('ID del sorteo: 42')
        ->assertSeeText('Estado')
        ->assertSeeText('Sorteo publicado');

    expect($response->getContent())->toMatch('/<h1[^>]*>Sorteo #42<\/h1>/');
});

it('shows guest account links instead of a guest participation form only while participation is open', function () {
    $openRaffle = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->create();

    $closedParticipationRaffle = Raffle::factory()
        ->published()
        ->participationClosed(
            CarbonImmutable::parse('2026-07-01 09:00:00'),
            CarbonImmutable::parse('2026-07-03 21:00:00'),
        )
        ->create();

    $this->withServerVariables(['HTTP_HOST' => publicRaffleHost()])
        ->get(publicRaffleUrl("/raffles/{$openRaffle->id}"))
        ->assertOk()
        ->assertSeeText('Las inscripciones están abiertas')
        ->assertDontSeeText('Las inscripciones todavía no abrieron')
        ->assertDontSeeText('Las inscripciones están cerradas')
        ->assertSeeText('Participá en este sorteo')
        ->assertSeeText('Solo las personas con una cuenta registrada pueden inscribirse.')
        ->assertSeeText('Ingresá a tu cuenta o creá una para participar.')
        ->assertSeeText('Ingresar a tu cuenta')
        ->assertSeeText('Crear una cuenta')
        ->assertSee('href="'.route('public.login').'"', false)
        ->assertSee('href="'.route('public.register').'"', false)
        ->assertDontSee('name="name"', false)
        ->assertDontSee('name="email"', false)
        ->assertDontSeeText('Quiero participar')
        ->assertDontSee('action="'.route('public.raffles.participation.store', $openRaffle).'"', false)
        ->assertDontSeeText('Completá tus datos para participar')
        ->assertDontSeeText('Comprar ticket')
        ->assertDontSeeText('Ticket')
        ->assertDontSeeText('Número')
        ->assertSeeText("ID del sorteo: {$openRaffle->id}");

    $this->withServerVariables(['HTTP_HOST' => publicRaffleHost()])
        ->get(publicRaffleUrl("/raffles/{$closedParticipationRaffle->id}"))
        ->assertOk()
        ->assertSeeText('Las inscripciones están cerradas')
        ->assertDontSeeText('Las inscripciones están abiertas')
        ->assertDontSeeText('Las inscripciones todavía no abrieron')
        ->assertDontSeeText('La inscripción está cerrada por ahora.')
        ->assertDontSee('name="name"', false)
        ->assertDontSee('name="email"', false)
        ->assertDontSeeText('Quiero participar')
        ->assertDontSeeText('Ingresar a tu cuenta')
        ->assertDontSeeText('Crear una cuenta')
        ->assertDontSee('href="'.route('public.login').'"', false)
        ->assertDontSee('href="'.route('public.register').'"', false)
        ->assertDontSeeText('Comprar ticket');
});

it('shows escaped read-only account identity and one-click participation POST to an authenticated public user', function () {
    $user = User::factory()->create([
        'name' => '<script>alert("participant")</script> Ada',
        'email' => 'ada@example.com',
    ]);
    $raffle = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->create();

    $response = $this->actingAs($user, 'web')
        ->withServerVariables(['HTTP_HOST' => publicRaffleHost()])
        ->get(publicRaffleUrl("/raffles/{$raffle->id}"))
        ->assertOk()
        ->assertSeeText('Las inscripciones están abiertas')
        ->assertSeeText('Participá en este sorteo')
        ->assertSeeText('Solo las personas con una cuenta registrada pueden inscribirse.')
        ->assertSeeText('<script>alert("participant")</script> Ada')
        ->assertSee('&lt;script&gt;alert(&quot;participant&quot;)&lt;/script&gt; Ada', false)
        ->assertDontSee('<script>alert("participant")</script>', false)
        ->assertSeeText('ada@example.com')
        ->assertSeeText('Quiero participar')
        ->assertSee('method="POST"', false)
        ->assertSee('action="'.route('public.raffles.participation.store', $raffle).'"', false)
        ->assertSee('name="_token"', false)
        ->assertDontSee('name="name"', false)
        ->assertDontSee('name="email"', false)
        ->assertDontSeeText('Ingresá a tu cuenta o creá una para participar.')
        ->assertDontSeeText('Ingresar a tu cuenta')
        ->assertDontSeeText('Crear una cuenta')
        ->assertDontSee('href="'.route('public.login').'"', false)
        ->assertDontSee('href="'.route('public.register').'"', false);

    expect($response->getContent())->toMatch('/<input[^>]*name="_token"[^>]*value="[^"]+"[^>]*>/');
});

it('renders distinct availability copy and entry visibility for each participation state', function (string $state, string $title, string $expected, bool $showsGuestLinks) {
    $factory = Raffle::factory()->published();

    $factory = match ($state) {
        'open' => $factory->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00')),
        'closed' => $factory->participationClosed(
            CarbonImmutable::parse('2026-07-01 09:00:00'),
            CarbonImmutable::parse('2026-07-03 21:00:00'),
        ),
        default => $factory,
    };

    $raffle = $factory->create(['title' => $title]);
    $allCopy = [
        'Las inscripciones están abiertas',
        'Las inscripciones todavía no abrieron',
        'Las inscripciones están cerradas',
    ];

    $response = $this->withServerVariables(['HTTP_HOST' => publicRaffleHost()])
        ->get(publicRaffleUrl("/raffles/{$raffle->id}"))
        ->assertOk()
        ->assertSeeText($expected);

    foreach (array_diff($allCopy, [$expected]) as $forbiddenCopy) {
        $response->assertDontSeeText($forbiddenCopy);
    }

    $xpath = publicRaffleDetailXpath($response->getContent());
    $availability = $xpath->evaluate('string(//dl/div[dt[normalize-space(.)="Disponibilidad"]]/dd)');
    $unavailablePanel = $xpath->query('//section/p[normalize-space(.)="'.$expected.'"]');

    expect(trim($availability))->toBe($expected);

    if ($showsGuestLinks) {
        $response->assertSee('href="'.route('public.login').'"', false)
            ->assertSee('href="'.route('public.register').'"', false)
            ->assertSeeText('Ingresar a tu cuenta')
            ->assertSeeText('Crear una cuenta')
            ->assertDontSee('name="name"', false)
            ->assertDontSee('name="email"', false)
            ->assertDontSeeText('Quiero participar');
        expect($unavailablePanel)->toHaveCount(0);
    } else {
        $response->assertDontSee('name="name"', false)
            ->assertDontSee('name="email"', false)
            ->assertDontSeeText('Quiero participar')
            ->assertDontSee('href="'.route('public.login').'"', false)
            ->assertDontSee('href="'.route('public.register').'"', false);
        expect($unavailablePanel)->toHaveCount(1);
    }
})->with([
    'not open' => ['not_open', 'Sorteo por abrir', 'Las inscripciones todavía no abrieron', false],
    'open' => ['open', 'Sorteo abierto', 'Las inscripciones están abiertas', true],
    'closed' => ['closed', 'Sorteo cerrado', 'Las inscripciones están cerradas', false],
]);

it('shows friendly registration count copy only while participation is open', function () {
    $openRaffleWithRegistrations = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->create();

    RaffleRegistration::factory()->count(2)->create([
        'raffle_id' => $openRaffleWithRegistrations->id,
    ]);

    $openRaffleWithoutRegistrations = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->create();

    $closedParticipationRaffle = Raffle::factory()
        ->published()
        ->participationClosed(
            CarbonImmutable::parse('2026-07-01 09:00:00'),
            CarbonImmutable::parse('2026-07-03 21:00:00'),
        )
        ->create();

    RaffleRegistration::factory()->create([
        'raffle_id' => $closedParticipationRaffle->id,
    ]);

    $this->withServerVariables(['HTTP_HOST' => publicRaffleHost()])
        ->get(publicRaffleUrl("/raffles/{$openRaffleWithRegistrations->id}"))
        ->assertOk()
        ->assertSeeText('2 personas ya están registradas en este sorteo.')
        ->assertDontSeeText('capacidad')
        ->assertDontSeeText('probabilidad')
        ->assertDontSeeText('ticket')
        ->assertDontSeeText('beneficio');

    $this->withServerVariables(['HTTP_HOST' => publicRaffleHost()])
        ->get(publicRaffleUrl("/raffles/{$openRaffleWithoutRegistrations->id}"))
        ->assertOk()
        ->assertSeeText('Todavía no hay personas registradas en este sorteo.')
        ->assertDontSeeText('capacidad')
        ->assertDontSeeText('probabilidad')
        ->assertDontSeeText('ticket')
        ->assertDontSeeText('beneficio');

    $this->withServerVariables(['HTTP_HOST' => publicRaffleHost()])
        ->get(publicRaffleUrl("/raffles/{$closedParticipationRaffle->id}"))
        ->assertOk()
        ->assertDontSeeText('1 persona ya está registrada en este sorteo.')
        ->assertDontSeeText('personas ya están registradas en este sorteo')
        ->assertDontSeeText('Todavía no hay personas registradas en este sorteo.');
});

it('treats dates as informational metadata and shows the date note for future, past, and absent dates', function () {
    $note = 'Las fechas informadas no abren ni cierran las inscripciones automáticamente.';
    $futureRaffle = Raffle::factory()
        ->published()
        ->scheduled(CarbonImmutable::parse('2099-08-10 10:00:00'), CarbonImmutable::parse('2099-08-20 18:00:00'))
        ->create();

    $pastRaffle = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->scheduled(CarbonImmutable::parse('2000-06-01 10:00:00'), CarbonImmutable::parse('2000-06-05 18:00:00'))
        ->create();

    $absentDatesRaffle = Raffle::factory()->published()->create();

    $responses = [
        'future' => $this->withServerVariables(['HTTP_HOST' => publicRaffleHost()])
            ->get(publicRaffleUrl("/raffles/{$futureRaffle->id}"))
            ->assertOk()
            ->assertSeeText('Las inscripciones todavía no abrieron')
            ->assertSeeText('10/08/2099 10:00')
            ->assertSeeText('20/08/2099 18:00')
            ->assertDontSee('name="name"', false),
        'past' => $this->withServerVariables(['HTTP_HOST' => publicRaffleHost()])
            ->get(publicRaffleUrl("/raffles/{$pastRaffle->id}"))
            ->assertOk()
            ->assertSeeText('Las inscripciones están abiertas')
            ->assertSeeText('01/06/2000 10:00')
            ->assertSeeText('05/06/2000 18:00')
            ->assertSee('href="'.route('public.login').'"', false)
            ->assertSee('href="'.route('public.register').'"', false)
            ->assertDontSee('name="name"', false)
            ->assertDontSee('name="email"', false)
            ->assertDontSeeText('Quiero participar'),
        'absent' => $this->withServerVariables(['HTTP_HOST' => publicRaffleHost()])
            ->get(publicRaffleUrl("/raffles/{$absentDatesRaffle->id}"))
            ->assertOk()
            ->assertSeeText('Las inscripciones todavía no abrieron')
            ->assertSeeText('Sin fecha informada')
            ->assertDontSee('name="name"', false),
    ];

    foreach ($responses as $label => $response) {
        $response->assertSeeText($note);
        $xpath = publicRaffleDetailXpath($response->getContent());
        $noteAfterDates = $xpath->query('//dl/following-sibling::p[1][normalize-space(.)="'.$note.'"]');

        expect($noteAfterDates)->toHaveCount(1, "Date note missing near metadata for {$label} dates");
    }
});
