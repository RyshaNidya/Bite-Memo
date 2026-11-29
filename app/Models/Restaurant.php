<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Restaurant extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_favorite'    => 'boolean',
        'worth_it_score' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Restaurant $r) {
            // Kunjungan dihapus lewat model supaya foto + file ikut terhapus
            $r->visits->each->delete();
            $r->photos->each->delete();
        });
    }

    public function visits(): HasMany { return $this->hasMany(Visit::class); }
    public function wishlistMenus(): HasMany { return $this->hasMany(WishlistMenu::class); }
    public function tags(): BelongsToMany { return $this->belongsToMany(Tag::class); }
    public function photos(): MorphMany { return $this->morphMany(Photo::class, 'photoable'); }
    public function coverPhoto(): BelongsTo { return $this->belongsTo(Photo::class, 'cover_photo_id'); }

    /** Cuma kunjungan yang sudah lengkap */
    public function completedVisits(): HasMany
    {
        return $this->visits()->where('status', 'complete');
    }

    public function priceLabel(): ?string
{
    return [1 => 'Murah', 2 => 'Sedang', 3 => 'Mahal', 4 => 'Sangat mahal'][$this->price_range] ?? null;
}
}
