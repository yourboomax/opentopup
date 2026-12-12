<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'site_name' => ['required', 'string', 'max:60'],
            'tagline' => ['nullable', 'string', 'max:120'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'remove_logo' => ['boolean'],
            // Printed inside a <style> tag, so only strict hex values pass.
            'primary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'support_email' => ['nullable', 'email:rfc', 'max:120'],
            'support_whatsapp' => ['nullable', 'regex:/^62[0-9]{8,13}$/'],
            'instagram' => ['nullable', 'regex:/^[A-Za-z0-9._]{1,30}$/'],
            'tiktok' => ['nullable', 'regex:/^[A-Za-z0-9._]{1,30}$/'],
            'announcement' => ['nullable', 'string', 'max:200'],
            'footer_note' => ['nullable', 'string', 'max:300'],
            // One or more addresses, separated by commas.
            'alert_email' => ['nullable', 'string', 'max:300', function (string $attribute, mixed $value, Closure $fail) {
                foreach (array_filter(array_map('trim', explode(',', (string) $value))) as $email) {
                    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                        $fail(__(':email is not a valid email address.', ['email' => $email]));
                    }
                }
            }],
            'alert_new_manual' => ['boolean'],
            'alert_paid' => ['boolean'],
            'alert_failed' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'support_whatsapp.regex' => 'Use the international format without +, for example 6281234567890.',
        ];
    }
}
