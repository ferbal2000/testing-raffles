<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('raffle_registrations', function (Blueprint $table) {
            $table->unique(['raffle_id', 'id']);
        });

        Schema::create('raffle_draws', function (Blueprint $table) {
            $table->foreignId('raffle_id')->constrained()->restrictOnDelete();
            $table->primary('raffle_id');
            $table->foreignId('winner_registration_id');
            $table->foreign(['raffle_id', 'winner_registration_id'])
                ->references(['raffle_id', 'id'])->on('raffle_registrations')->restrictOnDelete();
            $table->foreignId('drawn_by_admin_id')->constrained('admins')->restrictOnDelete();
            $table->timestampTz('drawn_at');
            $table->jsonb('eligible_registration_ids');
        });

        DB::statement(<<<'SQL'
            ALTER TABLE raffle_draws ADD CONSTRAINT raffle_draws_eligible_snapshot_check
            CHECK (
                jsonb_typeof(eligible_registration_ids) = 'array'
                AND eligible_registration_ids @> jsonb_build_array(winner_registration_id)
            )
            SQL);

        // A fresh schema may retain standalone functions after dropping its tables.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION prevent_raffle_draw_changes() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION USING ERRCODE = '55000', MESSAGE = 'Raffle draw results cannot be updated or deleted';
            END;
            $$;

            CREATE TRIGGER raffle_draws_immutable
            BEFORE UPDATE OR DELETE ON raffle_draws
            FOR EACH ROW EXECUTE FUNCTION prevent_raffle_draw_changes();
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('raffle_draws');
        DB::statement('DROP FUNCTION prevent_raffle_draw_changes()');

        Schema::table('raffle_registrations', function (Blueprint $table) {
            $table->dropUnique(['raffle_id', 'id']);
        });
    }
};
