<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class DenominationRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'group_name' => ['nullable', 'string', 'max:80'],
            'sku' => ['nullable', 'string', 'max:60'],
            'price' => ['required', 'integer', 'min:1', 'max:100000000'],
            'original_price' => ['nullable', 'integer', 'gt:price', 'max:100000000'],
            'cost_price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'flash_price' => ['nullable', 'integer', 'min:1', 'lt:price'],
            'flash_starts_at' => ['nullable', 'required_with:flash_price', 'date'],
            'flash_ends_at' => ['nullable', 'required_with:flash_price', 'date', 'after:flash_starts_at'],
            'flash_stock' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ];
    }
}
