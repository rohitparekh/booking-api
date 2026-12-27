<?php

use App\Services\InvoiceIssuer;

it('works out tax in whole cents', function (int $subtotal, int $percent, int $expected) {
    expect(InvoiceIssuer::tax($subtotal, $percent))->toBe($expected);
})->with([
    'a round amount' => [5000, 20, 1000],
    'no tax' => [5000, 0, 0],
    'rounds down below half a cent' => [1002, 20, 200],
    'rounds half a cent up' => [1050, 5, 53],
    'nothing to pay' => [0, 20, 0],
]);
