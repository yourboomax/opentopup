<?php

namespace App\Support;

use App\Enums\StorePage;
use App\Models\Page;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Text of the information pages. An admin edit wins; otherwise the bundled
 * Markdown in resources/pages/{locale} is used, with the store name and
 * contact details filled in so it is right out of the box.
 */
class StorePages
{
    public function __construct(private StoreSettings $settings) {}

    public function markdown(StorePage $page, ?string $locale = null): string
    {
        return $this->custom($page)?->body ?? $this->bundled($page, $locale);
    }

    public function custom(StorePage $page): ?Page
    {
        return Page::query()->where('slug', $page->value)->first();
    }

    /**
     * Last edit per page slug, for the admin overview.
     *
     * @return array<string, CarbonInterface|null>
     */
    public function editedAt(): array
    {
        return Page::query()->get(['slug', 'updated_at'])
            ->mapWithKeys(fn (Page $page) => [$page->slug->value => $page->updated_at])
            ->all();
    }

    public function save(StorePage $page, string $body): void
    {
        Page::query()->updateOrCreate(['slug' => $page->value], ['body' => $body]);
    }

    public function restore(StorePage $page): void
    {
        Page::query()->where('slug', $page->value)->delete();
    }

    public function bundled(StorePage $page, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $path = resource_path("pages/{$locale}/{$page->value}.md");

        if (! is_file($path)) {
            $path = resource_path('pages/'.config('app.fallback_locale', 'en')."/{$page->value}.md");
        }

        return strtr((string) file_get_contents($path), [
            '{store}' => $this->settings->siteName(),
            '{email}' => (string) $this->settings->get('support_email'),
            '{whatsapp}' => (string) $this->settings->get('support_whatsapp'),
            '{url}' => url('/'),
        ]);
    }

    /**
     * Admins type Markdown. Raw HTML is dropped and javascript: links are
     * refused, so a page can never carry a script.
     */
    public function html(StorePage $page): string
    {
        return $this->render($this->markdown($page));
    }

    /**
     * The FAQ split into an intro and question and answer pairs, one pair
     * per "## " heading, so the store can show it as an accordion.
     *
     * @return array{intro: string, items: list<array{question: string, answer: string}>}
     */
    public function faq(): array
    {
        $sections = preg_split('/^##\s+/m', $this->markdown(StorePage::Faq)) ?: [''];
        $intro = array_shift($sections);

        return [
            'intro' => $this->render(trim($intro)),
            'items' => array_values(array_map(function (string $section) {
                [$question, $answer] = array_pad(explode("\n", $section, 2), 2, '');

                return ['question' => trim($question), 'answer' => $this->render(trim($answer))];
            }, $sections)),
        ];
    }

    private function render(string $markdown): string
    {
        return (string) Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }
}
