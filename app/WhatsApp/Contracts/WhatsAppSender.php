<?php

namespace App\WhatsApp\Contracts;

use App\WhatsApp\WhatsAppException;

interface WhatsAppSender
{
    /**
     * @param  string  $phone  international format without "+", e.g. 6281234567890
     *
     * @throws WhatsAppException when the message was not accepted
     */
    public function send(string $phone, string $message): void;
}
