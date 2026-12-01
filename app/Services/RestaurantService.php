<?php

namespace App\Services;

use App\Models\Restaurant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RestaurantService
{
    public function __construct(private TagService $tags) {}

        public function paginate(string $search = '', string $status = '', bool $favoritesOnly = false, bool $only24h = false, int $perPage = 10): LengthAwarePaginator
    {
        return Restaurant::with(['tags', 'coverPhoto'])
            ->when($search, fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('cuisine_type', 'like', "%{$search}%")))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($favoritesOnly, fn ($q) => $q->where('is_favorite', true))
            ->when($only24h, fn ($q) => $q->where('is_24h', true))
            ->orderBy('name')
            ->paginate($perPage);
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