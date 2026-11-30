<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Berita extends Model
{
    public const STATUS_PUBLISHED = 'Dipublikasikan';

    public const STATUS_DRAFT = 'Draf';

    /** Kategori = keyword utama. Menentukan berita muncul di section mana. */
    public const KATEGORI = [
        'prestasi' => 'Prestasi',
        'kegiatan' => 'Kegiatan',
        'kompetisi' => 'Info Kompetisi',
        'pengumuman' => 'Pengumuman',
    ];

    /** Penjelasan tempat tampil, dipakai di form admin. */
    public const TAMPIL_DI = [
        'prestasi' => 'Berita KMID, Prestasi LIDM (Impact), Galeri Aktivitas',
        'kegiatan' => 'Berita KMID, Galeri Aktivitas',
        'kompetisi' => 'Berita KMID, Info kompetisi nasional (Information)',
        'pengumuman' => 'Berita KMID saja',
    ];

    public const MAX_TAGS = 5;

    protected $table = 'beritas';

    protected $fillable = [
        'judul',
        'slug',
        'kategori',
        'label',
        'lokasi',
        'ringkasan',
        'isi',
        'cover',
        'tags',
        'is_featured',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeLatestPublished(Builder $query): Builder
    {
        return $query->orderByDesc('published_at')->orderByDesc('id');
    }

    /** Berita yang punya kata kunci (tag) tertentu, dicocokkan lewat slug-nya. */
    public function scopeWithTag(Builder $query, string $tagSlug): Builder
    {
        return $query->where('tag_index', 'like', '%,'.Str::slug($tagSlug).',%');
    }

    /**
     * Simpan tag sekaligus indeks slug-nya. Pakai mutator (bukan event) supaya tetap
     * terisi walau seeder berjalan dengan WithoutModelEvents.
     */
    public function setTagsAttribute($value): void
    {
        $tags = is_string($value) ? (json_decode($value, true) ?? []) : array_values((array) ($value ?? []));
        $slugs = array_values(array_filter(array_map(fn ($t) => Str::slug($t), $tags)));

        $this->attributes['tags'] = $tags ? json_encode($tags) : null;
        $this->attributes['tag_index'] = $slugs ? ','.implode(',', $slugs).',' : null;
    }

    public function getKategoriLabelAttribute(): string
    {
        return self::KATEGORI[$this->kategori] ?? Str::headline($this->kategori);
    }

    /** Teks badge kecil: label khusus (mis. "Emas • LIDM 2024") atau nama kategori. */
    public function getBadgeAttribute(): string
    {
        return $this->label ?: $this->kategori_label;
    }

    /** Tanggal tayang dalam bahasa Indonesia, mis. "24 November 2026". */
    public function getTanggalAttribute(): string
    {
        return $this->published_at ? $this->published_at->copy()->locale('id')->translatedFormat('d F Y') : '-';
    }

    public function getCoverUrlAttribute(): string
    {
        if (! $this->cover) {
            return asset('images/desainKMID/Hi-fi-design/activity_img_0.png');
        }

        if (Str::startsWith($this->cover, ['http://', 'https://'])) {
            return $this->cover;
        }

        if (Str::startsWith($this->cover, 'images/')) {
            return asset($this->cover);
        }

        return Storage::url($this->cover);
    }

    /** @return array<int, string> */
    public function tagSlugs(): array
    {
        return array_map(fn ($t) => Str::slug($t), $this->tags ?? []);
    }

    /** Paragraf isi berita (dipisah baris kosong). @return array<int, string> */
    public function paragraphs(): array
    {
        return array_values(array_filter(array_map('trim', preg_split("/\R{2,}/", (string) $this->isi))));
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags((string) $this->isi)) / 200));
    }

    /** Ubah teks "LIDM 2024, Emas" jadi array tag bersih (maks 5, tanpa duplikat). @return array<int, string> */
    public static function parseTags(?string $raw): array
    {
        $tags = collect(preg_split('/[,\n]/', (string) $raw))
            ->map(fn ($t) => trim(preg_replace('/\s+/', ' ', $t)))
            ->filter()
            ->unique(fn ($t) => Str::slug($t))
            ->take(self::MAX_TAGS)
            ->values()
            ->all();

        return $tags;
    }

    public static function uniqueSlug(string $judul, ?int $ignoreId = null): string
    {
        $base = Str::slug(Str::limit($judul, 180, '')) ?: 'berita';
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
