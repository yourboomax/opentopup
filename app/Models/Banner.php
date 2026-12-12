<?php

namespace App\Models;

use App\Enums\BannerTheme;
use App\Support\PublicImage;
use Database\Factories\BannerFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Banner extends Model
{
    /** @use HasFactory<BannerFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'subtitle',
        'cta_label',
        'link_url',
        'image',
        'theme',
        'is_active',
        'sort_order',
    ];

    protected $appends = ['image_url', 'link'];

    protected function casts(): array
    {
        return [
            'theme' => BannerTheme::class,
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => PublicImage::url($this->image));
    }

    /**
     * Links are stored relative ("topup/valorant") so they keep working when
     * the store runs in a sub folder.
     */
    protected function link(): Attribute
    {
        return Attribute::get(fn () => match (true) {
            blank($this->link_url) => null,
            Str::startsWith($this->link_url, ['https://', 'http://']) => $this->link_url,
            default => url($this->link_url),
        });
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }
}
