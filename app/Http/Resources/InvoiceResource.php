<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Support\Mask;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The public view of an order, used on the invoice page. Internal notes,
 * IP address and provider details are left out on purpose.
 *
 * @mixin Order
 */
class InvoiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $fields = $this->product?->account_fields?->fields() ?? [];
        $labels = array_column($fields, 'label', 'key');

        return [
            'invoice' => $this->invoice,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'product' => [
                'name' => $this->product_name,
                'slug' => $this->product?->slug,
                'image_url' => $this->product?->image_url,
                'accent_color' => $this->product?->accent_color,
            ],
            'item' => $this->denomination_name,
            'payment_method' => $this->payment_method_name,
            'payment_group' => $this->paymentMethod?->group?->value,
            'gateway' => $this->gateway,
            'account' => collect($this->account_data)
                ->map(fn ($value, $key) => ['label' => $labels[$key] ?? $key, 'value' => (string) $value])
                ->values(),
            'contact_phone' => Mask::phone($this->contact_phone),
            'contact_email' => Mask::email($this->contact_email),
            'price' => $this->price,
            'discount' => $this->discount,
            'promo_code' => $this->promo_code,
            'flash_sale' => $this->flash_sale,
            'fee' => $this->fee,
            'unique_code' => $this->unique_code,
            'total' => $this->total,
            'payment' => $this->status === OrderStatus::Pending ? $this->payment_data : null,
            'serial_number' => $this->status === OrderStatus::Completed ? $this->serial_number : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'timeline' => $this->events
                ->filter(fn (OrderEvent $event) => $event->status !== null)
                ->map(fn (OrderEvent $event) => [
                    'id' => $event->id,
                    'status' => $event->status->value,
                    'label' => $event->status->label(),
                    'at' => $event->created_at?->toIso8601String(),
                ])
                ->values(),
        ];
    }
}
