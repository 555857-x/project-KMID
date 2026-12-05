<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Pendaftar extends Model
{
    use HasFactory;

    protected $table = 'pendaftars';

    protected $fillable = [
        'name',
        'nim',
        'major',
        'email',
        'phone_number',
        'division',
        'division_1_status',
        'division_2',
        'division_2_status',
        'cv_url',
        'portfolio_url',
        'status',
        'accepted_division',
        'motivation',
        'motivation_2',
        'interview_date',
        'interview_time',
        'commitment_letter_path',
    ];

    public const STATUS_AWAL = 'Mendaftar';

    public const DIVISI_MENUNGGU = 'Menunggu';

    public const DIVISI_LOLOS_BERKAS = 'Lolos Berkas';

    public const DIVISI_LOLOS = 'Lolos Wawancara';

    public const DIVISI_DITERIMA = 'Diterima';

    public const DIVISI_DITOLAK = 'Ditolak';

    /**
     * Divisi final tempat pendaftar lolos berkas, lolos wawancara, atau diterima.
     */
    public function resolvedAcceptedDivision(): ?string
    {
        return $this->accepted_division ?: ($this->division ?: null);
    }

    /**
     * Status tampilan seleksi untuk pilihan divisi 1 atau 2 ("Lolos", "Tidak Diloloskan", atau "Menunggu").
     */
    public function divisionStatusLabel(int $slot): string
    {
        $acceptedStatuses = [self::DIVISI_LOLOS_BERKAS, self::DIVISI_LOLOS, self::DIVISI_DITERIMA];
        $explicitStatus = $slot === 2 ? $this->division_2_status : $this->division_1_status;

        if (! empty($explicitStatus) && $explicitStatus !== self::DIVISI_MENUNGGU) {
            if (in_array($explicitStatus, $acceptedStatuses, true)) {
                return 'Lolos';
            }
            if ($explicitStatus === self::DIVISI_DITOLAK) {
                return 'Tidak Diloloskan';
            }

            return $explicitStatus;
        }

        $targetDivision = $slot === 2 ? $this->division_2 : $this->division;
        if (empty($targetDivision)) {
            return self::DIVISI_MENUNGGU;
        }

        if ($this->status === 'Tidak Lolos') {
            return 'Tidak Diloloskan';
        }

        if (in_array($this->status, $acceptedStatuses, true)) {
            if (! empty($this->accepted_division)) {
                return $this->accepted_division === $targetDivision
                    ? 'Lolos'
                    : 'Tidak Diloloskan';
            }

            if ($slot === 1 && in_array($this->status, [self::DIVISI_LOLOS, self::DIVISI_DITERIMA], true)) {
                return 'Lolos';
            }
        }

        return self::DIVISI_MENUNGGU;
    }

    /**
     * Pendaftar boleh mengubah / membatalkan selama periode pendaftaran
     * berlangsung dan berkasnya belum diproses admin.
     */
    public function bisaDiubah(?PengaturanPendaftaran $pengaturan = null): bool
    {
        $pengaturan ??= PengaturanPendaftaran::current();

        return ($this->status ?? self::STATUS_AWAL) === self::STATUS_AWAL
            && $pengaturan->isBerlangsung();
    }

    /**
     * Relasi ke slot wawancara.
     */
    public function jadwalWawancara()
    {
        return $this->hasOne(JadwalWawancara::class, 'pendaftar_id');
    }

    /**
     * Riwayat aktivitas pendaftaran peserta.
     */
    public function riwayats(): HasMany
    {
        return $this->hasMany(RiwayatPendaftaran::class, 'pendaftar_id')->latest('id');
    }

    /**
     * Catat satu aktivitas riwayat pendaftaran jika tabel sudah tersedia.
     */
    public function catatRiwayat(string $judul, ?string $keterangan = null): ?RiwayatPendaftaran
    {
        if (! Schema::hasTable('riwayat_pendaftarans')) {
            return null;
        }

        return $this->riwayats()->create([
            'judul' => $judul,
            'keterangan' => $keterangan,
            'status_saat_itu' => $this->status ?? self::STATUS_AWAL,
            'divisi_saat_itu' => $this->division,
        ]);
    }
}
