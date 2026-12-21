<?php

use App\Support\UsdReferencePrice;

it('parses accepted unsigned decimal prices into exact integer cents', function (string $input, int $expectedCents) {
    expect(UsdReferencePrice::parse($input))->toBe($expectedCents);
})->with([
    'one cent' => ['0.01', 1],
    'whole' => ['1', 100],
    'one decimal' => ['1.5', 150],
    'two decimals' => ['1234.56', 123456],
    'leading zero cents' => ['1.05', 105],
    'maximum' => ['99999999.99', 9999999999],
    'leading zeros' => ['0001.50', 150],
]);

it('rejects invalid price formats and out-of-range values', function (string $input) {
    expect(UsdReferencePrice::parse($input))->toBeNull();
})->with([
    'empty' => '',
    'zero' => '0',
    'zero decimals' => '0.00',
    'negative' => '-1',
    'negative decimals' => '-0.01',
    'scientific' => '1e3',
    'comma' => '12,34',
    'thousands comma' => '1,234.56',
    'extra decimals' => '1.234',
    'over max extra decimals' => '99999999.991',
    'non-numeric' => 'abc',
    'over maximum' => '100000000',
    'over maximum decimals' => '100000000.00',
    'trailing dot' => '1.',
    'leading dot' => '.5',
    'leading plus' => '+1',
    'title' => '1.2.3',
    'leading space' => ' 1.00',
    'trailing space' => '1.00 ',
    'newline' => "1.00\n",
    'huge integer' => str_repeat('9', 50),
]);

it('formats integer cents as USD reference values with two decimal places', function (int $cents, string $expected) {
    expect(UsdReferencePrice::format($cents))->toBe($expected);
})->with([
    'one cent' => [1, '0.01'],
    'ten cents' => [10, '0.10'],
    'one dollar' => [100, '1.00'],
    'one fifty' => [150, '1.50'],
    'decimal' => [123456, '1234.56'],
    'maximum' => [9999999999, '99999999.99'],
]);

it('round-trips accepted decimal strings through integer cents', function (string $input) {
    $cents = UsdReferencePrice::parse($input);

    expect($cents)->not->toBeNull()
        ->and(UsdReferencePrice::parse(UsdReferencePrice::format($cents)))->toBe($cents);
})->with([
    '0.01',
    '1',
    '1.5',
    '1.05',
    '1234.56',
    '99999999.99',
]);
