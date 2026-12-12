<?php

namespace App\Mail;

use App\Actions\Customers\LoginCodes;
use App\Support\StoreSettings;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class LoginCodeMail extends Mailable
{
    public function __construct(public string $code) {}

    public function envelope(): Envelope
    {
        $store = app(StoreSettings::class)->siteName();

        return new Envelope(
            from: new Address((string) config('mail.from.address'), $store),
            subject: __(':code is your :store sign in code', ['code' => $this->code, 'store' => $store]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.login-code',
            text: 'mail.login-code-text',
            with: ['minutes' => LoginCodes::MINUTES_VALID],
        );
    }
}
