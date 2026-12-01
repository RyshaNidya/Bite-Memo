<?php

use App\Models\Restaurant;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use App\Services\RestaurantService;
use App\Services\TagService;

new #[Title('Form Restoran')] class extends Component
{
    public ?Restaurant $restaurant = null;

    public string $name = '';
    public string $address = '';
    public string $maps_url = '';
    public string $cuisine_type = '';
    public $price_range = '';
    public string $status = 'wishlist';
    public bool $is_favorite = false;
    public string $notes = '';

    public array $tags = [];
    public array $hours = [];
    public bool $is_24h = false;
    public string $tagInput = '';

    public function mount(?Restaurant $restaurant = null): void
    {
        if ($restaurant?->exists) {
            $this->restaurant = $restaurant;
            $this->name = $restaurant->name;
            $this->address = $restaurant->address ?? '';
            $this->maps_url = $restaurant->maps_url ?? '';
            $this->cuisine_type = $restaurant->cuisine_type ?? '';
            $this->price_range = $restaurant->price_range ?? '';
            $this->status = $restaurant->status;
            $this->is_favorite = $restaurant->is_favorite;
            $this->notes = $restaurant->notes ?? '';
            $this->tags = $restaurant->tags->pluck('name')->all();
            $this->is_24h = $restaurant->is_24h;
        }

        $saved = $this->restaurant?->opening_hours ?? [];
        foreach (range(1,7) as $d) {
            $this->hours[$d] = [
                'open' => (bool) ($saved[$d]['open'] ?? false),
                'from' => $saved[$d]['from'] ?? '10:00',
                'to' => $saved[$d]['to'] ?? '22:00',
            ];
        }
    }

    public function copyFromMonday(): void {
        foreach (range(2,7) as $d){
            $this->hours[$d] = $this->hours[1];
        }
    }

    #[Computed]
    public function suggestions()
    {
        return app(TagService::class)->suggestions($this->tagInput, $this->tags);
    }

    #[Computed]
    public function cuisines()
    {
        return app(RestaurantService::class)->cuisines();
    }

    public function addTag(TagService $tagService, ?string $name = null): void
    {
        $name = $tagService->canonicalName($name ?? $this->tagInput);

        if ($name !== '' && ! in_array($name, $this->tags, true)) {
            $this->tags[] = $name;
        }

        $this->tagInput = '';
    }

    public function removeTag(int $index): void
    {
        unset($this->tags[$index]);
        $this->tags = array_values($this->tags);
    }

    public function save(RestaurantService $service)
    {
        if (trim($this->tagInput) !== '') {
            $this->addTag(app(TagService::class));
        }

        $data = $this->validate([
            'name'         => 'required|string|max:150',
            'address'      => 'nullable|string|max:255',
            'maps_url'     => 'nullable|url|max:500',
            'cuisine_type' => 'nullable|string|max:60',
            'price_range'  => 'nullable|integer|between:1,4',
            'status'       => 'required|in:wishlist,visited',
            'is_favorite'  => 'boolean',
            'is_24h'      => 'boolean',
            'notes'        => 'nullable|string|max:2000',
        ]);

        if (! $this->is_24h) {
            foreach ($this->hours as $d => $h) {
                if ($h['open'] && (
                    ! preg_match('/^\d{2}:\d{2}$/', $h['from'])
                    || ! preg_match('/^\d{2}:\d{2}$/', $h['to'])
                    || $h['from'] === $h['to']
                )) {
                    $this->addError("hours.$d.to", 'Isi jam buka dan tutup, dan keduanya tidak boleh sama.');

                    return;
                }
            }
        }

        $data['opening_hours'] = ! $this->is_24h && collect($this->hours)->contains(fn ($h) => $h['open'])
            ? collect($this->hours)->map(fn ($h) => [
                'open' => (bool) $h['open'], 'from' => $h['from'], 'to' => $h['to'],
            ])->all()
            : null;

        $restaurant = $service->save($this->restaurant, $data, $this->tags);

        return $this->redirectRoute('restaurants.show', $restaurant, navigate: true);
    }
};
?>

<div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
    <flux:heading size="xl">{{ $restaurant ? 'Edit Restoran' : 'Tambah Restoran' }}</flux:heading>

    <form wire:submit="save" class="flex flex-col gap-5">
        <flux:input wire:model="name" label="Nama restoran" required autofocus />

        <flux:input wire:model="cuisine_type" label="Jenis masakan" list="cuisines"
                    placeholder="Sate, Kafe, Ramen..." />
        <datalist id="cuisines">
            @foreach ($this->cuisines as $c)
                <option value="{{ $c }}">
            @endforeach
        </datalist>

        <div class="grid gap-5 sm:grid-cols-2">
            <flux:select wire:model="price_range" label="Kisaran harga">
                <flux:select.option value="">—</flux:select.option>
                <flux:select.option value="1">Murah</flux:select.option>
                <flux:select.option value="2">Sedang</flux:select.option>
                <flux:select.option value="3">Mahal</flux:select.option>
                <flux:select.option value="4">Sangat mahal</flux:select.option>
            </flux:select>

            <flux:select wire:model="status" label="Status">
                <flux:select.option value="wishlist">Wishlist (belum dikunjungi)</flux:select.option>
                <flux:select.option value="visited">Sudah dikunjungi</flux:select.option>
            </flux:select>
        </div>

        <flux:input wire:model="address" label="Alamat" />
        <flux:input wire:model="maps_url" label="Link Google Maps" type="url" placeholder="https://maps.app.goo.gl/..." />

        {{-- Tag --}}
        <div class="flex flex-col gap-2">
            <flux:input wire:model.live="tagInput" wire:keydown.enter.prevent="addTag"
                        label="Tag" placeholder="Ketik lalu Enter, contoh: HiddenGem" />

            @if ($tags)
                <div class="flex flex-wrap gap-2">
                    @foreach ($tags as $i => $tag)
                        <flux:badge color="orange" wire:key="tag-{{ $tag }}">
                            #{{ $tag }}
                            <button type="button" wire:click="removeTag({{ $i }})" class="ml-1" aria-label="Hapus tag">×</button>
                        </flux:badge>
                    @endforeach
                </div>
            @endif

            @if ($this->suggestions->isNotEmpty())
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span class="text-zinc-500">Saran:</span>
                    @foreach ($this->suggestions as $s)
                        <button type="button" wire:click="addTag(@js($s))" wire:key="sg-{{ $s }}"
                                class="rounded-full border border-zinc-300 px-2 py-0.5 text-zinc-600 hover:bg-zinc-100 dark:border-zinc-600 dark:text-zinc-300 dark:hover:bg-zinc-800">
                            #{{ $s }}
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

                <div class="flex flex-col gap-3">
            <flux:heading size="lg">Jam operasional</flux:heading>

            <flux:checkbox wire:model.live="is_24h" label="Buka 24 jam" />

            @unless ($is_24h)
                <div class="flex items-center justify-between">
                    <flux:text class="text-sm">Kosongkan semua centang kalau jamnya belum diketahui.</flux:text>
                    <button type="button" wire:click="copyFromMonday" class="shrink-0 text-sm text-orange-600 underline">
                        Samakan dengan Senin
                    </button>
                </div>

                @foreach (\App\Models\Restaurant::DAYS as $d => $label)
                    <div wire:key="h-{{ $d }}" class="flex flex-wrap items-center gap-3">
                        <div class="w-24">
                            <flux:checkbox wire:model.live="hours.{{ $d }}.open" :label="$label" />
                        </div>
                        @if ($hours[$d]['open'])
                            <flux:input type="time" size="sm" wire:model="hours.{{ $d }}.from" class="!w-32" />
                            <span>–</span>
                            <flux:input type="time" size="sm" wire:model="hours.{{ $d }}.to" class="!w-32" />
                        @else
                            <flux:text class="text-sm">Tutup</flux:text>
                        @endif
                    </div>
                    @error("hours.$d.to") <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                @endforeach
            @endunless
        </div>
        <flux:textarea wire:model="notes" label="Catatan" rows="3" />

        <flux:checkbox wire:model="is_favorite" label="Tandai sebagai favorit ❤️" />

        <div class="flex gap-3">
            <flux:button type="submit" variant="primary">Simpan</flux:button>
            <flux:button :href="$restaurant ? route('restaurants.show', $restaurant) : route('restaurants.index')" wire:navigate>
                Batal
            </flux:button>
        </div>
    </form>
</div>