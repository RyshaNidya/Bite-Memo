<?php

use App\Services\VisitService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Riwayat Kunjungan')] class extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $dateFrom = '';
    #[Url]
    public string $dateTo = '';

    public function updated($name): void
    {
        if ($name !== 'page') {
            $this->resetPage();
        }
    }

    #[Computed]
    public function visits()
    {
        return app(VisitService::class)->paginate($this->status, $this->search, $this->dateFrom, $this->dateTo);
    }
};
?>

@php
    $revisit = ['definitely' => ['Pasti balik', 'green'], 'maybe' => ['Mungkin', 'amber'], 'never' => ['Nggak lagi', 'red']];
@endphp

<div class="mx-auto flex w-full max-w-2xl flex-col gap-5">
    <div class="flex items-center justify-between">
        <flux:heading size="xl">Riwayat</flux:heading>
        <flux:button variant="primary" icon="plus" :href="route('visits.create')" wire:navigate>Catat</flux:button>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
                    placeholder="Cari nama restoran..." class="sm:flex-1" />
        <flux:select wire:model.live="status" class="sm:w-44">
            <flux:select.option value="">Semua status</flux:select.option>
            <flux:select.option value="complete">Lengkap</flux:select.option>
            <flux:select.option value="draft">Draft</flux:select.option>
        </flux:select>
    </div>

    <div class="grid grid-cols-2 gap-3">
        <flux:input wire:model.live="dateFrom" type="date" label="Dari tanggal" />
        <flux:input wire:model.live="dateTo" type="date" label="Sampai tanggal" />
    </div>

    <div class="flex flex-col gap-3">
        @forelse ($this->visits as $v)
            <a href="{{ route('visits.show', $v) }}" wire:navigate wire:key="v-{{ $v->id }}"
               class="flex items-center gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">

                @if ($v->photos->first())
                    <img src="{{ $v->photos->first()->thumbUrl() }}" alt="" loading="lazy"
                         class="size-16 shrink-0 rounded-lg object-cover">
                @else
                    <div class="flex size-16 shrink-0 items-center justify-center rounded-lg bg-zinc-100 dark:bg-zinc-800">
                        <flux:icon.camera class="size-6 text-zinc-400" />
                    </div>
                @endif

                <div class="min-w-0 flex-1">
                    <div class="truncate font-semibold">{{ $v->restaurant->name }}</div>
                    <flux:text class="text-sm">
                        {{ $v->visit_date->translatedFormat('d M Y') }}
                        @if ($v->total_paid) · Rp {{ number_format($v->total_paid, 0, ',', '.') }} @endif
                    </flux:text>
                    <div class="mt-1 flex flex-wrap items-center gap-2">
                        @if ($v->status === 'draft')
                            <flux:badge size="sm" color="amber">Draft</flux:badge>
                        @else
                            @if ($v->worth_it_score)
                                <span class="text-xs text-orange-600">⭐ {{ number_format($v->worth_it_score, 1) }}</span>
                            @endif
                            @if ($v->revisit)
                                <flux:badge size="sm" :color="$revisit[$v->revisit][1]">{{ $revisit[$v->revisit][0] }}</flux:badge>
                            @endif
                        @endif
                    </div>
                </div>
            </a>
        @empty
            <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-600">
                <flux:text>Belum ada kunjungan yang cocok.</flux:text>
            </div>
        @endforelse
    </div>

    {{ $this->visits->links() }}
</div>