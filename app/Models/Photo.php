<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use InvalidArgumentException;

class Photo extends Model
{
    protected $guarded = [];

    protected $casts = ['taken_at' => 'datetime'];

    protected static function booted(): void
    {
        // Validasi tipe foto sesuai induknya
        static::saving(function (Photo $p) {
            $allowed = static::allowedTypesFor($p->photoable_type);
            if (! in_array($p->type, $allowed, true)) {
                throw new InvalidArgumentException(
                    "Tipe foto '{$p->type}' tidak boleh untuk ".class_basename($p->photoable_type)
                );
            }
        });

        // Hapus file fisik saat record dihapus
        static::deleted(function (Photo $p) {
            $disk = static::disk();
            foreach ([$p->path, $p->thumb_path] as $file) {
                if ($file) {
                    $disk->delete($file);
                }
            }
        });
    }

    public static function allowedTypesFor(string $class): array
    {
        return config('bitememo.photo_types.'.class_basename($class), []);
    }

    public function photoable(): MorphTo { return $this->morphTo(); }

        protected static function disk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(config('bitememo.photo_disk'));

        return $disk;
    }

    // public function url(): string
    // {
    //     return static::disk()->url($this->path);
    // }

    // public function thumbUrl(): string
    // {
    //     return static::disk()->url($this->thumb_path ?: $this->path);
    // }

    public function url(): string
    {
        return app(\App\Services\PhotoService::class)->photoUrl($this, thumb: false);
    }

    public function thumbUrl(): string
    {
        return app(\App\Services\PhotoService::class)->photoUrl($this, thumb: true);
    }
}
