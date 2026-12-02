<?php

use App\Services\AnalyticsService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Menu Favorit')] class extends Component
{
    #[Computed]
    public function menus()
    {
        return app(AnalyticsService::class)->favoriteMenus(100);
    }
};
?>

<div class="mx-auto flex w-full max-w-2xl flex-col gap-5">
    <div>
        <a href="{{ route('dashboard') }}" wire:navigate class="text-sm text-orange-600">← Dashboard</a>
        <flux:heading size="xl">Menu favorit ❤️</flux:heading>
        <flux:text class="text-sm">{{ $this->menus->count() }} menu</flux:text>
    </div>

    @forelse ($this->menus as $m)
        <div wire:key="fm-{{ $m->restaurant_id }}-{{ $m->name_key }}"
             class="flex items-center gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
            @if ($m->photo)
                <img src="{{ $m->photo->thumbUrl() }}" alt="" loading="lazy" class="size-16 shrink-0 rounded-lg object-cover">
            @else
                <div class="flex size-16 shrink-0 items-center justify-center rounded-lg bg-zinc-100 dark:bg-zinc-800">
                    <flux:icon.heart class="size-6 text-zinc-400" />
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
        <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-600">
            <flux:text>Belum ada menu favorit. Centang "Favorit" pada menu di form kunjungan.</flux:text>
        </div>
    @endforelse
</div>