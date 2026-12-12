<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StorePage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePageRequest;
use App\Support\StorePages;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function __construct(private StorePages $pages) {}

    public function index(): Response
    {
        $editedAt = $this->pages->editedAt();

        return Inertia::render('Admin/Pages/Index', [
            'pages' => array_map(fn (StorePage $page) => [
                'slug' => $page->value,
                'title' => $page->title(),
                'url' => route('pages.show', $page),
                'edited_at' => isset($editedAt[$page->value]) ? $editedAt[$page->value]->toIso8601String() : null,
            ], StorePage::cases()),
        ]);
    }

    public function edit(StorePage $page): Response
    {
        return Inertia::render('Admin/Pages/Edit', [
            'page' => [
                'slug' => $page->value,
                'title' => $page->title(),
                'url' => route('pages.show', $page),
                'body' => $this->pages->markdown($page),
                'edited' => $this->pages->custom($page) !== null,
            ],
        ]);
    }

    public function update(UpdatePageRequest $request, StorePage $page): RedirectResponse
    {
        $this->pages->save($page, $request->validated('body'));

        return to_route('admin.pages.index')->with('success', 'Page saved.');
    }

    public function destroy(StorePage $page): RedirectResponse
    {
        $this->pages->restore($page);

        return to_route('admin.pages.index')->with('success', 'Bundled text restored.');
    }
}
