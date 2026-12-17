<?php

use App\Enums\RaffleRegistrationStatus;
use App\Models\Admin;
use App\Models\Raffle;
use App\Models\RaffleRegistration;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->raffle = Raffle::factory()->closed()->create();
    $this->winner = RaffleRegistration::factory()->for($this->raffle)->create();
    $this->candidate = RaffleRegistration::factory()->for($this->raffle)->create();
    $this->admin = Admin::factory()->create();
    $this->draw = [
        'raffle_id' => $this->raffle->id,
        'winner_registration_id' => $this->winner->id,
        'drawn_by_admin_id' => $this->admin->id,
        'drawn_at' => '2026-12-16 15:20:41-03:00',
        'eligible_registration_ids' => json_encode([$this->winner->id, $this->candidate->id], JSON_THROW_ON_ERROR),
    ];
});

function expectRaffleDrawSqlState(string $sqlState, Closure $statement): void
{
    // Roll back the nested transaction's savepoint so PostgreSQL can run the follow-up reads.
    expect(fn () => DB::transaction($statement))->toThrow(QueryException::class, "SQLSTATE[{$sqlState}]");
}

it('stores the complete draw together and keeps it unchanged after registration moderation', function () {
    DB::table('raffle_draws')->insert($this->draw);
    $draw = DB::table('raffle_draws')->sole();

    expect($draw->raffle_id)->toBe($this->raffle->id)
        ->and($draw->winner_registration_id)->toBe($this->winner->id)
        ->and($draw->drawn_by_admin_id)->toBe($this->admin->id)
        ->and(CarbonImmutable::parse($draw->drawn_at)->equalTo(CarbonImmutable::parse($this->draw['drawn_at'])))->toBeTrue()
        ->and(json_decode($draw->eligible_registration_ids, true, 512, JSON_THROW_ON_ERROR))
        ->toBe([$this->winner->id, $this->candidate->id]);

    $columnTypes = array_column(Schema::getColumns('raffle_draws'), 'type_name', 'name');
    expect($columnTypes['drawn_at'])->toBe('timestamptz')
        ->and($columnTypes['eligible_registration_ids'])->toBe('jsonb');

    $this->winner->markForReview();
    $this->winner->save();

    expect($this->winner->fresh()->status)->toBe(RaffleRegistrationStatus::Flagged)
        ->and(DB::table('raffle_draws')->sole())->toEqual($draw);
});

it('rejects a second result for the same raffle without replacing any evidence', function () {
    DB::table('raffle_draws')->insert($this->draw);
    $original = DB::table('raffle_draws')->sole();
    $replacement = array_replace($this->draw, [
        'winner_registration_id' => $this->candidate->id,
        'drawn_by_admin_id' => Admin::factory()->create()->id,
        'drawn_at' => '2026-12-17 15:20:41-03:00',
        'eligible_registration_ids' => json_encode([$this->candidate->id], JSON_THROW_ON_ERROR),
    ]);

    expectRaffleDrawSqlState('23505', fn () => DB::table('raffle_draws')->insert($replacement));

    expect(DB::table('raffle_draws')->sole())->toEqual($original);
});

it('rejects rewriting a committed draw even with another eligible winner and valid snapshot', function () {
    DB::table('raffle_draws')->insert($this->draw);
    $original = DB::table('raffle_draws')->sole();

    expectRaffleDrawSqlState('55000', fn () => DB::table('raffle_draws')
        ->where('raffle_id', $this->raffle->id)
        ->update([
            'winner_registration_id' => $this->candidate->id,
            'eligible_registration_ids' => json_encode([$this->candidate->id], JSON_THROW_ON_ERROR),
        ]));

    expect(DB::table('raffle_draws')->sole())->toEqual($original);
});

it('rejects deleting a committed draw without removing its evidence', function () {
    DB::table('raffle_draws')->insert($this->draw);
    $original = DB::table('raffle_draws')->sole();

    expectRaffleDrawSqlState('55000', fn () => DB::table('raffle_draws')
        ->where('raffle_id', $this->raffle->id)
        ->delete());

    expect(DB::table('raffle_draws')->sole())->toEqual($original);
});

it('rejects a winner from another raffle without leaving a partial draw', function () {
    $outside = RaffleRegistration::factory()->create();
    $draw = array_replace($this->draw, [
        'winner_registration_id' => $outside->id,
        'eligible_registration_ids' => json_encode([$outside->id], JSON_THROW_ON_ERROR),
    ]);

    expectRaffleDrawSqlState('23503', fn () => DB::table('raffle_draws')->insert($draw));

    expect(DB::table('raffle_draws')->count())->toBe(0);
});

it('rejects an invalid snapshot without leaving a partial draw', function (string $snapshot) {
    $invalid = match ($snapshot) {
        'empty' => [],
        'missing winner' => [$this->candidate->id],
        'object' => ['winner' => $this->winner->id],
        'scalar winner' => $this->winner->id,
    };
    $draw = array_replace($this->draw, [
        'eligible_registration_ids' => json_encode($invalid, JSON_THROW_ON_ERROR),
    ]);

    expectRaffleDrawSqlState('23514', fn () => DB::table('raffle_draws')->insert($draw));

    expect(DB::table('raffle_draws')->count())->toBe(0);
})->with(['empty', 'missing winner', 'object', 'scalar winner']);

it('restricts deletion of each referenced row without losing draw evidence', function () {
    DB::table('raffle_draws')->insert($this->draw);
    $draw = DB::table('raffle_draws')->sole();

    // Raffle deletion also cascades to registrations; verify the draw has its own restrictive raffle FK.
    $deleteRules = array_column(Schema::getForeignKeys('raffle_draws'), 'on_delete', 'foreign_table');
    expect($deleteRules)->toMatchArray([
        'raffles' => 'restrict',
        'raffle_registrations' => 'restrict',
        'admins' => 'restrict',
    ]);

    foreach ([$this->raffle, $this->winner, $this->admin] as $referenced) {
        expectRaffleDrawSqlState('23503', fn () => $referenced->delete());

        expect($referenced->fresh())->not->toBeNull()
            ->and(DB::table('raffle_draws')->sole())->toEqual($draw);
    }
});

it('applies and reverses the draw schema without changing existing raffles or registrations', function () {
    expect(Schema::hasTable('raffle_draws'))->toBeTrue();
    $migration = require database_path('migrations/2026_12_16_182041_create_raffle_draws_table.php');
    $migration->down();

    $rows = fn (string $table) => DB::table($table)->orderBy('id')->get()->all();
    $raffles = $rows('raffles');
    $registrations = $rows('raffle_registrations');
    $hasWinnerKey = fn () => collect(Schema::getIndexes('raffle_registrations'))->contains(
        fn (array $index): bool => $index['unique'] && $index['columns'] === ['raffle_id', 'id']
    );

    expect(Schema::hasTable('raffle_draws'))->toBeFalse()
        ->and($hasWinnerKey())->toBeFalse();

    $migration->up();

    expect($hasWinnerKey())->toBeTrue()
        ->and($rows('raffles'))->toEqual($raffles)
        ->and($rows('raffle_registrations'))->toEqual($registrations);

    DB::table('raffle_draws')->insert($this->draw);
    $migration->down();

    expect(Schema::hasTable('raffle_draws'))->toBeFalse()
        ->and($hasWinnerKey())->toBeFalse()
        ->and($rows('raffles'))->toEqual($raffles)
        ->and($rows('raffle_registrations'))->toEqual($registrations);

    $this->candidate->cancel();
    $this->candidate->save();
    expect($this->candidate->fresh()->status)->toBe(RaffleRegistrationStatus::Cancelled);
});
