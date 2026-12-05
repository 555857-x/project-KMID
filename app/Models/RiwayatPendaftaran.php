<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPendaftaran extends Model
{
    protected $table = 'riwayat_pendaftarans';

    protected $fillable = [
        'pendaftar_id',
        'judul',
        'keterangan',
        'status_saat_itu',
        'divisi_saat_itu',
    ];

    /**
     * Pemilik catatan riwayat pendaftaran.
     */
    public function pendaftar(): BelongsTo
    {
        return $this->belongsTo(Pendaftar::class, 'pendaftar_id');
    }
}
