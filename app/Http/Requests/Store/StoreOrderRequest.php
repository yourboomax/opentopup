<?php

namespace App\Http\Requests\Store;

use App\Actions\Orders\QuoteOrder;
use App\Exceptions\PromoCodeException;
use App\Models\PaymentMethod;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
{
    private ?Product $product = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * The product from the URL. Inactive products 404 before validation.
     */
    public function product(): Product
    {
        return $this->product ??= Product::query()->active()->whereSlug((string) $this->route('slug'))->firstOrFail();
    }

    protected function prepareForValidation(): void
    {
        $account = $this->input('account');

        $this->merge([
            'contact_phone' => filled($this->input('contact_phone')) ? preg_replace('/[\s().-]/', '', (string) $this->input('contact_phone')) : null,
            'contact_email' => filled($this->input('contact_email')) ? trim((string) $this->input('contact_email')) : null,
            'promo_code' => filled($this->input('promo_code')) ? trim((string) $this->input('promo_code')) : null,
            'account' => is_array($account) ? array_map(fn ($value) => is_string($value) ? trim($value) : $value, $account) : $account,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $fields = $this->product()->account_fields;
        $keys = array_column($fields->fields(), 'key');

        return [
            'denomination_id' => [
                'required',
                'integer',
                Rule::exists('denominations', 'id')
                    ->where('product_id', $this->product()->id)
                    ->where('is_active', true),
            ],
            'payment_method_id' => [
                'required',
                'integer',
                Rule::exists('payment_methods', 'id')->where('is_active', true),
            ],
            // Only the fields this product asks for are accepted.
            'account' => ['required', 'array:'.implode(',', $keys)],
            ...$fields->rules(),
            // Order updates go to the email. The number is for support only.
            'contact_email' => ['required', 'string', 'email:rfc', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'promo_code' => ['nullable', 'string', 'max:32'],
            // The total the buyer confirmed. A higher server total stops the order.
            'expected_total' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...$this->product()->account_fields->attributes(),
            'denomination_id' => __('item'),
            'payment_method_id' => __('payment method'),
            'contact_phone' => __('WhatsApp number'),
            'contact_email' => __('email'),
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
            'payment_method_id.required' => __('Pick a payment method.'),
        ];
    }

    /**
     * The promo code, and the limits some methods have (QRIS up to 10
     * million, convenience stores from 10 thousand), checked against the
     * real price after any flash sale and discount.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['denomination_id', 'payment_method_id', 'contact_email', 'contact_phone', 'promo_code'])) {
                    return;
                }

                $denomination = $this->product()->denominations()->findOrFail($this->integer('denomination_id'));
                $method = PaymentMethod::query()->findOrFail($this->integer('payment_method_id'));

                try {
                    $quote = app(QuoteOrder::class)->handle(
                        $denomination,
                        $method,
                        $this->input('promo_code'),
                        $this->input('contact_email'),
                        $this->input('contact_phone'),
                    );
                } catch (PromoCodeException $e) {
                    $validator->errors()->add('promo_code', $e->getMessage());

                    return;
                }

                if (! $method->accepts($quote->subtotal())) {
                    $validator->errors()->add('payment_method_id', __('This payment method is not available for this amount.'));
                }
            },
        ];
    }
}
