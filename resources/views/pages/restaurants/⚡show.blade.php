<?php

use App\Models\Restaurant;
use Livewire\Attributes\Title;
use Livewire\Component;
use App\Services\RestaurantService;

new #[Title('Detail Restoran')] class extends Component
{
    public Restaurant $restaurant;

    public function mount(Restaurant $restaurant): void
    {
        $this->restaurant = $restaurant->load(['tags', 'coverPhoto']);
    }

    public function toggleFavorite(RestaurantService $service): void
    {
        $service->toggleFavorite($this->restaurant);
    }

    public function delete(RestaurantService $service)
    {
        $service->delete($this->restaurant);

        return $this->redirectRoute('restaurants.index', navigate: true);
    }
};
?>

<div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <flux:heading size="xl">{{ $restaurant->name }}</flux:heading>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <x-verdict-badge :verdict="$restaurant->verdict" />
                @if ($restaurant->status === 'wishlist')
                    <flux:badge size="sm" color="blue">Wishlist</flux:badge>
                @endif
                @if ($restaurant->worth_it_score)
                    <flux:text class="text-sm">⭐ Worth-It {{ number_format($restaurant->worth_it_score, 1) }}</flux:text>
                @endif
            </div>
        </div>

        <button type="button" wire:click="toggleFavorite" class="p-2" aria-label="Favorit">
            <flux:icon.heart :variant="$restaurant->is_favorite ? 'solid' : 'outline'"
                             class="size-7 {{ $restaurant->is_favorite ? 'text-red-500' : 'text-zinc-400' }}" />
        </button>
    </div>

    <div class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
        <div><flux:text class="text-sm">Jenis masakan</flux:text>
            <div>{{ $restaurant->cuisine_type ?: '—' }}</div></div>
        <div><flux:text class="text-sm">Kisaran harga</flux:text>
            <div>{{ $restaurant->priceLabel() ?: '—' }}</div></div>
        <div><flux:text class="text-sm">Alamat</flux:text>
            <div>{{ $restaurant->address ?: '—' }}</div></div>
        @if ($restaurant->maps_url)
            <a href="{{ $restaurant->maps_url }}" target="_blank" rel="noopener"
               class="text-sm text-orange-600 underline">Buka di Google Maps</a>
        @endif
        @if ($restaurant->tags->isNotEmpty())
            <div class="flex flex-wrap gap-2">
                @foreach ($restaurant->tags as $tag)
                    <flux:badge color="orange">#{{ $tag->name }}</flux:badge>
                @endforeach
            </div>
        @endif
        @if ($restaurant->notes)
            <div><flux:text class="text-sm">Catatan</flux:text>
                <div class="whitespace-pre-line">{{ $restaurant->notes }}</div></div>
        @endif
    </div>

    @if ($restaurant->is_24h || $restaurant->opening_hours)
        @php $st = $restaurant->openStatus(); $today = now()->dayOfWeekIso; @endphp
        <div class="flex flex-col gap-2 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <div class="flex items-center justify-between">
                <flux:heading size="lg">Jam operasional</flux:heading>
                <flux:badge size="sm" :color="$st['open'] ? 'green' : 'zinc'">{{ $st['open'] ? 'Buka' : 'Tutup' }}</flux:badge>
            </div>
            <flux:text class="text-sm">{{ $st['label'] }}</flux:text>

            @foreach (\App\Models\Restaurant::DAYS as $d => $label)
                @php $h = $restaurant->opening_hours[$d] ?? null; @endphp
                <div class="flex justify-between text-sm {{ $d === $today ? 'font-semibold' : '' }}">
                    <span>{{ $label }}</span>
                    <span>{{ ($h['open'] ?? false) ? $h['from'].' – '.$h['to'] : 'Tutup' }}</span>
                </div>
            @endforeach
        </div>
    @endif

    {{-- galeri --}}
    <div class="flex flex-col gap-3">
        <flux:heading size="lg">Galeri</flux:heading>
        <livewire:photo-uploader kind="restaurant" :target="$restaurant->id" :key="'pu-r-'.$restaurant->id" />
    </div>

    <div class="flex flex-col gap-3">
        <flux:heading size="lg">Riwayat kunjungan</flux:heading>
        @forelse ($restaurant->visits()->latest('visit_date')->get() as $v)
            <a href="{{ route('visits.edit', $v) }}"  wire:key="v-{{ $v->id }}" class="flex items-center justify-between rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                <div>
                    <div class="font-medium">{{ $v->visit_date->translatedFormat('d M Y') }}</div>
                    @if ($v->worth_it_score)
                        <flux:text class="text-sm">⭐ Worth-It {{ number_format($v->worth_it_score, 1) }}</flux:text>
                    @endif
                    <flux:text class="text-sm">
                        {{ $v->total_paid ? 'Rp '.number_format($v->total_paid, 0, ',', '.') : 'Total belum diisi' }}
                    </flux:text>
                    
                </div>
                <flux:badge size="sm" :color="$v->status === 'draft' ? 'amber' : 'green'">
                    {{ $v->status === 'draft' ? 'Draft' : 'Lengkap' }}
                </flux:badge>
            </a>
        @empty
            <flux:text>Belum ada kunjungan.</flux:text>
        @endforelse
            <flux:button icon="plus" variant="primary" :href="route('visits.create', ['restaurant' => $restaurant->id])" wire:navigate>
                Catat kunjungan
            </flux:button>
    </div>

    <div class="flex gap-3">
        <flux:button icon="pencil" :href="route('restaurants.edit', $restaurant)" wire:navigate>Edit</flux:button>
        <flux:button variant="danger" icon="trash" wire:click="delete"
                    wire:confirm="Hapus restoran ini beserta semua kunjungan dan fotonya?">
            Hapus
        </flux:button>
    </div>
</div>