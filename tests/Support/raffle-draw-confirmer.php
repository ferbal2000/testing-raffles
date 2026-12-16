<?php

use App\Actions\ExecuteRaffleDraw;
use App\Models\Admin;
use App\Models\Raffle;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli' || getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'pgsql'
    || getenv('DB_HOST') !== 'db' || getenv('DB_DATABASE') !== 'raffles_testing' || getenv('DB_URL')
    || ($argc ?? 0) !== 4 || ! preg_match('/\Adraw_test_[a-f0-9]{16}\z/', $argv[1])
    || ! ctype_digit($argv[2]) || ! ctype_digit($argv[3])) {
    exit(2);
}

require __DIR__.'/../../vendor/autoload.php';

try {
    $app = require __DIR__.'/../../bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    $config = DB::connection()->getConfig();
    if (! $app->environment('testing') || $config['driver'] !== 'pgsql' || $config['host'] !== 'db'
        || $config['database'] !== 'raffles_testing' || ! empty($config['url'])) {
        exit(2);
    }

    DB::statement("SET search_path TO {$argv[1]}");
    DB::statement("SET statement_timeout TO '10s'");
    DB::statement('SET SESSION CHARACTERISTICS AS TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $raffle = Raffle::query()->findOrFail($argv[2]);
    $actor = Admin::query()->findOrFail($argv[3]);
    fwrite(STDOUT, DB::scalar('SELECT pg_backend_pid()')."\n");
    fflush(STDOUT);

    $draw = (new ExecuteRaffleDraw(static function (): never {
        throw new LogicException('The waiting confirmer must not select again.');
    }))->execute($raffle, $actor);
    fwrite(STDOUT, json_encode([$draw->raffle_id, $draw->winner_registration_id, $draw->drawn_by_admin_id,
        $draw->drawn_at->format('U.u'), $draw->eligible_registration_ids], JSON_THROW_ON_ERROR)."\n");
} catch (Throwable $exception) {
    fwrite(STDERR, $exception::class."\n");
    exit(1);
}
