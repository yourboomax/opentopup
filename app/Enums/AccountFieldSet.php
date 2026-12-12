<?php

namespace App\Enums;

use Illuminate\Validation\Rule;

/**
 * Which details a buyer must type for a product (game ID, phone number,
 * meter number and so on).
 *
 * Presets live in code instead of free-form JSON in the database so every
 * field always has a strict validation rule. Add a case here to support a
 * new kind of product.
 */
enum AccountFieldSet: string
{
    case GameId = 'game_id';
    case GameIdZone = 'game_id_zone';
    case GameIdServer = 'game_id_server';
    case Username = 'username';
    case Phone = 'phone';
    case PlnMeter = 'pln_meter';
    case Email = 'email';

    // Looser presets for supplier catalogs (Omnisaku and similar), where
    // some games use letters in IDs or server codes such as os_asia.
    case PlayerId = 'player_id';
    case PlayerIdZone = 'player_id_zone';
    case PlayerIdServerCode = 'player_id_server_code';
    case CustomerNumber = 'customer_number';

    private const SERVERS = ['Asia', 'America', 'Europe', 'TW, HK, MO'];

    public function label(): string
    {
        return match ($this) {
            self::GameId => 'User ID',
            self::GameIdZone => 'User ID + Zone ID',
            self::GameIdServer => 'User ID + Server',
            self::Username => 'Username',
            self::Phone => 'Phone number',
            self::PlnMeter => 'PLN meter number',
            self::Email => 'Email address',
            self::PlayerId => 'Player ID (letters allowed)',
            self::PlayerIdZone => 'Player ID + Zone ID (letters allowed)',
            self::PlayerIdServerCode => 'Player ID + server code',
            self::CustomerNumber => 'Customer number (6 to 20 digits)',
        };
    }

    /**
     * Field definitions sent to the storefront form.
     *
     * @return list<array{key: string, label: string, placeholder: string, inputmode: string, options: list<string>|null}>
     */
    public function fields(): array
    {
        $userId = $this->field('user_id', __('User ID'), '12345678', 'numeric');

        return match ($this) {
            self::GameId => [$userId],
            self::GameIdZone => [$userId, $this->field('zone_id', __('Zone ID'), '1234', 'numeric')],
            self::GameIdServer => [
                $userId,
                $this->field('server', __('Server'), __('Choose server'), 'text', self::SERVERS),
            ],
            self::Username => [$this->field('username', __('Username'), 'player_one', 'text')],
            self::Phone => [$this->field('phone', __('Phone number'), '081234567890', 'tel')],
            self::PlnMeter => [$this->field('meter', __('Meter number'), '12345678901', 'numeric')],
            self::Email => [$this->field('email', __('Email address'), 'you@example.com', 'email')],
            self::PlayerId => [$this->field('user_id', __('User ID'), '123456789', 'text')],
            self::PlayerIdZone => [
                $this->field('user_id', __('User ID'), '123456789', 'text'),
                $this->field('zone_id', __('Zone ID'), '1234', 'text'),
            ],
            self::PlayerIdServerCode => [
                $this->field('user_id', __('User ID'), '123456789', 'text'),
                $this->field('server', __('Server'), 'os_asia', 'text'),
            ],
            self::CustomerNumber => [$this->field('customer_no', __('Customer number'), '081234567890', 'numeric')],
        };
    }

    /**
     * Validation rules keyed by "account.{field}".
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return match ($this) {
            self::GameId => [
                'account.user_id' => ['required', 'string', 'regex:/^[0-9]{4,20}$/'],
            ],
            self::GameIdZone => [
                'account.user_id' => ['required', 'string', 'regex:/^[0-9]{4,20}$/'],
                'account.zone_id' => ['required', 'string', 'regex:/^[0-9]{1,8}$/'],
            ],
            self::GameIdServer => [
                'account.user_id' => ['required', 'string', 'regex:/^[0-9]{4,20}$/'],
                'account.server' => ['required', 'string', Rule::in(self::SERVERS)],
            ],
            self::Username => [
                // Allows Riot IDs such as "Player One#SEA".
                'account.username' => ['required', 'string', 'regex:/^[A-Za-z0-9_.# ]{3,32}$/'],
            ],
            self::Phone => [
                'account.phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            ],
            self::PlnMeter => [
                'account.meter' => ['required', 'string', 'regex:/^[0-9]{11,12}$/'],
            ],
            self::Email => [
                'account.email' => ['required', 'string', 'email:rfc', 'max:120'],
            ],
            self::PlayerId => [
                'account.user_id' => ['required', 'string', 'regex:/^[A-Za-z0-9#._\-]{2,64}$/'],
            ],
            self::PlayerIdZone => [
                'account.user_id' => ['required', 'string', 'regex:/^[A-Za-z0-9#._\-]{2,64}$/'],
                'account.zone_id' => ['required', 'string', 'regex:/^[A-Za-z0-9._\-]{1,32}$/'],
            ],
            self::PlayerIdServerCode => [
                'account.user_id' => ['required', 'string', 'regex:/^[A-Za-z0-9#._\-]{2,64}$/'],
                'account.server' => ['required', 'string', 'regex:/^[A-Za-z0-9._\-]{1,32}$/'],
            ],
            self::CustomerNumber => [
                'account.customer_no' => ['required', 'string', 'regex:/^[0-9]{6,20}$/'],
            ],
        };
    }

    /**
     * Human names for validation messages, so errors read "Zone ID" rather
     * than "account.zone id".
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $names = [];

        foreach ($this->fields() as $field) {
            $names['account.'.$field['key']] = $field['label'];
        }

        return $names;
    }

    /**
     * Game accounts have a nickname that a checker can look up. Phone
     * numbers, meters and emails do not.
     */
    public function hasNickname(): bool
    {
        return in_array($this, [
            self::GameId, self::GameIdZone, self::GameIdServer, self::Username,
            self::PlayerId, self::PlayerIdZone, self::PlayerIdServerCode,
        ], true);
    }

    /**
     * The single "customer number" string most suppliers expect, for example
     * Mobile Legends wants user ID and zone ID glued together.
     *
     * @param  array<string, string>  $account
     */
    public function customerNumber(array $account): string
    {
        return match ($this) {
            self::GameIdZone, self::PlayerIdZone => ($account['user_id'] ?? '').($account['zone_id'] ?? ''),
            self::GameId, self::GameIdServer, self::PlayerId, self::PlayerIdServerCode => $account['user_id'] ?? '',
            self::CustomerNumber => $account['customer_no'] ?? '',
            self::Username => $account['username'] ?? '',
            self::Phone => $account['phone'] ?? '',
            self::PlnMeter => $account['meter'] ?? '',
            self::Email => $account['email'] ?? '',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $set) => ['value' => $set->value, 'label' => $set->label()],
            self::cases(),
        );
    }

    /**
     * @param  list<string>|null  $options
     * @return array{key: string, label: string, placeholder: string, inputmode: string, options: list<string>|null}
     */
    private function field(string $key, string $label, string $placeholder, string $inputmode, ?array $options = null): array
    {
        return compact('key', 'label', 'placeholder', 'inputmode', 'options');
    }
}
