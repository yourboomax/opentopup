<?php

namespace App\Http\Requests\Store;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;

class CheckAccountRequest extends FormRequest
{
    private ?Product $product = null;

    public function authorize(): bool
    {
        return true;
    }

    public function product(): Product
    {
        return $this->product ??= Product::query()->active()->whereSlug((string) $this->route('slug'))->firstOrFail();
    }

    /**
     * Same field rules as checkout, so the checker never receives input the
     * order form would reject.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $fields = $this->product()->account_fields;

        return [
            'account' => ['required', 'array:'.implode(',', array_column($fields->fields(), 'key'))],
            ...$fields->rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->product()->account_fields->attributes();
    }
}
