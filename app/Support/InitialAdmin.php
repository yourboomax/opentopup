<?php

namespace App\Support;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Str;

/**
 * The admin account the database seeder creates, and whether its login may
 * be printed on the admin login page of a demo store.
 */
final class InitialAdmin
{
    public const LOCAL_PASSWORD = 'password';

    public function __construct(private Repository $config, private Application $app) {}

    public function email(): string
    {
        return (string) $this->config->get('store.admin.email');
    }

    public function configured(): bool
    {
        return filled($this->config->get('store.admin.password'));
    }

    /**
     * Production draws a new random password on every call, so call this
     * once and keep the result.
     */
    public function password(): string
    {
        if ($this->configured()) {
            return (string) $this->config->get('store.admin.password');
        }

        return $this->app->isProduction() ? Str::password(24, symbols: false) : self::LOCAL_PASSWORD;
    }

    /**
     * Only the well known local login is ever shown. A configured or random
     * password stays secret even when demo mode is on.
     *
     * @return array{email: string, password: string}|null
     */
    public function demoLogin(): ?array
    {
        $usesLocalPassword = ! $this->configured() && ! $this->app->isProduction();

        return $this->config->get('store.demo_mode') && $usesLocalPassword
            ? ['email' => $this->email(), 'password' => self::LOCAL_PASSWORD]
            : null;
    }
}
