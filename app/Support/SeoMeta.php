<?php

namespace App\Support;

/**
 * What search engines and link previews (WhatsApp, Facebook, X) see.
 * Pages render in the browser, so app.blade.php prints these tags from the
 * view data a controller attaches with ->withViewData('meta', ...).
 */
final readonly class SeoMeta
{
    public function __construct(
        public ?string $title = null,
        public ?string $description = null,
        public ?string $image = null,
        public bool $index = true,
    ) {}
}
