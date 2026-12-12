<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BannerTheme;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BannerRequest;
use App\Models\Banner;
use App\Support\PublicImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class BannerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Banners/Index', [
            'banners' => Banner::query()->ordered()->get(),
            'themes' => BannerTheme::options(),
        ]);
    }

    public function store(BannerRequest $request): RedirectResponse
    {
        Banner::query()->create([
            ...Arr::except($request->validated(), ['image', 'remove_image']),
            'image' => $request->hasFile('image') ? PublicImage::store($request->file('image'), 'banners') : null,
        ]);

        return back()->with('success', 'Banner created.');
    }

    public function update(BannerRequest $request, Banner $banner): RedirectResponse
    {
        $image = $request->boolean('remove_image') ? null : $banner->image;

        if ($request->boolean('remove_image')) {
            PublicImage::delete($banner->image);
        }

        $banner->update([
            ...Arr::except($request->validated(), ['image', 'remove_image']),
            'image' => PublicImage::replace($request->file('image'), $image, 'banners'),
        ]);

        return back()->with('success', 'Banner saved.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        PublicImage::delete($banner->image);
        $banner->delete();

        return back()->with('success', 'Banner deleted.');
    }
}
