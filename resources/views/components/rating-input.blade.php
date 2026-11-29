@props(['label' => null, 'model', 'value' => null])
<div>
    @if ($label)
        <div class="mb-1 text-sm font-medium">{{ $label }}</div>
    @endif
    <div class="flex gap-1">
        @for ($i = 1; $i <= 5; $i++)
            <button type="button"
                    wire:click="$set('{{ $model }}', {{ (int) $value === $i ? "''" : $i }})"
                    class="text-3xl leading-none {{ $i <= (int) $value ? 'text-orange-500' : 'text-zinc-300 dark:text-zinc-600' }}"
                    aria-label="{{ $i }} bintang">★</button>
        @endfor
    </div>
    @error($model) <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>