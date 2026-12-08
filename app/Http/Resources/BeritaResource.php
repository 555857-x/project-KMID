<?php

namespace App\Http\Resources;

use App\Models\Berita;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/** @mixin Berita */
class BeritaResource extends JsonResource
{
    /** true = sertakan isi lengkap (halaman detail). */
    public bool $withIsi = false;

    public function full(): static
    {
        $this->withIsi = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'slug' => $this->slug,
            'judul' => $this->judul,
            'kategori' => $this->kategori,
            'kategori_label' => $this->kategori_label,
            'badge' => $this->badge,
            'lokasi' => $this->lokasi,
            'ringkasan' => $this->ringkasan,
            'cover_url' => self::publicUrl($this->cover, 'images/desainKMID/Hi-fi-design/activity_img_0.png'),
            'tags' => $this->tags ?? [],
            'is_featured' => (bool) $this->is_featured,
            'tanggal' => $this->tanggal,
            'published_at' => $this->published_at?->toIso8601String(),
            'menit_baca' => $this->readingMinutes(),
        ];

        if ($this->withIsi) {
            $data['isi'] = $this->isi;
            $data['paragraf'] = $this->paragraphs();
        }

        return $data;
    }

    /**
     * URL absolut ikut host request (bukan APP_URL), supaya gambar tetap kebuka
     * dari emulator (10.0.2.2) atau HP (IP laptop).
     */
    public static function publicUrl(?string $path, ?string $fallback = null): ?string
    {
        $path = $path ?: $fallback;
        if (! $path) {
            return null;
        }
        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }
        if (Str::startsWith($path, ['images/', 'uploads/', 'storage/'])) {
            return url($path);
        }

        return url('storage/'.ltrim($path, '/'));
    }
}
