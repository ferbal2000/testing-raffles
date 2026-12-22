<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('raffles', function (Blueprint $table): void {
            $table->foreignId('prize_product_id')->nullable()->constrained('products')->restrictOnDelete();
            $table->boolean('prize_required')->default(false);
        });
        // Only rows already present are exempt; future inserts require a prize.
        DB::statement('ALTER TABLE raffles ALTER COLUMN prize_required SET DEFAULT true');

        Schema::create('raffle_prizes', function (Blueprint $table): void {
            $table->foreignId('raffle_id')->primary()->constrained('raffles')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_cents');
            $table->text('image_data')->nullable();
            $table->string('image_mime', 32)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
        DB::statement("ALTER TABLE raffle_prizes ADD CONSTRAINT raffle_prizes_image_pair CHECK ((image_data IS NULL) = (image_mime IS NULL))");
        DB::statement(<<<'SQL'
CREATE OR REPLACE FUNCTION reject_raffle_prize_update() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'Published raffle prizes are immutable';
END;
$$
SQL);
        DB::statement('CREATE TRIGGER raffle_prizes_immutable BEFORE UPDATE ON raffle_prizes FOR EACH ROW EXECUTE FUNCTION reject_raffle_prize_update()');
    }

    public function down(): void
    {
        Schema::dropIfExists('raffle_prizes');
        DB::statement('DROP FUNCTION IF EXISTS reject_raffle_prize_update()');
        Schema::table('raffles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('prize_product_id');
            $table->dropColumn('prize_required');
        });
    }
};
