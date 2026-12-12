<?php

namespace App\Fulfillment;

use App\Fulfillment\Contracts\FulfillmentProvider;
use App\Fulfillment\Providers\DemoProvider;
use App\Fulfillment\Providers\DigiflazzProvider;
use App\Fulfillment\Providers\OmnisakuProvider;
use App\Integrations\Omnisaku\OmnisakuClient;
use Illuminate\Support\Manager;

/**
 * Resolves fulfillment providers by name ("demo", "digiflazz", ...).
 *
 * Register your own from a service provider:
 *
 *     app(FulfillmentManager::class)->extend('vipreseller', fn () => new VipResellerProvider(...));
 */
class FulfillmentManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return $this->config->get('fulfillment.default', 'demo');
    }

    public function provider(string $name): FulfillmentProvider
    {
        return $this->driver($name);
    }

    /**
     * @return array<string, string>
     */
    public function labels(): array
    {
        return collect($this->config->get('fulfillment.providers', []))
            ->map(fn (array $provider, string $name) => $provider['label'] ?? $name)
            ->all();
    }

    protected function createDemoDriver(): FulfillmentProvider
    {
        return new DemoProvider($this->config->get('fulfillment.providers.demo', []));
    }

    protected function createOmnisakuDriver(): FulfillmentProvider
    {
        return new OmnisakuProvider(
            OmnisakuClient::fromConfig(),
            $this->config->get('fulfillment.providers.omnisaku.webhook_secret'),
        );
    }

    protected function createDigiflazzDriver(): FulfillmentProvider
    {
        return new DigiflazzProvider([
            ...$this->config->get('fulfillment.providers.digiflazz', []),
            'timeout' => $this->config->get('fulfillment.timeout'),
        ]);
    }
}
