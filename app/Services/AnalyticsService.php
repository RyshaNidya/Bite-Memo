<?php

namespace App\Services;

use App\Models\Photo;
use App\Models\Restaurant;
use App\Models\Visit;
use App\Models\VisitItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public function summary(): array
    {
        $month = Visit::whereDate('visit_date', '>=', now()->startOfMonth()->toDateString());

        return [
            'visits_month' => (clone $month)->count(),
            'spent_month'  => (int) (clone $month)->sum('total_paid'),
            'avg_worth'    => Visit::complete()->avg('worth_it_score'),
            'drafts'       => Visit::draft()->count(),
        ];
    }

    /** Jumlah kunjungan + pengeluaran per bulan, bulan kosong tetap ditampilkan. */
    public function monthly(int $months = 6): Collection
    {
        $start = now()->startOfMonth()->subMonths($months - 1);

        $rows = Visit::selectRaw("DATE_FORMAT(visit_date, '%Y-%m') as ym, COUNT(*) as visits, COALESCE(SUM(total_paid), 0) as spent")
            ->whereDate('visit_date', '>=', $start->toDateString())
            ->groupBy('ym')
            ->get()
            ->keyBy('ym');

        return collect(range(0, $months - 1))->map(function ($i) use ($start, $rows) {
            $d = $start->copy()->addMonths($i);
            $row = $rows->get($d->format('Y-m'));

            return [
                'label'  => $d->translatedFormat('M'),
                'visits' => (int) ($row->visits ?? 0),
                'spent'  => (int) ($row->spent ?? 0),
            ];
        });
    }

    public function ratingAverages(): array
    {
        $r = Visit::complete()->selectRaw(
            'AVG(rating_taste) as taste, AVG(rating_service) as service, AVG(rating_ambience) as ambience,
             AVG(rating_cleanliness) as cleanliness, AVG(rating_value) as value'
        )->first();

        return [
            'Rasa'       => $r->taste,
            'Pelayanan'  => $r->service,
            'Suasana'    => $r->ambience,
            'Kebersihan' => $r->cleanliness,
            'Value'      => $r->value,
        ];
    }

    public function favoriteRestaurants(int $limit = 5): Collection
    {
        return Restaurant::with('coverPhoto')
            ->where('is_favorite', true)
            ->orderByRaw('worth_it_score is null')->orderByDesc('worth_it_score')->orderBy('name')
            ->limit($limit)->get();
    }

    /** Menu yang ditandai favorit, digabung per nama + restoran. */
    public function favoriteMenus(int $limit = 5): Collection
    {
        $rows = VisitItem::query()
            ->join('visits', 'visits.id', '=', 'visit_items.visit_id')
            ->join('restaurants', 'restaurants.id', '=', 'visits.restaurant_id')
            ->select(
                'visit_items.name_key',
                'visits.restaurant_id',
                DB::raw('MAX(visit_items.name) as name'),
                DB::raw('MAX(restaurants.name) as restaurant_name'),
                DB::raw('COUNT(DISTINCT visit_items.visit_id) as times'),
                DB::raw('AVG(visit_items.rating) as avg_rating'),
            )
            ->groupBy('visit_items.name_key', 'visits.restaurant_id')
            ->havingRaw('MAX(visit_items.is_favorite) = 1')
            ->orderByRaw('AVG(visit_items.rating) is null')
            ->orderByDesc('avg_rating')->orderByDesc('times')
            ->limit($limit)->get();

        return $rows->each(function ($row) {
            $ids = VisitItem::where('name_key', $row->name_key)
                ->whereHas('visit', fn ($q) => $q->where('restaurant_id', $row->restaurant_id))
                ->pluck('id');

            $row->photo = Photo::where('photoable_type', VisitItem::class)
                ->whereIn('photoable_id', $ids)->latest('id')->first();
        });
    }

    public function ranking(int $limit = 5): Collection
    {
        return Restaurant::with('coverPhoto')
            ->whereNotNull('worth_it_score')
            ->orderByDesc('worth_it_score')->limit($limit)->get();
    }

    public function mostVisited(int $limit = 5): Collection
    {
        return Restaurant::withCount('visits')
            ->having('visits_count', '>', 0)
            ->orderByDesc('visits_count')->orderBy('name')
            ->limit($limit)->get();
    }

    public function topCuisines(int $limit = 3): Collection
    {
        return Visit::join('restaurants', 'restaurants.id', '=', 'visits.restaurant_id')
            ->whereNotNull('restaurants.cuisine_type')
            ->select('restaurants.cuisine_type', DB::raw('COUNT(*) as total'))
            ->groupBy('restaurants.cuisine_type')
            ->orderByDesc('total')->limit($limit)->get();
    }

    public function recentVisits(int $limit = 5): Collection
    {
        return Visit::with('restaurant')
            ->orderByDesc('visit_date')->orderByDesc('id')->limit($limit)->get();
    }
}