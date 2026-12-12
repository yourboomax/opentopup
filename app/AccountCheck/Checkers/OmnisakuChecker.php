<?php

namespace App\AccountCheck\Checkers;

use App\AccountCheck\AccountCheckResult;
use App\AccountCheck\Contracts\AccountChecker;
use App\Integrations\Omnisaku\OmnisakuClient;
use App\Models\Product;
use Illuminate\Http\Client\ConnectionException;

/**
 * Nickname lookup through Omnisaku POST /nickname. Any variant of a game
 * identifies the game, the first active item of the product is used.
 */
class OmnisakuChecker implements AccountChecker
{
    public function __construct(private OmnisakuClient $client) {}

    public function check(Product $product, array $account): AccountCheckResult
    {
        $variant = $product->denominations()->active()->whereNotNull('sku')->ordered()->value('sku');

        if (! $this->client->configured() || $variant === null || ! ctype_digit((string) $variant)) {
            return $this->unavailable();
        }

        try {
            $response = $this->client->nickname([
                'variant_id' => (int) $variant,
                'target' => (string) ($account['user_id'] ?? $account['username'] ?? ''),
                'target_zone' => $account['zone_id'] ?? $account['server'] ?? null,
            ]);
        } catch (ConnectionException) {
            return $this->unavailable();
        }

        if ($response->successful() && filled($response->json('data.nickname'))) {
            return AccountCheckResult::found((string) $response->json('data.nickname'));
        }

        return match ($response->json('code')) {
            'account_not_found', 'invalid_target' => AccountCheckResult::notFound(),
            default => $this->unavailable(),
        };
    }

    /**
     * Unsupported games, provider hiccups or a catalog only key: the buyer
     * may still order, the ID just could not be confirmed.
     */
    private function unavailable(): AccountCheckResult
    {
        return new AccountCheckResult(false, null, __('ID check is not available for this game right now. You can still order.'));
    }
}
