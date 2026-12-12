<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;

/**
 * The small amount added to a manual transfer so it can be told apart.
 */
class PickUniqueCode
{
    private const SPREAD = 20;

    /**
     * A code that no other unpaid order ends up on, whatever its own base
     * amount was, so each expected transfer total is different.
     */
    public function handle(int $baseTotal): int
    {
        $max = (int) config('store.unique_code_max');

        if ($max < 1) {
            return 0;
        }

        $taken = Order::query()
            ->where('status', OrderStatus::Pending)
            ->whereBetween('total', [$baseTotal + 1, $baseTotal + $max])
            ->pluck('total')
            ->map(fn (int $total) => $total - $baseTotal)
            ->all();

        $free = array_values(array_diff(range(1, $max), $taken));

        // Only when every code of this amount is waiting at once.
        if ($free === []) {
            return random_int(1, $max);
        }

        // One of the lowest free codes, so a cheap item does not get
        // hundreds of rupiah added. Picking among a few, not always the
        // lowest, keeps two checkouts at the same moment apart.
        $lowest = array_slice($free, 0, self::SPREAD);

        return $lowest[array_rand($lowest)];
    }
}
