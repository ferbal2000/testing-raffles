<?php

use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function expectProductSqlState(string $sqlState, Closure $statement): void
{
    expect(fn () => DB::transaction($statement))->toThrow(QueryException::class, "SQLSTATE[{$sqlState}]");
}

it('stores the approved product columns with exact integer cents and no unique name index', function () {
    $columns = collect(Schema::getColumns('products'))->keyBy('name');

    expect($columns->keys()->sort()->values()->all())->toBe([
        'created_at',
        'description',
        'id',
        'image_mime',
        'image_path',
        'name',
        'price_cents',
        'updated_at',
    ])
        ->and($columns['name']['type_name'])->toBe('varchar')
        ->and($columns['description']['type_name'])->toBe('text')
        ->and($columns['description']['nullable'])->toBeTrue()
        ->and($columns['price_cents']['type_name'])->toBe('int8')
        ->and($columns['price_cents']['nullable'])->toBeFalse()
        ->and($columns['image_path']['type_name'])->toBe('varchar')
        ->and($columns['image_path']['nullable'])->toBeTrue()
        ->and($columns['image_mime']['type_name'])->toBe('varchar')
        ->and($columns['image_mime']['nullable'])->toBeTrue();

    $uniqueIndexes = collect(Schema::getIndexes('products'))
        ->filter(fn (array $index): bool => $index['unique'])
        ->pluck('columns')
        ->all();

    expect($uniqueIndexes)->not->toContain(['name']);
});

it('enforces nullable paired image metadata in the database', function () {
    $base = [
        'name' => 'Producto',
        'description' => null,
        'price_cents' => 100,
        'created_at' => now(),
        'updated_at' => now(),
    ];

    DB::table('products')->insert($base);
    DB::table('products')->insert(array_merge($base, [
        'name' => 'Producto con imagen',
        'image_path' => 'generated-key.png',
        'image_mime' => 'image/png',
    ]));

    foreach ([
        ['image_path' => 'only-path.png', 'image_mime' => null],
        ['image_path' => null, 'image_mime' => 'image/png'],
    ] as $invalid) {
        expectProductSqlState('23514', fn () => DB::table('products')->insert(array_merge($base, $invalid)));
    }

    expect(DB::table('products')->count())->toBe(2);
});

it('allows duplicate product names at the database level', function () {
    Product::factory()->create(['name' => 'Nombre repetido', 'price_cents' => 100]);
    Product::factory()->create(['name' => 'Nombre repetido', 'price_cents' => 200]);

    expect(Product::query()->where('name', 'Nombre repetido')->count())->toBe(2);
});

it('enforces the positive price_cents bounds in the database', function (int $priceCents) {
    $row = [
        'name' => 'Producto inválido',
        'description' => null,
        'price_cents' => $priceCents,
        'created_at' => now(),
        'updated_at' => now(),
    ];

    expectProductSqlState('23514', fn () => DB::table('products')->insert($row));

    expect(DB::table('products')->count())->toBe(0);
})->with([
    'zero' => 0,
    'negative' => -1,
    'above maximum' => 10000000000,
]);

it('accepts the minimum and maximum price_cents bounds in the database', function () {
    foreach ([1, 9999999999] as $priceCents) {
        DB::table('products')->insert([
            'name' => "Producto {$priceCents}",
            'description' => null,
            'price_cents' => $priceCents,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    expect(DB::table('products')->orderBy('price_cents')->pluck('price_cents')->map(fn ($value) => (int) $value)->all())
        ->toBe([1, 9999999999]);
});

it('rejects an invalid price update at the database level without partially changing stored fields', function () {
    $product = Product::factory()->create([
        'name' => 'Original',
        'description' => 'Original description',
        'price_cents' => 123456,
    ]);

    expectProductSqlState('23514', fn () => DB::table('products')
        ->where('id', $product->id)
        ->update([
            'name' => 'Modificado',
            'description' => 'Descripción modificada',
            'price_cents' => 0,
            'updated_at' => now(),
        ]));

    expect(DB::table('products')->where('id', $product->id)->first())->toMatchObject([
        'name' => 'Original',
        'description' => 'Original description',
        'price_cents' => 123456,
    ]);
});
