<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PromoType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PromoCodeRequest;
use App\Models\Product;
use App\Models\PromoCode;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PromoCodeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/PromoCodes/Index', [
            'promos' => PromoCode::query()->with('product:id,name')->latest('id')->get()->map(fn (PromoCode $promo) => [
                ...$promo->only(['id', 'code', 'description', 'quota', 'used_count', 'is_active']),
                'label' => $promo->label(),
                'product' => $promo->product?->name,
                'starts_at' => $promo->starts_at?->toIso8601String(),
                'ends_at' => $promo->ends_at?->toIso8601String(),
            ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/PromoCodes/Form', $this->formOptions());
    }

    public function store(PromoCodeRequest $request): RedirectResponse
    {
        PromoCode::query()->create($request->validated());

        return to_route('admin.promo-codes.index')->with('success', 'Promo code created.');
    }

    public function edit(PromoCode $promoCode): Response
    {
        return Inertia::render('Admin/PromoCodes/Form', [
            ...$this->formOptions(),
            'promo' => [
                ...$promoCode->only(['id', 'code', 'description', 'value', 'max_discount', 'min_purchase', 'quota', 'used_count', 'per_buyer_limit', 'product_id', 'is_active']),
                'type' => $promoCode->type->value,
                // datetime-local inputs want the store's local time without an offset.
                'starts_at' => $promoCode->starts_at?->format('Y-m-d\TH:i'),
                'ends_at' => $promoCode->ends_at?->format('Y-m-d\TH:i'),
            ],
        ]);
    }

    public function update(PromoCodeRequest $request, PromoCode $promoCode): RedirectResponse
    {
        $promoCode->update($request->validated());

        return to_route('admin.promo-codes.index')->with('success', 'Promo code saved.');
    }

    /**
     * Orders keep their own copy of the code and discount, so history stays.
     */
    public function destroy(PromoCode $promoCode): RedirectResponse
    {
        $promoCode->delete();

        return back()->with('success', 'Promo code deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'types' => [
                ['value' => PromoType::Percent->value, 'label' => __('Percent')],
                ['value' => PromoType::Fixed->value, 'label' => __('Fixed amount')],
            ],
            'products' => Product::query()->ordered()->get(['id', 'name'])
                ->map(fn (Product $product) => ['value' => (string) $product->id, 'label' => $product->name]),
        ];
    }
}
