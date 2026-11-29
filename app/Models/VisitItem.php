<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class VisitItem extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'would_reorder' => 'boolean',
        'is_favorite'   => 'boolean',
    ];

    protected static function booted(): void
    {
        // name_key selalu sinkron dengan name
        static::saving(function (VisitItem $i) {
            $i->name_key = mb_strtolower(trim($i->name));
        });

        static::deleting(function (VisitItem $i) {
            $i->photos->each->delete();
        });
    }

    public function visit(): BelongsTo { return $this->belongsTo(Visit::class); }
    public function photos(): MorphMany { return $this->morphMany(Photo::class, 'photoable'); }
}
