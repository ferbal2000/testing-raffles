<?php

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;

require_once __DIR__.'/ProductTestSupport.php';

uses(RefreshDatabase::class);

it('links the authenticated admin home to products and keeps the existing raffle link', function () {
    $admin = Admin::factory()->create();

    $response = test()
        ->actingAs($admin, 'admin')
        ->withServerVariables(['HTTP_HOST' => productAdminHost()])
        ->get(productAdminUrl('/'))
        ->assertOk()
        ->assertSeeText('Ver productos')
        ->assertSeeText('Ver sorteos');

    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);

    expect($xpath->evaluate('string(//a[normalize-space(.) = "Ver productos"]/@href)'))
        ->toBe(route('admin.products.index'))
        ->and($xpath->evaluate('string(//a[normalize-space(.) = "Ver sorteos"]/@href)'))
        ->toBe(route('admin.raffles.index'));
});
