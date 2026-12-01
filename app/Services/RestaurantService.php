<?php

namespace App\Services;

use App\Models\Restaurant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RestaurantService
{
    public function __construct(private TagService $tags) {}

    public function paginate(array $f = [], int $perPage = 10): LengthAwarePaginator
    {
        $f += [
            'search' => '', 'status' => '', 'favoritesOnly' => false, 'only24h' => false,
            'tags' => [], 'tagMode' => 'any', 'cuisine' => '', 'prices' => [],
            'minScore' => '', 'verdict' => '', 'dateFrom' => '', 'dateTo' => '',
            'maxPerPerson' => '', 'sort' => 'name',
        ];

        $q = Restaurant::with(['tags', 'coverPhoto'])
            ->when($f['search'], function ($q, $s) {
                $key = mb_strtolower($s);
                $q->where(fn ($q) => $q
                    ->where('name', 'like', "%{$s}%")
                    ->orWhere('cuisine_type', 'like', "%{$s}%")
                    ->orWhereHas('visits.items', fn ($q) => $q->where('name_key', 'like', "%{$key}%"))
                    ->orWhereHas('tags', fn ($q) => $q->where('name', 'like', "%{$s}%")));
            })
            ->when($f['status'], fn ($q, $v) => $q->where('status', $v))
            ->when($f['favoritesOnly'], fn ($q) => $q->where('is_favorite', true))
            ->when($f['only24h'], fn ($q) => $q->where('is_24h', true))
            ->when($f['cuisine'], fn ($q, $v) => $q->where('cuisine_type', $v))
            ->when($f['prices'], fn ($q, $v) => $q->whereIn('price_range', array_map('intval', $v)))
            ->when($f['minScore'] !== '', fn ($q) => $q->where('worth_it_score', '>=', (float) $f['minScore']))
            ->when($f['verdict'], fn ($q, $v) => $q->where('verdict', $v));

        // Tag: ATAU = punya salah satu, DAN = punya semuanya
        $tagIds = array_filter(array_map('intval', $f['tags']));
        if ($tagIds) {
            if ($f['tagMode'] === 'all') {
                foreach ($tagIds as $id) {
                    $q->whereHas('tags', fn ($q) => $q->where('tags.id', $id));
                }
            } else {
                $q->whereHas('tags', fn ($q) => $q->whereIn('tags.id', $tagIds));
            }
        }

        // Pernah dikunjungi pada rentang tanggal
        if ($f['dateFrom'] !== '' || $f['dateTo'] !== '') {
            $q->whereHas('visits', fn ($q) => $q
                ->when($f['dateFrom'], fn ($q, $d) => $q->whereDate('visit_date', '>=', $d))
                ->when($f['dateTo'], fn ($q, $d) => $q->whereDate('visit_date', '<=', $d)));
        }

        // Pernah makan dengan harga per orang di bawah batas
        if ($f['maxPerPerson'] !== '' && (int) $f['maxPerPerson'] > 0) {
            $q->whereHas('visits', fn ($q) => $q->where('status', 'complete')
                ->whereNotNull('total_paid')
                ->whereRaw('total_paid / party_size <= ?', [(int) $f['maxPerPerson']]));
        }

        match ($f['sort']) {
            'score'  => $q->orderByRaw('worth_it_score is null')->orderByDesc('worth_it_score')->orderBy('name'),
            'recent' => $q->withMax('visits', 'visit_date')
                    ->orderByRaw('visits_max_visit_date is null')
                        ->orderByDesc('visits_max_visit_date')->orderBy('name'),
            default  => $q->orderBy('name'),
        };

        return $q->paginate($perPage);
    }

    public function cuisines(): Collection
    {
        return Restaurant::whereNotNull('cuisine_type')->distinct()->orderBy('cuisine_type')->pluck('cuisine_type');
    }

    /** Simpan (buat atau update) beserta tag-nya dalam satu transaksi. */
    public function save(?Restaurant $restaurant, array $data, array $tagNames): Restaurant
    {
        foreach (['address', 'maps_url', 'cuisine_type', 'notes', 'price_range'] as $key) {
            $data[$key] = $data[$key] ?: null;
        }

        return DB::transaction(function () use ($restaurant, $data, $tagNames) {
            if ($restaurant) {
                $restaurant->update($data);
            } else {
                $restaurant = Restaurant::create($data);
            }

            $restaurant->tags()->sync($this->tags->idsFor($tagNames));

            return $restaurant;
        });
    }

    public function toggleFavorite(Restaurant $restaurant): void
    {
        $restaurant->update(['is_favorite' => ! $restaurant->is_favorite]);
    }

    public function delete(Restaurant $restaurant): void
    {
        $restaurant->delete();
    }
}