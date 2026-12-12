<?php

use App\Enums\OrderStatus;
use App\Models\PaymentMethod;
use App\Rules\SafeLink;
use App\Support\InvoiceNumber;
use App\Support\Mask;
use Illuminate\Support\Facades\Validator;

it('rounds payment fees up with integer math', function (int $flat, float $percent, int $amount, int $fee) {
    $method = new PaymentMethod(['fee_flat' => $flat, 'fee_percent' => $percent]);

    expect($method->feeFor($amount))->toBe($fee);
})->with([
    [0, 0.7, 100000, 700],
    [0, 0.7, 23900, 168],
    [4250, 0, 50000, 4250],
    [1000, 2.5, 10001, 1251],
    [0, 0, 99999, 0],
]);

it('allows only forward order status transitions', function () {
    expect(OrderStatus::Pending->canTransitionTo(OrderStatus::Paid))->toBeTrue()
        ->and(OrderStatus::Refunded->canTransitionTo(OrderStatus::Completed))->toBeFalse()
        ->and(OrderStatus::Completed->canTransitionTo(OrderStatus::Pending))->toBeFalse()
        ->and(OrderStatus::Expired->canTransitionTo(OrderStatus::Paid))->toBeTrue();
});

it('normalises invoice numbers typed by buyers', function () {
    expect(InvoiceNumber::normalize(' ot-261213-k7qx9p2m '))->toBe('OT-261213-K7QX9P2M')
        ->and(InvoiceNumber::normalize("OT-1'; DROP TABLE orders"))->toBe('OT-1DROPTABLEORDERS');
});

it('masks contact details', function () {
    expect(Mask::phone('081234567890'))->toBe('0812*****890')
        ->and(Mask::email('buyer@example.com'))->toBe('bu***@example.com');
});

it('accepts safe banner links only', function (string $link, bool $valid) {
    expect(Validator::make(['link' => $link], ['link' => [new SafeLink]])->passes())->toBe($valid);
})->with([
    ['topup/valorant', true],
    ['/topup/valorant', true],
    ['https://example.com/promo', true],
    ['javascript:alert(1)', false],
    ['//evil.example', false],
    ['JAVASCRIPT:alert(1)', false],
]);
