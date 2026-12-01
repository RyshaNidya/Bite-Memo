<?php

use App\Models\Photo;
use App\Models\Restaurant;
use App\Models\Visit;
use App\Models\VisitItem;
use App\Services\PhotoService;
use Illuminate\Validation\Rule;
// use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public string $kind = 'visit';   // restaurant | visit | item
    public int $targetId = 0;
    public string $type = '';
    public array $uploads = [];
    public string $error = '';

    public function mount(string $kind, int $target): void
    {
        $this->kind = $kind;
        $this->targetId = $target;
        $this->type = $this->types[0];
    }

    #[Computed]
    public function target()
    {
        return match ($this->kind) {
            'restaurant' => Restaurant::findOrFail($this->targetId),
            'visit'      => Visit::findOrFail($this->targetId),
            'item'       => VisitItem::findOrFail($this->targetId),
        };
    }

    #[Computed]
    public function types(): array
    {
        return Photo::allowedTypesFor(get_class($this->target));
    }

    #[Computed]
    public function photos()
    {
        return $this->kind === 'restaurant'
            ? app(PhotoService::class)->galleryFor($this->target)
            : $this->target->photos()->orderBy('id')->get();
    }

    public function saveUploads(array $times, PhotoService $service): void
    {
        $this->error = '';

        $this->validate([
            'type'      => ['required', Rule::in($this->types)],
            'uploads'   => 'required|array|max:10',
            'uploads.*' => 'image|max:8192',
        ], [
            'uploads.*.image' => 'File harus berupa gambar.',
            'uploads.*.max'   => 'Ukuran foto terlalu besar.',
            'uploads.max'     => 'Maksimal 10 foto sekali unggah.',
        ]);

        try {
            foreach ($this->uploads as $i => $file) {
                $service->store($this->target, $this->type, $file, $times[$i] ?? null);
            }
        } catch (\InvalidArgumentException $e) {
            $this->error = $e->getMessage();
        }

        $this->reset('uploads');
        unset($this->photos, $this->target);
    }

    public function delete(int $id, PhotoService $service): void
    {
        abort_unless($this->photos->contains('id', $id), 404);

        $service->delete(Photo::findOrFail($id));
        unset($this->photos, $this->target);
    }

    public function setCover(int $id, PhotoService $service): void
    {
        abort_unless($this->kind === 'restaurant' && $this->photos->contains('id', $id), 404);

        $service->setCover($this->target, Photo::findOrFail($id));
        unset($this->target);
    }
};
?>

@php
    $labels = ['food' => 'Makanan', 'place' => 'Tempat', 'menu_board' => 'Menu resto', 'receipt' => 'Struk'];
    $coverId = $kind === 'restaurant' ? $this->target->cover_photo_id : null;
@endphp

<div class="flex flex-col gap-3"
     x-data="{
        busy: false,
        error: '',
        async pick(e) {
            const files = Array.from(e.target.files);
            e.target.value = '';
            if (!files.length) return;
            this.busy = true;
            this.error = '';
            try {
                const out = [];
                const times = [];
                for (const f of files) {
                    out.push(await this.compress(f));
                    times.push(f.lastModified);
                }
                await new Promise((ok, fail) => this.$wire.uploadMultiple('uploads', out, ok, fail));
                await this.$wire.saveUploads(times);
            } catch (err) {
                this.error = 'Gagal mengunggah foto. Coba lagi.';
            }
            this.busy = false;
        },
        async compress(file) {
            const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
            const scale = Math.min(1, 1600 / Math.max(bmp.width, bmp.height));
            const w = Math.round(bmp.width * scale);
            const h = Math.round(bmp.height * scale);
            const canvas = document.createElement('canvas');
            canvas.width = w;
            canvas.height = h;
            canvas.getContext('2d').drawImage(bmp, 0, 0, w, h);
            if (bmp.close) bmp.close();
            const blob = await new Promise(r => canvas.toBlob(r, 'image/jpeg', 0.82));
            if (!blob) throw new Error('compress');
            return new File([blob], 'photo.jpg', { type: 'image/jpeg' });
        }
     }">

    <div class="flex flex-wrap items-center gap-2">
        @if (count($this->types) > 1)
            <flux:select wire:model="type" size="sm" class="!w-40">
                @foreach ($this->types as $t)
                    <flux:select.option value="{{ $t }}">{{ $labels[$t] }}</flux:select.option>
                @endforeach
            </flux:select>
        @endif

        <flux:button size="sm" icon="camera" x-on:click="$refs.camera.click()" x-bind:disabled="busy">Ambil foto</flux:button>
        <flux:button size="sm" icon="photo" x-on:click="$refs.gallery.click()" x-bind:disabled="busy">Galeri</flux:button>
        <span x-show="busy" x-cloak class="text-sm text-zinc-500">Mengunggah...</span>

        <input x-ref="camera" type="file" accept="image/*" capture="environment" class="hidden" x-on:change="pick($event)">
        <input x-ref="gallery" type="file" accept="image/*" multiple class="hidden" x-on:change="pick($event)">
    </div>

    <p x-show="error" x-cloak x-text="error" class="text-sm text-red-600"></p>
    @if ($error) <p class="text-sm text-red-600">{{ $error }}</p> @endif
    @if ($errors->any()) <p class="text-sm text-red-600">{{ $errors->first() }}</p> @endif

    @if ($this->photos->isNotEmpty())
        <div class="grid {{ $kind === 'item' ? 'grid-cols-4' : 'grid-cols-3' }} gap-2">
            @foreach ($this->photos as $p)
                <div wire:key="ph-{{ $p->id }}" class="relative overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                    {{-- <a href="{{ $p->url() }}" target="_blank" rel="noopener">
                        <img src="{{ $p->thumbUrl() }}" alt="" loading="lazy" class="aspect-square w-full object-cover">
                    </a> --}}
                    <a href="{{ app(\App\Services\PhotoService::class)->photoUrl($p) }}" target="_blank" rel="noopener">
                        <img src="{{ app(\App\Services\PhotoService::class)->photoUrl($p, thumb: true) }}" alt="" loading="lazy" class="aspect-square w-full object-cover">
                    </a>

                    @if ($kind !== 'item')
                        <span class="absolute left-1 top-1 rounded bg-black/60 px-1.5 py-0.5 text-[10px] text-white">{{ $labels[$p->type] }}</span>
                    @endif

                    <button type="button" wire:click="delete({{ $p->id }})" wire:confirm="Hapus foto ini?"
                            class="absolute right-1 top-1 flex size-6 items-center justify-center rounded-full bg-black/60 text-xs text-white"
                            aria-label="Hapus foto">✕</button>

                    @if ($kind === 'restaurant')
                        @if ($coverId === $p->id)
                            <span class="absolute bottom-1 left-1 rounded bg-orange-500 px-1.5 py-0.5 text-[10px] font-medium text-white">★ Cover</span>
                        @else
                            <button type="button" wire:click="setCover({{ $p->id }})"
                                    class="absolute bottom-1 left-1 rounded bg-black/60 px-1.5 py-0.5 text-[10px] text-white">☆ Jadikan cover</button>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>
    @elseif ($kind !== 'item')
        <flux:text class="text-sm">Belum ada foto.</flux:text>
    @endif
</div>