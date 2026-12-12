<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PaymentMethodRequest;
use App\Models\PaymentMethod;
use App\Payments\PaymentManager;
use App\Support\PublicImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class PaymentMethodController extends Controller
{
    public function __construct(private PaymentManager $payments) {}

    public function index(): Response
    {
        return Inertia::render('Admin/PaymentMethods/Index', [
            'methods' => PaymentMethod::query()->ordered()->get(),
            'gateways' => $this->payments->labels(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/PaymentMethods/Form', $this->formOptions());
    }

    public function store(PaymentMethodRequest $request): RedirectResponse
    {
        PaymentMethod::query()->create([
            ...Arr::except($request->validated(), ['logo', 'remove_logo']),
            'logo' => $request->hasFile('logo') ? PublicImage::store($request->file('logo'), 'payments') : null,
        ]);

        return redirect()->route('admin.payment-methods.index')->with('success', 'Payment method created.');
    }

    public function edit(PaymentMethod $paymentMethod): Response
    {
        return Inertia::render('Admin/PaymentMethods/Form', [
            ...$this->formOptions(),
            'method' => $paymentMethod,
        ]);
    }

    public function update(PaymentMethodRequest $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $logo = $request->boolean('remove_logo') ? null : $paymentMethod->logo;

        if ($request->boolean('remove_logo')) {
            PublicImage::delete($paymentMethod->logo);
        }

        $paymentMethod->update([
            ...Arr::except($request->validated(), ['logo', 'remove_logo']),
            'logo' => PublicImage::replace($request->file('logo'), $logo, 'payments'),
        ]);

        return redirect()->route('admin.payment-methods.index')->with('success', 'Payment method saved.');
    }

    public function destroy(PaymentMethod $paymentMethod): RedirectResponse
    {
        PublicImage::delete($paymentMethod->logo);
        $paymentMethod->delete();

        return back()->with('success', 'Payment method deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'groups' => PaymentGroup::options(),
            'gateways' => collect($this->payments->labels())
                ->map(fn (string $label, string $value) => compact('value', 'label'))
                ->values(),
        ];
    }
}
