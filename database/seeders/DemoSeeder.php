<?php

namespace Database\Seeders;

use App\Models\Restaurant;
use App\Models\Tag;
use App\Models\Visit;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $tags = collect(['HiddenGem', 'DateNight', 'PorsiBesar', 'CocokBuatKerja'])
            ->map(fn ($n) => Tag::create(['name' => $n]));

        $data = [
            ['Warung Sate Pak Dhe', 'Sate', 1, [
                [5, 3, 3, 4, 5, 'definitely', 38000, ['Sate ayam 10 tusuk', 'Es teh']],
                [4, 3, 3, 4, 5, 'definitely', 42000, ['Sate kambing']],
            ]],
            ['Kopi & Co', 'Kafe', 2, [
                [3, 4, 5, 5, 2, 'maybe', 95000, ['Latte', 'Croissant']],
            ]],
            ['Resto Mahal Sekali', 'Western', 4, [
                [2, 3, 4, 4, 1, 'never', 450000, ['Steak', 'Pasta']],
            ]],
        ];

        foreach ($data as $i => [$name, $cuisine, $range, $visits]) {
            $r = Restaurant::create([
                'name' => $name, 'cuisine_type' => $cuisine, 'price_range' => $range,
                'is_favorite' => $i === 0,
            ]);
            $r->tags()->attach($tags->random(2)->pluck('id'));

            foreach ($visits as $n => [$taste, $svc, $amb, $cln, $val, $rev, $paid, $items]) {
                $v = Visit::create([
                    'restaurant_id' => $r->id,
                    'visit_date' => now()->subDays(($i * 10) + ($n * 20) + 3),
                    'status' => 'complete',
                    'total_paid' => $paid,
                    'party_size' => 2,
                    'rating_taste' => $taste, 'rating_service' => $svc,
                    'rating_ambience' => $amb, 'rating_cleanliness' => $cln,
                    'rating_value' => $val, 'revisit' => $rev,
                ]);
                foreach ($items as $k => $item) {
                    $v->items()->create([
                        'name' => $item, 'qty' => 1, 'rating' => rand(3, 5),
                        'would_reorder' => true, 'is_favorite' => $k === 0 && $i === 0,
                    ]);
                }
            }
        }

        // Satu wishlist dan satu draft
        $w = Restaurant::create(['name' => 'Bakmi Incaran', 'cuisine_type' => 'Chinese']);
        $w->wishlistMenus()->create(['name' => 'Bakmi pangsit special']);

        Visit::create([
            'restaurant_id' => Restaurant::first()->id,
            'visit_date' => now(), 'status' => 'draft',
        ]);
    }
}
