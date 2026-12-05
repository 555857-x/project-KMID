<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class Divisi extends Model
{
    /**
     * Daftar divisi bawaan saat migrasi awal atau tabel belum tersedia.
     *
     * @var list<string>
     */
    public const DEFAULT_DIVISIONS = [
        'Perlombaan',
        'Humas & Publikasi',
        'Media Creative',
        'IPDP',
        'ITDP',
        'Poster Digital Pendidikan',
        'MicroTeaching Digital Pendidikan',
        'Video Digital Pendidikan',
    ];

    protected $table = 'divisis';

    protected $fillable = [
        'name',
        'order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('order')->orderBy('id');
    }

    /**
     * Daftar nama divisi aktif untuk pilihan pendaftaran dan form admin.
     *
     * @return Collection<int, string>
     */
    public static function activeNames(): Collection
    {
        if (! Schema::hasTable('divisis')) {
            return collect(self::DEFAULT_DIVISIONS);
        }

        return self::query()->active()->ordered()->pluck('name');
    }

    /**
     * Seluruh nama divisi (aktif maupun nonaktif) terurut.
     *
     * @return Collection<int, string>
     */
    public static function allNames(): Collection
    {
        if (! Schema::hasTable('divisis')) {
            return collect(self::DEFAULT_DIVISIONS);
        }

        return self::query()->ordered()->pluck('name');
    }
}
