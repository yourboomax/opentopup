<?php

namespace App\WhatsApp;

use App\WhatsApp\Contracts\WhatsAppSender;
use App\WhatsApp\Senders\FonnteSender;
use App\WhatsApp\Senders\LogSender;
use Illuminate\Support\Manager;

/**
 * Resolves WhatsApp senders by name ("log", "fonnte", ...).
 *
 * Register another gateway from a service provider:
 *
 *     app(WhatsAppManager::class)->extend('wablas', fn () => new WablasSender(...));
 */
class WhatsAppManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return (string) $this->config->get('whatsapp.driver', 'log');
    }

    public function enabled(): bool
    {
        return $this->getDefaultDriver() !== 'none';
    }

    public function sender(?string $name = null): WhatsAppSender
    {
        return $this->driver($name);
    }

    protected function createLogDriver(): WhatsAppSender
    {
        return new LogSender;
    }

    protected function createFonnteDriver(): WhatsAppSender
    {
        return new FonnteSender([
            ...$this->config->get('whatsapp.drivers.fonnte', []),
            'timeout' => $this->config->get('whatsapp.timeout'),
        ]);
    }
}
