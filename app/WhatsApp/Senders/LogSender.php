<?php

namespace App\WhatsApp\Senders;

use App\WhatsApp\Contracts\WhatsAppSender;
use Illuminate\Support\Facades\Log;

class LogSender implements WhatsAppSender
{
    public function send(string $phone, string $message): void
    {
        Log::info("WhatsApp to {$phone}:\n{$message}");
    }
}
