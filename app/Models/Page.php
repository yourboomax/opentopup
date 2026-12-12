<?php

namespace App\Models;

use App\Enums\StorePage;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $fillable = ['slug', 'body'];

    protected function casts(): array
    {
        return [
            'slug' => StorePage::class,
        ];
    }
}
