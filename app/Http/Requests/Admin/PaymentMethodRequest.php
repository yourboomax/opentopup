<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentGroup;
use App\Payments\PaymentManager;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PaymentMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => Str::slug((string) ($this->input('code') ?: $this->input('name'))),
            // Gateways bill the exact amount themselves, only manual transfers need a code.
            'unique_code' => $this->input('gateway') === 'manual' && $this->boolean('unique_code'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'code' => ['required', 'alpha_dash', 'max:40', Rule::unique('payment_methods', 'code')->ignore($this->route('payment_method'))],
            'group' => ['required', Rule::enum(PaymentGroup::class)],
            'gateway' => ['required', Rule::in(array_keys(app(PaymentManager::class)->labels()))],
            'gateway_code' => ['nullable', 'required_unless:gateway,manual', 'string', 'max:60'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'remove_logo' => ['boolean'],
            'fee_flat' => ['required', 'integer', 'min:0', 'max:10000000'],
            'fee_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'min_amount' => ['required', 'integer', 'min:0'],
            'max_amount' => ['nullable', 'integer', 'gte:min_amount'],
            'account_number' => ['nullable', 'string', 'max:500'],
            'account_name' => ['nullable', 'string', 'max:120'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'unique_code' => ['boolean'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ];
    }
}
