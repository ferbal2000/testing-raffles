<?php

use App\Models\Admin;
use App\Models\Product;
use App\Models\Raffle;
use App\Support\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/RafflePrizeTestSupport.php';
require_once __DIR__.'/../Products/ProductTestSupport.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake(ProductImage::DISK);
    $this->actingAs(Admin::factory()->create(), 'admin');
    $this->withServerVariables(['HTTP_HOST' => adminRaffleHost()]);
});

function publicPrizeGet(string $path): Illuminate\Testing\TestResponse
{
    return test()->withServerVariables(['HTTP_HOST' => 'www.raffles.test'])->get('http://www.raffles.test'.$path);
}

it('offers an accessible optional draft selector with price and a catalog empty state', function () {
    $this->get(adminRaffleUrl('/raffles/create'))->assertOk()
        ->assertSee('name="prize_product_id"', false)->assertSee('for="prize_product_id"', false)
        ->assertSee(__('raffle-prizes.empty_catalog'));
    $product = Product::factory()->create(['name' => 'Selectable phone', 'price_cents' => 32145]);
    $raffle = createPrizeRaffle(['prize_product_id' => $product->id]);
    $this->get(adminRaffleUrl("/raffles/{$raffle->id}/edit"))->assertOk()
        ->assertSee('Selectable phone')->assertSee('321.45')
        ->assertSee('value="'.$product->id.'" selected', false);
});

it('shows frozen admin prize information after publication and closing without an editable selector', function () {
    $product = Product::factory()->create(['name' => 'Frozen phone', 'price_cents' => 9147385]);
    $raffle = createPrizeRaffle(['prize_product_id' => $product->id]);
    publishPrizeRaffle($raffle)->assertSessionHasNoErrors();
    $product->update(['name' => 'Mutable catalog name', 'price_cents' => 123]);
    $this->get(adminRaffleUrl("/raffles/{$raffle->id}/edit"))->assertOk()
        ->assertSee('Frozen phone')->assertSee('91473.85')->assertDontSee('Mutable catalog name')
        ->assertDontSee('name="prize_product_id"', false);
    $this->post(adminRaffleUrl("/raffles/{$raffle->id}/close"))->assertSessionHasNoErrors();
    $this->get(adminRaffleUrl("/raffles/{$raffle->id}/edit"))->assertOk()->assertSee('Frozen phone')
        ->assertDontSee('name="prize_product_id"', false);
});

it('shows only escaped frozen public text and image without price or private path', function () {
    $bytes = productPngBytes(20, 30);
    $image = app(ProductImage::class)->write(UploadedFile::fake()->createWithContent('phone.png', $bytes));
    $product = Product::factory()->create(array_merge($image, [
        'name' => '<script>Frozen phone</script>', 'description' => '<b>Original description</b>', 'price_cents' => 9147385,
    ]));
    $raffle = createPrizeRaffle(['prize_product_id' => $product->id]);
    publishPrizeRaffle($raffle)->assertSessionHasNoErrors();
    $this->patch(adminRaffleUrl("/products/{$product->id}"), [
        'name' => 'Changed catalog name', 'description' => 'Changed description', 'price' => '1.23',
        'image' => UploadedFile::fake()->createWithContent('replacement.png', productPngBytes(10, 10)),
    ])->assertSessionHasNoErrors();
    // Simulate the old-file cleanup that runs after the outermost commit.
    Storage::disk(ProductImage::DISK)->delete($image['image_path']);
    auth('admin')->logout();

    publicPrizeGet("/raffles/{$raffle->id}")->assertOk()
        ->assertSee('&lt;script&gt;Frozen phone&lt;/script&gt;', false)
        ->assertSee('&lt;b&gt;Original description&lt;/b&gt;', false)
        ->assertDontSee('<script>Frozen phone</script>', false)
        ->assertDontSee('Changed catalog name')->assertDontSee('91473.85')->assertDontSee('USD')
        ->assertDontSee($image['image_path'], false)
        ->assertSee("/raffles/{$raffle->id}/prize/image", false);
    $response = publicPrizeGet("/raffles/{$raffle->id}/prize/image")->assertOk()
        ->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->getContent())->toBe($bytes)
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
    publicPrizeGet("/products/{$product->id}/image")->assertNotFound();
    publicPrizeGet('/products')->assertNotFound();
});

it('does not serve a prize image for draft closed missing or imageless raffles', function (string $state) {
    $product = Product::factory()->create();
    if ($state !== 'imageless') {
        $product->update(app(ProductImage::class)->write(UploadedFile::fake()->createWithContent('phone.png', productPngBytes())));
    }
    $raffle = createPrizeRaffle(['prize_product_id' => $product->id]);
    if (in_array($state, ['closed', 'imageless'])) {
        publishPrizeRaffle($raffle)->assertSessionHasNoErrors();
    }
    if ($state === 'closed') {
        $this->post(adminRaffleUrl("/raffles/{$raffle->id}/close"))->assertSessionHasNoErrors();
    }
    $id = $state === 'missing' ? 99999999 : $raffle->id;
    auth('admin')->logout();
    publicPrizeGet("/raffles/{$id}/prize/image")->assertNotFound()->assertDontSee($product->name);
    if ($state !== 'imageless') {
        publicPrizeGet("/raffles/{$id}")->assertNotFound();
    }
})->with(['draft', 'closed', 'missing', 'imageless']);

it('serves frozen admin images for closed raffles but never to an admin guest', function () {
    $bytes = productPngBytes();
    $product = Product::factory()->create(app(ProductImage::class)->write(UploadedFile::fake()->createWithContent('phone.png', $bytes)));
    $raffle = createPrizeRaffle(['prize_product_id' => $product->id]);
    publishPrizeRaffle($raffle)->assertSessionHasNoErrors();
    $this->post(adminRaffleUrl("/raffles/{$raffle->id}/close"))->assertSessionHasNoErrors();
    $this->get(adminRaffleUrl("/raffles/{$raffle->id}/prize/image"))->assertOk()->assertContent($bytes);
    auth('admin')->logout();
    $this->get(adminRaffleUrl("/raffles/{$raffle->id}/prize/image"))->assertRedirect(route('admin.login'));
    publicPrizeGet("/raffles/{$raffle->id}/prize/image")->assertNotFound();
});

it('rechecks image limits before snapshotting and rejects unsafe source bytes atomically', function (string $kind) {
    $bytes = match ($kind) {
        'too-large' => productPaddedImageBytes(productPngBytes(), 2 * 1024 * 1024 + 1),
        'wide' => productPngBytes(4097, 1),
        'tall' => productPngBytes(1, 4097),
        default => productPngBytes(),
    };
    $path = str_repeat('b', 40).'.png';
    Storage::disk(ProductImage::DISK)->put($path, $bytes);
    $product = Product::factory()->create(['image_path' => $path, 'image_mime' => $kind === 'wrong-mime' ? 'image/jpeg' : 'image/png']);
    $raffle = createPrizeRaffle(['prize_product_id' => $product->id]);
    publishPrizeRaffle($raffle)->assertSessionHasErrors('publish');
    expect($raffle->fresh()->status)->toBe(App\Enums\RaffleStatus::Draft);
    $this->assertDatabaseCount('raffle_prizes', 0);
    publicPrizeGet("/raffles/{$raffle->id}/prize/image")->assertNotFound();
})->with(['too-large', 'wide', 'tall', 'wrong-mime']);

it('accepts the existing image size and dimension boundaries without exposing the product path', function () {
    $bytes = productPaddedImageBytes(productPngBytes(4096, 1), 2 * 1024 * 1024);
    $path = str_repeat('c', 40).'.png';
    Storage::disk(ProductImage::DISK)->put($path, $bytes);
    $product = Product::factory()->create(['image_path' => $path, 'image_mime' => 'image/png']);
    $raffle = createPrizeRaffle(['prize_product_id' => $product->id]);
    publishPrizeRaffle($raffle)->assertSessionHasNoErrors();
    publicPrizeGet("/raffles/{$raffle->id}/prize/image")->assertOk()->assertContent($bytes);
    publicPrizeGet("/raffles/{$raffle->id}")->assertOk()->assertDontSee($path, false);
});

it('keeps prize-free legacy public detail readable and its image absent', function () {
    $raffle = Raffle::factory()->published()->create();
    publicPrizeGet("/raffles/{$raffle->id}")->assertOk()->assertSee($raffle->title)
        ->assertDontSee("/raffles/{$raffle->id}/prize/image", false);
    publicPrizeGet("/raffles/{$raffle->id}/prize/image")->assertNotFound();
});
