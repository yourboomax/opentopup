<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Waiting for payment'),
            self::Paid => __('Paid'),
            self::Processing => __('Processing'),
            self::Completed => __('Completed'),
            self::Failed => __('Failed'),
            self::Expired => __('Expired'),
            self::Cancelled => __('Cancelled'),
            self::Refunded => __('Refunded'),
        };
    }

    /**
     * The statuses an order may move to from here. Keeping this list
     * explicit stops an admin (or a replayed webhook) from, say, turning a
     * refunded order back into a completed one.
     *
     * @return list<self>
     */
    public function transitions(): array
    {
        return match ($this) {
            self::Pending => [self::Paid, self::Expired, self::Cancelled],
            self::Paid => [self::Processing, self::Completed, self::Failed, self::Refunded],
            self::Processing => [self::Completed, self::Failed],
            self::Failed => [self::Processing, self::Completed, self::Refunded],
            self::Completed => [self::Refunded],
            // A late transfer can still be confirmed by hand.
            self::Expired => [self::Paid],
            self::Cancelled, self::Refunded => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->transitions(), true);
    }

    public function isAwaitingPayment(): bool
    {
        return $this === self::Pending;
    }

    /**
     * Statuses that mean money was received, used for revenue numbers.
     *
     * @return list<self>
     */
    public static function paidStatuses(): array
    {
        return [self::Paid, self::Processing, self::Completed];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $status) => ['value' => $status->value, 'label' => $status->label()],
            self::cases(),
        );
    }
}
