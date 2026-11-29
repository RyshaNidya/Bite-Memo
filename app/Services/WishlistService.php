<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Models\Visit;
use App\Models\WishlistMenu;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class WishlistService
{
    public function restaurants(): Collection
    {
        return Restaurant::where('status', 'wishlist')
            ->with('wishlistMenus')->orderBy('name')->get();
    }

    public function quickAdd(string $name): Restaurant
    {
        return Restaurant::create(['name' => trim($name), 'status' => 'wishlist']);
    }

    public function addMenu(Restaurant $restaurant, string $name): WishlistMenu
    {
        return $restaurant->wishlistMenus()->create(['name' => trim($name)]);
    }

    public function removeMenu(WishlistMenu $menu): void
    {
        $menu->delete();
    }

    /**
     * Wishlist -> kunjungan draft. Menu incaran jadi visit_items (nama saja),
     * lalu baris wishlist dihapus. Status restoran jadi "visited" lewat VisitObserver.
     */
    public function convert(Restaurant $restaurant, ?string $date = null): Visit
    {
        return DB::transaction(function () use ($restaurant, $date) {
            $visit = Visit::create([
                'restaurant_id' => $restaurant->id,
                'visit_date'    => $date ?? now()->toDateString(),
                'status'        => 'draft',
            ]);

            foreach ($restaurant->wishlistMenus as $menu) {
                $visit->items()->create(['name' => $menu->name, 'notes' => $menu->notes]);
            }

            $restaurant->wishlistMenus()->delete();

            return $visit;
        });
    }
}