<?php

use App\Actions\ExecuteRaffleDraw;
use App\Enums\RaffleRegistrationStatus;
use App\Enums\RaffleStatus;
use App\Exceptions\InvalidRaffleDraw;
use App\Models\Admin;
use App\Models\Raffle;
use App\Models\RaffleDraw;
use App\Models\RaffleRegistration;
use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

beforeEach(function () {
    $config = DB::connection()->getConfig();
    if (! app()->environment('testing') || $config['driver'] !== 'pgsql'
        || $config['host'] !== 'db' || $config['database'] !== 'raffles_testing' || ! empty($config['url'])) {
        throw new RuntimeException('Draw tests require the isolated PostgreSQL test database.');
    }

    // A private schema keeps the fixtures committed without touching the suite's public schema.
    $schema = 'draw_test_'.bin2hex(random_bytes(8));
    DB::statement("CREATE SCHEMA {$schema}");
    $this->drawSchema = $schema;
    DB::statement("SET search_path TO {$schema}");
    DB::statement("SET statement_timeout TO '10s'");
    $this->artisan('migrate', ['--force' => true])->assertSuccessful();
    $this->actor = Admin::factory()->create();
});

afterEach(function () {
    if (isset($this->drawSchema)) {
        DB::statement('RESET search_path');
        DB::statement("DROP SCHEMA {$this->drawSchema} CASCADE");
        DB::statement('RESET statement_timeout');
    }
});

function drawTestUnexpectedSelection(): never
{
    throw new LogicException('The selector must not be called.');
}

function drawTestClock(?Connection $connection = null): CarbonImmutable
{
    // The T1 migration stores timestamp(0), which PostgreSQL rounds to the nearest second.
    return CarbonImmutable::parse(($connection ?? DB::connection())->scalar('SELECT clock_timestamp()::timestamptz(0)'));
}

function drawTestEvidence(RaffleDraw $draw): array
{
    return [$draw->raffle_id, $draw->winner_registration_id, $draw->drawn_by_admin_id,
        $draw->drawn_at->format('U.u'), $draw->eligible_registration_ids];
}

it('requires the committed raffle to be closed, not merely the registration window', function (bool $published) {
    $raffle = $published
        ? Raffle::factory()->published()->participationClosed()->create()
        : Raffle::factory()->create();
    $candidate = RaffleRegistration::factory()->for($raffle)->create();
    $raffle->status = RaffleStatus::Closed; // An in-memory change is not committed closure.

    expect(fn () => (new ExecuteRaffleDraw(drawTestUnexpectedSelection(...)))->execute($raffle, $this->actor))
        ->toThrow(InvalidRaffleDraw::class, 'The raffle must be closed before drawing a winner.');

    expect(DB::table('raffle_draws')->count())->toBe(0)
        ->and($raffle->fresh()->status)->toBe($published ? RaffleStatus::Published : RaffleStatus::Draft)
        ->and($candidate->fresh()->status)->toBe(RaffleRegistrationStatus::Active);
})->with(['draft' => false, 'published with intake closed' => true]);

it('reports no eligible registrations without writing any evidence or using the selector', function () {
    $raffle = Raffle::factory()->closed()->create();
    $excluded = RaffleRegistration::factory()->for($raffle)->create(['status' => RaffleRegistrationStatus::Flagged]);

    expect(fn () => (new ExecuteRaffleDraw(drawTestUnexpectedSelection(...)))->execute($raffle, $this->actor))
        ->toThrow(InvalidRaffleDraw::class, 'There are no eligible registrations.');

    expect(DB::table('raffle_draws')->count())->toBe(0)
        ->and($raffle->fresh()->status)->toBe(RaffleStatus::Closed)
        ->and($excluded->fresh()->status)->toBe(RaffleRegistrationStatus::Flagged);
});

it('records one eligible registration without using the selector or changing closure', function () {
    $raffle = Raffle::factory()->published()->create();
    $candidate = RaffleRegistration::factory()->for($raffle)->create();
    $raffle->fresh()->close();
    expect(DB::table('raffle_draws')->count())->toBe(0);
    $before = drawTestClock();

    $draw = (new ExecuteRaffleDraw(drawTestUnexpectedSelection(...)))->execute($raffle, $this->actor);
    $after = drawTestClock();

    expect($draw->raffle_id)->toBe($raffle->id)
        ->and($draw->winner_registration_id)->toBe($candidate->id)
        ->and($draw->drawn_by_admin_id)->toBe($this->actor->id)
        ->and($draw->eligible_registration_ids)->toBe([$candidate->id])
        ->and($draw->drawn_at)->toBeInstanceOf(CarbonImmutable::class)
        ->and($draw->drawn_at->betweenIncluded($before, $after))->toBeTrue()
        ->and(drawTestEvidence(RaffleDraw::query()->sole()))->toBe(drawTestEvidence($draw))
        ->and($raffle->fresh()->status)->toBe(RaffleStatus::Closed);
});

it('freezes the five ordered active IDs and returns all original evidence on retry', function () {
    $raffle = Raffle::factory()->closed()->create();
    $factory = RaffleRegistration::factory()->for($raffle);
    $active = $factory->count(5)->create();
    $factory->count(2)->create(['status' => RaffleRegistrationStatus::Flagged]);
    $factory->create(['status' => RaffleRegistrationStatus::Cancelled]);
    RaffleRegistration::factory()->create();

    $draw = (new ExecuteRaffleDraw(function (int $min, int $max): int {
        expect([$min, $max])->toBe([0, 4]);

        return $max;
    }))->execute($raffle, $this->actor);

    $winner = $active->last();
    expect($draw->eligible_registration_ids)->toBe($active->modelKeys())
        ->and($draw->winner_registration_id)->toBe($winner->id);
    $winner->markForReview();
    $winner->save();
    $otherActor = Admin::factory()->create();

    $repeat = (new ExecuteRaffleDraw(drawTestUnexpectedSelection(...)))->execute($raffle, $otherActor);

    expect(drawTestEvidence($repeat))->toBe(drawTestEvidence($draw))
        ->and(drawTestEvidence(RaffleDraw::query()->sole()))->toBe(drawTestEvidence($draw))
        ->and($winner->fresh()->status)->toBe(RaffleRegistrationStatus::Flagged);
});

it('rolls the draw back on a real foreign-key persistence failure', function () {
    $raffle = Raffle::factory()->closed()->create();
    $candidate = RaffleRegistration::factory()->for($raffle)->create();
    $actor = clone $this->actor;
    $actor->id = $this->actor->id + 1000;

    expect(fn () => (new ExecuteRaffleDraw)->execute($raffle, $actor))
        ->toThrow(QueryException::class, 'SQLSTATE[23503]');
    expect(DB::transactionLevel())->toBe(0)
        ->and(DB::table('raffle_draws')->count())->toBe(0)
        ->and($raffle->fresh()->status)->toBe(RaffleStatus::Closed)
        ->and($candidate->fresh()->status)->toBe(RaffleRegistrationStatus::Active);

    expect((new ExecuteRaffleDraw)->execute($raffle, $this->actor)->winner_registration_id)->toBe($candidate->id);
});

it('refuses to run inside an outer transaction', function () {
    $raffle = Raffle::factory()->closed()->create();
    RaffleRegistration::factory()->for($raffle)->create();

    DB::transaction(function () use ($raffle) {
        expect(fn () => (new ExecuteRaffleDraw)->execute($raffle, $this->actor))
            ->toThrow(LogicException::class, 'A raffle draw requires a top-level transaction.');
        expect(DB::table('raffle_draws')->count())->toBe(0);
    });
});

it('includes committed restoration before the cutoff and ignores moderation committed after it', function () {
    $raffle = Raffle::factory()->closed()->create();
    $restored = RaffleRegistration::factory()->for($raffle)->create(['status' => RaffleRegistrationStatus::Flagged]);
    $other = RaffleRegistration::factory()->for($raffle)->create();
    $moderation = DB::build(array_replace(DB::connection()->getConfig(), [
        'name' => 'draw_moderation', 'search_path' => $this->drawSchema,
    ]));

    try {
        $moderation->statement("SET statement_timeout TO '5s'");
        expect($moderation->scalar('SELECT pg_backend_pid()'))->not->toBe(DB::scalar('SELECT pg_backend_pid()'));
        $entry = RaffleRegistration::on($moderation->getName())->findOrFail($restored->id);
        $entry->restoreToActive();
        $entry->save();
        $before = drawTestClock($moderation);
        $after = null;

        $draw = (new ExecuteRaffleDraw(function (int $min, int $max) use ($entry, $moderation, &$after): int {
            expect([$min, $max])->toBe([0, 1]);
            $after = drawTestClock($moderation);
            $entry->markForReview();
            $entry->save();
            expect($entry->fresh()->status)->toBe(RaffleRegistrationStatus::Flagged)
                ->and($moderation->table('raffle_draws')->count())->toBe(0);

            return $min;
        }))->execute($raffle, $this->actor);

        expect($draw->eligible_registration_ids)->toBe([$restored->id, $other->id])
            ->and($draw->winner_registration_id)->toBe($restored->id)
            ->and($draw->drawn_at->betweenIncluded($before, $after))->toBeTrue()
            ->and($restored->fresh()->status)->toBe(RaffleRegistrationStatus::Flagged)
            ->and(drawTestEvidence(RaffleDraw::query()->sole()))->toBe(drawTestEvidence($draw));
    } finally {
        DB::purge($moderation->getName());
    }
});

it('returns the same committed evidence to both overlapping confirmers', function () {
    $raffle = Raffle::factory()->closed()->create();
    RaffleRegistration::factory()->for($raffle)->count(2)->create();
    $otherActor = Admin::factory()->create();
    $firstPid = DB::scalar('SELECT pg_backend_pid()');
    $child = new Process([
        PHP_BINARY, base_path('tests/Support/raffle-draw-confirmer.php'),
        $this->drawSchema, (string) $raffle->id, (string) $otherActor->id,
    ], base_path(), ['APP_ENV' => 'testing', 'DB_URL' => ''], timeout: 15);

    try {
        $first = (new ExecuteRaffleDraw(function (int $min) use ($child, $firstPid): int {
            $output = '';
            $child->start();
            expect($child->waitUntil(function (string $type, string $chunk) use (&$output): bool {
                if ($type === Process::OUT) {
                    $output .= $chunk;
                }

                return str_contains($output, "\n");
            }))->toBeTrue();
            $secondPid = (int) strtok($output, "\n");
            expect($secondPid)->toBeGreaterThan(0)->not->toBe($firstPid);

            $deadline = hrtime(true) + 5_000_000_000;
            do {
                $blocked = DB::scalar('SELECT ? = ANY (pg_blocking_pids(?))', [$firstPid, $secondPid]);
                if ($blocked) {
                    break;
                }
                usleep(10_000);
            } while ($child->isRunning() && hrtime(true) < $deadline);
            expect($blocked)->toBeTrue('PostgreSQL must report the first confirmer blocking the second.')
                ->and(DB::scalar('SELECT query FROM pg_stat_activity WHERE pid = ?', [$secondPid]))
                ->toContain('"raffles"', 'for update');

            return $min;
        }))->execute($raffle, $this->actor);

        expect($child->wait())->toBe(0, $child->getErrorOutput());
        [, $json] = explode("\n", trim($child->getOutput()), 2);
        expect(json_decode($json, true, 512, JSON_THROW_ON_ERROR))->toBe(drawTestEvidence($first))
            ->and($first->drawn_by_admin_id)->toBe($this->actor->id)
            ->and(drawTestEvidence(RaffleDraw::query()->sole()))->toBe(drawTestEvidence($first));
    } finally {
        $child->stop(1);
    }
});
