<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Support\PublicImage;
use App\Support\StoreSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function __construct(private StoreSettings $settings) {}

    public function edit(): Response
    {
        return Inertia::render('Admin/Settings', [
            'settings' => [
                ...$this->settings->all(),
                'logo_url' => PublicImage::url($this->settings->get('logo')),
            ],
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $logo = $this->settings->get('logo');

        if ($request->boolean('remove_logo')) {
            PublicImage::delete($logo);
            $logo = null;
        }

        $this->settings->update([
            ...Arr::except($request->validated(), ['logo', 'remove_logo']),
            'logo' => PublicImage::replace($request->file('logo'), $logo, 'branding'),
        ]);

        return back()->with('success', 'Settings saved.');
    }
}
