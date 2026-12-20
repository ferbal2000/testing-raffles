<?php

use App\Models\Admin;
use App\Models\Raffle;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

function raffleDateTime(?CarbonImmutable $value): string
{
    return $value?->format('Y-m-d H:i') ?? 'Sin definir';
}

function raffleIndexResponse(?Admin $admin = null, array $server = []): TestResponse
{
    $request = test();

    if ($admin !== null) {
        $request = $request->actingAs($admin, 'admin');
    }

    return $request
        ->withServerVariables(array_merge(['HTTP_HOST' => adminRaffleHost()], $server))
        ->get(adminRaffleUrl('/raffles'));
}

function persistedRaffleForIndex(string $status, ?CarbonImmutable $startsAt, ?CarbonImmutable $endsAt, CarbonImmutable $createdAt): Raffle
{
    $factory = match ($status) {
        'published' => Raffle::factory()->published(),
        'closed' => Raffle::factory()->closed(),
        default => Raffle::factory(),
    };

    $raffle = $factory->create([
        'starts_at' => $startsAt,
        'ends_at' => $endsAt,
    ]);

    $raffle->forceFill(['created_at' => $createdAt])->save();

    return $raffle->fresh();
}

it('redirects guests to the admin login page for html raffle index requests', function () {
    raffleIndexResponse()
        ->assertRedirect(route('admin.login'));
});

it('returns 401 for unauthenticated json raffle index requests', function () {
    raffleIndexResponse(server: [
        'HTTP_ACCEPT' => 'application/json',
    ])
        ->assertUnauthorized();
});

it('shows the raffle index page to authenticated admins', function () {
    $admin = Admin::factory()->create();
    $raffle = Raffle::factory()->create();

    raffleIndexResponse($admin)
        ->assertOk()
        ->assertSee(route('admin.raffles.create'), escape: false)
        ->assertSeeText('Crear sorteo')
        ->assertSee(route('admin.raffles.edit', $raffle), escape: false)
        ->assertSeeText('Editar');
});

it('shows escaped persisted titles as primary identity with separate numeric ids', function () {
    $admin = Admin::factory()->create();
    $authoredTitle = '<script>alert("raffle")</script> Gran premio';
    $authoredRaffle = Raffle::factory()->create(['title' => $authoredTitle]);
    $backfilledRaffle = Raffle::factory()->create([
        'id' => 42,
        'title' => 'Sorteo #42',
    ]);

    $response = raffleIndexResponse($admin)
        ->assertOk()
        ->assertSeeText('Título')
        ->assertSeeText('ID')
        ->assertSeeText($authoredTitle)
        ->assertSee('&lt;script&gt;alert(&quot;raffle&quot;)&lt;/script&gt; Gran premio', escape: false)
        ->assertDontSee('<script>alert("raffle")</script>', escape: false)
        ->assertSeeText('Sorteo #42')
        ->assertSee(route('admin.raffles.edit', $authoredRaffle), escape: false)
        ->assertSee(route('admin.raffles.edit', $backfilledRaffle), escape: false);

    expect($response->getContent())
        ->toContain('>'.$authoredRaffle->id.'</td>')
        ->toContain('>42</td>');
});

it('shows a registrations entry point for every persisted raffle row', function () {
    $admin = Admin::factory()->create();
    $firstRaffle = Raffle::factory()->create();
    $secondRaffle = Raffle::factory()->create();

    raffleIndexResponse($admin)
        ->assertOk()
        ->assertSee(route('admin.raffles.registrations.index', $firstRaffle), escape: false)
        ->assertSee(route('admin.raffles.registrations.index', $secondRaffle), escape: false);
});

it('links only published raffle rows to their public detail on the configured origin', function () {
    config(['app.public_url' => 'https://public.example.test:8443/']);

    $admin = Admin::factory()->create();
    $published = [
        Raffle::factory()->published()->create(),
        Raffle::factory()->published()->openedForParticipation()->create(),
        Raffle::factory()->published()->participationClosed()->create(),
    ];
    $notPublished = [Raffle::factory()->create(), Raffle::factory()->closed()->create()];

    $html = raffleIndexResponse($admin)->assertOk()->getContent();
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);
    $links = fn (Raffle $raffle) => $xpath->query(
        '//tbody/tr[normalize-space(td[2])="'.$raffle->id.'"]//a[normalize-space()="Ver página pública"]'
    );

    foreach ($published as $raffle) {
        $matches = $links($raffle);
        expect($matches->length)->toBe(1)
            ->and($matches->item(0)->getAttribute('href'))->toBe("https://public.example.test:8443/raffles/{$raffle->id}");
    }

    foreach ($notPublished as $raffle) {
        expect($links($raffle)->length)->toBe(0);
    }
});

it('shows numeric registration counts in a dedicated column', function () {
    $admin = Admin::factory()->create();
    $raffleWithoutRegistrations = Raffle::factory()->create();
    $raffleWithRegistrations = Raffle::factory()->create();

    persistedRaffleRegistration($raffleWithRegistrations, ['email' => 'first@example.com']);
    persistedRaffleRegistration($raffleWithRegistrations, ['email' => 'second@example.com']);

    $html = raffleIndexResponse($admin)
        ->assertOk()
        ->assertDontSeeText('0 inscripciones')
        ->assertDontSeeText('2 inscripciones')
        ->getContent();

    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);
    $heading = '//thead/tr/th[normalize-space()="Inscripciones"]';
    expect($xpath->query($heading)->length)->toBe(1);
    $column = 1 + (int) $xpath->evaluate("count({$heading}/preceding-sibling::th)");

    foreach ([[$raffleWithoutRegistrations, '0'], [$raffleWithRegistrations, '2']] as [$raffle, $count]) {
        $row = '//tbody/tr[normalize-space(td[2])="'.$raffle->id.'"]';
        $cell = $xpath->query($row."/td[{$column}]")->item(0);
        $link = $xpath->query('./a', $cell)->item(0);

        expect(trim($cell->textContent))->toBe($count)
            ->and($link?->getAttribute('href'))->toBe(route('admin.raffles.registrations.index', $raffle))
            ->and($xpath->query($row.'//*[normalize-space()="Inscripciones"]')->length)->toBe(0);
    }
});

it('shows an explicit empty state when no raffles exist', function () {
    $admin = Admin::factory()->create();

    raffleIndexResponse($admin)
        ->assertOk()
        ->assertSeeText('Aún no hay sorteos cargados.')
        ->assertDontSeeText('Borrador');
});

it('lists persisted raffles in newest-first order with the required fields', function () {
    $admin = Admin::factory()->create();

    $olderStartsAt = CarbonImmutable::parse('2026-06-20 10:00:00');
    $olderEndsAt = CarbonImmutable::parse('2026-06-25 18:00:00');
    $olderCreatedAt = CarbonImmutable::parse('2026-06-18 09:15:00');

    $olderRaffle = persistedRaffleForIndex('draft', $olderStartsAt, $olderEndsAt, $olderCreatedAt);

    $newerStartsAt = CarbonImmutable::parse('2026-06-21 11:00:00');
    $newerEndsAt = CarbonImmutable::parse('2026-06-28 19:30:00');
    $newerCreatedAt = CarbonImmutable::parse('2026-06-19 14:45:00');

    $newerRaffle = persistedRaffleForIndex('closed', $newerStartsAt, $newerEndsAt, $newerCreatedAt);

    raffleIndexResponse($admin)
        ->assertOk()
        ->assertSeeInOrder([
            (string) $newerRaffle->id,
            'closed',
            raffleDateTime($newerStartsAt),
            raffleDateTime($newerEndsAt),
            raffleDateTime($newerCreatedAt),
            (string) $olderRaffle->id,
            'draft',
            raffleDateTime($olderStartsAt),
            raffleDateTime($olderEndsAt),
            raffleDateTime($olderCreatedAt),
        ], escape: false);
});

it('renders safe placeholders for nullable raffle availability values', function () {
    $admin = Admin::factory()->create();
    $createdAt = CarbonImmutable::parse('2026-06-20 08:00:00');

    $raffle = persistedRaffleForIndex('published', null, null, $createdAt);

    raffleIndexResponse($admin)
        ->assertOk()
        ->assertSeeText((string) $raffle->id)
        ->assertSeeText('published')
        ->assertSeeText(raffleDateTime($createdAt))
        ->assertSeeText('Sin definir')
        ->assertDontSeeText('2026-06-20 10:00')
        ->assertDontSeeText('2026-06-25 18:00');
});

it('shows a scoped create success flash after a successful create redirect', function () {
    $admin = Admin::factory()->create();

    test()
        ->withSession([
            'admin.raffles.create_success' => 'El sorteo se creó en borrador.',
        ])
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => adminRaffleHost()])
        ->get(adminRaffleUrl('/raffles'))
        ->assertOk()
        ->assertSeeText('El sorteo se creó en borrador.');
});

it('shows a scoped update success flash after a successful update redirect', function () {
    $admin = Admin::factory()->create();

    test()
        ->withSession([
            'admin.raffles.update_success' => 'El sorteo se actualizó.',
        ])
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => adminRaffleHost()])
        ->get(adminRaffleUrl('/raffles'))
        ->assertOk()
        ->assertSeeText('El sorteo se actualizó.')
        ->assertDontSeeText('El sorteo se creó en borrador.');
});

it('shows participation actions only for eligible raffle rows', function () {
    $admin = Admin::factory()->create();
    $openableRaffle = Raffle::factory()->published()->create();
    $closableRaffle = Raffle::factory()->published()->openedForParticipation()->create();
    $draftRaffle = Raffle::factory()->create();
    $closedRaffle = Raffle::factory()->published()->openedForParticipation()->create();
    $closedRaffle->close();
    $participationClosedRaffle = Raffle::factory()->published()->participationClosed()->create();

    raffleIndexResponse($admin)
        ->assertOk()
        ->assertSee(route('admin.raffles.participation.open', $openableRaffle), escape: false)
        ->assertSeeText('Abrir participación')
        ->assertSee(route('admin.raffles.participation.close', $closableRaffle), escape: false)
        ->assertSeeText('Cerrar participación')
        ->assertDontSee(route('admin.raffles.participation.open', $draftRaffle), escape: false)
        ->assertDontSee(route('admin.raffles.participation.close', $draftRaffle), escape: false)
        ->assertDontSee(route('admin.raffles.participation.open', $closedRaffle), escape: false)
        ->assertDontSee(route('admin.raffles.participation.close', $closedRaffle), escape: false)
        ->assertDontSee(route('admin.raffles.participation.open', $participationClosedRaffle), escape: false)
        ->assertDontSee(route('admin.raffles.participation.close', $participationClosedRaffle), escape: false);
});

it('shows a confirmed publish action only for draft raffle rows', function () {
    $admin = Admin::factory()->create();
    $draftRaffle = Raffle::factory()->create();
    $publishedRaffle = Raffle::factory()->published()->create();
    $closedRaffle = Raffle::factory()->closed()->create();

    raffleIndexResponse($admin)
        ->assertOk()
        ->assertSee(route('admin.raffles.publish', $draftRaffle), escape: false)
        ->assertSeeText('Publicar')
        ->assertSee('¿Publicar este sorteo?', escape: false)
        ->assertDontSee(route('admin.raffles.publish', $publishedRaffle), escape: false)
        ->assertDontSee(route('admin.raffles.publish', $closedRaffle), escape: false);
});

it('shows the confirmed overall close action for every published participation state', function () {
    $admin = Admin::factory()->create();
    $activeParticipation = Raffle::factory()->published()->openedForParticipation()->create();
    $closedParticipation = Raffle::factory()->published()->participationClosed()->create();
    $neverOpenedParticipation = Raffle::factory()->published()->create();

    raffleIndexResponse($admin)
        ->assertOk()
        ->assertSee(route('admin.raffles.close', $activeParticipation), escape: false)
        ->assertSee(route('admin.raffles.close', $closedParticipation), escape: false)
        ->assertSee(route('admin.raffles.close', $neverOpenedParticipation), escape: false)
        ->assertSeeTextInOrder([
            __('admin-raffles.index.actions.close'),
            __('admin-raffles.index.actions.close'),
            __('admin-raffles.index.actions.close'),
        ]);
});

it('hides the overall close action from draft and closed raffle rows', function () {
    $admin = Admin::factory()->create();
    $draftRaffle = Raffle::factory()->create();
    $closedRaffle = Raffle::factory()->closed()->create();

    raffleIndexResponse($admin)
        ->assertOk()
        ->assertDontSee(route('admin.raffles.close', $draftRaffle), escape: false)
        ->assertDontSee(route('admin.raffles.close', $closedRaffle), escape: false)
        ->assertDontSeeText(__('admin-raffles.index.actions.close'));
});

it('warns about participation closure and unavailable reopening before submit certification', function () {
    $admin = Admin::factory()->create();
    $raffle = Raffle::factory()->published()->openedForParticipation()->create();

    $response = raffleIndexResponse($admin)->assertOk();
    $closeUrl = route('admin.raffles.close', $raffle);
    $confirmation = __('admin-raffles.index.actions.close_confirm');

    expect($response->getContent())
        ->toContain('method="POST" action="'.$closeUrl.'"')
        ->toContain('onsubmit="return confirm(')
        ->toContain('type="submit"')
        ->not->toContain('name="certification"');

    $response
        ->assertSeeText(__('admin-raffles.index.actions.close'))
        ->assertSee($confirmation, escape: false);
});

it('uses the confirmed form submission as certification and shows only translated success feedback', function () {
    $admin = Admin::factory()->create();
    $raffle = Raffle::factory()->published()->create();
    $success = __('admin-raffles.index.flash.close_success');
    $rejection = __('admin-raffles.index.errors.close_unavailable');

    $this->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => adminRaffleHost()])
        ->from(route('admin.raffles.index'))
        ->followingRedirects()
        ->post(adminRaffleUrl("/raffles/{$raffle->id}/close"))
        ->assertOk()
        ->assertSeeText($success)
        ->assertDontSeeText($rejection);

    expect($raffle->fresh()->status->value)->toBe('closed');
});

it('shows scoped translated overall close rejection without success feedback', function () {
    $admin = Admin::factory()->create();
    $raffle = Raffle::factory()->create();
    $success = __('admin-raffles.index.flash.close_success');
    $rejection = __('admin-raffles.index.errors.close_unavailable');

    $this->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => adminRaffleHost()])
        ->from(route('admin.raffles.index'))
        ->followingRedirects()
        ->post(adminRaffleUrl("/raffles/{$raffle->id}/close"))
        ->assertOk()
        ->assertSeeText($rejection)
        ->assertDontSeeText($success);
});

it('shows a scoped publish success flash after a matching redirect', function () {
    $admin = Admin::factory()->create();

    test()
        ->withSession([
            'admin.raffles.publish_success' => 'El sorteo se publicó.',
        ])
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => adminRaffleHost()])
        ->get(adminRaffleUrl('/raffles'))
        ->assertOk()
        ->assertSeeText('El sorteo se publicó.')
        ->assertDontSeeText('El sorteo se creó en borrador.')
        ->assertDontSeeText('El sorteo se actualizó.')
        ->assertDontSeeText('La participación del sorteo se abrió.')
        ->assertDontSeeText('La participación del sorteo se cerró.');
});

it('shows the controller-reported publish error without success flashes', function () {
    $admin = Admin::factory()->create();
    $raffle = Raffle::factory()->published()->create();

    $this->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => adminRaffleHost()])
        ->from(route('admin.raffles.index'))
        ->post(adminRaffleUrl("/raffles/{$raffle->id}/publish"))
        ->assertRedirect(route('admin.raffles.index'));

    raffleIndexResponse($admin)
        ->assertOk()
        ->assertSeeText('Cannot transition raffle from [published] to [published].')
        ->assertDontSeeText('El sorteo se publicó.')
        ->assertDontSeeText('El sorteo se creó en borrador.')
        ->assertDontSeeText('El sorteo se actualizó.')
        ->assertDontSeeText('La participación del sorteo se abrió.')
        ->assertDontSeeText('La participación del sorteo se cerró.');
});

it('shows a scoped participation open success flash after a matching redirect', function () {
    $admin = Admin::factory()->create();

    test()
        ->withSession([
            'admin.raffles.participation_open_success' => 'La participación del sorteo se abrió.',
        ])
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => adminRaffleHost()])
        ->get(adminRaffleUrl('/raffles'))
        ->assertOk()
        ->assertSeeText('La participación del sorteo se abrió.')
        ->assertDontSeeText('La participación del sorteo se cerró.');
});

it('shows a scoped participation close success flash after a matching redirect', function () {
    $admin = Admin::factory()->create();

    test()
        ->withSession([
            'admin.raffles.participation_close_success' => 'La participación del sorteo se cerró.',
        ])
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => adminRaffleHost()])
        ->get(adminRaffleUrl('/raffles'))
        ->assertOk()
        ->assertSeeText('La participación del sorteo se cerró.')
        ->assertDontSeeText('La participación del sorteo se abrió.');
});

it('shows the controller-reported participation error flashed by invalid transitions', function () {
    $admin = Admin::factory()->create();
    $raffle = Raffle::factory()->create();

    $this->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => adminRaffleHost()])
        ->from(route('admin.raffles.index'))
        ->post(adminRaffleUrl("/raffles/{$raffle->id}/participation/open"))
        ->assertRedirect(route('admin.raffles.index'));

    raffleIndexResponse($admin)
        ->assertOk()
        ->assertSeeText('Cannot transition raffle from [draft] to [participation_open].');
});

it('does not show create or update success flashes without scoped session keys', function () {
    $admin = Admin::factory()->create();

    raffleIndexResponse($admin)
        ->assertOk()
        ->assertDontSeeText('El sorteo se creó en borrador.')
        ->assertDontSeeText('El sorteo se actualizó.')
        ->assertDontSeeText('El sorteo se publicó.')
        ->assertDontSeeText('La participación del sorteo se abrió.')
        ->assertDontSeeText('La participación del sorteo se cerró.');
});
