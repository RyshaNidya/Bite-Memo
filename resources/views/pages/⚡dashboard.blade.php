<?php

use App\Services\AnalyticsService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dashboard')] class extends Component
{
    #[Computed]
    public function summary(): array
    {
        return app(AnalyticsService::class)->summary();
    }

    #[Computed]
    public function monthly()
    {
        return app(AnalyticsService::class)->monthly(6);
    }

    #[Computed]
    public function ratings(): array
    {
        return app(AnalyticsService::class)->ratingAverages();
    }

    #[Computed]
    public function favRestaurants()
    {
        return app(AnalyticsService::class)->favoriteRestaurants(5);
    }

    #[Computed]
    public function favMenus()
    {
        return app(AnalyticsService::class)->favoriteMenus(5);
    }

    #[Computed]
    public function ranking()
    {
        return app(AnalyticsService::class)->ranking(5);
    }

    #[Computed]
    public function mostVisited()
    {
        return app(AnalyticsService::class)->mostVisited(5);
    }

    #[Computed]
    public function cuisines()
    {
        return app(AnalyticsService::class)->topCuisines(3);
    }

    #[Computed]
    public function recent()
    {
        return app(AnalyticsService::class)->recentVisits(5);
    }
};
?>

@php
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $s = $this->summary;
    $maxVisits = max(1, $this->monthly->max('visits'));
    $card = 'rounded-xl border border-zinc-200 p-4 dark:border-zinc-700';
@endphp

<div class="mx-auto flex w-full max-w-3xl flex-col gap-6">
    <div>
        <flux:heading size="xl">Dashboard</flux:heading>
        <flux:text class="text-sm">{{ now()->translatedFormat('F Y') }}</flux:text>
    </div>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 gap-3">
        <div class="{{ $card }}">
            <flux:text class="text-xs">Kunjungan bulan ini</flux:text>
            <div class="text-2xl font-bold">{{ $s['visits_month'] }}</div>
        </div>
        <div class="{{ $card }}">
            <flux:text class="text-xs">Pengeluaran bulan ini</flux:text>
            <div class="text-xl font-bold">{{ $rp($s['spent_month']) }}</div>
        </div>
        <div class="{{ $card }}">
            <flux:text class="text-xs">Rata-rata Worth-It</flux:text>
            <div class="text-2xl font-bold text-orange-600">{{ $s['avg_worth'] ? number_format($s['avg_worth'], 1) : '—' }}</div>
        </div>
        <a href="{{ route('visits.index', ['status' => 'draft']) }}" wire:navigate class="{{ $card }}">
            <flux:text class="text-xs">Draft belum lengkap</flux:text>
            <div class="text-2xl font-bold {{ $s['drafts'] ? 'text-amber-600' : '' }}">{{ $s['drafts'] }}</div>
        </a>
    </div>

    {{-- Grafik bulanan --}}
    <div class="{{ $card }} flex flex-col gap-3">
        <flux:heading size="lg">6 bulan terakhir</flux:heading>
        <div class="flex h-36 items-end gap-2">
            @foreach ($this->monthly as $m)
                <div class="flex h-full flex-1 flex-col items-center justify-end gap-1" wire:key="m-{{ $loop->index }}">
                    <span class="text-xs font-medium">{{ $m['visits'] ?: '' }}</span>
                    <div class="w-full rounded-t bg-orange-500"
                         style="height: {{ $m['visits'] ? max(4, round($m['visits'] / $maxVisits * 100)) : 0 }}%"></div>
                </div>
            @endforeach
        </div>
        <div class="flex gap-2 text-center text-xs">
            @foreach ($this->monthly as $m)
                <div class="flex-1">
                    <div class="font-medium">{{ $m['label'] }}</div>
                    <div class="text-zinc-500">{{ $m['spent'] ? number_format($m['spent'] / 1000, 0, ',', '.').'k' : '—' }}</div>
                </div>
            @endforeach
        </div>
        <flux:text class="text-xs">Batang = jumlah kunjungan. Angka di bawah bulan = pengeluaran (dalam ribu rupiah).</flux:text>
    </div>

    {{-- Rata-rata rating --}}
    <div class="{{ $card }} flex flex-col gap-2">
        <flux:heading size="lg">Rata-rata penilaianmu</flux:heading>
        @foreach ($this->ratings as $label => $val)
            <div class="flex items-center gap-3 text-sm" wire:key="rt-{{ $label }}">
                <span class="w-24">{{ $label }}</span>
                <div class="h-2 flex-1 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                    <div class="h-full rounded-full bg-orange-500" style="width: {{ $val ? $val / 5 * 100 : 0 }}%"></div>
                </div>
                <span class="w-8 text-right">{{ $val ? number_format($val, 1) : '—' }}</span>
            </div>
        @endforeach
    </div>

    {{-- Resto favorit --}}
    <div class="flex flex-col gap-3">
        <div class="flex items-center justify-between">
            <flux:heading size="lg">Resto favorit ❤️</flux:heading>
            <a href="{{ route('restaurants.index', ['favoritesOnly' => 1]) }}" wire:navigate class="text-sm text-orange-600">Lihat semua</a>
        </div>
        @forelse ($this->favRestaurants as $r)
            <a href="{{ route('restaurants.show', $r) }}" wire:navigate wire:key="fr-{{ $r->id }}"
               class="flex items-center gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                @if ($r->coverPhoto)
                    <img src="{{ $r->coverPhoto->thumbUrl() }}" alt="" loading="lazy" class="size-14 shrink-0 rounded-lg object-cover">
                @else
                    <div class="flex size-14 shrink-0 items-center justify-center rounded-lg bg-zinc-100 dark:bg-zinc-800">
                        <flux:icon.building-storefront class="size-5 text-zinc-400" />
                    </div>
                @endif
                <div class="min-w-0 flex-1">
                    <div class="truncate font-semibold">{{ $r->name }}</div>
                    <flux:text class="text-sm">{{ $r->cuisine_type ?: '—' }}</flux:text>
                </div>
                @if ($r->worth_it_score)
                    <span class="text-sm font-medium text-orange-600">⭐ {{ number_format($r->worth_it_score, 1) }}</span>
                @endif
            </a>
        @empty
            <flux:text class="text-sm">Belum ada. Tekan ❤️ di daftar restoran.</flux:text>
        @endforelse
    </div>

    {{-- Menu favorit --}}
    <div class="flex flex-col gap-3">
        <div class="flex items-center justify-between">
            <flux:heading size="lg">Menu favorit ❤️</flux:heading>
            <a href="{{ route('menus.favorites') }}" wire:navigate class="text-sm text-orange-600">Lihat semua</a>
        </div>
        @forelse ($this->favMenus as $m)
            <div wire:key="fm-{{ $m->restaurant_id }}-{{ $m->name_key }}"
                 class="flex items-center gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                @if ($m->photo)
                    <img src="{{ $m->photo->thumbUrl() }}" alt="" loading="lazy" class="size-14 shrink-0 rounded-lg object-cover">
                @else
                    <div class="flex size-14 shrink-0 items-center justify-center rounded-lg bg-zinc-100 dark:bg-zinc-800">
                        <flux:icon.heart class="size-5 text-zinc-400" />
                    </div>
                @endif
                <div class="min-w-0 flex-1">
                    <div class="truncate font-semibold">{{ $m->name }}</div>
                    <flux:text class="text-sm">
                        <a href="{{ route('restaurants.show', $m->restaurant_id) }}" wire:navigate>{{ $m->restaurant_name }}</a>
                        · {{ $m->times }}× dipesan
                    </flux:text>
                </div>
                @if ($m->avg_rating)
                    <span class="text-sm font-medium text-orange-600">★ {{ number_format($m->avg_rating, 1) }}</span>
                @endif
            </div>
        @empty
            <flux:text class="text-sm">Belum ada. Centang "Favorit" pada menu di form kunjungan.</flux:text>
        @endforelse
    </div>

    {{-- Ranking Worth-It --}}
    <div class="{{ $card }} flex flex-col gap-3">
        <div class="flex items-center justify-between">
            <flux:heading size="lg">Ranking Worth-It</flux:heading>
            <a href="{{ route('restaurants.index', ['sort' => 'score']) }}" wire:navigate class="text-sm text-orange-600">Lihat semua</a>
        </div>
        @forelse ($this->ranking as $r)
            <a href="{{ route('restaurants.show', $r) }}" wire:navigate wire:key="rk-{{ $r->id }}"
               class="flex items-center gap-3">
                <span class="w-5 text-center font-bold text-zinc-400">{{ $loop->iteration }}</span>
                <span class="min-w-0 flex-1 truncate">{{ $r->name }}</span>
                <x-verdict-badge :verdict="$r->verdict" />
                <span class="w-10 text-right font-semibold text-orange-600">{{ number_format($r->worth_it_score, 1) }}</span>
            </a>
        @empty
            <flux:text class="text-sm">Belum ada kunjungan lengkap yang dinilai.</flux:text>
        @endforelse
    </div>

    {{-- Paling sering + masakan --}}
    <div class="grid gap-3 sm:grid-cols-2">
        <div class="{{ $card }} flex flex-col gap-2">
            <flux:heading size="lg">Paling sering dikunjungi</flux:heading>
            @forelse ($this->mostVisited as $r)
                <a href="{{ route('restaurants.show', $r) }}" wire:navigate wire:key="mv-{{ $r->id }}"
                   class="flex items-center justify-between text-sm">
                    <span class="truncate">{{ $r->name }}</span>
                    <span class="shrink-0 text-zinc-500">{{ $r->visits_count }}×</span>
                </a>
            @empty
                <flux:text class="text-sm">Belum ada data.</flux:text>
            @endforelse
        </div>

        <div class="{{ $card }} flex flex-col gap-2">
            <flux:heading size="lg">Jenis masakan terbanyak</flux:heading>
            @forelse ($this->cuisines as $c)
                <div class="flex items-center justify-between text-sm" wire:key="cu-{{ $c->cuisine_type }}">
                    <span>{{ $c->cuisine_type }}</span>
                    <span class="text-zinc-500">{{ $c->total }}×</span>
                </div>
            @empty
                <flux:text class="text-sm">Belum ada data.</flux:text>
            @endforelse
        </div>
    </div>

    {{-- Kunjungan terbaru --}}
    <div class="flex flex-col gap-3">
        <div class="flex items-center justify-between">
            <flux:heading size="lg">Kunjungan terbaru</flux:heading>
            <a href="{{ route('visits.index') }}" wire:navigate class="text-sm text-orange-600">Lihat semua</a>
        </div>
        @forelse ($this->recent as $v)
            <a href="{{ route('visits.show', $v) }}" wire:navigate wire:key="rc-{{ $v->id }}"
               class="flex items-center justify-between rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                <div class="min-w-0">
                    <div class="truncate font-semibold">{{ $v->restaurant->name }}</div>
                    <flux:text class="text-sm">{{ $v->visit_date->translatedFormat('d M Y') }}</flux:text>
                </div>
                @if ($v->status === 'draft')
                    <flux:badge size="sm" color="amber">Draft</flux:badge>
                @elseif ($v->worth_it_score)
                    <span class="text-sm text-orange-600">⭐ {{ number_format($v->worth_it_score, 1) }}</span>
                @endif
            </a>
        @empty
            <flux:text class="text-sm">Belum ada kunjungan.</flux:text>
        @endforelse
    </div>
</div>