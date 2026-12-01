<?php

use App\Models\Visit;
use App\Services\VisitService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Detail Kunjungan')] class extends Component
{
    public Visit $visit;

    public function mount(Visit $visit): void
    {
        $this->visit = $visit->load(['restaurant', 'items.photos', 'photos']);
    }

    #[Computed]
    public function pricing(): array
    {
        $sub = (int) $this->visit->items->sum(fn ($i) => ($i->price ?? 0) * $i->qty);
        $tax = (int) round($sub * $this->visit->tax_percent / 100);

        return ['subtotal' => $sub, 'tax' => $tax];
    }

    public function delete(VisitService $service)
    {
        $restaurantId = $this->visit->restaurant_id;
        $service->delete($this->visit);

        return $this->redirectRoute('restaurants.show', $restaurantId, navigate: true);
    }
};
?>

@php
    $v = $visit;
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $stars = fn ($n) => $n ? str_repeat('★', $n).str_repeat('☆', 5 - $n) : '—';
    $revisit = ['definitely' => ['Pasti balik', 'green'], 'maybe' => ['Mungkin', 'amber'], 'never' => ['Nggak lagi', 'red']];
    $typeLabels = ['food' => 'Makanan', 'place' => 'Tempat', 'receipt' => 'Struk'];
@endphp

<div class="mx-auto flex w-full max-w-2xl flex-col gap-6">

    {{-- Header --}}
    <div class="flex flex-col gap-2">
        <a href="{{ route('restaurants.show', $v->restaurant) }}" wire:navigate class="text-sm text-orange-600">
            ← {{ $v->restaurant->name }}
        </a>
        <div class="flex flex-wrap items-center gap-2">
            <flux:heading size="xl">{{ $v->visit_date->translatedFormat('l, d F Y') }}</flux:heading>
            <flux:badge size="sm" :color="$v->status === 'draft' ? 'amber' : 'green'">
                {{ $v->status === 'draft' ? 'Draft' : 'Lengkap' }}
            </flux:badge>
        </div>
        <flux:text class="text-sm">
            {{ $v->party_size }} orang{{ $v->companions ? ' · bersama '.$v->companions : '' }}
        </flux:text>
    </div>

    @if ($v->status === 'draft')
        <flux:callout variant="warning" icon="exclamation-triangle" heading="Kunjungan ini masih draft">
            <x-slot name="actions">
                <flux:button size="sm" :href="route('visits.edit', $v)" wire:navigate>Lengkapi sekarang</flux:button>
            </x-slot>
        </flux:callout>
    @endif

    {{-- Skor & Revisit --}}
    @if ($v->worth_it_score)
        <div class="grid grid-cols-3 gap-3 text-center">
            <div class="rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                <div class="text-2xl font-bold text-orange-600">{{ number_format($v->worth_it_score, 1) }}</div>
                <flux:text class="text-xs">Worth-It</flux:text>
            </div>
            <div class="rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                <div class="text-2xl font-bold">{{ number_format($v->quality_score, 1) }}</div>
                <flux:text class="text-xs">Quality</flux:text>
            </div>
            <div class="flex flex-col items-center justify-center rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                @if ($v->revisit)
                    <flux:badge :color="$revisit[$v->revisit][1]">{{ $revisit[$v->revisit][0] }}</flux:badge>
                @else
                    <span>—</span>
                @endif
                <flux:text class="mt-1 text-xs">Revisit</flux:text>
            </div>
        </div>
    @endif

    {{-- Rating --}}
    @if ($v->rating_taste)
        <div class="flex flex-col gap-2 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:heading size="lg">Penilaian</flux:heading>
            @foreach ([
                'Rasa' => $v->rating_taste, 'Pelayanan' => $v->rating_service,
                'Suasana' => $v->rating_ambience, 'Kebersihan' => $v->rating_cleanliness,
                'Value' => $v->rating_value,
            ] as $label => $val)
                <div class="flex items-center justify-between text-sm">
                    <span>{{ $label }}</span>
                    <span class="tracking-wider text-orange-500">{{ $stars($val) }}</span>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Menu --}}
    <div class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
        <flux:heading size="lg">Menu yang dipesan</flux:heading>

        @forelse ($v->items as $item)
            <div wire:key="it-{{ $item->id }}" class="flex flex-col gap-2 border-b border-zinc-100 pb-3 last:border-0 last:pb-0 dark:border-zinc-800">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-medium">
                            {{ $item->name }}
                            @if ($item->qty > 1) <span class="text-zinc-500">×{{ $item->qty }}</span> @endif
                            @if ($item->is_favorite) <span>❤️</span> @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-x-3 text-sm text-zinc-500">
                            @if ($item->rating) <span class="text-orange-500">{{ $stars($item->rating) }}</span> @endif
                            @if ($item->would_reorder) <span class="text-green-600">Pesan lagi</span> @endif
                        </div>
                    </div>
                    @if ($item->price)
                        <div class="shrink-0 text-sm">{{ $rp($item->price * $item->qty) }}</div>
                    @endif
                </div>

                @if ($item->photos->isNotEmpty())
                    <div class="flex gap-2 overflow-x-auto">
                        @foreach ($item->photos as $p)
                            <a href="{{ $p->url() }}" target="_blank" rel="noopener" class="shrink-0">
                                <img src="{{ $p->thumbUrl() }}" alt="" loading="lazy" class="size-20 rounded-lg object-cover">
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        @empty
            <flux:text class="text-sm">Belum ada menu dicatat.</flux:text>
        @endforelse
    </div>

    {{-- Pembayaran --}}
    <div class="flex flex-col gap-2 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
        <flux:heading size="lg">Pembayaran</flux:heading>

        @if ($this->pricing['subtotal'] > 0)
            <div class="flex justify-between text-sm"><span>Subtotal menu</span><span>{{ $rp($this->pricing['subtotal']) }}</span></div>
            @if ($v->tax_percent > 0)
                <div class="flex justify-between text-sm"><span>Pajak {{ $v->tax_percent }}%</span><span>{{ $rp($this->pricing['tax']) }}</span></div>
            @endif
        @endif

        <div class="flex justify-between font-semibold">
            <span>Total bayar</span>
            <span>{{ $v->total_paid !== null ? $rp($v->total_paid) : '—' }}</span>
        </div>

        @if ($v->pricePerPerson() && $v->party_size > 1)
            <div class="flex justify-between text-sm text-zinc-500">
                <span>Per orang</span><span>{{ $rp($v->pricePerPerson()) }}</span>
            </div>
        @endif
    </div>

    {{-- Foto kunjungan --}}
    @if ($v->photos->isNotEmpty())
        <div class="flex flex-col gap-3">
            <flux:heading size="lg">Foto</flux:heading>
            <div class="grid grid-cols-3 gap-2">
                @foreach ($v->photos as $p)
                    <a href="{{ $p->url() }}" target="_blank" rel="noopener" wire:key="vp-{{ $p->id }}"
                       class="relative overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                        <img src="{{ $p->thumbUrl() }}" alt="" loading="lazy" class="aspect-square w-full object-cover">
                        <span class="absolute left-1 top-1 rounded bg-black/60 px-1.5 py-0.5 text-[10px] text-white">{{ $typeLabels[$p->type] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @if ($v->notes)
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:heading size="lg">Catatan</flux:heading>
            <div class="mt-1 whitespace-pre-line text-sm">{{ $v->notes }}</div>
        </div>
    @endif

    {{-- Aksi --}}
    <div class="flex gap-3">
        <flux:button variant="primary" icon="pencil" :href="route('visits.edit', $v)" wire:navigate>Edit</flux:button>
        <flux:button variant="danger" icon="trash" wire:click="delete"
                     wire:confirm="Hapus kunjungan ini beserta menu dan fotonya?">Hapus</flux:button>
    </div>
</div>