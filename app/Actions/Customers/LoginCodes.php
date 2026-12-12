<?php

namespace App\Actions\Customers;

use App\Exceptions\LoginCodeException;
use App\Mail\LoginCodeMail;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Passwordless sign in for buyers: a six digit code sent by email.
 *
 * Only an HMAC of the code is kept, for ten minutes, and five wrong tries
 * burn it. Sending is rate limited per email and per IP in the routes.
 */
class LoginCodes
{
    public const MINUTES_VALID = 10;

    public const MAX_ATTEMPTS = 5;

    /**
     * @throws \Throwable when the mail server refuses the message
     */
    public function send(string $email): void
    {
        $email = $this->normalize($email);
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put($this->key($email), ['hash' => $this->hash($email, $code), 'attempts' => 0], now()->addMinutes(self::MINUTES_VALID));

        Mail::to($email)->send(new LoginCodeMail($code));
    }

    /**
     * Signs up on first use. A verified email also claims the guest orders
     * placed with it, so they show up in the order history.
     *
     * @throws LoginCodeException
     */
    public function verify(string $email, string $code): Customer
    {
        $email = $this->normalize($email);
        $key = $this->key($email);
        $stored = Cache::get($key);

        if (! is_array($stored) || $stored['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget($key);

            throw LoginCodeException::expired();
        }

        if (! hash_equals($stored['hash'], $this->hash($email, $code))) {
            Cache::put($key, [...$stored, 'attempts' => $stored['attempts'] + 1], now()->addMinutes(self::MINUTES_VALID));

            throw LoginCodeException::invalid();
        }

        Cache::forget($key);

        return DB::transaction(function () use ($email) {
            $customer = Customer::query()->firstOrCreate(['email' => $email]);
            $customer->forceFill(['last_login_at' => now()])->save();

            Order::query()
                ->whereNull('customer_id')
                ->whereRaw('LOWER(contact_email) = ?', [$email])
                ->update(['customer_id' => $customer->id]);

            return $customer;
        });
    }

    private function normalize(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    private function key(string $email): string
    {
        return 'login-code:'.hash('sha256', $email);
    }

    private function hash(string $email, string $code): string
    {
        return hash_hmac('sha256', $email.'|'.$code, (string) config('app.key'));
    }
}
