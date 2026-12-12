<?php

namespace App\Http\Middleware;

use App\Support\InitialAdmin;
use App\Support\StoreSettings;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(private StoreSettings $settings, private InitialAdmin $initialAdmin) {}

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'store' => fn () => $this->settings->forFrontend(),
            'auth' => [
                'user' => fn () => $request->user('web')?->only(['id', 'name', 'email', 'is_admin']),
            ],
            // The signed in buyer, used to fill in checkout.
            'customer' => function () use ($request) {
                $customer = $request->user('customer');

                return $customer ? ['email' => $customer->email, 'phone' => $customer->phone, 'name' => $customer->displayName()] : null;
            },
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'locale' => fn () => app()->getLocale(),
            'locales' => fn () => config('store.locales'),
            'translations' => fn () => $this->translations(app()->getLocale()),
            'demoLogin' => fn () => $this->initialAdmin->demoLogin(),
            'showcase' => fn () => config('store.showcase.enabled') ? [
                'repository_url' => config('store.showcase.repository_url'),
                'partner' => config('store.showcase.partner'),
            ] : null,
        ];
    }

    /**
     * The JSON translation file for the current locale. English strings are
     * the keys, so English needs no file at all.
     *
     * @return array<string, string>
     */
    private function translations(string $locale): array
    {
        static $cache = [];

        $path = lang_path($locale.'.json');

        if (! isset($cache[$locale])) {
            $cache[$locale] = is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
        }

        return $cache[$locale];
    }
}
