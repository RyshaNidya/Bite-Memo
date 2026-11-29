<?php

use App\Models\Restaurant;
use App\Models\Visit;
use App\Services\VisitService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Quick Log')] class extends Component
{
    public string $restaurantId = '';
    public string $newName = '';
    public string $visit_date = '';
    public string $notes = '';

    public function mount(): void
    {
        $this->visit_date = now()->toDateString();
    }

    #[Computed]
    public function restaurants()
    {
        return Restaurant::orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function drafts()
    {
        return app(VisitService::class)->drafts();
    }

    public function save(VisitService $service): 
    {
        $isNew = $this->restaurantId === 'new';

        $this->validate([
            'restaurantId' => ['required'],
            'newName'      => $isNew
                ? ['required', 'string', 'max:150', Rule::unique('restaurants', 'name')]
                : ['nullable'],
            'visit_date'   => ['required', 'date', 'before_or_equal:today'],
            'notes'        => ['nullable', 'string', 'max:1000'],
        ], [
            'restaurantId.required' => 'Pilih restoran dulu.',
            'newName.required'      => 'Isi nama restoran baru.',
            'newName.unique'        => 'Restoran dengan nama itu sudah ada, pilih dari daftar.',
            'visit_date.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
        ]);

        $visit = $service->quickLog(
            $isNew ? null : (int) $this->restaurantId,
            $this->newName,
            $this->visit_date,
            $this->notes,
        );

        return $this->redirectRoute('visits.edit', $visit, navigate: true);
    }

    public function deleteDraft(int $id, VisitService $service): void
    {
        $service->delete(Visit::draft()->findOrFail($id));
    }
};
?>

<div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
    <flux:heading size="xl">Quick Log</flux:heading>

    <form wire:submit="save" class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
        @if (session('ok'))
            <flux:callout variant="success" icon="check-circle" :heading="session('ok')" />
        @endif

        <flux:select wire:model.live="restaurantId" label="Makan di mana?">
            <flux:select.option value="">Pilih restoran...</flux:select.option>
            <flux:select.option value="new">+ Restoran baru</flux:select.option>
            @foreach ($this->restaurants as $r)
                <flux:select.option value="{{ $r->id }}">{{ $r->name }}</flux:select.option>
            @endforeach
        </flux:select>

        @if ($restaurantId === 'new')
            <flux:input wire:model="newName" label="Nama restoran baru" autofocus />
        @endif

        <flux:input wire:model="visit_date" type="date" label="Tanggal" :max="now()->toDateString()" />

        <flux:textarea wire:model="notes" label="Catatan singkat (opsional)" rows="2"
                       placeholder="Pesan apa, kesan pertama..." />

        <flux:button type="submit" variant="primary" icon="bolt">Simpan draft</flux:button>
    </form>

    <div class="flex flex-col gap-3">
        <flux:heading size="lg">Draft ({{ $this->drafts->count() }})</flux:heading>

        @forelse ($this->drafts as $d)
            <div wire:key="draft-{{ $d->id }}"
                 class="flex items-center gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                <div class="min-w-0 flex-1">
                    <a href="{{ route('restaurants.show', $d->restaurant) }}" wire:navigate
                       class="font-semibold">{{ $d->restaurant->name }}</a>
                    <flux:text class="text-sm">
                        {{ $d->visit_date->translatedFormat('d M Y') }}
                        @if ($d->notes) · {{ \Illuminate\Support\Str::limit($d->notes, 60) }} @endif
                    </flux:text>
                </div>
                <flux:button size="sm" :href="route('visits.edit', $d)" wire:navigate>Lengkapi</flux:button>
                <flux:button size="sm" variant="ghost" icon="trash" wire:click="deleteDraft({{ $d->id }})"
                             wire:confirm="Hapus draft ini?" aria-label="Hapus draft" />
            </div>
        @empty
            <flux:text>Tidak ada draft. Semua kunjungan sudah lengkap.</flux:text>
        @endforelse
    </div>
</div>