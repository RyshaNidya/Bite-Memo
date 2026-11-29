<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Models\Visit;

class ScoreCalculator
{
    /** Hitung quality + worth-it untuk satu kunjungan (belum disimpan). */
    public static function forVisit(Visit $v): void
    {
        $weights = config('bitememo.quality_weights');

        $ready = $v->status === 'complete' && $v->rating_value !== null;
        foreach (array_keys($weights) as $col) {
            $ready = $ready && $v->{$col} !== null;
        }

        if (! $ready) {
            $v->quality_score = null;
            $v->worth_it_score = null;
            return;
        }

        $quality = 0;
        foreach ($weights as $col => $w) {
            $quality += $v->{$col} * $w;
        }

        $mix = config('bitememo.worth_it_weights');
        $v->quality_score = round($quality, 2);
        $v->worth_it_score = round($quality * $mix['quality'] + $v->rating_value * $mix['value'], 2);
    }

    /** Hitung ulang skor + verdict restoran dari kunjungan complete. */
    public static function forRestaurant(Restaurant $r): void
    {
        $visits = $r->visits()
            ->where('status', 'complete')
            ->whereNotNull('worth_it_score')
            ->orderByDesc('visit_date')->orderByDesc('id')
            ->get();

        if ($visits->isEmpty()) {
            $r->updateQuietly(['worth_it_score' => null, 'verdict' => null]);
            return;
        }

        $score = round($visits->avg('worth_it_score'), 2);
        $lastRevisit = $visits->first()->revisit;

        $verdict = 'okay';
        if ($score >= config('bitememo.recommended_min_score') && $lastRevisit === 'definitely') {
            $verdict = 'recommended';
        } elseif ($score < config('bitememo.avoid_max_score') || $lastRevisit === 'never') {
            $verdict = 'avoid';
        }

        $r->updateQuietly(['worth_it_score' => $score, 'verdict' => $verdict]);
    }
}
