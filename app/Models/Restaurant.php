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
    public const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    protected $casts = [
        'is_favorite'    => 'boolean',
        'worth_it_score' => 'decimal:2',
        'opening_hours'    => 'array',
        'is_24h'          => 'boolean',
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

/** Status buka/tutup saat ini, atau null kalau jam belum diisi. */
    public function openStatus(?\Carbon\Carbon $at = null): ?array
    {
        if($this->is_24h){
            return ['open' => true, 'label'=> 'Buka 24 jam'];
        }
        $hours = $this->opening_hours;
        if (! $hours) {
            return null;
        }

        $at ??= now();
        $day = $at->dayOfWeekIso;            // 1 = Senin ... 7 = Minggu
        $prev = $day === 1 ? 7 : $day - 1;
        $time = $at->format('H:i');

        // Jam kemarin yang melewati tengah malam (misal 18:00-02:00)
        $p = $hours[$prev] ?? null;
        if (($p['open'] ?? false) && $p['to'] < $p['from'] && $time < $p['to']) {
            return ['open' => true, 'label' => 'Buka sampai '.$p['to']];
        }

        $t = $hours[$day] ?? null;
        if ($t['open'] ?? false) {
            $overnight = $t['to'] < $t['from'];

            if ($time >= $t['from'] && ($overnight || $time < $t['to'])) {
                return ['open' => true, 'label' => 'Buka sampai '.$t['to']];
            }
            if ($time < $t['from']) {
                return ['open' => false, 'label' => 'Tutup · buka pukul '.$t['from']];
            }
        }

        // Cari hari buka berikutnya
        for ($i = 1; $i <= 7; $i++) {
            $d = (($day - 1 + $i) % 7) + 1;
            $n = $hours[$d] ?? null;
            if ($n['open'] ?? false) {
                $name = $i === 1 ? 'besok' : self::DAYS[$d];

                return ['open' => false, 'label' => "Tutup · buka $name {$n['from']}"];
            }
        }

        return ['open' => false, 'label' => 'Tutup'];
    }
}
