<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Site settings edited from the admin panel, with defaults from
 * config/store.php. Read on every page, so the whole set is cached and
 * flushed whenever an admin saves.
 */
class StoreSettings
{
    private const CACHE_KEY = 'store.settings';

    /** @var array<string, string|null>|null */
    private ?array $values = null;

    /**
     * @return array<string, string|null>
     */
    public function defaults(): array
    {
        $brand = config('store.brand');

        return [
            'site_name' => $brand['name'],
            'tagline' => $brand['tagline'],
            'logo' => null,
            'primary_color' => $brand['primary_color'],
            'accent_color' => $brand['accent_color'],
            'support_email' => $brand['support_email'],
            'support_whatsapp' => $brand['support_whatsapp'],
            'instagram' => null,
            'tiktok' => null,
            'announcement' => null,
            'footer_note' => null,
            // Admin alerts by email. Empty address: every admin account.
            'alert_email' => null,
            'alert_new_manual' => '1',
            'alert_paid' => '0',
            'alert_failed' => '1',
        ];
    }

    /**
     * @return array<string, string|null>
     */
    public function all(): array
    {
        if ($this->values === null) {
            /** @var array<string, string|null> $stored */
            $stored = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()->pluck('value', 'key')->all());

            $this->values = array_merge($this->defaults(), array_intersect_key($stored, $this->defaults()));
        }

        return $this->values;
    }

    public function get(string $key): ?string
    {
        return $this->all()[$key] ?? null;
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public function update(array $values): void
    {
        foreach (array_intersect_key($values, $this->defaults()) as $key => $value) {
            // Switches are kept as "1" and "0", the column holds text.
            $value = is_bool($value) ? ($value ? '1' : '0') : $value;
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget(self::CACHE_KEY);
        $this->values = null;
    }

    public function enabled(string $key): bool
    {
        return $this->get($key) === '1';
    }

    public function siteName(): string
    {
        return (string) $this->get('site_name');
    }

    /**
     * Only well formed hex colors reach the page, they are printed inside a
     * style tag.
     */
    public function color(string $key): string
    {
        $value = (string) $this->get($key);

        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1 ? $value : $this->defaults()[$key];
    }

    /**
     * The subset of settings the browser may see.
     *
     * @return array<string, mixed>
     */
    public function forFrontend(): array
    {
        return [
            'name' => $this->siteName(),
            'tagline' => $this->get('tagline'),
            'logo_url' => PublicImage::url($this->get('logo')),
            'primary_color' => $this->color('primary_color'),
            'accent_color' => $this->color('accent_color'),
            'support_email' => $this->get('support_email'),
            'support_whatsapp' => $this->get('support_whatsapp'),
            'instagram' => $this->get('instagram'),
            'tiktok' => $this->get('tiktok'),
            'announcement' => $this->get('announcement'),
            'footer_note' => $this->get('footer_note'),
        ];
    }
}
