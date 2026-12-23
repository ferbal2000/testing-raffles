<?php

use App\Enums\RaffleRegistrationStatus;
use App\Models\Admin;
use App\Models\Raffle;
use App\Models\RaffleRegistration;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

uses(RefreshDatabase::class);

function publicParticipationHost(): string
{
    return (string) parse_url((string) config('app.public_url'), PHP_URL_HOST);
}

function publicParticipationUrl(string $path = ''): string
{
    return rtrim((string) config('app.public_url'), '/').$path;
}

function assertExplicitRegistrationStatusPersists(RaffleRegistrationStatus $status): void
{
    $raffle = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->create();

    $registration = RaffleRegistration::query()->create([
        'raffle_id' => $raffle->id,
        'user_id' => null,
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'status' => $status,
    ]);

    $freshRegistration = $registration->fresh();

    expect($freshRegistration->status)->toBe($status);

    assertDatabaseHas(RaffleRegistration::class, [
        'raffle_id' => $raffle->id,
        'email' => 'ada@example.com',
        'status' => $status->value,
    ]);
}

beforeEach(function () {
    app()->setLocale('es');
});

it('normalizes emails when registrations are created directly through the model boundary', function () {
    $raffle = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->create();

    $registration = RaffleRegistration::query()->create([
        'raffle_id' => $raffle->id,
        'user_id' => null,
        'name' => 'Ada Lovelace',
        'email' => '  ADA@Example.COM ',
    ]);

    expect($registration->fresh()->email)->toBe('ada@example.com');

    assertDatabaseHas(RaffleRegistration::class, [
        'raffle_id' => $raffle->id,
        'email' => 'ada@example.com',
    ]);
});

it('persists an explicit flagged registration status through the model boundary', function () {
    assertExplicitRegistrationStatusPersists(RaffleRegistrationStatus::Flagged);
});

it('persists an explicit cancelled registration status through the model boundary', function () {
    assertExplicitRegistrationStatusPersists(RaffleRegistrationStatus::Cancelled);
});

it('rejects unsupported registration statuses before storing them', function () {
    $raffle = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->create();

    expect(fn () => RaffleRegistration::query()->create([
        'raffle_id' => $raffle->id,
        'user_id' => null,
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'status' => 'pending',
    ]))->toThrow(ValueError::class);

    assertDatabaseCount(RaffleRegistration::class, 0);
});

it('treats registrations without an explicit status as active at the storage boundary', function () {
    $raffle = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->create();

    $registrationId = DB::table('raffle_registrations')->insertGetId([
        'raffle_id' => $raffle->id,
        'user_id' => null,
        'name' => 'Existing Guest',
        'email' => 'existing@example.com',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $registration = RaffleRegistration::query()->findOrFail($registrationId);

    expect($registration->status)->toBe(RaffleRegistrationStatus::Active);

    assertDatabaseHas(RaffleRegistration::class, [
        'raffle_id' => $raffle->id,
        'email' => 'existing@example.com',
        'status' => RaffleRegistrationStatus::Active->value,
    ]);
});

it('accepts an eligible authenticated account submission and derives stored identity from the account', function () {
    $user = User::factory()->create([
        'name' => 'Ada Lovelace',
        'email' => '  ADA@Example.COM ',
    ]);
    $raffle = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->create();

    $this->actingAs($user, 'web')
        ->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->post(publicParticipationUrl("/raffles/{$raffle->id}/participation"), [
            'name' => '',
            'email' => 'not-an-email',
            'user_id' => 999999,
            'status' => RaffleRegistrationStatus::Cancelled->value,
        ])
        ->assertRedirect(route('public.raffles.show', $raffle))
        ->assertSessionHas('public.raffles.participation_success', true);

    assertDatabaseHas(RaffleRegistration::class, [
        'raffle_id' => $raffle->id,
        'user_id' => $user->id,
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'status' => RaffleRegistrationStatus::Active->value,
    ]);
    assertDatabaseCount(RaffleRegistration::class, 1);

    expect(RaffleRegistration::query()->sole()->status)->toBe(RaffleRegistrationStatus::Active);

    $this->actingAs($user, 'web')
        ->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->get(publicParticipationUrl("/raffles/{$raffle->id}"))
        ->assertOk()
        ->assertSeeText('1 persona ya está registrada en este sorteo.');
});

it('rejects a duplicate normalized account email without changing a historical guest registration', function () {
    $user = User::factory()->create([
        'name' => 'Account Ada',
        'email' => '  ADA@Example.COM ',
    ]);
    $raffle = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->create();

    $registrationId = DB::table('raffle_registrations')->insertGetId([
        'raffle_id' => $raffle->id,
        'user_id' => null,
        'name' => 'Historical Guest',
        'email' => 'ada@example.com',
        'status' => RaffleRegistrationStatus::Flagged->value,
        'created_at' => '2026-07-01 10:00:00',
        'updated_at' => '2026-07-02 11:00:00',
    ]);
    $before = DB::table('raffle_registrations')->where('id', $registrationId)->first();

    $this->actingAs($user, 'web')
        ->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->post(publicParticipationUrl("/raffles/{$raffle->id}/participation"), [
            'name' => 'Forged Name',
            'email' => 'forged@example.com',
        ])
        ->assertRedirect(route('public.raffles.show', $raffle))
        ->assertSessionHas('public.raffles.participation_duplicate', true);

    assertDatabaseCount(RaffleRegistration::class, 1);

    $after = DB::table('raffle_registrations')->where('id', $registrationId)->first();

    expect($after)->toEqual($before)
        ->and($after->user_id)->toBeNull()
        ->and($after->status)->toBe(RaffleRegistrationStatus::Flagged->value);
});

it('redirects an available guest HTML participation submission to public login with the detail intended destination without mutation', function () {
    $raffle = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->create();

    $response = $this->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->post(publicParticipationUrl("/raffles/{$raffle->id}/participation"), [
            'name' => 'Guest Person',
            'email' => 'guest@example.com',
        ]);

    $response->assertRedirect(route('public.login'))
        ->assertSessionHas('url.intended', route('public.raffles.show', $raffle));

    assertDatabaseCount(RaffleRegistration::class, 0);

    $this->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->get(publicParticipationUrl("/raffles/{$raffle->id}"))
        ->assertOk()
        ->assertSeeText('Todavía no hay personas registradas en este sorteo.');
});

it('returns 401 for an available guest JSON participation submission without mutation', function () {
    $raffle = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->create();

    $this->withServerVariables([
        'HTTP_HOST' => publicParticipationHost(),
        'HTTP_ACCEPT' => 'application/json',
    ])->postJson(publicParticipationUrl("/raffles/{$raffle->id}/participation"), [
        'name' => 'Guest Person',
        'email' => 'guest@example.com',
    ])->assertUnauthorized()
        ->assertJson(['message' => 'Ingresá a tu cuenta para participar en este sorteo.']);

    assertDatabaseCount(RaffleRegistration::class, 0);
});

it('does not authorize participation with an admin session alone', function () {
    $admin = Admin::factory()->create();
    $raffle = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->create();

    $this->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->post(publicParticipationUrl("/raffles/{$raffle->id}/participation"), [
            'name' => 'Admin Person',
            'email' => $admin->email,
        ])
        ->assertRedirect(route('public.login'))
        ->assertSessionHas('url.intended', route('public.raffles.show', $raffle));

    $this->actingAs($admin, 'admin')
        ->withServerVariables([
            'HTTP_HOST' => publicParticipationHost(),
            'HTTP_ACCEPT' => 'application/json',
        ])->postJson(publicParticipationUrl("/raffles/{$raffle->id}/participation"), [
            'name' => 'Admin Person',
            'email' => $admin->email,
        ])->assertUnauthorized();

    assertDatabaseCount(RaffleRegistration::class, 0);
});

it('rejects submissions for a raffle that is already closed for participation', function () {
    $raffle = Raffle::factory()
        ->published()
        ->participationClosed(
            CarbonImmutable::parse('2026-07-01 09:00:00'),
            CarbonImmutable::parse('2026-07-03 21:00:00'),
        )
        ->create();

    $this->followingRedirects()
        ->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->post(publicParticipationUrl("/raffles/{$raffle->id}/participation"), [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ])
        ->assertOk()
        ->assertSeeText('La participación no está disponible en este momento.')
        ->assertSeeText('Las inscripciones están cerradas')
        ->assertDontSeeText('Las inscripciones están abiertas')
        ->assertDontSeeText('Las inscripciones todavía no abrieron')
        ->assertDontSee('name="name"', false);

    assertDatabaseCount(RaffleRegistration::class, 0);
});

it('rejects submissions for a raffle whose participation has not opened yet', function () {
    $raffle = Raffle::factory()
        ->published()
        ->create();

    $this->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->post(publicParticipationUrl("/raffles/{$raffle->id}/participation"), [
            'name' => 'Guest Person',
            'email' => 'guest@example.com',
        ])
        ->assertRedirect(route('public.raffles.show', $raffle))
        ->assertSessionHas('public.raffles.participation_unavailable');

    assertDatabaseCount(RaffleRegistration::class, 0);
});

it('returns 404 for non-numeric participation submission paths', function () {
    $this->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->post(publicParticipationUrl('/raffles/not-a-number/participation'), [
            'name' => 'Guest Person',
            'email' => 'guest@example.com',
        ])
        ->assertNotFound();

    assertDatabaseCount(RaffleRegistration::class, 0);
});

it('revalidates eligibility server-side for stale pages before storing a registration', function () {
    $raffle = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->create();

    $this->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->get(publicParticipationUrl("/raffles/{$raffle->id}"))
        ->assertOk();

    $raffle->closeParticipation(CarbonImmutable::parse('2026-07-03 21:00:00'));

    $response = $this->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->post(publicParticipationUrl("/raffles/{$raffle->id}/participation"), [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ]);

    $response->assertRedirect(route('public.raffles.show', $raffle))
        ->assertSessionHas('public.raffles.participation_unavailable');

    assertDatabaseCount(RaffleRegistration::class, 0);
});

it('rejects a stale public submission after the admin close endpoint freezes participation', function () {
    $admin = Admin::factory()->create();
    $raffle = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->create();

    $this->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->get(publicParticipationUrl("/raffles/{$raffle->id}"))
        ->assertOk();

    $this->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => adminRaffleHost()])
        ->post(adminRaffleUrl("/raffles/{$raffle->id}/close"))
        ->assertRedirect(route('admin.raffles.index'))
        ->assertSessionHas('admin.raffles.close_success');

    $this->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->post(publicParticipationUrl("/raffles/{$raffle->id}/participation"), [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ])
        ->assertRedirect(route('public.home'))
        ->assertSessionHas('public.raffles.participation_unavailable');

    assertDatabaseCount(RaffleRegistration::class, 0);
});

it('returns a friendly unavailable response when a stale submit targets a raffle that is no longer public', function () {
    $raffle = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->create();

    $this->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->get(publicParticipationUrl("/raffles/{$raffle->id}"))
        ->assertOk();

    $raffle->close(CarbonImmutable::now(), 'raffle_closed', null);

    $response = $this->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->post(publicParticipationUrl("/raffles/{$raffle->id}/participation"), [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ]);

    $response->assertRedirect(route('public.home'))
        ->assertSessionHas('public.raffles.participation_unavailable');

    assertDatabaseCount(RaffleRegistration::class, 0);
});

it('preserves the public visibility boundary for direct posts to hidden raffle ids', function () {
    $raffle = Raffle::factory()->create();

    $this->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->post(publicParticipationUrl("/raffles/{$raffle->id}/participation"), [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ])
        ->assertNotFound();

    assertDatabaseCount(RaffleRegistration::class, 0);
});

it('returns unavailable before validation for stale submits to raffles that became hidden', function () {
    $raffle = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->create();

    $this->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->get(publicParticipationUrl("/raffles/{$raffle->id}"))
        ->assertOk();

    $raffle->close(CarbonImmutable::now(), 'raffle_closed', null);

    $response = $this->from(publicParticipationUrl("/raffles/{$raffle->id}"))
        ->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->post(publicParticipationUrl("/raffles/{$raffle->id}/participation"), [
            'name' => '',
            'email' => 'invalid-email',
        ]);

    $response->assertRedirect(route('public.home'))
        ->assertSessionHas('public.raffles.participation_unavailable')
        ->assertSessionHasNoErrors();

    assertDatabaseCount(RaffleRegistration::class, 0);
});

it('shows unavailable feedback on the public catalog when a stale submit targets a raffle that became hidden', function () {
    $raffle = Raffle::factory()
        ->published()
        ->openedForParticipation(CarbonImmutable::parse('2026-07-01 09:00:00'))
        ->create();

    $this->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->get(publicParticipationUrl("/raffles/{$raffle->id}"))
        ->assertOk();

    $raffle->close(CarbonImmutable::now(), 'raffle_closed', null);

    $this->followingRedirects()
        ->withServerVariables(['HTTP_HOST' => publicParticipationHost()])
        ->post(publicParticipationUrl("/raffles/{$raffle->id}/participation"), [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ])
        ->assertOk()
        ->assertSeeText('Catálogo público')
        ->assertSeeText('La participación no está disponible en este momento.');

    assertDatabaseCount(RaffleRegistration::class, 0);
});
