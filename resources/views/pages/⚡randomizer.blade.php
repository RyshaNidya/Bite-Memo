<?php

use App\Services\RestaurantService;
use App\Services\TagService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Makan di Mana?')] class extends Component
{
    public array $tags = [];
    public string $tagMode = 'any';
    public string $cuisine = '';
    public $maxPerPerson = '';
    public bool $openNow = false;
    public bool $includeOkay = false;
    public bool $favoritesOnly = false;

    public ?int $resultId = null;
    public array $seen = [];
    public bool $drawn = false;

    /** Filter berubah: hasil lama tidak berlaku lagi. */
    public function updated($name): void
    {
        $this->resultId = null;
        $this->seen = [];
        $this->drawn = false;
    }

    protected function filters(): array
    {
        return [
            'tags' => $this->tags, 'tagMode' => $this->tagMode, 'cuisine' => $this->cuisine,
            'maxPerPerson' => (string) $this->maxPerPerson, 'openNow' => $this->openNow,
            'includeOkay' => $this->includeOkay, 'favoritesOnly' => $this->favoritesOnly,
        ];
    }

    #[Computed]
    public function pool()
    {
        return app(RestaurantService::class)->randomPool($this->filters());
    }

    #[Computed]
    public function result()
    {
        return $this->resultId ? $this->pool->firstWhere('id', $this->resultId) : null;
    }

    #[Computed]
    public function favoriteMenus()
    {
        return $this->result
            ? app(RestaurantService::class)->favoriteMenus($this->result)
            : collect();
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

    public function pick(): void
    {
        $this->drawn = true;
        $pool = $this->pool;

        if ($pool->isEmpty()) {
            $this->resultId = null;

            return;
        }

        $available = $pool->reject(fn ($r) => in_array($r->id, $this->seen, true));

        // Semua sudah muncul: mulai putaran baru, tapi jangan langsung ulang yang tadi
        if ($available->isEmpty()) {
            $this->seen = [];
            $available = $pool->count() > 1
                ? $pool->reject(fn ($r) => $r->id === $this->resultId)
                : $pool;
        }

        $choice = $available->random();
        $this->resultId = $choice->id;
        $this->seen[] = $choice->id;
    }
};
?>

@php
    $chip = 'inline-block cursor-pointer rounded-full border border-zinc-300 px-3 py-1 text-sm dark:border-zinc-600
             peer-checked:border-orange-500 peer-checked:bg-orange-50 peer-checked:text-orange-700
             dark:peer-checked:bg-orange-950 dark:peer-checked:text-orange-300';
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
@endphp

<div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
    <div>
        <flux:heading size="xl">Makan di mana ya?</flux:heading>
        <flux:text class="text-sm">Diacak dari restoran {{ $includeOkay ? 'Recommended dan Okay' : 'Recommended' }} milikmu.</flux:text>
    </div>

    {{-- Filter --}}
    <div class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
        <div class="grid gap-4 sm:grid-cols-2">
            <flux:select wire:model.live="cuisine" label="Jenis masakan">
                <flux:select.option value="">Semua</flux:select.option>
                @foreach ($this->cuisineOptions as $c)
                    <flux:select.option value="{{ $c }}">{{ $c }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model.live.debounce.500ms="maxPerPerson" type="number" inputmode="numeric" min="0"
                        label="Budget maks. per orang (Rp)" placeholder="Tanpa batas" />
        </div>

        @if ($this->tagOptions->isNotEmpty())
            <div class="flex flex-col gap-2">
                <div class="flex items-center justify-between gap-3">
                    <div class="text-sm font-medium">Suasana / tag</div>
                    @if (count($tags) > 1)
                        <flux:select wire:model.live="tagMode" size="sm" class="!w-52">
                            <flux:select.option value="any">Salah satu tag (ATAU)</flux:select.option>
                            <flux:select.option value="all">Semua tag (DAN)</flux:select.option>
                        </flux:select>
                    @endif
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach ($this->tagOptions as $t)
                        <label wire:key="rt-{{ $t->id }}">
                            <input type="checkbox" wire:model.live="tags" value="{{ $t->id }}" class="peer sr-only">
                            <span class="{{ $chip }}">#{{ $t->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="flex flex-wrap gap-x-6 gap-y-2">
            <flux:checkbox wire:model.live="openNow" label="Yang buka sekarang" />
            <flux:checkbox wire:model.live="favoritesOnly" label="Favorit saja ❤️" />
            <flux:checkbox wire:model.live="includeOkay" label="Sertakan yang Okay" />
        </div>

        @if ($openNow)
            <flux:text class="text-xs">Restoran yang jam operasionalnya belum diisi tidak ikut diacak saat filter ini aktif.</flux:text>
        @endif
    </div>

    {{-- Tombol --}}
    <div class="flex flex-col gap-2">
        <flux:button variant="primary" icon="sparkles" wire:click="pick" wire:loading.attr="disabled"
                     :disabled="$this->pool->isEmpty()" class="!py-4 !text-base">
            {{ $drawn && $this->result ? 'Bukan ini, acak lagi' : 'Acak sekarang' }}
        </flux:button>
        <flux:text class="text-center text-sm">{{ $this->pool->count() }} restoran memenuhi syarat</flux:text>
    </div>

    {{-- Hasil --}}
    @if ($this->result)
        @php $r = $this->result; $st = $r->openStatus(); $last = $r->visits->max('visit_date'); @endphp

        <div wire:key="result-{{ $r->id }}"
             class="overflow-hidden rounded-2xl border border-orange-300 dark:border-orange-700">
            @if ($r->coverPhoto)
                <img src="{{ $r->coverPhoto->url() }}" alt="" class="aspect-video w-full object-cover">
            @else
                <div class="flex aspect-video w-full items-center justify-center bg-zinc-100 dark:bg-zinc-800">
                    <flux:icon.building-storefront class="size-12 text-zinc-400" />
                </div>
            @endif

            <div class="flex flex-col gap-3 p-4">
                <div class="flex flex-wrap items-center gap-2">
                    <flux:heading size="xl">{{ $r->name }}</flux:heading>
                    <x-verdict-badge :verdict="$r->verdict" />
                    @if ($r->is_favorite) <span>❤️</span> @endif
                </div>

                <flux:text>
                    {{ collect([$r->cuisine_type, $r->priceLabel()])->filter()->implode(' · ') ?: '—' }}
                    @if ($r->worth_it_score) · ⭐ {{ number_format($r->worth_it_score, 1) }} @endif
                </flux:text>

                @if ($st)
                    <div class="text-sm {{ $st['open'] ? 'text-green-600' : 'text-zinc-500' }}">● {{ $st['label'] }}</div>
                @endif

                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div>
                        <flux:text class="text-xs">Rata-rata per orang</flux:text>
                        <div>{{ $r->avg_pp ? $rp($r->avg_pp) : '—' }}</div>
                    </div>
                    <div>
                        <flux:text class="text-xs">Terakhir ke sana</flux:text>
                        <div>{{ $last ? $last->translatedFormat('d M Y') : '—' }}</div>
                    </div>
                </div>

                @if ($this->favoriteMenus->isNotEmpty())
                    <div>
                        <flux:text class="text-xs">Menu andalan</flux:text>
                        <div class="text-sm">{{ $this->favoriteMenus->implode(' · ') }}</div>
                    </div>
                @endif

                @if ($r->tags->isNotEmpty())
                    <div class="flex flex-wrap gap-1">
                        @foreach ($r->tags as $tag)
                            <span class="text-xs text-orange-600">#{{ $tag->name }}</span>
                        @endforeach
                    </div>
                @endif

                <div class="flex flex-wrap gap-2 pt-1">
                    <flux:button :href="route('restaurants.show', $r)" wire:navigate>Lihat detail</flux:button>
                    <flux:button variant="primary" icon="plus"
                                 :href="route('visits.create', ['restaurant' => $r->id])" wire:navigate>
                        Catat kunjungan
                    </flux:button>
                    @if ($r->maps_url)
                        <flux:button icon="map-pin" :href="$r->maps_url" target="_blank">Maps</flux:button>
                    @endif
                </div>
            </div>
        </div>
    @elseif ($drawn || $this->pool->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-600">
            <flux:text>
                @if ($this->pool->isEmpty())
                    Belum ada restoran yang cocok. Longgarkan filter, atau centang "Sertakan yang Okay".
                @endif
            </flux:text>
        </div>
    @endif
</div>