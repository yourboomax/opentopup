<?php

namespace App\AccountCheck;

use App\AccountCheck\Checkers\DemoChecker;
use App\AccountCheck\Checkers\OmnisakuChecker;
use App\AccountCheck\Contracts\AccountChecker;
use App\Integrations\Omnisaku\OmnisakuClient;
use App\Models\Product;
use Illuminate\Support\Manager;

/**
 * Resolves the configured account checker. Add your own from a service
 * provider:
 *
 *     app(AccountCheckManager::class)->extend('mychecker', fn () => new MyChecker(...));
 */
class AccountCheckManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return $this->config->get('account_check.default', 'demo');
    }

    public function enabled(): bool
    {
        return $this->getDefaultDriver() !== 'none';
    }

    /**
     * Only game style accounts have a nickname to look up.
     */
    public function supports(Product $product): bool
    {
        return $this->enabled() && $product->account_fields->hasNickname();
    }

    public function checker(): AccountChecker
    {
        return $this->driver();
    }

    protected function createOmnisakuDriver(): AccountChecker
    {
        return new OmnisakuChecker(OmnisakuClient::fromConfig());
    }

    protected function createDemoDriver(): AccountChecker
    {
        return new DemoChecker($this->config->get('account_check.checkers.demo', []));
    }
}
