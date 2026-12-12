<?php

namespace App\Actions\Catalog;

use App\Enums\AccountFieldSet;
use App\Integrations\Omnisaku\OmnisakuClient;
use App\Models\Category;
use App\Models\Product;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Imports the Omnisaku catalog into local products and denominations.
 *
 * Runs again safely: products are matched on their Omnisaku product_id and
 * items on their variant_id (stored as SKU). Prices follow the supplier
 * price plus the configured markup. Admin choices such as category,
 * popularity, sort order and a hidden flag are kept on later runs.
 */
class SyncOmnisakuCatalog
{
    public const SOURCE = 'omnisaku';

    /**
     * Omnisaku display category => [our category, icon, description].
     */
    private const CATEGORIES = [
        'game' => ['Game', 'gamepad-2', 'Diamond, UC, Genesis Crystal dan mata uang game lainnya.'],
        'pulsa-reguler' => ['Pulsa', 'smartphone', 'Isi ulang pulsa semua operator, masuk otomatis.'],
        'pulsa-internasional' => ['Pulsa', 'smartphone', 'Isi ulang pulsa semua operator, masuk otomatis.'],
        'paket-telepon' => ['Telepon dan SMS', 'smartphone', 'Paket nelpon dan SMS semua operator.'],
        'paket-lainnya' => ['Paket Lainnya', 'wifi', 'Paket operator dan voucher belanja.'],
        'token-pln' => ['Token PLN', 'zap', 'Token listrik prabayar, nomor token langsung tampil di invoice.'],
        'streaming-tv' => ['TV Berbayar', 'tv', 'Isi ulang TV satelit dan streaming.'],
        'voucher-game' => ['Voucher', 'ticket', 'Voucher digital.'],
    ];

    private const DIGITAL = ['Aplikasi Premium', 'sparkles', 'Akun premium AI, streaming, desain dan produktivitas.'];

    private const CATEGORY_ORDER = ['Game', 'Pulsa', 'Telepon dan SMS', 'Paket Lainnya', 'Token PLN', 'TV Berbayar', 'Voucher', 'Aplikasi Premium'];

    private const SUBTITLES = [
        'game' => 'Top up game', 'pulsa-reguler' => 'Pulsa reguler', 'pulsa-internasional' => 'Pulsa internasional',
        'paket-telepon' => 'Telepon dan SMS', 'paket-lainnya' => 'Paket lainnya', 'token-pln' => 'PLN prabayar',
        'streaming-tv' => 'TV berbayar', 'voucher-game' => 'Voucher game', 'ai' => 'AI tools', 'streaming' => 'Streaming',
        'creative' => 'Desain dan video', 'music' => 'Musik', 'utility' => 'Utilitas', 'work' => 'Produktivitas', 'other' => 'Aplikasi',
    ];

    public function __construct(private OmnisakuClient $client) {}

    /**
     * @param  list<string>  $types  game, ppob and/or digital
     * @param  bool  $replace  remove products that did not come from Omnisaku (the demo seed catalog)
     * @param  Closure(string): void|null  $progress
     * @param  bool  $existingOnly  refresh products already in the store but never add new ones, for the scheduled run
     * @return array{products: int, created: int, items: int, skipped: int, removed: int}
     */
    public function handle(array $types, bool $replace = false, ?Closure $progress = null, bool $existingOnly = false): array
    {
        if (! $this->client->configured()) {
            throw new RuntimeException('Set OMNISAKU_API_KEY in .env first.');
        }

        $report = ['products' => 0, 'created' => 0, 'items' => 0, 'skipped' => 0, 'removed' => 0];

        if ($replace) {
            $report['removed'] = $this->removeLocalCatalog();
        }

        foreach ($types as $type) {
            $rows = $this->fetch($type, $progress);

            foreach ($rows->groupBy('product_id') as $variants) {
                $result = $this->importProduct($variants, $existingOnly);

                if ($result === null) {
                    $report['skipped']++;

                    continue;
                }

                $report['products']++;
                $report['created'] += $result['created'] ? 1 : 0;
                $report['items'] += $result['items'];
            }
        }

        Category::query()->doesntHave('products')->delete();

        return $report;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function fetch(string $type, ?Closure $progress): Collection
    {
        $rows = collect();
        $page = 1;

        do {
            $response = $this->client->products($type, $page);

            if ($response->failed()) {
                throw new RuntimeException("Omnisaku answered HTTP {$response->status()} for {$type} page {$page}: ".$response->json('message', ''));
            }

            $rows->push(...$response->json('data', []));
            $lastPage = (int) $response->json('meta.last_page', 1);
            $progress?->__invoke("{$type}: page {$page} of {$lastPage}");
            $page++;
        } while ($page <= $lastPage);

        return $rows;
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $variants
     * @return array{created: bool, items: int}|null
     */
    private function importProduct(Collection $variants, bool $existingOnly): ?array
    {
        $first = $variants->first();
        $fields = $this->fieldSet($first);

        if ($fields === null) {
            return null;
        }

        return DB::transaction(function () use ($variants, $first, $fields, $existingOnly) {
            $product = Product::query()
                ->where('source', self::SOURCE)
                ->where('source_id', (string) $first['product_id'])
                ->first();

            // A product an admin deleted must not come back on its own.
            if ($product === null && $existingOnly) {
                return null;
            }

            $available = $variants->contains(fn (array $variant) => ($variant['available'] ?? false) === true);
            $created = $product === null;
            $image = $first['display']['image_url'] ?? null;

            if ($created) {
                $popular = in_array($first['product'], config('fulfillment.sync.popular', []), true);

                $product = Product::query()->create([
                    'category_id' => $this->category($first)->id,
                    'name' => Str::limit($first['product'], 120, ''),
                    'slug' => $this->uniqueSlug($first['product']),
                    'publisher' => self::SUBTITLES[$first['display']['category'] ?? ''] ?? null,
                    'description' => $this->helpText($first),
                    'image' => $image,
                    'account_fields' => $fields,
                    'is_popular' => $popular,
                    'is_active' => $available,
                    'sort_order' => $popular ? 0 : 10,
                    'source' => self::SOURCE,
                    'source_id' => (string) $first['product_id'],
                ]);
            } else {
                $product->update([
                    'name' => Str::limit($first['product'], 120, ''),
                    'account_fields' => $fields,
                    // Keep an image the admin uploaded, refresh supplier art.
                    'image' => Str::startsWith((string) $product->image, 'storage/') ? $product->image : $image,
                    // Hide a product nobody can buy, never re-show one an
                    // admin hid on purpose.
                    'is_active' => $product->is_active && $available,
                ]);
            }

            $items = $this->importVariants($product, $variants);

            return ['created' => $created, 'items' => $items];
        });
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $variants
     */
    private function importVariants(Product $product, Collection $variants): int
    {
        $existing = $product->denominations()->get()->keyBy('sku');
        $seen = [];

        foreach ($variants->sortBy('price')->values() as $position => $variant) {
            $sku = (string) $variant['variant_id'];
            $seen[] = $sku;
            $cost = (int) $variant['price'];

            $attributes = [
                'name' => Str::limit((string) $variant['name'], 120, ''),
                'price' => $this->sellingPrice($cost),
                'cost_price' => $cost,
                'is_active' => ($variant['available'] ?? false) === true,
                'sort_order' => $position,
            ];

            if ($existing->has($sku)) {
                $existing[$sku]->update($attributes);
            } else {
                $product->denominations()->create([...$attributes, 'sku' => $sku]);
            }
        }

        // Items Omnisaku stopped selling stay for order history, hidden.
        $product->denominations()->whereNotIn('sku', $seen)->update(['is_active' => false]);

        return count($seen);
    }

    private function fieldSet(array $row): ?AccountFieldSet
    {
        $category = $row['display']['category'] ?? null;

        return match (true) {
            $row['type'] === 'digital' => AccountFieldSet::Email,
            $row['type'] === 'ppob' => match ($category) {
                'token-pln' => AccountFieldSet::PlnMeter,
                'pulsa-reguler', 'paket-telepon' => AccountFieldSet::Phone,
                default => AccountFieldSet::CustomerNumber,
            },
            // Username plus display name (Roblox via username) has no
            // matching preset yet.
            ($row['input_kind'] ?? null) === 'username' => null,
            ! ($row['zone_required'] ?? false) => AccountFieldSet::PlayerId,
            ($row['zone_label'] ?? null) === 'Zone ID' => AccountFieldSet::PlayerIdZone,
            ($row['zone_label'] ?? null) === 'Server' => AccountFieldSet::PlayerIdServerCode,
            default => null,
        };
    }

    private function category(array $row): Category
    {
        [$name, $icon, $description] = $row['type'] === 'digital'
            ? self::DIGITAL
            : (self::CATEGORIES[$row['display']['category'] ?? ''] ?? self::CATEGORIES['voucher-game']);

        $order = array_search($name, self::CATEGORY_ORDER, true);

        return Category::query()->firstOrCreate(
            ['slug' => Str::slug($name)],
            ['name' => $name, 'icon' => $icon, 'description' => $description, 'sort_order' => $order === false ? 50 : $order],
        );
    }

    /**
     * Omnisaku explains where to find the ID in each field hint.
     */
    private function helpText(array $row): ?string
    {
        $hints = collect($row['fields'] ?? [])->pluck('hint')->filter()->implode(' ');

        return $hints === '' ? null : Str::limit($hints, 2000, '');
    }

    private function sellingPrice(int $cost): int
    {
        $markup = (float) config('fulfillment.sync.markup_percent', 0);
        $roundTo = max(1, (int) config('fulfillment.sync.round_to', 100));

        return (int) (ceil($cost * (1 + $markup / 100) / $roundTo) * $roundTo);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $suffix = 2;

        while (Product::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /**
     * Drops the bundled demo catalog. Orders keep their own copy of names
     * and prices, so history stays readable.
     */
    private function removeLocalCatalog(): int
    {
        return Product::query()->whereNull('source')->get()->each->delete()->count();
    }
}
