<?php

namespace App\Http\Requests\Store;

use App\Support\InvoiceNumber;
use Illuminate\Foundation\Http\FormRequest;

class LookupInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['invoice' => InvoiceNumber::normalize((string) $this->input('invoice'))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'invoice' => ['required', 'string', 'min:8', 'max:32'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['invoice' => __('invoice number')];
    }
}
