<?php

namespace App\AccountCheck\Contracts;

use App\AccountCheck\AccountCheckResult;
use App\Models\Product;

/**
 * Looks up a game account before checkout. Implementations call whatever
 * nickname lookup service the store owner subscribes to.
 */
interface AccountChecker
{
    /**
     * @param  array<string, string>  $account  validated fields, for example user_id and zone_id
     */
    public function check(Product $product, array $account): AccountCheckResult;
}
