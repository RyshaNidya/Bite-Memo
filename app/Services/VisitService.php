<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Models\Visit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class VisitService
{
        /**
     * Simpan kunjungan + menu dalam satu transaksi.
     * Menu disinkronkan berdasarkan id, supaya foto per hidangan (Tahap 5) tidak hilang saat edit.
     */
    public function save(?Visit $visit, array $data, array $items, bool $complete): Visit
    {
        $data = Arr::except($data, ['items']);
        
        foreach (['total_paid', 'companions', 'notes', 'revisit',
                  'rating_taste', 'rating_service', 'rating_ambience',
                  'rating_cleanliness', 'rating_value'] as $key) {
            $data[$key] = ($data[$key] ?? '') === '' ? null : $data[$key];
        }
        $data['status'] = $complete ? 'complete' : 'draft';

        return DB::transaction(function () use ($visit, $data, $items) {
            if ($visit) {
                $visit->update($data);
            } else {
                $visit = Visit::create($data);
            }

            $keepIds = collect($items)->pluck('id')->filter()->all();
            $visit->items()->whereNotIn('id', $keepIds)->get()->each->delete();

            foreach ($items as $row) {
                $attrs = [
                    'name'          => trim($row['name']),
                    'price'         => ($row['price'] ?? '') === '' ? null : (int) $row['price'],
                    'qty'           => ($row['qty'] ?? '') === '' ? 1 : (int) $row['qty'],
                    'rating'        => ($row['rating'] ?? '') === '' ? null : (int) $row['rating'],
                    'would_reorder' => (bool) ($row['would_reorder'] ?? false),
                    'is_favorite'   => (bool) ($row['is_favorite'] ?? false),
                ];

                if (! empty($row['id'])) {
                    $visit->items()->whereKey($row['id'])->first()?->update($attrs);
                } else {
                    $visit->items()->create($attrs);
                }
            }

            return $visit;
        });
    }
    /** Quick Log: restoran lama atau baru (cukup nama), kunjungan berstatus draft. */
    public function quickLog(?int $restaurantId, ?string $newName, string $date, ?string $notes = null): Visit
    {
        return DB::transaction(function () use ($restaurantId, $newName, $date, $notes) {
            $restaurant = $restaurantId
                ? Restaurant::findOrFail($restaurantId)
                : Restaurant::create(['name' => trim($newName), 'status' => 'visited']);

            return Visit::create([
                'restaurant_id' => $restaurant->id,
                'visit_date'    => $date,
                'status'        => 'draft',
                'notes'         => $notes ?: null,
            ]);
        });
    }

    public function drafts(): Collection
    {
        return Visit::draft()->with('restaurant')
            ->orderByDesc('visit_date')->orderByDesc('id')->get();
    }

    public function delete(Visit $visit): void
    {
        $visit->delete();
    }

    public function paginate(string $status = '', string $search = '', string $from = '', string $to = '', int $perPage = 15): LengthAwarePaginator
    {
        return Visit::with(['restaurant', 'photos'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search, fn ($q) => $q->whereHas('restaurant',
                fn ($q) => $q->where('name', 'like', "%{$search}%")))
            ->when($from, fn ($q, $d) => $q->whereDate('visit_date', '>=', $d))
            ->when($to, fn ($q, $d) => $q->whereDate('visit_date', '<=', $d))
            ->orderByDesc('visit_date')->orderByDesc('id')
            ->paginate($perPage);
    }
}