<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Accepts a path inside the store ("topup/valorant") or a full http(s) URL.
 * Rejects javascript:, data: and protocol relative "//evil.example" links
 * that would turn a banner into an XSS or open redirect.
 */
class SafeLink implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail(__('The :attribute must be a link.'));

            return;
        }

        $isUrl = filter_var($value, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $value) === 1;
        $isPath = preg_match('#^/?(?!/)[A-Za-z0-9/_\-.?=&%]*$#', $value) === 1;

        if (! $isUrl && ! $isPath) {
            $fail(__('The :attribute must be a path like topup/valorant or a full https:// link.'));
        }
    }
}
