<?php

use App\Models\Restaurant;
use App\Models\WishlistMenu;
use App\Services\RestaurantService;
use App\Services\WishlistService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Wishlist')] class extends Component
{
    public string $newRestaurant = '';
    public array $newMenu = [];

    #[Computed]
    public function restaurants()
    {
        return app(WishlistService::class)->restaurants();
    }

    public function addRestaurant(WishlistService $service): void
    {
        $this->validate([
            'newRestaurant' => ['required', 'string', 'max:150', Rule::unique('restaurants', 'name')],
        ], [
            'newRestaurant.required' => 'Isi nama restoran.',
            'newRestaurant.unique'   => 'Restoran itu sudah ada di daftar.',
        ]);

        $service->quickAdd($this->newRestaurant);
        $this->reset('newRestaurant');
    }

    public function addMenu(int $id, WishlistService $service): void
    {
        $this->validate(
            ["newMenu.$id" => 'required|string|max:150'],
            ["newMenu.$id.required" => 'Isi nama menu.'],
        );

        $service->addMenu(Restaurant::findOrFail($id), $this->newMenu[$id]);
        unset($this->newMenu[$id]);
    }

    public function removeMenu(int $id, WishlistService $service): void
    {
        $service->removeMenu(WishlistMenu::findOrFail($id));
    }

        public function convert(int $id, WishlistService $service)
    {
        $restaurant = Restaurant::where('status', 'wishlist')->findOrFail($id);
        $visit = $service->convert($restaurant);

        return $this->redirectRoute('visits.edit', $visit, navigate: true);
    }

    public function remove(int $id, RestaurantService $service): void
    {
        $service->delete(Restaurant::where('status', 'wishlist')->findOrFail($id));
    }
};
?>

<div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
    <flux:heading size="xl">Wishlist</flux:heading>

    <form wire:submit="addRestaurant" class="flex flex-col gap-2">
        <div class="flex gap-2">
            <flux:input wire:model="newRestaurant" placeholder="Restoran yang ingin dicoba..." class="flex-1" />
            <flux:button type="submit" variant="primary" icon="plus">Tambah</flux:button>
        </div>
        @error('newRestaurant') <flux:text class="text-sm text-red-600">{{ $message }}</flux:text> @enderror
        <flux:text class="text-xs">
            Mau isi alamat, tag, dan detail lain?
            <a href="{{ route('restaurants.create') }}" wire:navigate class="text-orange-600 underline">Pakai form lengkap</a>
        </flux:text>
    </form>

    <div class="flex flex-col gap-4">
        @forelse ($this->restaurants as $r)
            <div wire:key="w-{{ $r->id }}"
                 class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <a href="{{ route('restaurants.show', $r) }}" wire:navigate class="font-semibold">{{ $r->name }}</a>
                        @if ($r->cuisine_type)
                            <flux:text class="text-sm">{{ $r->cuisine_type }}</flux:text>
                        @endif
                    </div>
                    <flux:button size="sm" variant="ghost" icon="trash" wire:click="remove({{ $r->id }})"
                                 wire:confirm="Hapus {{ $r->name }} dari wishlist?" aria-label="Hapus" />
                </div>

                <div class="flex flex-col gap-1">
                    <flux:text class="text-sm font-medium">Menu incaran</flux:text>
                    @forelse ($r->wishlistMenus as $m)
                        <div wire:key="wm-{{ $m->id }}" class="flex items-center justify-between text-sm">
                            <span>• {{ $m->name }}</span>
                            <button type="button" wire:click="removeMenu({{ $m->id }})"
                                    class="px-2 text-zinc-400 hover:text-red-500" aria-label="Hapus menu">×</button>
                        </div>
                    @empty
                        <flux:text class="text-sm">Belum ada.</flux:text>
                    @endforelse

                    <div class="mt-1 flex gap-2">
                        <flux:input size="sm" wire:model="newMenu.{{ $r->id }}"
                                    wire:keydown.enter.prevent="addMenu({{ $r->id }})"
                                    placeholder="Tambah menu incaran..." class="flex-1" />
                        <flux:button size="sm" wire:click="addMenu({{ $r->id }})">Tambah</flux:button>
                    </div>
                    @error('newMenu.'.$r->id) <flux:text class="text-sm text-red-600">{{ $message }}</flux:text> @enderror
                </div>

                <flux:button variant="primary" icon="check" wire:click="convert({{ $r->id }})"
                             wire:confirm="Jadikan kunjungan hari ini? Menu incaran akan masuk ke draft kunjungan.">
                    Sudah dikunjungi
                </flux:button>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-600">
                <flux:text>Wishlist kosong. Tambahkan tempat yang ingin kamu coba.</flux:text>
            </div>
        @endforelse
    </div>
</div>