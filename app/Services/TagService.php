<?php

namespace App\Services;

use App\Models\Tag;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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

        public function withCounts(): Collection
    {
        return Tag::withCount('restaurants')->orderBy('name')->get();
    }

    /** Nama valid: tidak kosong, dan slug-nya belum dipakai tag lain. */
    protected function guard(string $name, ?int $exceptId = null): string
    {
        $name = $this->normalize($name);
        $slug = Str::slug($name);

        if ($slug === '') {
            throw ValidationException::withMessages(['name' => 'Nama tag tidak valid.']);
        }

        $taken = Tag::where('slug', $slug)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages(['name' => 'Tag itu sudah ada.']);
        }

        return $name;
    }

    public function create(string $name): Tag
    {
        return Tag::create(['name' => $this->guard($name)]);
    }

    public function rename(Tag $tag, string $name): Tag
    {
        $tag->update(['name' => $this->guard($name, $tag->id)]);

        return $tag;
    }

    public function delete(Tag $tag): void
    {
        $tag->delete(); // relasi ke restoran ikut terhapus (cascade), restorannya tetap aman
    }
}