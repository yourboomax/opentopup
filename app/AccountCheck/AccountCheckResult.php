<?php

namespace App\AccountCheck;

final readonly class AccountCheckResult
{
    public function __construct(
        public bool $found,
        public ?string $nickname = null,
        public ?string $message = null,
    ) {}

    public static function found(string $nickname): self
    {
        return new self(true, $nickname);
    }

    public static function notFound(?string $message = null): self
    {
        return new self(false, null, $message ?? __('We could not find this account. Check the ID and try again.'));
    }

    /**
     * @return array{found: bool, nickname: string|null, message: string|null}
     */
    public function toArray(): array
    {
        return ['found' => $this->found, 'nickname' => $this->nickname, 'message' => $this->message];
    }
}
