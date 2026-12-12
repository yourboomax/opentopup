<?php

namespace App\AccountCheck\Checkers;

use App\AccountCheck\AccountCheckResult;
use App\AccountCheck\Contracts\AccountChecker;
use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Makes up a stable nickname from the ID, so the same ID always shows the
 * same name in the demo. Never use it on a real store.
 */
class DemoChecker implements AccountChecker
{
    private const NAMES = ['Shadow', 'Nova', 'Raven', 'Blaze', 'Kitsune', 'Zephyr', 'Ember', 'Sakura', 'Titan', 'Luna'];

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(private array $config = []) {}

    public function check(Product $product, array $account): AccountCheckResult
    {
        $id = (string) ($account['user_id'] ?? $account['username'] ?? '');
        $suffix = (string) ($this->config['missing_suffix'] ?? '');

        if ($id === '' || ($suffix !== '' && Str::endsWith($id, $suffix))) {
            return AccountCheckResult::notFound();
        }

        $hash = crc32($id.'|'.($account['zone_id'] ?? $account['server'] ?? ''));

        return AccountCheckResult::found(self::NAMES[$hash % count(self::NAMES)].' '.substr((string) $hash, -3));
    }
}
