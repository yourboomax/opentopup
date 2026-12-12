<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DenominationRequest;
use App\Models\Denomination;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;

class DenominationController extends Controller
{
    public function store(DenominationRequest $request, Product $product): RedirectResponse
    {
        $product->denominations()->create($request->validated());

        return back()->with('success', 'Item added.');
    }

    public function update(DenominationRequest $request, Denomination $denomination): RedirectResponse
    {
        $denomination->fill($request->validated());

        // A new flash sale window starts counting sold units from zero.
        if ($denomination->isDirty('flash_starts_at')) {
            $denomination->flash_sold = 0;
        }

        $denomination->save();

        return back()->with('success', 'Item saved.');
    }

    public function destroy(Denomination $denomination): RedirectResponse
    {
        $denomination->delete();

        return back()->with('success', 'Item deleted.');
    }
}
