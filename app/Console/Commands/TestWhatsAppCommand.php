<?php

namespace App\Console\Commands;

use App\Support\PhoneNumber;
use App\Support\StoreSettings;
use App\WhatsApp\WhatsAppException;
use App\WhatsApp\WhatsAppManager;
use Illuminate\Console\Command;

class TestWhatsAppCommand extends Command
{
    protected $signature = 'whatsapp:test {phone : WhatsApp number that gets the test, e.g. 081234567890}';

    protected $description = 'Send a test WhatsApp message with the configured driver';

    public function handle(WhatsAppManager $whatsapp, StoreSettings $settings): int
    {
        if (! $whatsapp->enabled()) {
            $this->error('WHATSAPP_DRIVER is "none", nothing to test.');

            return self::FAILURE;
        }

        $phone = PhoneNumber::normalize((string) $this->argument('phone'));

        try {
            $whatsapp->sender()->send($phone, __('Test message from :store. WhatsApp notifications work.', ['store' => $settings->siteName()]));
        } catch (WhatsAppException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Sent to {$phone} through \"{$whatsapp->getDefaultDriver()}\".");

        return self::SUCCESS;
    }
}
