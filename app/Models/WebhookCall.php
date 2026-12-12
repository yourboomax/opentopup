<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Raw log of every incoming webhook, valid or not. Invaluable when a
 * gateway says "we sent it" and the order still says pending.
 */
class WebhookCall extends Model
{
    protected $fillable = [
        'type',
        'driver',
        'order_id',
        'signature_valid',
        'processed',
        'error',
        'payload',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'signature_valid' => 'boolean',
            'processed' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
