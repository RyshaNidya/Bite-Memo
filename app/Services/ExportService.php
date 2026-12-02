<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Models\Visit;
use App\Models\VisitItem;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportService
{
    public const TYPES = ['restaurants', 'visits', 'items'];

    public function download(string $type): StreamedResponse
    {
        $name = "bitememo-{$type}-".now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($type) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8

            [$header, $rows] = match ($type) {
                'restaurants' => $this->restaurants(),
                'visits'      => $this->visits(),
                'items'       => $this->items(),
            };

            $this->put($out, $header);
            foreach ($rows as $row) {
                $this->put($out, $row);
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Pemisah titik koma: cocok dengan Excel berlokal Indonesia. */
    private function put($out, array $row): void
    {
        fputcsv($out, array_map([$this, 'safe'], $row), ';');
    }

    /** Cegah formula injection saat dibuka di Excel/Sheets. */
    private function safe($v): string
    {
        $v = (string) ($v ?? '');

        return $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) ? "'".$v : $v;
    }

    private function restaurants(): array
    {
        $status = ['wishlist' => 'Wishlist', 'visited' => 'Dikunjungi'];
        $rows = (function () use ($status) {
            foreach (Restaurant::with('tags')->withCount('visits')->orderBy('name')->cursor() as $r) {
                yield [
                    $r->name, $r->cuisine_type, $r->priceLabel(), $status[$r->status],
                    $r->is_favorite ? 'Ya' : 'Tidak', $r->is_24h ? 'Ya' : 'Tidak',
                    $r->worth_it_score, $r->verdict, $r->visits_count,
                    $r->tags->pluck('name')->implode(', '),
                    $r->address, $r->maps_url, $r->notes,
                ];
            }
        })();

        return [[
            'Nama', 'Jenis masakan', 'Level harga', 'Status', 'Favorit', '24 jam',
            'Skor Worth-It', 'Verdict', 'Jumlah kunjungan', 'Tag', 'Alamat', 'Link Maps', 'Catatan',
        ], $rows];
    }

    private function visits(): array
    {
        $rows = (function () {
            foreach (Visit::with('restaurant')->orderByDesc('visit_date')->orderByDesc('id')->cursor() as $v) {
                yield [
                    $v->visit_date->format('Y-m-d'), $v->restaurant->name,
                    $v->status === 'draft' ? 'Draft' : 'Lengkap',
                    $v->party_size, $v->companions, $v->total_paid, $v->tax_percent, $v->pricePerPerson(),
                    $v->rating_taste, $v->rating_service, $v->rating_ambience,
                    $v->rating_cleanliness, $v->rating_value,
                    $v->quality_score, $v->worth_it_score, $v->revisit, $v->notes,
                ];
            }
        })();

        return [[
            'Tanggal', 'Restoran', 'Status', 'Jumlah orang', 'Dengan siapa', 'Total bayar', 'Pajak %', 'Per orang',
            'Rasa', 'Pelayanan', 'Suasana', 'Kebersihan', 'Value', 'Quality', 'Worth-It', 'Revisit', 'Catatan',
        ], $rows];
    }

    private function items(): array
    {
        $rows = (function () {
            foreach (VisitItem::with('visit.restaurant')->orderByDesc('id')->cursor() as $i) {
                yield [
                    $i->visit->visit_date->format('Y-m-d'), $i->visit->restaurant->name, $i->name,
                    $i->price, $i->qty, $i->rating,
                    $i->would_reorder ? 'Ya' : 'Tidak', $i->is_favorite ? 'Ya' : 'Tidak',
                ];
            }
        })();

        return [['Tanggal', 'Restoran', 'Menu', 'Harga', 'Jumlah', 'Rating', 'Pesan lagi', 'Favorit'], $rows];
    }
}