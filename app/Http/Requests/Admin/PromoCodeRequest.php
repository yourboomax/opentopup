<?php

namespace App\Http\Requests\Admin;

use App\Enums\PromoType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PromoCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        // Stored upper case, so uniqueness is checked the same way.
        $this->merge(['code' => Str::upper(trim((string) $this->input('code')))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:32', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('promo_codes', 'code')->ignore($this->route('promo_code'))],
            'description' => ['nullable', 'string', 'max:160'],
            'type' => ['required', Rule::enum(PromoType::class)],
            'value' => ['required', 'integer', 'min:1', Rule::when($this->input('type') === PromoType::Percent->value, 'max:100', 'max:100000000')],
            'max_discount' => ['nullable', 'integer', 'min:1'],
            'min_purchase' => ['required', 'integer', 'min:0'],
            'quota' => ['nullable', 'integer', 'min:1'],
            'per_buyer_limit' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => __('Use letters, numbers, dashes and underscores only.'),
        ];
    }
}
