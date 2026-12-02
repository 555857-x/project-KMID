<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
        'cv_url',
        'portfolio_url',
        'status',
        'motivation',
        'interview_date',
        'interview_time',
        'commitment_letter_path',
    ];

    public const STATUS_AWAL = 'Mendaftar';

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
}
