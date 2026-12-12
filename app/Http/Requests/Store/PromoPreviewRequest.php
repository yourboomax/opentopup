<?php

namespace App\Http\Requests\Store;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PromoPreviewRequest extends FormRequest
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
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'denomination_id' => [
                'required',
                'integer',
                Rule::exists('denominations', 'id')
                    ->where('product_id', $this->product()->id)
                    ->where('is_active', true),
            ],
            'promo_code' => ['required', 'string', 'max:32'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'denomination_id' => __('item'),
            'promo_code' => __('promo code'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'denomination_id.required' => __('Pick an item first.'),
        ];
    }
}
