<?php

use App\Actions\ExecuteRaffleDraw;
use App\Enums\RaffleRegistrationStatus;
use App\Enums\RaffleStatus;
use App\Models\Admin;
use App\Models\Raffle;
use App\Models\RaffleDraw;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $config = DB::connection()->getConfig();
    if (! app()->environment('testing') || $config['driver'] !== 'pgsql'
        || $config['host'] !== 'db' || $config['database'] !== 'raffles_testing' || ! empty($config['url'])) {
        throw new RuntimeException('Draw tests require the isolated PostgreSQL test database.');
    }

    // The action owns the transaction; fixtures must already be committed.
    $schema = 'admin_draw_test_'.bin2hex(random_bytes(8));
    DB::statement("CREATE SCHEMA {$schema}");
    $this->drawSchema = $schema;
    DB::statement("SET search_path TO {$schema}");
    DB::statement("SET statement_timeout TO '10s'");
    $this->artisan('migrate', ['--force' => true])->assertSuccessful();
    $this->admin = Admin::factory()->create();
});

afterEach(function () {
    if (isset($this->drawSchema)) {
        DB::statement('RESET search_path');
        DB::statement("DROP SCHEMA {$this->drawSchema} CASCADE");
        DB::statement('RESET statement_timeout');
    }
});

function adminDrawUrl(Raffle $raffle): string
{
    return adminRaffleUrl("/raffles/{$raffle->id}/draw");
}

function assertAdminDrawEvidence(TestResponse $response, RaffleDraw $draw): void
{
    $response->assertOk()->assertSeeTextInOrder([
        'Resultado guardado',
        "Inscripción ganadora: #{$draw->winner_registration_id}",
        "Administrador que realizó el sorteo: #{$draw->drawn_by_admin_id}",
        'Fecha y hora de corte: '.$draw->drawn_at->format('Y-m-d H:i:s P'),
        'Inscripciones elegibles al momento del sorteo: '.count($draw->eligible_registration_ids),
        'IDs de las inscripciones elegibles',
        ...array_map(fn (int $id): string => "#{$id}", $draw->eligible_registration_ids),
    ])->assertDontSee('type="submit"', false);
}

it('previews current counts without selecting or storing a winner', function () {
    $raffle = Raffle::factory()->closed()->create();
    $registrations = [];
    foreach ([
        [RaffleRegistrationStatus::Active, 5],
        [RaffleRegistrationStatus::Flagged, 2],
        [RaffleRegistrationStatus::Cancelled, 1],
    ] as [$status, $count]) {
        for ($i = 0; $i < $count; $i++) {
            $registrations[] = persistedRaffleRegistration($raffle, [
                'status' => $status,
                'name' => "Participante privado {$status->value} {$i}",
                'email' => "preview-{$status->value}-{$i}@example.test",
            ]);
        }
    }
    persistedRaffleRegistration(Raffle::factory()->closed()->create());
    $url = adminDrawUrl($raffle);

    $preview = $this->actingAs($this->admin, 'admin')->get($url)->assertOk()
        ->assertSeeText($raffle->title)
        ->assertSeeText('Inscripciones elegibles: 5')
        ->assertSeeText('Inscripciones excluidas: 3')
        ->assertSeeText('Al confirmar se volverán a comprobar las inscripciones elegibles.')
        ->assertSeeText('Confirmar sorteo')
        ->assertSee('action="'.$url.'"', false)
        ->assertSee('name="_token"', false)
        ->assertDontSeeText('Resultado guardado');
    foreach ($registrations as $registration) {
        $preview->assertDontSee($registration->name)->assertDontSee($registration->email);
    }
    expect(RaffleDraw::query()->count())->toBe(0)
        ->and(route('admin.raffles.draw.show', $raffle))->toBe($url)
        ->and(route('admin.raffles.draw.store', $raffle))->toBe($url);
});

it('confirms and replays the original result using only committed registrations and the admin guard', function () {
    $raffle = Raffle::factory()->closed()->create();
    $winner = persistedRaffleRegistration($raffle);
    $other = persistedRaffleRegistration($raffle, ['status' => RaffleRegistrationStatus::Flagged]);
    $otherAdmin = Admin::factory()->create();
    $url = adminDrawUrl($raffle);
    $before = CarbonImmutable::parse(DB::scalar('SELECT clock_timestamp()::timestamptz(0)'));

    $this->actingAs($this->admin, 'admin')->post($url, [
        'winner_registration_id' => $other->id,
        'drawn_by_admin_id' => $otherAdmin->id,
        'drawn_at' => '2000-01-01T00:00:00Z',
        'eligible_registration_ids' => [$other->id],
        'eligible_count' => 999,
        'excluded_count' => 0,
    ])->assertStatus(303)->assertRedirect($url)->assertDontSeeText('Resultado guardado');

    $original = RaffleDraw::query()->sole();
    $after = CarbonImmutable::parse(DB::scalar('SELECT clock_timestamp()::timestamptz(0)'));
    expect($original->raffle_id)->toBe($raffle->id)
        ->and($original->winner_registration_id)->toBe($winner->id)
        ->and($original->eligible_registration_ids)->toBe([$winner->id])
        ->and($original->drawn_by_admin_id)->toBe($this->admin->id)
        ->and($original->drawn_at->betweenIncluded($before, $after))->toBeTrue();
    assertAdminDrawEvidence($this->get($url)->assertSeeText($winner->email), $original);

    $winner->markForReview();
    $winner->save();
    $other->restoreToActive();
    $other->save();

    $this->actingAs($otherAdmin, 'admin')->post($url)->assertStatus(303)->assertRedirect($url);
    assertAdminDrawEvidence($this->get($url), $original);
    expect(RaffleDraw::query()->sole()->getRawOriginal())->toBe($original->getRawOriginal())
        ->and($raffle->fresh()->status)->toBe(RaffleStatus::Closed);
    $this->get(adminRaffleUrl('/raffles'))->assertOk()->assertSee('href="'.$url.'"', false);
});

it('shows only the recorded winner contact as escaped text alongside the saved evidence', function () {
    $raffle = Raffle::factory()->closed()->create();
    $winner = persistedRaffleRegistration($raffle, [
        'name' => 'Ganadora <b>Privada</b>',
        'email' => 'recorded-winner@example.test',
    ]);
    $other = persistedRaffleRegistration($raffle, [
        'status' => RaffleRegistrationStatus::Flagged,
        'name' => 'Otra participante privada',
        'email' => 'other-entrant@example.test',
    ]);
    $original = (new ExecuteRaffleDraw)->execute($raffle, $this->admin);

    $result = $this->actingAs($this->admin, 'admin')->get(adminDrawUrl($raffle));
    assertAdminDrawEvidence($result, $original);
    $result->assertSeeTextInOrder([
        'Nombre de la persona ganadora: '.$winner->name,
        'Email de la persona ganadora: '.$winner->email,
    ])->assertSee($winner->name)->assertDontSee($winner->name, false)
        ->assertDontSee($other->name)->assertDontSee($other->email);
    expect(RaffleDraw::query()->sole()->getRawOriginal())->toBe($original->getRawOriginal());
});

it('keeps showing the recorded winner contact after their registration status changes', function () {
    $raffle = Raffle::factory()->closed()->create();
    $winner = persistedRaffleRegistration($raffle, [
        'name' => 'Ganador que pasó a revisión',
        'email' => 'flagged-winner@example.test',
    ]);
    $other = persistedRaffleRegistration($raffle, [
        'status' => RaffleRegistrationStatus::Flagged,
        'name' => 'Participante que ahora es elegible',
        'email' => 'now-eligible@example.test',
    ]);
    $original = (new ExecuteRaffleDraw)->execute($raffle, $this->admin);
    $winner->markForReview();
    $winner->save();
    $other->restoreToActive();
    $other->save();

    $result = $this->actingAs($this->admin, 'admin')->get(adminDrawUrl($raffle));
    assertAdminDrawEvidence($result, $original);
    $result->assertSeeText($winner->name)->assertSeeText($winner->email)
        ->assertDontSee($other->name)->assertDontSee($other->email);
    expect(RaffleDraw::query()->sole()->getRawOriginal())->toBe($original->getRawOriginal());
});

it('explains an empty eligible pool and rejects confirmation without writing evidence', function () {
    $raffle = Raffle::factory()->closed()->create();
    $excluded = persistedRaffleRegistration($raffle, ['status' => RaffleRegistrationStatus::Flagged]);
    $url = adminDrawUrl($raffle);
    $empty = 'No hay inscripciones elegibles para realizar el sorteo.';

    $this->actingAs($this->admin, 'admin')->get($url)->assertOk()
        ->assertSeeText('Inscripciones elegibles: 0')->assertSeeText('Inscripciones excluidas: 1')
        ->assertSeeText($empty)->assertDontSee('type="submit"', false);
    $this->post($url)->assertStatus(303)->assertRedirect($url);
    $this->get($url)->assertOk()->assertSeeText($empty)->assertSee('role="alert"', false)
        ->assertDontSee('type="submit"', false)->assertDontSeeText('Resultado guardado');
    expect(RaffleDraw::query()->count())->toBe(0)
        ->and($raffle->fresh()->getRawOriginal())->toEqual($raffle->getRawOriginal())
        ->and($excluded->fresh()->getRawOriginal())->toEqual($excluded->getRawOriginal());
});

it('rejects a draw for a published raffle even if registration is closed', function () {
    $raffle = Raffle::factory()->published()->participationClosed()->create();
    $registration = persistedRaffleRegistration($raffle);
    $url = adminDrawUrl($raffle);

    $this->actingAs($this->admin, 'admin')->get($url)->assertNotFound()->assertDontSeeText('Inscripciones elegibles');
    $this->post($url)->assertNotFound()->assertDontSeeText('The raffle must be closed before drawing a winner.');
    $this->get(route('public.raffles.show', $raffle))->assertOk()->assertSeeText($raffle->title);
    expect(RaffleDraw::query()->count())->toBe(0)
        ->and($raffle->fresh()->getRawOriginal())->toEqual($raffle->getRawOriginal())
        ->and($registration->fresh()->getRawOriginal())->toEqual($registration->getRawOriginal())
        ->and(route('admin.raffles.draw.store', $raffle))->toBe($url);
});

it('denies read and write without an admin identity', function (bool $publicIdentity) {
    $pending = Raffle::factory()->closed()->create();
    $candidate = persistedRaffleRegistration($pending);
    $completed = Raffle::factory()->closed()->create();
    $winner = persistedRaffleRegistration($completed, [
        'name' => 'Ganadora solo para administradores',
        'email' => 'admin-only-winner@example.test',
    ]);
    $original = (new ExecuteRaffleDraw)->execute($completed, $this->admin);
    if ($publicIdentity) {
        $this->actingAs(User::factory()->create(), 'web');
    }

    $this->get(adminDrawUrl($completed))->assertStatus(302)->assertRedirect(route('admin.login'))
        ->assertDontSeeText('Resultado guardado')->assertDontSeeText('IDs de las inscripciones elegibles')
        ->assertDontSee($winner->name)->assertDontSee($winner->email);
    $this->post(adminDrawUrl($pending))->assertStatus(302)->assertRedirect(route('admin.login'))
        ->assertDontSeeText('Resultado guardado');
    expect(RaffleDraw::query()->sole()->getRawOriginal())->toBe($original->getRawOriginal())
        ->and($pending->fresh()->getRawOriginal())->toEqual($pending->getRawOriginal())
        ->and($candidate->fresh()->getRawOriginal())->toEqual($candidate->getRawOriginal());
})->with(['guest' => false, 'public identity' => true]);

it('does not expose a stored draw on the public host', function () {
    $raffle = Raffle::factory()->closed()->create();
    $winner = persistedRaffleRegistration($raffle, [
        'name' => 'Ganador oculto en el sitio público',
        'email' => 'private-host-winner@example.test',
    ]);
    $original = (new ExecuteRaffleDraw)->execute($raffle, $this->admin);
    $url = rtrim(config('app.public_url'), '/')."/raffles/{$raffle->id}/draw";

    $this->actingAs($this->admin, 'admin')->get($url)->assertNotFound()
        ->assertDontSeeText('Resultado guardado')->assertDontSeeText('IDs de las inscripciones elegibles')
        ->assertDontSee($winner->name)->assertDontSee($winner->email);
    expect(RaffleDraw::query()->sole()->getRawOriginal())->toBe($original->getRawOriginal());
});

it('rejects an authenticated confirmation without a CSRF token', function () {
    $raffle = Raffle::factory()->closed()->create();
    $registration = persistedRaffleRegistration($raffle);

    $this->app['env'] = 'production';
    $this->withMiddleware(ValidateCsrfToken::class)->actingAs($this->admin, 'admin')
        ->postJson(adminDrawUrl($raffle))->assertStatus(419)->assertJsonPath('message', 'CSRF token mismatch.');
    expect(RaffleDraw::query()->count())->toBe(0)
        ->and($raffle->fresh()->getRawOriginal())->toEqual($raffle->getRawOriginal())
        ->and($registration->fresh()->getRawOriginal())->toEqual($registration->getRawOriginal());
});

it('labels each closed raffle draw action by its saved result', function () {
    $undrawn = Raffle::factory()->closed()->create();
    $drawn = Raffle::factory()->closed()->create();
    $draft = Raffle::factory()->create(['status' => RaffleStatus::Draft]);
    $published = Raffle::factory()->published()->create();
    $winner = persistedRaffleRegistration($drawn, [
        'name' => 'Ganadora privada del listado',
        'email' => 'private-index-winner@example.test',
    ]);
    (new ExecuteRaffleDraw)->execute($drawn, $this->admin);

    $response = $this->actingAs($this->admin, 'admin')->get(adminRaffleUrl('/raffles'));

    $response->assertOk()
        ->assertDontSee('href="'.adminDrawUrl($draft).'"', false)
        ->assertDontSee('href="'.adminDrawUrl($published).'"', false)
        ->assertDontSee($winner->name)->assertDontSee($winner->email)
        ->assertDontSeeText('IDs de las inscripciones elegibles');

    foreach ([[$undrawn, 'Preparar sorteo'], [$drawn, 'Ver resultado del sorteo']] as [$raffle, $label]) {
        $href = preg_quote(adminDrawUrl($raffle), '~');
        expect($response->getContent())->toMatch('~<a\b[^>]*\bhref="'.$href.'"[^>]*>\s*'.preg_quote($label, '~').'\s*</a>~u');
    }
});

it('links only closed raffles from the index and leaves ordinary closure independent of drawing', function () {
    $closed = Raffle::factory()->closed()->create();
    $published = Raffle::factory()->published()->participationClosed()->create();
    $candidate = persistedRaffleRegistration($published);
    $index = adminRaffleUrl('/raffles');

    $this->actingAs($this->admin, 'admin')->get($index)->assertOk()
        ->assertSee('href="'.adminDrawUrl($closed).'"', false)->assertSeeText('Preparar sorteo')
        ->assertDontSee('href="'.adminDrawUrl($published).'"', false);
    $this->post(adminRaffleUrl("/raffles/{$published->id}/close"))->assertStatus(302)->assertRedirect($index);
    $this->get($index)->assertOk()->assertSeeText('El sorteo se cerró.')
        ->assertSee('href="'.adminDrawUrl($published).'"', false)->assertSeeText('Preparar sorteo')
        ->assertDontSeeText('Ver resultado del sorteo');
    expect(RaffleDraw::query()->count())->toBe(0)
        ->and($published->fresh()->status)->toBe(RaffleStatus::Closed)
        ->and($candidate->fresh()->getRawOriginal())->toEqual($candidate->getRawOriginal());
});
