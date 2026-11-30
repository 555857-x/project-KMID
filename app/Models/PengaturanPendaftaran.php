<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan open recruitment (satu baris saja).
 * Periode berlangsung = dibuka DAN hari ini di antara tanggal mulai dan selesai.
 */
class PengaturanPendaftaran extends Model
{
    public const DEFAULT_PERSYARATAN = "1. Mahasiswa aktif Universitas Gadjah Mada.\n2. Menggunakan email UGM yang aktif.\n3. Mengisi data pendaftaran dengan lengkap.\n4. Melampirkan CV dan motivasi singkat.\n5. Bersedia mengikuti tahapan seleksi KMID.";

    protected $fillable = ['is_open', 'tanggal_mulai', 'tanggal_selesai', 'persyaratan'];

    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public static function current(): self
    {
        // Tabel belum dimigrasi: anggap pendaftaran dibuka tanpa batas tanggal.
        if (! Schema::hasTable('pengaturan_pendaftarans')) {
            return new self(['is_open' => true, 'persyaratan' => self::DEFAULT_PERSYARATAN]);
        }

        return self::query()->first()
            ?? self::create(['is_open' => true, 'persyaratan' => self::DEFAULT_PERSYARATAN]);
    }

    public function isBerlangsung(?CarbonInterface $now = null): bool
    {
        $today = ($now ?? now())->copy()->startOfDay();

        if (! $this->is_open) {
            return false;
        }
        if ($this->tanggal_mulai && $today->lt($this->tanggal_mulai->copy()->startOfDay())) {
            return false;
        }
        if ($this->tanggal_selesai && $today->gt($this->tanggal_selesai->copy()->startOfDay())) {
            return false;
        }

        return true;
    }

    /** Alasan singkat kalau periode tidak berlangsung. */
    public function alasanTutup(?CarbonInterface $now = null): ?string
    {
        if ($this->isBerlangsung($now)) {
            return null;
        }
        $today = ($now ?? now())->copy()->startOfDay();
        if ($this->is_open && $this->tanggal_mulai && $today->lt($this->tanggal_mulai)) {
            return 'Pendaftaran baru dibuka '.$this->tanggal_mulai->locale('id')->translatedFormat('j F Y').'.';
        }

        return 'Periode pendaftaran sudah ditutup.';
    }

    public function tanggalSelesaiLabel(): ?string
    {
        return $this->tanggal_selesai?->locale('id')->translatedFormat('j F Y');
    }
}
