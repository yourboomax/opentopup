<?php

namespace App\Jobs;

use App\Enums\AdminAlert;
use App\Enums\OrderStatus;
use App\Mail\AdminAlertMail;
use App\Models\Order;
use App\Models\User;
use App\Support\StoreSettings;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendAdminAlert implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $orderId, public AdminAlert $alert) {}

    /**
     * Queued after the surrounding transaction commits, like the buyer
     * updates, and only for alerts switched on in Admin > Settings.
     */
    public static function dispatchFor(Order $order, OrderStatus $status): void
    {
        $alert = AdminAlert::for($order, $status);

        if ($alert === null || ! app(StoreSettings::class)->enabled($alert->setting())) {
            return;
        }

        static::dispatch($order->id, $alert)->afterCommit();
    }

    /**
     * The addresses from Admin > Settings, or every admin account.
     *
     * @return list<string>
     */
    public static function recipients(): array
    {
        $configured = array_values(array_filter(array_map('trim', explode(',', (string) app(StoreSettings::class)->get('alert_email')))));

        return $configured !== [] ? $configured : User::query()->where('is_admin', true)->pluck('email')->all();
    }

    public function handle(): void
    {
        $order = Order::query()->with('product')->find($this->orderId);
        $recipients = self::recipients();

        if ($order === null || $recipients === []) {
            return;
        }

        // An alert must never break the checkout or webhook that caused it.
        try {
            Mail::to($recipients)->send(new AdminAlertMail($order, $this->alert));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
