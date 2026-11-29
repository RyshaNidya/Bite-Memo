<?php

namespace App\Observers;

use App\Models\Restaurant;
use App\Models\Visit;
use App\Services\ScoreCalculator;

class VisitObserver
{
    public function saving(Visit $visit): void
    {
        ScoreCalculator::forVisit($visit);
    }

    public function saved(Visit $visit): void
    {
        $restaurant = $visit->restaurant;

        if ($restaurant->status !== 'visited') {
            $restaurant->updateQuietly(['status' => 'visited']);
        }

        // Kalau restoran dipindah, hitung ulang yang lama juga
        if ($visit->wasChanged('restaurant_id') && $visit->getOriginal('restaurant_id')) {
            if ($old = Restaurant::find($visit->getOriginal('restaurant_id'))) {
                ScoreCalculator::forRestaurant($old);
            }
        }

        ScoreCalculator::forRestaurant($restaurant);
    }

    public function deleted(Visit $visit): void
    {
        // Saat restoran sedang dihapus, relasinya sudah tidak ada
        if ($restaurant = Restaurant::find($visit->restaurant_id)) {
            ScoreCalculator::forRestaurant($restaurant);
        }
    }
}
