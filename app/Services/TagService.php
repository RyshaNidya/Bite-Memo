<?php

namespace App\Services;

use App\Models\Tag;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TagService
{
    public function normalize(string $name): string
    {
        return Str::limit(ltrim(trim($name), '#'), 40, '');
    }

    /** Pakai penulisan tag yang sudah ada supaya tidak dobel (hiddengem vs HiddenGem). */
    public function canonicalName(string $name): string
    {
        $name = $this->normalize($name);

        return Tag::where('slug', Str::slug($name))->value('name') ?? $name;
    }

    public function suggestions(string $input, array $exclude = []): Collection
    {
        return Tag::query()
            ->when($input !== '', fn ($q) => $q->where('name', 'like', '%'.ltrim($input, '#').'%'))
            ->whereNotIn('name', $exclude)
            ->orderBy('name')
            ->limit(8)
            ->pluck('name');
    }

    /** Ubah daftar nama jadi id tag, buat yang belum ada. */
    public function idsFor(array $names): Collection
    {
        return collect($names)->map(
            fn ($n) => Tag::firstOrCreate(['slug' => Str::slug($n)], ['name' => $n])->id
        );
    }

        public function all(): Collection
    {
        return Tag::orderBy('name')->get(['id', 'name']);
    }
}