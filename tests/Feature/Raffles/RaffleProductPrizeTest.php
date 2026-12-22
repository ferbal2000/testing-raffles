<?php

use App\Enums\RaffleStatus;
use App\Models\Admin;
use App\Models\Product;
use App\Models\Raffle;
use App\Support\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/../Products/ProductTestSupport.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake(ProductImage::DISK);
    $this->actingAs(Admin::factory()->create(), 'admin');
    $this->withServerVariables(['HTTP_HOST' => adminRaffleHost()]);
});

require_once __DIR__.'/RafflePrizeTestSupport.php';

it('allows a new draft without prize but rejects its publication without changing it', function () {
    $raffle = createPrizeRaffle(['prize_required' => false, 'status' => 'published']);
    $before = $raffle->getRawOriginal();

    publishPrizeRaffle($raffle)->assertRedirect(route('admin.raffles.index'))
        ->assertSessionHasErrors(['publish' => 'Seleccioná un producto como premio antes de publicar.']);

    expect($raffle->fresh()->getRawOriginal())->toBe($before);
    $this->assertDatabaseCount('raffle_prizes', 0);
});

it('selects changes and clears one product on a draft without freezing it', function () {
    $first = Product::factory()->create();
    $second = Product::factory()->create();
    $raffle = createPrizeRaffle(['prize_product_id' => $first->id]);
    expect($raffle->prize_product_id)->toBe($first->id);

    $this->patch(adminRaffleUrl("/raffles/{$raffle->id}"), [
        'title' => 'Changed draft', 'prize_product_id' => $second->id,
    ])->assertRedirect(route('admin.raffles.index'))->assertSessionHasNoErrors();
    expect($raffle->fresh()->prize_product_id)->toBe($second->id);

    $this->patch(adminRaffleUrl("/raffles/{$raffle->id}"), [
        'title' => 'Cleared draft', 'prize_product_id' => '',
    ])->assertRedirect(route('admin.raffles.index'))->assertSessionHasNoErrors();
    expect($raffle->fresh()->prize_product_id)->toBeNull();
    $this->assertDatabaseCount('raffle_prizes', 0);
});

it('preserves draft selection when the existing title and date edit omits the new field', function () {
    $product = Product::factory()->create();
    $raffle = createPrizeRaffle(['prize_product_id' => $product->id]);
    $this->patch(adminRaffleUrl("/raffles/{$raffle->id}"), [
        'title' => 'Previous client', 'starts_at' => '2027-01-01T10:00',
    ])->assertRedirect(route('admin.raffles.index'))->assertSessionHasNoErrors();

    expect($raffle->fresh()->prize_product_id)->toBe($product->id)
        ->and($raffle->fresh()->title)->toBe('Previous client')
        ->and($raffle->fresh()->starts_at->format('Y-m-d H:i'))->toBe('2027-01-01 10:00');
});

it('rejects invalid draft selections atomically', function (mixed $value) {
    $raffle = createPrizeRaffle();
    $before = $raffle->getRawOriginal();
    $this->patch(adminRaffleUrl("/raffles/{$raffle->id}"), [
        'title' => 'Must not persist', 'prize_product_id' => $value,
    ])->assertSessionHasErrors('prize_product_id');
    expect($raffle->fresh()->getRawOriginal())->toBe($before);
    $this->assertDatabaseCount('raffle_prizes', 0);
})->with([99999999, -1, 'invalid', ['1']]);

it('freezes one text-only prize with exact admin price without opening participation', function () {
    $product = Product::factory()->create(['name' => 'Original phone', 'description' => 'Original description', 'price_cents' => 12345]);
    $raffle = createPrizeRaffle(['prize_product_id' => $product->id]);
    publishPrizeRaffle($raffle)->assertRedirect(route('admin.raffles.index'))
        ->assertSessionHas('admin.raffles.publish_success')->assertSessionHasNoErrors();
    $product->update(['name' => 'Different phone', 'description' => 'Different description', 'price_cents' => 999]);

    $this->assertDatabaseHas('raffle_prizes', [
        'raffle_id' => $raffle->id, 'product_id' => $product->id,
        'name' => 'Original phone', 'description' => 'Original description', 'price_cents' => 12345,
        'image_data' => null, 'image_mime' => null,
    ]);
    expect($raffle->fresh()->status)->toBe(RaffleStatus::Published)
        ->and($raffle->fresh()->participation_opened_at)->toBeNull();
    publishPrizeRaffle($raffle)->assertSessionHasErrors('publish');
    $this->assertDatabaseCount('raffle_prizes', 1);
});

it('rejects prize changes after publication and preserves ordinary non-draft edits', function (string $status) {
    $product = Product::factory()->create();
    $raffle = createPrizeRaffle(['prize_product_id' => $product->id]);
    publishPrizeRaffle($raffle)->assertSessionHasNoErrors();
    if ($status === 'closed') {
        $this->post(adminRaffleUrl("/raffles/{$raffle->id}/close"))->assertSessionHasNoErrors();
    }
    $before = $raffle->fresh()->getRawOriginal();
    $this->patch(adminRaffleUrl("/raffles/{$raffle->id}"), [
        'title' => 'Rejected', 'prize_product_id' => '',
    ])->assertSessionHasErrors('prize_product_id');
    expect($raffle->fresh()->getRawOriginal())->toBe($before);
    $this->flushSession();
    $this->patch(adminRaffleUrl("/raffles/{$raffle->id}"), ['title' => 'Allowed title'])
        ->assertSessionHasNoErrors()->assertRedirect(route('admin.raffles.index'));
    expect($raffle->fresh()->title)->toBe('Allowed title');
    $this->assertDatabaseCount('raffle_prizes', 1);
})->with(['published', 'closed']);

it('keeps legacy drafts exempt after ordinary editing', function () {
    $raffle = Raffle::factory()->create(['prize_required' => false]);
    $this->patch(adminRaffleUrl("/raffles/{$raffle->id}"), ['title' => 'Legacy edited'])
        ->assertSessionHasNoErrors();
    publishPrizeRaffle($raffle)->assertSessionHasNoErrors();
    expect($raffle->fresh()->status)->toBe(RaffleStatus::Published);
    $this->assertDatabaseCount('raffle_prizes', 0);
});

it('copies image bytes independently of later catalog image replacement', function () {
    $source = UploadedFile::fake()->createWithContent('original.png', productPngBytes(20, 30));
    $image = app(ProductImage::class)->write($source);
    $bytes = app(ProductImage::class)->read($image['image_path']);
    $product = Product::factory()->create($image);
    $raffle = createPrizeRaffle(['prize_product_id' => $product->id]);
    publishPrizeRaffle($raffle)->assertSessionHasNoErrors();
    $this->patch(adminRaffleUrl("/products/{$product->id}"), [
        'name' => 'Replacement', 'price' => '22.22',
        'image' => UploadedFile::fake()->createWithContent('new.png', productPngBytes(10, 10)),
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('raffle_prizes', [
        'raffle_id' => $raffle->id, 'image_data' => base64_encode($bytes), 'image_mime' => 'image/png',
    ]);
});

it('does not publish or persist a snapshot when the selected image cannot be read safely', function (string $kind) {
    $path = str_repeat('a', 40).'.png';
    if ($kind === 'corrupt') {
        Storage::disk(ProductImage::DISK)->put($path, '<script>not an image</script>');
    }
    $product = Product::factory()->create(['image_path' => $path, 'image_mime' => 'image/png']);
    $raffle = createPrizeRaffle(['prize_product_id' => $product->id]);
    $before = $raffle->getRawOriginal();
    publishPrizeRaffle($raffle)->assertSessionHasErrors([
        'publish' => 'No se pudo conservar la imagen del premio. Revisá el producto e intentá de nuevo.',
    ]);
    expect($raffle->fresh()->getRawOriginal())->toBe($before);
    $this->assertDatabaseCount('raffle_prizes', 0);
})->with(['missing', 'corrupt']);

it('rolls publication and snapshot back together if the transaction fails after snapshot insertion', function () {
    $product = Product::factory()->create();
    $raffle = createPrizeRaffle(['prize_product_id' => $product->id]);
    $before = $raffle->getRawOriginal();
    try {
        DB::transaction(function () use ($raffle): void {
            publishPrizeRaffle($raffle)->assertSessionHasNoErrors();
            throw new RuntimeException('Simulated outer rollback');
        });
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('Simulated outer rollback');
    }
    expect($raffle->fresh()->getRawOriginal())->toBe($before);
    $this->assertDatabaseCount('raffle_prizes', 0);
});

it('requires prizes for new model inserts without trusting request-only defaults', function () {
    $raffle = Raffle::query()->create(['title' => 'New model record']);
    publishPrizeRaffle($raffle)->assertSessionHasErrors('publish');
    expect($raffle->fresh()->prize_required)->toBeTrue()
        ->and($raffle->fresh()->status)->toBe(RaffleStatus::Draft);
    $this->assertDatabaseCount('raffle_prizes', 0);
});

it('preserves pre-migration rows and applies the required default only to future rows', function () {
    $migration = require database_path('migrations/2026_12_22_000000_add_product_prizes_to_raffles.php');
    $migration->down();
    $legacyId = DB::table('raffles')->insertGetId(['title' => 'Before migration', 'status' => 'draft']);
    $migration->up();
    $legacy = Raffle::findOrFail($legacyId);
    publishPrizeRaffle($legacy)->assertSessionHasNoErrors();
    expect($legacy->fresh()->prize_required)->toBeFalse();
    $new = createPrizeRaffle();
    publishPrizeRaffle($new)->assertSessionHasErrors('publish');
    expect($new->fresh()->prize_required)->toBeTrue();
    $this->assertDatabaseCount('raffle_prizes', 0);
});

it('rejects a stale draft-bound prize edit after publication without changing any fields', function () {
    $product = Product::factory()->create();
    $stale = createPrizeRaffle(['prize_product_id' => $product->id]);
    publishPrizeRaffle($stale)->assertSessionHasNoErrors();
    $before = $stale->fresh()->getRawOriginal();
    $stale->status = RaffleStatus::Draft;
    Illuminate\Support\Facades\Route::bind('raffle', fn () => $stale);
    $this->patch(adminRaffleUrl("/raffles/{$stale->id}"), ['title' => 'Rejected stale edit', 'prize_product_id' => ''])
        ->assertSessionHasErrors('prize_product_id');
    expect($stale->fresh()->getRawOriginal())->toBe($before);
    $this->assertDatabaseCount('raffle_prizes', 1);
});

it('allows one product to be independently frozen by more than one raffle', function () {
    $product = Product::factory()->create();
    $first = createPrizeRaffle(['prize_product_id' => $product->id]);
    $second = createPrizeRaffle(['prize_product_id' => $product->id]);
    publishPrizeRaffle($first)->assertSessionHasNoErrors();
    publishPrizeRaffle($second)->assertSessionHasNoErrors();
    $this->assertDatabaseCount('raffle_prizes', 2);
    expect($first->fresh()->status)->toBe(RaffleStatus::Published)
        ->and($second->fresh()->status)->toBe(RaffleStatus::Published);
});

it('does not let guests assign or publish a prize', function () {
    $product = Product::factory()->create();
    $raffle = createPrizeRaffle(['prize_product_id' => $product->id]);
    auth('admin')->logout();
    $this->patch(adminRaffleUrl("/raffles/{$raffle->id}"), ['title' => 'Rejected', 'prize_product_id' => ''])
        ->assertRedirect(route('admin.login'));
    publishPrizeRaffle($raffle)->assertRedirect(route('admin.login'));
    expect($raffle->fresh()->status)->toBe(RaffleStatus::Draft)
        ->and($raffle->fresh()->prize_product_id)->toBe($product->id);
    $this->assertDatabaseCount('raffle_prizes', 0);
});
