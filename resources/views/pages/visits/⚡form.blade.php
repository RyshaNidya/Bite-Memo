<?php

use App\Models\Restaurant;
use App\Models\Visit;
use App\Services\VisitService;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Kunjungan')] class extends Component
{
    public ?Visit $visit = null;

    public string $restaurant_id = '';
    public string $visit_date = '';
    public $party_size = 1;
    public string $companions = '';
    public $total_paid = '';
    public string $notes = '';

    public String $tax_percent = '0';
    public bool $autoTotal = True;

    public $rating_taste = '';
    public $rating_service = '';
    public $rating_ambience = '';
    public $rating_cleanliness = '';
    public $rating_value = '';
    public string $revisit = '';

    public array $items = [];

    public function mount(?Visit $visit = null): void
    {
        if ($visit?->exists) {
            $this->visit = $visit->load('items');
            $this->restaurant_id = (string) $visit->restaurant_id;
            $this->visit_date = $visit->visit_date->toDateString();
            $this->party_size = $visit->party_size;
            $this->companions = $visit->companions ?? '';
            $this->total_paid = $visit->total_paid ?? '';
            $this->notes = $visit->notes ?? '';
            $this->rating_taste = $visit->rating_taste ?? '';
            $this->rating_service = $visit->rating_service ?? '';
            $this->rating_ambience = $visit->rating_ambience ?? '';
            $this->rating_cleanliness = $visit->rating_cleanliness ?? '';
            $this->rating_value = $visit->rating_value ?? '';
            $this->revisit = $visit->revisit ?? '';

            $this->tax_percent = (string) $visit->tax_percent;

            $this->items = $visit->items->map(fn ($i) => [
                'uid'           => Str::random(8),
                'id'            => $i->id,
                'name'          => $i->name,
                'price'         => $i->price ?? '',
                'qty'           => $i->qty,
                'rating'        => $i->rating ?? '',
                'would_reorder' => (bool) $i->would_reorder,
                'is_favorite'   => $i->is_favorite,
                
            ])->all();

            $calc = $this->calc()['total'];
            $this->autoTotal = $visit->total_paid === null
                || ($calc > 0 && (int)$visit->total_paid === $calc);

        } else {
            $this->visit_date = now()->toDateString();
            $this->restaurant_id = (string) request()->query('restaurant', '');
            $this->prefillTax();
        }

        if (! $this->items) {
            $this->addItem();
        }
    }

    #[Computed]
    public function restaurants()
    {
        return Restaurant::orderBy('name')->get(['id', 'name']);
    }

    // #[Computed]
    // public function itemsTotal(): int{
    //     return (int) collect($this->items)->sum(
    //         fn ($i) => ((int) ($i['price'] ?: 0)) * ((int) ($i['qty'] ?: 1))
    //     );
    // }

    public function addItem(): void
    {
        $this->items[] = [
            'uid' => Str::random(8), 'id' => null, 'name' => '', 'price' => '',
            'qty' => 1, 'rating' => '', 'would_reorder' => false, 'is_favorite' => false,
        ];
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        $this->syncTotal();
    }

    // public function useItemsTotal(): void
    // {
    //     $this->total_paid = $this->itemsTotal;
    // }

    public function saveDraft(VisitService $service)
    {
        return $this->persist($service, false);
    }

    public function saveComplete(VisitService $service)
    {
        return $this->persist($service, true);
    }

    public function delete(VisitService $service)
    {
        $restaurantId = $this->visit->restaurant_id;
        $service->delete($this->visit);

        return $this->redirectRoute('restaurants.show', $restaurantId, navigate: true);
    }

    protected function persist(VisitService $service, bool $complete)
    {
        // Baris menu kosong diabaikan
        $this->items = array_values(array_filter($this->items, fn ($i) => trim($i['name'] ?? '') !== ''));

        $rating = $complete ? 'required|integer|between:1,5' : 'nullable|integer|between:1,5';

        $data = $this->validate([
            'restaurant_id'      => 'required|exists:restaurants,id',
            'visit_date'         => 'required|date|before_or_equal:today',
            'party_size'         => 'required|integer|between:1,50',
            'companions'         => 'nullable|string|max:255',
            'total_paid'         => ($complete ? 'required' : 'nullable').'|integer|min:0',
            'notes'              => 'nullable|string|max:2000',
            'rating_taste'       => $rating,
            'rating_service'     => $rating,
            'rating_ambience'    => $rating,
            'rating_cleanliness' => $rating,
            'rating_value'       => $rating,
            'revisit'            => ($complete ? 'required' : 'nullable').'|in:definitely,maybe,never',
            'items.*.name'       => 'required|string|max:150',
            'items.*.price'      => 'nullable|integer|min:0',
            'items.*.qty'        => 'nullable|integer|between:1,99',
            'items.*.rating'     => 'nullable|integer|between:1,5',
            'tax_percent'        => 'required|in:0,10,11',
        ], [
            'restaurant_id.required'   => 'Pilih restoran dulu.',
            'total_paid.required'      => 'Total bayar wajib diisi untuk kunjungan lengkap.',
            'revisit.required'         => 'Pilih apakah kamu mau balik lagi.',
            'visit_date.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
            '*.required'               => 'Wajib diisi.',
            '*.between'                => 'Pilih nilai 1 sampai 5.',
        ]);

        $visit = $service->save($this->visit, $data, $this->items, $complete);

        if (! $complete) {
            session()->flash('ok', 'Draft tersimpan. Kamu bisa menambah foto di bawah.');

            return $this->redirectRoute('visits.edit', $visit, navigate: true);
        }

        // return $this->redirectRoute('restaurants.show', $visit->restaurant_id, navigate: true);
        return $this->redirectRoute('visits.show', $visit, navigate: true);
    }

        protected function calc(): array
    {
        $sub = (int) collect($this->items)->sum(
            fn ($i) => ((int) ($i['price'] ?: 0)) * ((int) ($i['qty'] ?: 1))
        );
        $tax = (int) round($sub * ((int) $this->tax_percent) / 100);

        return ['subtotal' => $sub, 'tax' => $tax, 'total' => $sub + $tax];
    }

    #[Computed]
    public function summary(): array
    {
        return $this->calc();
    }

    protected function syncTotal(): void
    {
        if ($this->autoTotal) {
            $total = $this->calc()['total'];
            $this->total_paid = $total > 0 ? $total : '';
        }
    }

    protected function prefillTax(): void
    {
        if ($this->visit || ! $this->restaurant_id) {
            return;
        }

        $last = Visit::where('restaurant_id', $this->restaurant_id)
            ->orderByDesc('visit_date')->orderByDesc('id')->value('tax_percent');

        $this->tax_percent = (string) ($last ?? 0);
        $this->syncTotal();
    }

    public function updated($name): void
    {
        if (str_starts_with($name, 'items.') || $name === 'tax_percent') {
            $this->syncTotal();
        }
    }

    public function updatedTotalPaid(): void
    {
        $this->autoTotal = false;
    }

    public function updatedRestaurantId(): void
    {
        $this->prefillTax();
    }

    public function autoCalc(): void
    {
        $this->autoTotal = true;
        $this->syncTotal();
    }
};
?>

<div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
        @if (session('ok'))
            <flux:callout variant="success" icon="check-circle" :heading="session('ok')" />
        @endif
    <div>
        <flux:heading size="xl">{{ $visit ? 'Edit Kunjungan' : 'Catat Kunjungan' }}</flux:heading>
        @if ($visit?->status === 'draft')
            <flux:badge size="sm" color="amber" class="mt-2">Draft: lengkapi lalu simpan</flux:badge>
        @endif
    </div>

    <form wire:submit.prevent class="flex flex-col gap-6">

        {{-- Info dasar --}}
        <div class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:select wire:model.live="restaurant_id" label="Restoran">
                <flux:select.option value="">Pilih restoran...</flux:select.option>
                @foreach ($this->restaurants as $r)
                    <flux:select.option value="{{ $r->id }}">{{ $r->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="visit_date" type="date" label="Tanggal" :max="now()->toDateString()" />
                <flux:input wire:model="party_size" type="number" inputmode="numeric" min="1" label="Jumlah orang" />
            </div>

            <flux:input wire:model="companions" label="Dengan siapa" placeholder="Teman kantor, pacar..." />
        </div>

        {{-- Foto  --}}
        <div class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:heading size="lg">Foto kunjungan</flux:heading>
            @if ($visit)
                <livewire:photo-uploader kind="visit" :target="$visit->id" :key="'pu-v-'.$visit->id" />
            @else
                <flux:text class="text-sm">Klik "Simpan sebagai draft" dulu, lalu foto bisa ditambahkan.</flux:text>
            @endif
        </div>

        {{-- Menu --}}
        <div class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:heading size="lg">Menu yang dipesan</flux:heading>

            @foreach ($items as $i => $item)
                <div wire:key="item-{{ $item['uid'] }}"
                     class="flex flex-col gap-3 rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800/50">
                    <div class="flex items-start gap-2">
                        <flux:input wire:model="items.{{ $i }}.name" placeholder="Nama menu" class="flex-1" />
                        <flux:button size="sm" variant="ghost" icon="trash"
                                     wire:click="removeItem({{ $i }})" aria-label="Hapus menu" />
                    </div>
                    @error("items.$i.name") <p class="text-sm text-red-600">{{ $message }}</p> @enderror

                    <div class="grid grid-cols-2 gap-3">
                        <flux:input wire:model.live.debounce.500ms="items.{{ $i }}.price" type="number"
                                    inputmode="numeric" min="0" label="Harga (Rp)" placeholder="Opsional" />
                        <flux:input wire:model.live.debounce.500ms="items.{{ $i }}.qty" type="number"
                                    inputmode="numeric" min="1" label="Jumlah" />
                    </div>

                    <x-rating-input label="Rating menu" model="items.{{ $i }}.rating" :value="$item['rating']" />

                    <div class="flex flex-wrap gap-x-6 gap-y-2">
                        <flux:checkbox wire:model="items.{{ $i }}.would_reorder" label="Pesan lagi" />
                        <flux:checkbox wire:model="items.{{ $i }}.is_favorite" label="Favorit ❤️" />
                        @if ($item['id'])
                            <livewire:photo-uploader kind="item" :target="$item['id']" :key="'pu-i-'.$item['id']" />
                        @endif
                    </div>
                </div>
            @endforeach

            <flux:button type="button" icon="plus" wire:click="addItem">Tambah menu</flux:button>
        </div>

        {{-- Pembayaran --}}
                {{-- Pembayaran --}}
        <div class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:select wire:model.live="tax_percent" label="Pajak restoran">
                <flux:select.option value="0">Tanpa pajak</flux:select.option>
                <flux:select.option value="10">Pajak 10%</flux:select.option>
                <flux:select.option value="11">Pajak 11%</flux:select.option>
            </flux:select>

            @if ($this->summary['subtotal'] > 0)
                <div class="flex flex-col gap-1 rounded-lg bg-zinc-50 p-3 text-sm dark:bg-zinc-800/50">
                    <div class="flex justify-between">
                        <span>Subtotal menu</span>
                        <span>Rp {{ number_format($this->summary['subtotal'], 0, ',', '.') }}</span>
                    </div>
                    @if ($this->summary['tax'] > 0)
                        <div class="flex justify-between">
                            <span>Pajak {{ $tax_percent }}%</span>
                            <span>Rp {{ number_format($this->summary['tax'], 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between font-semibold">
                        <span>Total hitungan</span>
                        <span>Rp {{ number_format($this->summary['total'], 0, ',', '.') }}</span>
                    </div>
                </div>
            @endif

            <flux:input wire:model="total_paid" type="number" inputmode="numeric" min="0"
                        label="Total bayar (Rp)" />

            @if (! $autoTotal && $this->summary['total'] > 0)
                <button type="button" wire:click="autoCalc" class="self-start text-sm text-orange-600 underline">
                    Hitung otomatis dari menu (Rp {{ number_format($this->summary['total'], 0, ',', '.') }})
                </button>
            @endif
        </div>

        {{-- Rating --}}
        <div class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:heading size="lg">Penilaian</flux:heading>
            <x-rating-input label="Rasa" model="rating_taste" :value="$rating_taste" />
            <x-rating-input label="Pelayanan" model="rating_service" :value="$rating_service" />
            <x-rating-input label="Suasana" model="rating_ambience" :value="$rating_ambience" />
            <x-rating-input label="Kebersihan" model="rating_cleanliness" :value="$rating_cleanliness" />
            <x-rating-input label="Value: harga sepadan?" model="rating_value" :value="$rating_value" />
        </div>

        {{-- Revisit --}}
        <div class="flex flex-col gap-2 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:heading size="lg">Mau balik lagi?</flux:heading>
            <div class="grid grid-cols-3 gap-2">
                @foreach (['definitely' => 'Pasti balik', 'maybe' => 'Mungkin', 'never' => 'Nggak lagi'] as $val => $label)
                    <button type="button" wire:click="$set('revisit', '{{ $val }}')"
                            class="rounded-lg border px-2 py-3 text-sm font-medium
                                {{ $revisit === $val
                                    ? 'border-orange-500 bg-orange-50 text-orange-700 dark:bg-orange-950 dark:text-orange-300'
                                    : 'border-zinc-300 dark:border-zinc-600' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
            @error('revisit') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <flux:textarea wire:model="notes" label="Catatan" rows="3" />

        {{-- Aksi --}}
        <div class="flex flex-col gap-3">
            <flux:button type="button" variant="primary" wire:click="saveComplete" wire:loading.attr="disabled">
                Simpan kunjungan
            </flux:button>

            @if (! $visit || $visit->status === 'draft')
                <flux:button type="button" wire:click="saveDraft" wire:loading.attr="disabled">
                    Simpan sebagai draft
                </flux:button>
            @endif

            <div class="flex gap-3">
                <flux:button :href="$visit ? route('visits.show', $visit) : route('visits.index')"
                            wire:navigate>Batal</flux:button>
                @if ($visit)
                    <flux:button variant="danger" icon="trash" wire:click="delete"
                                wire:confirm="Hapus kunjungan ini beserta menu dan fotonya?">Hapus</flux:button>
                @endif
            </div>
        </div>
    </form>
</div>