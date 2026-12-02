<?php

namespace App\Console\Commands;

use App\Models\Restaurant;
use App\Models\Visit;
use App\Services\ScoreCalculator;
use Illuminate\Console\Command;

class RecalculateScores extends Command
{
    protected $signature = 'bitememo:recalculate';

    protected $description = 'Hitung ulang skor semua kunjungan dan verdict semua restoran';

    public function handle(): int
    {
        $visits = 0;

        Visit::chunkById(200, function ($chunk) use (&$visits) {
            foreach ($chunk as $visit) {
                ScoreCalculator::forVisit($visit);
                $visit->saveQuietly();
                $visits++;
            }
        });

        $restaurants = 0;

        Restaurant::chunkById(200, function ($chunk) use (&$restaurants) {
            foreach ($chunk as $restaurant) {
                ScoreCalculator::forRestaurant($restaurant);
                $restaurants++;
            }
        });

        $this->info("Selesai: {$visits} kunjungan, {$restaurants} restoran.");

        return self::SUCCESS;
    }
}