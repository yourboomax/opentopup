<?php

namespace App\Fulfillment\Providers;

use App\Enums\AccountFieldSet;
use App\Exceptions\InvalidWebhookSignature;
use App\Fulfillment\Contracts\FulfillmentProvider;
use App\Fulfillment\FulfillmentResult;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Pretends to deliver instantly so a fresh install has a complete flow.
 * Accounts ending with the configured fail suffix are rejected on purpose.
 */
class DemoProvider implements FulfillmentProvider
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(private array $config = []) {}

    public function purchase(Order $order): FulfillmentResult
    {
        $suffix = (string) ($this->config['fail_suffix'] ?? '');

        // The main ID (user ID, phone, meter) decides, like the demo checker.
        $mainId = (string) Arr::first($order->account_data ?? []);

        if ($suffix !== '' && Str::endsWith($mainId, $suffix)) {
            return FulfillmentResult::failed(__('The demo provider rejects accounts ending with :suffix.', ['suffix' => $suffix]));
        }

        return FulfillmentResult::success(
            serialNumber: $this->serialFor($order),
            reference: 'DEMO-'.Str::upper(Str::random(10)),
            message: __('Delivered by the demo provider.'),
        );
    }

    public function checkStatus(Order $order): FulfillmentResult
    {
        return $this->purchase($order);
    }

    public function parseWebhook(Request $request): FulfillmentResult
    {
        throw new InvalidWebhookSignature('The demo provider does not send webhooks.');
    }

    /**
     * PLN orders get a 20 digit token like a real one, so the invoice page
     * can show how tokens look.
     */
    private function serialFor(Order $order): string
    {
        if ($order->product?->account_fields === AccountFieldSet::PlnMeter) {
            $digits = implode('', array_map(fn () => random_int(0, 9), range(1, 20)));

            return implode('-', str_split($digits, 4));
        }

        return 'SN'.now()->format('ymd').Str::upper(Str::random(8));
    }
}
