<?php

namespace App\Actions;

use App\Enums\RaffleRegistrationStatus;
use App\Enums\RaffleStatus;
use App\Exceptions\InvalidRaffleDraw;
use App\Models\Admin;
use App\Models\Raffle;
use App\Models\RaffleDraw;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\UniqueConstraintViolationException;
use LogicException;

class ExecuteRaffleDraw
{
    private const INSERT_RESULT = <<<'SQL'
        INSERT INTO raffle_draws (raffle_id, winner_registration_id, drawn_by_admin_id, drawn_at, eligible_registration_ids)
        VALUES (?, ?, ?, ?, ?)
        RETURNING *
        SQL;

    /** @param  (Closure(int, int): int)|null  $selectIndex  Deterministic substitute for tests only. */
    public function __construct(private readonly ?Closure $selectIndex = null) {}

    public function execute(Raffle $raffle, Admin $actor): RaffleDraw
    {
        $connection = $raffle->getConnection();
        if ($connection->transactionLevel() !== 0 || $connection->getPdo()->inTransaction()) {
            throw new LogicException('A raffle draw requires a top-level transaction.');
        }

        $raffleId = $raffle->getKey();

        try {
            return $connection->transaction(function () use ($connection, $raffle, $raffleId, $actor): RaffleDraw {
                $connection->statement('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
                $locked = $raffle->newQuery()->useWritePdo()->lockForUpdate()->findOrFail($raffleId);

                // A waiter needs a new READ COMMITTED snapshot after acquiring the raffle lock.
                if ($existing = $this->findResult($connection, $raffleId)) {
                    return $existing;
                }

                if ($locked->status !== RaffleStatus::Closed) {
                    throw InvalidRaffleDraw::notClosed();
                }

                $eligible = $connection->table('raffle_registrations')->useWritePdo()
                    ->where('raffle_id', $raffleId)
                    ->where('status', RaffleRegistrationStatus::Active->value)
                    ->orderBy('id')->select('id')->selectRaw('statement_timestamp() AS cutoff')->get();

                if ($eligible->isEmpty()) {
                    throw InvalidRaffleDraw::noEligibleRegistrations();
                }

                $ids = $eligible->pluck('id')->all();
                $max = count($ids) - 1;
                $index = $max === 0 ? 0 : ($this->selectIndex ?? random_int(...))(0, $max);
                if (! is_int($index) || $index < 0 || $index > $max) {
                    throw new LogicException('The draw selector returned an invalid index.');
                }

                $row = $connection->selectOne(self::INSERT_RESULT, [
                    $raffleId, $ids[$index], $actor->getKey(), $eligible->first()->cutoff,
                    json_encode($ids, JSON_THROW_ON_ERROR),
                ], false);

                return (new RaffleDraw)->newFromBuilder((array) $row, $connection->getName());
            }, attempts: 1);
        } catch (UniqueConstraintViolationException $exception) {
            if ($exception->getSql() !== self::INSERT_RESULT
                || ($exception->errorInfo[0] ?? null) !== '23505'
                || $exception->index !== 'raffle_draws_pkey'
                || $exception->columns !== ['raffle_id']) {
                throw $exception;
            }

            // The transaction has rolled back; never recalculate an outcome.
            return $this->findResult($connection, $raffleId) ?? throw $exception;
        }
    }

    private function findResult(Connection $connection, int $raffleId): ?RaffleDraw
    {
        $row = $connection->table('raffle_draws')->useWritePdo()->where('raffle_id', $raffleId)->first();

        return $row === null ? null : (new RaffleDraw)->newFromBuilder((array) $row, $connection->getName());
    }
}
