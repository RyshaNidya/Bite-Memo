<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Tag extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        static::saving(function (Tag $t) {
            $t->name = ltrim(trim($t->name), '#');
            $t->slug = Str::slug($t->name);
        });
    }

    public function restaurants(): BelongsToMany { return $this->belongsToMany(Restaurant::class); }
}
