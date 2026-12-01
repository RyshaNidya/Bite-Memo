<?php

use App\Models\Restaurant;
use App\Services\RestaurantService;
use App\Services\TagService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Restoran')] class extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';
    #[Url]
    public string $status = '';
    #[Url]
    public bool $favoritesOnly = false;
    #[Url]
    public bool $only24h = false;
    #[Url]
    public array $tags = [];
    #[Url]
    public string $tagMode = 'any';
    #[Url]
    public string $cuisine = '';
    #[Url]
    public array $prices = [];
    #[Url]
    public string $minScore = '';
    #[Url]
    public string $verdict = '';
    #[Url]
    public string $dateFrom = '';
    #[Url]
    public string $dateTo = '';
    #[Url]
    public $maxPerPerson = '';
    #[Url]
    public string $sort = 'name';

    public function updated($name): void
    {
        if ($name !== 'page') {
            $this->resetPage();
        }
    }

    protected function filters(): array
    {
        return [
            'search' => $this->search, 'status' => $this->status,
            'favoritesOnly' => $this->favoritesOnly, 'only24h' => $this->only24h,
            'tags' => $this->tags, 'tagMode' => $this->tagMode, 'cuisine' => $this->cuisine,
            'prices' => $this->prices, 'minScore' => $this->minScore, 'verdict' => $this->verdict,
            'dateFrom' => $this->dateFrom, 'dateTo' => $this->dateTo,
            'maxPerPerson' => (string) $this->maxPerPerson, 'sort' => $this->sort,
        ];
    }

    #[Computed]
    public function restaurants()
    {
        return app(RestaurantService::class)->paginate($this->filters());
    }

    #[Computed]
    public function tagOptions()
    {
        return app(TagService::class)->all();
    }

    #[Computed]
    public function cuisineOptions()
    {
        return app(RestaurantService::class)->cuisines();
    }

    /** Jumlah filter lanjutan yang aktif (untuk badge di tombol Filter). */
    #[Computed]
    public function activeCount(): int
    {
        return (int) ! empty($this->tags)
            + (int) ($this->cuisine !== '')
            + (int) ! empty($this->prices)
            + (int) ($this->minScore !== '')
            + (int) ($this->verdict !== '')
            + (int) ($this->dateFrom !== '' || $this->dateTo !== '')
            + (int) ((string) $this->maxPerPerson !== '')
            + (int) $this->only24h;
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'status', 'favoritesOnly', 'only24h', 'tags', 'tagMode', 'cuisine',
            'prices', 'minScore', 'verdict', 'dateFrom', 'dateTo', 'maxPerPerson', 'sort');
        $this->resetPage();
    }

    public function toggleFavorite(int $id, RestaurantService $service): void
    {
        $service->toggleFavorite(Restaurant::findOrFail($id));
    }
};
?>

@php
    $chip = 'inline-block cursor-pointer rounded-full border border-zinc-300 px-3 py-1 text-sm dark:border-zinc-600
             peer-checked:border-orange-500 peer-checked:bg-orange-50 peer-checked:text-orange-700
             dark:peer-checked:bg-orange-950 dark:peer-checked:text-orange-300';
    $priceLabels = [1 => 'Murah', 2 => 'Sedang', 3 => 'Mahal', 4 => 'Sangat mahal'];
@endphp

<div class="flex flex-col gap-5" x-data="{ open: false }">
    <div class="flex items-center justify-between">
        <flux:heading size="xl">Restoran</flux:heading>
        <flux:button variant="primary" icon="plus" :href="route('restaurants.create')" wire:navigate>Tambah</flux:button>
    </div>

    {{-- Baris utama --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
                    placeholder="Cari restoran, menu, atau tag..." class="sm:flex-1" />
        <flux:select wire:model.live="status" class="sm:w-44">
            <flux:select.option value="">Semua status</flux:select.option>
            <flux:select.option value="wishlist">Wishlist</flux:select.option>
            <flux:select.option value="visited">Sudah dikunjungi</flux:select.option>
        </flux:select>
        <flux:button icon="adjustments-horizontal" x-on:click="open = !open">
            Filter @if ($this->activeCount) ({{ $this->activeCount }}) @endif
        </flux:button>
    </div>

    {{-- Panel filter lanjutan --}}
    <div x-show="open" x-cloak x-transition
         class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">

        <div class="grid gap-4 sm:grid-cols-2">
            <flux:select wire:model.live="sort" label="Urutkan">
                <flux:select.option value="name">Nama (A-Z)</flux:select.option>
                <flux:select.option value="score">Skor Worth-It tertinggi</flux:select.option>
                <flux:select.option value="recent">Terakhir dikunjungi</flux:select.option>
            </flux:select>

            <flux:select wire:model.live="verdict" label="Verdict">
                <flux:select.option value="">Semua</flux:select.option>
                <flux:select.option value="recommended">Recommended</flux:select.option>
                <flux:select.option value="okay">Okay</flux:select.option>
                <flux:select.option value="avoid">Avoid</flux:select.option>
            </flux:select>

            <flux:select wire:model.live="cuisine" label="Jenis masakan">
                <flux:select.option value="">Semua</flux:select.option>
                @foreach ($this->cuisineOptions as $c)
                    <flux:select.option value="{{ $c }}">{{ $c }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="minScore" label="Skor Worth-It minimal">
                <flux:select.option value="">Semua</flux:select.option>
                <flux:select.option value="3">3,0 ke atas</flux:select.option>
                <flux:select.option value="3.5">3,5 ke atas</flux:select.option>
                <flux:select.option value="4">4,0 ke atas</flux:select.option>
                <flux:select.option value="4.5">4,5 ke atas</flux:select.option>
            </flux:select>
        </div>

        {{-- Level harga --}}
        <div class="flex flex-col gap-2">
            <div class="text-sm font-medium">Level harga</div>
            <div class="flex flex-wrap gap-2">
                @foreach ($priceLabels as $val => $label)
                    <label wire:key="fp-{{ $val }}">
                        <input type="checkbox" wire:model.live="prices" value="{{ $val }}" class="peer sr-only">
                        <span class="{{ $chip }}">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        {{-- Tag --}}
        @if ($this->tagOptions->isNotEmpty())
            <div class="flex flex-col gap-2">
                <div class="flex items-center justify-between gap-3">
                    <div class="text-sm font-medium">Tag</div>
                    @if (count($tags) > 1)
                        <flux:select wire:model.live="tagMode" size="sm" class="!w-52">
                            <flux:select.option value="any">Salah satu tag (ATAU)</flux:select.option>
                            <flux:select.option value="all">Semua tag (DAN)</flux:select.option>
                        </flux:select>
                    @endif
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach ($this->tagOptions as $t)
                        <label wire:key="ft-{{ $t->id }}">
                            <input type="checkbox" wire:model.live="tags" value="{{ $t->id }}" class="peer sr-only">
                            <span class="{{ $chip }}">#{{ $t->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <flux:input wire:model.live.debounce.500ms="maxPerPerson" type="number" inputmode="numeric" min="0"
                        label="Maksimal harga per orang (Rp)" placeholder="Contoh: 50000" />
            <div></div>
            <flux:input wire:model.live="dateFrom" type="date" label="Dikunjungi dari" />
            <flux:input wire:model.live="dateTo" type="date" label="Sampai" />
        </div>

        <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
            <flux:checkbox wire:model.live="favoritesOnly" label="Favorit saja ❤️" />
            <flux:checkbox wire:model.live="only24h" label="Buka 24 jam" />
            <button type="button" wire:click="resetFilters" class="ml-auto text-sm text-orange-600 underline">
                Reset semua
            </button>
        </div>
    </div>

    <flux:text class="text-sm">{{ $this->restaurants->total() }} restoran</flux:text>

    {{-- Daftar --}}
    <div class="flex flex-col gap-3">
        @forelse ($this->restaurants as $r)
            <div wire:key="r-{{ $r->id }}"
                 class="flex items-center gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                <a href="{{ route('restaurants.show', $r) }}" wire:navigate class="flex min-w-0 flex-1 items-center gap-3">
                    @if ($r->coverPhoto)
                        <img src="{{ $r->coverPhoto->thumbUrl() }}" alt="" loading="lazy" class="size-16 shrink-0 rounded-lg object-cover">
                    @else
                        <div class="flex size-16 shrink-0 items-center justify-center rounded-lg bg-zinc-100 dark:bg-zinc-800">
                            <flux:icon.building-storefront class="size-6 text-zinc-400" />
                        </div>
                    @endif

                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="truncate font-semibold">{{ $r->name }}</span>
                            <x-verdict-badge :verdict="$r->verdict" />
                            @if ($r->status === 'wishlist')
                                <flux:badge size="sm" color="blue">Wishlist</flux:badge>
                            @endif
                        </div>
                        <flux:text class="text-sm">
                            {{ collect([$r->cuisine_type, $r->priceLabel()])->filter()->implode(' · ') ?: '—' }}
                            @if ($r->worth_it_score) · ⭐ {{ number_format($r->worth_it_score, 1) }} @endif
                        </flux:text>
                        @php $st = $r->openStatus(); @endphp
                        @if ($st)
                            <div class="text-xs {{ $st['open'] ? 'text-green-600' : 'text-zinc-500' }}">● {{ $st['label'] }}</div>
                        @endif
                        @if ($r->tags->isNotEmpty())
                            <div class="mt-1 flex flex-wrap gap-1">
                                @foreach ($r->tags as $tag)
                                    <span class="text-xs text-orange-600">#{{ $tag->name }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </a>

                <button type="button" wire:click="toggleFavorite({{ $r->id }})" class="p-2" aria-label="Favorit">
                    <flux:icon.heart :variant="$r->is_favorite ? 'solid' : 'outline'"
                                     class="size-6 {{ $r->is_favorite ? 'text-red-500' : 'text-zinc-400' }}" />
                </button>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-600">
                <flux:text>Tidak ada restoran yang cocok.</flux:text>
                <button type="button" wire:click="resetFilters" class="mt-2 text-sm text-orange-600 underline">Reset filter</button>
            </div>
        @endforelse
    </div>

    {{ $this->restaurants->links() }}
</div>