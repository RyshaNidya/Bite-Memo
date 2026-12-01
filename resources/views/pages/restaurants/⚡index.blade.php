<?php

use App\Models\Restaurant;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use App\Services\RestaurantService;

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

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatus(): void { $this->resetPage(); }
    public function updatedFavoritesOnly(): void { $this->resetPage(); }
    public function updatedOnly24h(): void { $this->resetPage(); }
    
    #[Computed]
    public function restaurants()
    {
        return app(RestaurantService::class)->paginate($this->search, $this->status, $this->favoritesOnly, $this->only24h);
    }

    public function toggleFavorite(int $id, RestaurantService $service): void
    {
        $service->toggleFavorite(Restaurant::findOrFail($id));
    }
};
?>

<div class="flex flex-col gap-5">
    <div class="flex items-center justify-between">
        <flux:heading size="xl">Restoran</flux:heading>
        <flux:button variant="primary" icon="plus" :href="route('restaurants.create')" wire:navigate>
            Tambah
        </flux:button>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
                    placeholder="Cari nama atau jenis masakan..." class="sm:flex-1" />
        <flux:select wire:model.live="status" class="sm:w-48">
            <flux:select.option value="">Semua status</flux:select.option>
            <flux:select.option value="wishlist">Wishlist</flux:select.option>
            <flux:select.option value="visited">Sudah dikunjungi</flux:select.option>
        </flux:select>
        <flux:checkbox wire:model.live="favoritesOnly" label="Favorit saja" />
        <flux:checkbox wire:model.live="only24h" label="Buka 24 jam" />
    </div>

    <div class="flex flex-col gap-3">
        @forelse ($this->restaurants as $r)
            <div wire:key="r-{{ $r->id }}"
                 class="flex items-center gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                <a href="{{ route('restaurants.show', $r) }}" wire:navigate class="flex min-w-0 flex-1 items-center gap-3">
                    @if ($r->coverPhoto)
                        <img src="{{ $r->coverPhoto->thumbUrl() }}" alt="" class="size-16 shrink-0 rounded-lg object-cover">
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
                        
                        {{-- Opening Hours --}}
                        @php $st = $r->openStatus(); @endphp
                        @if ($st)
                            <div class="text-xs {{ $st['open'] ? 'text-green-600' : 'text-zinc-500' }}">
                                ● {{ $st['label'] }}
                            </div>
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
                <flux:text>Belum ada restoran. Tambahkan yang pertama.</flux:text>
            </div>
        @endforelse
    </div>

    {{ $this->restaurants->links() }}
</div>