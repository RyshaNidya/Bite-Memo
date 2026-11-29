<?php

namespace App\Models;

use App\Observers\VisitObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[ObservedBy(VisitObserver::class)]
class Visit extends Model
{
    protected $guarded = [];

    protected $casts = [
        'visit_date'     => 'date',
        'quality_score'  => 'decimal:2',
        'worth_it_score' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Visit $v) {
            $v->items->each->delete();
            $v->photos->each->delete();
        });
    }

    public function restaurant(): BelongsTo { return $this->belongsTo(Restaurant::class); }
    public function items(): HasMany { return $this->hasMany(VisitItem::class); }
    public function photos(): MorphMany { return $this->morphMany(Photo::class, 'photoable'); }

    public function scopeComplete($q) { return $q->where('status', 'complete'); }
    public function scopeDraft($q) { return $q->where('status', 'draft'); }

    public function pricePerPerson(): ?int
    {
        return $this->total_paid ? (int) round($this->total_paid / max(1, $this->party_size)) : null;
    }
}
