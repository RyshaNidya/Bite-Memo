<?php

use App\Models\Tag;
use App\Services\TagService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Data & Tag')] class extends Component
{
    public string $name = '';
    public ?int $editingId = null;
    public string $editName = '';

    #[Computed]
    public function tags()
    {
        return app(TagService::class)->withCounts();
    }

    public function add(TagService $service): void
    {
        $this->validate(['name' => 'required|string|max:40'], ['name.required' => 'Isi nama tag.']);

        $service->create($this->name);
        $this->reset('name');
        unset($this->tags);
    }

    public function startEdit(int $id): void
    {
        $this->editingId = $id;
        $this->editName = Tag::findOrFail($id)->name;
        $this->resetErrorBag();
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'editName');
        $this->resetErrorBag();
    }

    public function saveEdit(TagService $service): void
    {
        $this->validate(['editName' => 'required|string|max:40'], ['editName.required' => 'Isi nama tag.']);

        try {
            $service->rename(Tag::findOrFail($this->editingId), $this->editName);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->addError('editName', $e->validator->errors()->first());

            return;
        }

        $this->cancelEdit();
        unset($this->tags);
    }

    public function delete(int $id, TagService $service): void
    {
        $service->delete(Tag::findOrFail($id));
        unset($this->tags);
    }
};
?>

<div class="mx-auto flex w-full max-w-2xl flex-col gap-8">
    <flux:heading size="xl">Data & Tag</flux:heading>

    {{-- Kelola tag --}}
    <div class="flex flex-col gap-3">
        <flux:heading size="lg">Kelola tag</flux:heading>

        <form wire:submit="add" class="flex gap-2">
            <flux:input wire:model="name" placeholder="Tag baru, contoh: HiddenGem" class="flex-1" />
            <flux:button type="submit" variant="primary" icon="plus">Tambah</flux:button>
        </form>
        @error('name') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

        @forelse ($this->tags as $t)
            <div wire:key="tag-{{ $t->id }}"
                 class="flex items-center gap-2 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                @if ($editingId === $t->id)
                    <flux:input wire:model="editName" wire:keydown.enter="saveEdit" wire:keydown.escape="cancelEdit"
                                size="sm" class="flex-1" autofocus />
                    <flux:button size="sm" variant="primary" wire:click="saveEdit">Simpan</flux:button>
                    <flux:button size="sm" variant="ghost" wire:click="cancelEdit">Batal</flux:button>
                @else
                    <div class="min-w-0 flex-1">
                        <span class="font-medium text-orange-600">#{{ $t->name }}</span>
                        <flux:text class="text-xs">{{ $t->restaurants_count }} restoran</flux:text>
                    </div>
                    <flux:button size="sm" variant="ghost" icon="pencil" wire:click="startEdit({{ $t->id }})" aria-label="Ubah nama" />
                    <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $t->id }})"
                                 wire:confirm="Hapus tag #{{ $t->name }}? Tag dilepas dari {{ $t->restaurants_count }} restoran, restorannya tetap ada."
                                 aria-label="Hapus tag" />
                @endif
            </div>
            @if ($editingId === $t->id)
                @error('editName') <p class="-mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            @endif
        @empty
            <flux:text class="text-sm">Belum ada tag. Tambahkan di sini, atau langsung dari form restoran.</flux:text>
        @endforelse
    </div>

    {{-- Export --}}
    <div class="flex flex-col gap-3">
        <flux:heading size="lg">Export data (CSV)</flux:heading>
        <flux:text class="text-sm">Bisa dibuka di Excel atau Google Sheets. Foto tidak ikut diexport.</flux:text>

        @foreach ([
            ['restaurants', 'Restoran', 'Nama, skor, verdict, tag, alamat'],
            ['visits', 'Kunjungan', 'Tanggal, total bayar, pajak, semua rating'],
            ['items', 'Menu yang dipesan', 'Menu, harga, rating, pesan lagi'],
        ] as [$type, $label, $desc])
            <a href="{{ route('export', $type) }}"
               class="flex items-center justify-between gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                <div>
                    <div class="font-medium">{{ $label }}</div>
                    <flux:text class="text-xs">{{ $desc }}</flux:text>
                </div>
                <flux:icon.arrow-down-tray class="size-5 text-zinc-500" />
            </a>
        @endforeach
    </div>
</div>