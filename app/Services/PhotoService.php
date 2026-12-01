<?php

namespace App\Services;

use App\Models\Photo;
use App\Models\Restaurant;
use App\Models\Visit;
use App\Models\VisitItem;
use Carbon\Carbon;
use GdImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PhotoService
{
    private const FULL = 1600;
    private const THUMB = 480;

    /**
     * Simpan foto: validasi benar-benar gambar, encode ulang (membuang sisa EXIF),
     * buat thumbnail, lalu catat di tabel photos.
     */
    public function store(Model $target, string $type, UploadedFile $file, ?int $takenAtMs = null): Photo
    {
        $src = @imagecreatefromstring($file->get());
        if (! $src) {
            throw new InvalidArgumentException('File bukan gambar yang valid.');
        }

        $disk = Storage::disk(config('bitememo.photo_disk'));
        $dir = 'photos/'.now()->format('Y/m');
        $name = (string) Str::uuid();
        $path = "$dir/$name.jpg";
        $thumbPath = "$dir/{$name}_t.jpg";

        $full = $this->fit($src, self::FULL);
        $disk->put($path, $this->jpeg($full, 82));
        $disk->put($thumbPath, $this->jpeg($this->fit($src, self::THUMB), 78));

        $photo = $target->photos()->create([
            'type'       => $type,
            'path'       => $path,
            'thumb_path' => $thumbPath,
            'width'      => imagesx($full),
            'height'     => imagesy($full),
            'taken_at'   => $takenAtMs ? Carbon::createFromTimestampMs($takenAtMs) : null,
        ]);

        // Foto makanan/tempat pertama otomatis jadi cover restoran
        if (in_array($type, ['food', 'place'], true)) {
            $restaurant = $this->restaurantOf($target);
            if ($restaurant && ! $restaurant->cover_photo_id) {
                $restaurant->update(['cover_photo_id' => $photo->id]);
            }
        }

        return $photo;
    }

    /** Galeri gabungan: foto restoran + semua foto kunjungan + foto hidangannya. */
    public function galleryFor(Restaurant $restaurant): Collection
    {
        $visitIds = $restaurant->visits()->pluck('id');
        $itemIds = VisitItem::whereIn('visit_id', $visitIds)->pluck('id');

        return Photo::query()
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('photoable_type', Restaurant::class)->where('photoable_id', $restaurant->id))
                ->orWhere(fn ($q) => $q->where('photoable_type', Visit::class)->whereIn('photoable_id', $visitIds))
                ->orWhere(fn ($q) => $q->where('photoable_type', VisitItem::class)->whereIn('photoable_id', $itemIds)))
            ->orderByDesc('id')
            ->get();
    }

    public function setCover(Restaurant $restaurant, Photo $photo): void
    {
        $restaurant->update(['cover_photo_id' => $photo->id]);
    }

    public function delete(Photo $photo): void
    {
        $photo->delete(); // file fisik dihapus oleh hook di model Photo, cover otomatis null
    }

    private function restaurantOf(Model $target): ?Restaurant
    {
        return match (true) {
            $target instanceof Restaurant => $target,
            $target instanceof Visit      => $target->restaurant,
            $target instanceof VisitItem  => $target->visit->restaurant,
            default                       => null,
        };
    }

    private function fit(GdImage $img, int $max): GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);

        if (max($w, $h) <= $max) {
            return $img;
        }

        $scale = $max / max($w, $h);

        return imagescale($img, (int) round($w * $scale), (int) round($h * $scale), IMG_BICUBIC);
    }

    private function jpeg(GdImage $img, int $quality): string
    {
        ob_start();
        imagejpeg($img, null, $quality);

        return ob_get_clean();
    }

    public function photoUrl(Photo $photo, bool $thumb = false): string
    {
        $filePath = ltrim($thumb ? ($photo->thumb_path ?: $photo->path) : $photo->path, '/');
        $host = request()?->getHost() ?? '127.0.0.1';
        $scheme = request()?->getScheme() ?? 'http';
        $port = request()?->getPort();
        $portSuffix = ($port && ! in_array($port, [80, 443], true)) ? ':'.$port : '';

        // Jika dibuka lewat Tailscale (IP 100.64.0.0/10 atau domain .ts.net)
        if (str_ends_with($host, '.ts.net') || preg_match('/^100\.(6[4-9]|[7-9]\d|1[01]\d|12[0-7])\./', $host)) {
            return "{$scheme}://{$host}{$portSuffix}/storage/{$filePath}";
        }

        // Jika dibuka lewat lokal (127.0.0.1 / localhost / LAN)
        return "{$scheme}://{$host}{$portSuffix}/storage/{$filePath}";
    }
}