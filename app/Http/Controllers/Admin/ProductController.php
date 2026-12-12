<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountFieldSet;
use App\Fulfillment\FulfillmentManager;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductIndexRequest;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Support\PublicImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __construct(private FulfillmentManager $providers) {}

    public function index(ProductIndexRequest $request): Response
    {
        $filters = $request->validated();

        return Inertia::render('Admin/Products/Index', [
            'products' => Product::query()
                ->with('category:id,name')
                ->withCount('denominations')
                ->search($filters['q'] ?? null)
                ->inCategory($filters['category'] ?? null)
                ->ordered()
                ->paginate(20)
                ->withQueryString(),
            'categories' => Category::query()->ordered()->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Products/Form', $this->formOptions());
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = Product::query()->create([
            ...Arr::except($request->validated(), ['image', 'remove_image']),
            'image' => $request->hasFile('image') ? PublicImage::store($request->file('image'), 'products') : null,
        ]);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Product created. Add its items below.');
    }

    public function edit(Product $product): Response
    {
        $product->load(['denominations' => fn ($denominations) => $denominations->ordered()]);

        return Inertia::render('Admin/Products/Form', [
            ...$this->formOptions(),
            'product' => [
                ...$product->toArray(),
                'denominations' => $product->denominations->map->forAdmin(),
            ],
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $image = $request->boolean('remove_image') ? null : $product->image;

        if ($request->boolean('remove_image')) {
            PublicImage::delete($product->image);
        }

        $product->update([
            ...Arr::except($request->validated(), ['image', 'remove_image']),
            'image' => PublicImage::replace($request->file('image'), $image, 'products'),
        ]);

        return back()->with('success', 'Product saved.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        // Orders keep their own copy of the product name, history survives.
        PublicImage::delete($product->image);
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'categories' => Category::query()->ordered()->get(['id', 'name']),
            'fieldSets' => AccountFieldSet::options(),
            'providers' => collect($this->providers->labels())
                ->map(fn (string $label, string $value) => compact('value', 'label'))
                ->values(),
            'defaultProvider' => config('fulfillment.default'),
        ];
    }
}
