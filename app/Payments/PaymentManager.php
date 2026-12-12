<?php

namespace App\Payments;

use App\Payments\Contracts\PaymentGateway;
use App\Payments\Gateways\DuitkuGateway;
use App\Payments\Gateways\ManualGateway;
use App\Payments\Gateways\MidtransGateway;
use App\Payments\Gateways\TripayGateway;
use Illuminate\Support\Manager;

/**
 * Resolves payment gateway drivers by name ("manual", "tripay", ...).
 *
 * Third party drivers can be added from a service provider:
 *
 *     app(PaymentManager::class)->extend('xendit', fn () => new XenditGateway(...));
 *
 * and listed in config/payment.php so the admin panel offers them.
 */
class PaymentManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return 'manual';
    }

    public function gateway(string $name): PaymentGateway
    {
        return $this->driver($name);
    }

    /**
     * Driver names and labels for the admin panel.
     *
     * @return array<string, string>
     */
    public function labels(): array
    {
        return collect($this->config->get('payment.gateways', []))
            ->map(fn (array $gateway, string $name) => $gateway['label'] ?? $name)
            ->all();
    }

    protected function createManualDriver(): PaymentGateway
    {
        return new ManualGateway;
    }

    protected function createTripayDriver(): PaymentGateway
    {
        return new TripayGateway($this->settingsFor('tripay'));
    }

    protected function createMidtransDriver(): PaymentGateway
    {
        return new MidtransGateway($this->settingsFor('midtrans'));
    }

    protected function createDuitkuDriver(): PaymentGateway
    {
        return new DuitkuGateway($this->settingsFor('duitku'));
    }

    /**
     * @return array<string, mixed>
     */
    private function settingsFor(string $gateway): array
    {
        return [
            ...$this->config->get("payment.gateways.{$gateway}", []),
            'timeout' => $this->config->get('payment.timeout'),
        ];
    }
}
