<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BeritaResource;
use App\Models\Divisi;
use App\Models\JadwalWawancara;
use App\Models\Pendaftar;
use App\Models\PengaturanPendaftaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Portal Pendaftar (Oprec) untuk aplikasi mobile.
 * Aturan sama dengan route /open-recruitment di web:
 * daftar / ubah / batal hanya selama periode berlangsung dan status masih "Mendaftar".
 */
class OprecController extends Controller
{
    private const STATUS_BERKAS_DITERIMA = ['Lolos Berkas', 'Lolos Wawancara', 'Diterima'];

    private const STATUS_LOLOS = ['Lolos Wawancara', 'Diterima'];

    /** Nomor WhatsApp admin, sama dengan halaman /lolos di web. */
    private const WA_ADMIN = '6281382960691';

    /** GET /api/v1/oprec : data pendaftaran milik user + pengaturan + slot wawancara. */
    public function show(Request $request): JsonResponse
    {
        return response()->json($this->state($request));
    }

    /** POST /api/v1/oprec (multipart) : daftar baru atau ubah data. */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'nim' => ['required', 'string', 'max:50'],
            'asal_prodi' => ['required', 'string', 'max:100'],
            'divisi_pertama' => ['required', 'string', 'max:100'],
            'alasan_divisi_pertama' => ['nullable', 'string'],
            'divisi_kedua' => ['nullable', 'string', 'max:100', 'different:divisi_pertama'],
            'alasan_divisi_2' => ['nullable', 'string'],
            'no_whatsapp' => ['nullable', 'string', 'max:30'],
            'file_cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'file_porto' => ['nullable', 'file', 'mimes:pdf,zip,rar,png,jpg,jpeg', 'max:20480'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nim.required' => 'NIM wajib diisi.',
            'asal_prodi.required' => 'Asal program studi wajib diisi.',
            'divisi_pertama.required' => 'Pilihan divisi pertama wajib dipilih.',
            'divisi_kedua.different' => 'Pilihan divisi kedua harus berbeda dengan divisi pertama.',
            'file_cv.mimes' => 'Format berkas CV harus berupa PDF, DOC, atau DOCX.',
            'file_cv.max' => 'Ukuran berkas CV maksimal 10 MB.',
            'file_porto.mimes' => 'Format berkas Portofolio harus berupa PDF, ZIP, RAR, PNG, JPG, atau JPEG.',
            'file_porto.max' => 'Ukuran berkas Portofolio maksimal 20 MB.',
            'no_whatsapp.max' => 'Nomor WhatsApp maksimal 30 karakter.',
        ]);

        $user = $request->user();
        $pengaturan = PengaturanPendaftaran::current();
        $existing = Pendaftar::where('email', $user->email)->first();

        if ($existing ? ! $existing->bisaDiubah($pengaturan) : ! $pengaturan->isBerlangsung()) {
            $pesan = $existing && $pengaturan->isBerlangsung()
                ? 'Berkasmu sudah diproses admin, data pendaftaran tidak bisa diubah lagi.'
                : ($pengaturan->alasanTutup() ?? 'Pendaftaran tidak bisa diubah.');

            return response()->json(['message' => $pesan, 'errors' => ['pendaftaran' => [$pesan]]], 422);
        }

        $data = [
            'name' => $validated['nama_lengkap'],
            'nim' => $validated['nim'],
            'major' => $validated['asal_prodi'],
            'division' => $validated['divisi_pertama'],
            'division_2' => $validated['divisi_kedua'] ?? null,
            'motivation' => $validated['alasan_divisi_pertama'] ?? null,
            'motivation_2' => $validated['alasan_divisi_2'] ?? null,
            'phone_number' => $validated['no_whatsapp'] ?? null,
        ];

        if ($cv = $this->simpanBerkas($request->file('file_cv'), 'cv', 'cv')) {
            $this->hapusBerkas($existing?->cv_url);
            $data['cv_url'] = $cv;
        }
        if ($porto = $this->simpanBerkas($request->file('file_porto'), 'portfolio', 'porto')) {
            $this->hapusBerkas($existing?->portfolio_url);
            $data['portfolio_url'] = $porto;
        }

        $berkas = array_filter([
            isset($data['cv_url']) ? 'CV' : null,
            isset($data['portfolio_url']) ? 'Portofolio' : null,
        ]);

        if ($existing) {
            $existing->update($data);
            $existing->catatRiwayat(
                'Data & Berkas Diperbarui',
                $this->ringkasPilihan($existing).($berkas ? ' Berkas diperbarui: '.implode(' & ', $berkas).'.' : '')
            );
            $message = 'Data pendaftaran berhasil diperbarui.';
        } else {
            $data['email'] = $user->email;
            $data['status'] = Pendaftar::STATUS_AWAL;
            $created = Pendaftar::create($data);
            $created->catatRiwayat(
                'Pendaftaran & Berkas Dikirim',
                $this->ringkasPilihan($created).($berkas ? ' Berkas terunggah: '.implode(' & ', $berkas).'.' : '')
            );
            $message = 'Pendaftaran Oprec KMID berhasil dikirim! Berkas Anda sedang menunggu peninjauan dan persetujuan dari Admin.';
        }

        return response()->json(['message' => $message] + $this->state($request));
    }

    /** DELETE /api/v1/oprec : batalkan pendaftaran. */
    public function destroy(Request $request): JsonResponse
    {
        $pendaftar = Pendaftar::where('email', $request->user()->email)->first();
        if (! $pendaftar) {
            return response()->json(['message' => 'Kamu belum mendaftar.'], 404);
        }

        if (! $pendaftar->bisaDiubah()) {
            return response()->json([
                'message' => 'Pendaftaran tidak bisa dibatalkan karena periode sudah ditutup atau berkas sudah diproses admin.',
            ], 422);
        }

        JadwalWawancara::where('pendaftar_id', $pendaftar->id)->update(['status' => 'Tersedia', 'pendaftar_id' => null]);
        $this->hapusBerkas($pendaftar->cv_url);
        $this->hapusBerkas($pendaftar->portfolio_url);
        $pendaftar->delete();

        return response()->json([
            'message' => 'Pendaftaran kamu sudah dibatalkan. Kamu bisa mendaftar lagi selama periode pendaftaran masih dibuka.',
        ] + $this->state($request));
    }

    /** POST /api/v1/oprec/jadwal {jadwal_id} : pilih slot wawancara (hanya jika lolos berkas). */
    public function pilihJadwal(Request $request): JsonResponse
    {
        $request->validate([
            'jadwal_id' => ['required', 'integer', 'exists:jadwal_wawancaras,id'],
        ], [
            'jadwal_id.required' => 'Silakan pilih salah satu sesi jam wawancara.',
            'jadwal_id.exists' => 'Sesi wawancara tidak ditemukan.',
        ]);

        $pendaftar = Pendaftar::where('email', $request->user()->email)->first();
        if (! $pendaftar || ! in_array($pendaftar->status, self::STATUS_BERKAS_DITERIMA, true)) {
            return response()->json(['message' => 'Jadwal wawancara baru bisa dipilih setelah berkasmu lolos.'], 403);
        }

        $slot = JadwalWawancara::findOrFail($request->integer('jadwal_id'));
        if ($slot->status !== 'Tersedia' && (int) $slot->pendaftar_id !== (int) $pendaftar->id) {
            return response()->json(['message' => 'Sesi ini sudah diambil pendaftar lain. Pilih sesi lain.'], 409);
        }

        JadwalWawancara::where('pendaftar_id', $pendaftar->id)->where('id', '!=', $slot->id)
            ->update(['status' => 'Tersedia', 'pendaftar_id' => null]);
        $slot->update(['status' => 'Terisi', 'pendaftar_id' => $pendaftar->id]);

        $pendaftar->update([
            'interview_date' => $slot->tanggal_pendek,
            'interview_time' => $slot->jam_range,
        ]);
        $pendaftar->catatRiwayat(
            'Jadwal Wawancara Dipilih',
            'Sesi '.$pendaftar->interview_time.' ('.($pendaftar->interview_date ?? '-').').'
        );

        return response()->json([
            'message' => 'Jadwal wawancara berhasil dikonfirmasi untuk sesi '.$slot->jam_range.'!',
        ] + $this->state($request));
    }

    /** POST /api/v1/oprec/surat-komitmen (multipart: surat_komitmen) : hanya pendaftar yang lolos wawancara. */
    public function uploadSuratKomitmen(Request $request): JsonResponse
    {
        $user = $request->user();
        $pendaftar = Pendaftar::where('email', $user->email)->first();
        if ($user->role !== 'pendaftar' || ! $pendaftar || ! in_array($pendaftar->status, self::STATUS_LOLOS, true)) {
            return response()->json(['message' => 'Surat komitmen hanya untuk pendaftar yang lolos wawancara.'], 403);
        }

        $validated = $request->validate([
            'surat_komitmen' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'surat_komitmen.required' => 'Pilih file surat komitmen yang sudah diisi.',
            'surat_komitmen.file' => 'Surat komitmen harus berupa file yang valid.',
            'surat_komitmen.mimes' => 'Surat komitmen harus berformat PDF, JPG, JPEG, atau PNG.',
            'surat_komitmen.max' => 'Ukuran surat komitmen maksimal 10 MB.',
        ]);

        $oldPath = $pendaftar->commitment_letter_path;
        $path = $validated['surat_komitmen']->store('surat-komitmen/'.$pendaftar->id, 'local');
        if ($path === false) {
            return response()->json(['message' => 'Surat komitmen gagal disimpan. Silakan coba lagi.'], 500);
        }

        $pendaftar->update(['commitment_letter_path' => $path]);
        if ($oldPath) {
            Storage::disk('local')->delete($oldPath);
        }
        $pendaftar->catatRiwayat('Surat Komitmen Diunggah', 'Surat komitmen terunggah. Lanjutkan konfirmasi melalui WhatsApp admin.');

        return response()->json([
            'message' => 'Surat komitmen berhasil diunggah. Silakan lanjutkan konfirmasi melalui WhatsApp.',
        ] + $this->state($request));
    }

    // ------------------------------------------------------------------

    private function ringkasPilihan(Pendaftar $p): string
    {
        return 'Pilihan 1: '.$p->division.($p->division_2 ? ' · Pilihan 2: '.$p->division_2 : '').'.';
    }

    private function lolosData(Pendaftar $p): ?array
    {
        if (! in_array($p->status, self::STATUS_LOLOS, true)) {
            return null;
        }

        $divisi = $p->resolvedAcceptedDivision();
        $pesan = "Halo Admin KMID, saya {$p->name} (Divisi: {$divisi}). Saya sudah mengunggah surat komitmen dan ingin mengonfirmasi kelulusan wawancara.";

        return [
            'divisi_diterima' => $divisi,
            'surat_komitmen_terunggah' => ! empty($p->commitment_letter_path),
            'template_surat_url' => is_file(public_path('documents/surat-komitmen.pdf'))
                ? asset('documents/surat-komitmen.pdf')
                : null,
            'whatsapp_url' => 'https://wa.me/'.self::WA_ADMIN.'?text='.rawurlencode($pesan),
        ];
    }

    private function state(Request $request): array
    {
        $user = $request->user();
        $pengaturan = PengaturanPendaftaran::current();
        $pendaftar = Pendaftar::where('email', $user->email)->first();

        $slots = JadwalWawancara::where(function ($q) use ($pendaftar) {
            $q->where('status', 'Tersedia');
            if ($pendaftar) {
                $q->orWhere('pendaftar_id', $pendaftar->id);
            }
        })->orderBy('tanggal')->orderBy('jam_mulai')->get();

        return [
            'pengaturan' => KontenController::pengaturanData($pengaturan),
            'pendaftar' => $pendaftar ? [
                'id' => $pendaftar->id,
                'nama_lengkap' => $pendaftar->name,
                'nim' => $pendaftar->nim,
                'asal_prodi' => $pendaftar->major,
                'email' => $pendaftar->email,
                'no_whatsapp' => $pendaftar->phone_number,
                'divisi' => $pendaftar->division,
                'alasan' => $pendaftar->motivation,
                'divisi_2' => $pendaftar->division_2,
                'alasan_2' => $pendaftar->motivation_2,
                'status_divisi_1' => $pendaftar->divisionStatusLabel(1),
                'status_divisi_2' => $pendaftar->division_2 ? $pendaftar->divisionStatusLabel(2) : null,
                'status' => $pendaftar->status,
                'cv_url' => BeritaResource::publicUrl($pendaftar->cv_url),
                'portfolio_url' => BeritaResource::publicUrl($pendaftar->portfolio_url),
                'interview_date' => $pendaftar->interview_date,
                'interview_time' => $pendaftar->interview_time,
            ] : null,
            'divisi_options' => Divisi::activeNames()->values(),
            'lolos' => $pendaftar ? $this->lolosData($pendaftar) : null,
            'riwayat' => $pendaftar
                ? $pendaftar->riwayats()->get()->map(fn ($r) => [
                    'id' => $r->id,
                    'judul' => $r->judul,
                    'keterangan' => $r->keterangan,
                    'status' => $r->status_saat_itu,
                    'divisi' => $r->divisi_saat_itu,
                    'waktu' => $r->created_at?->toIso8601String(),
                    'waktu_label' => $r->created_at?->copy()->locale('id')->translatedFormat('d F Y, H:i'),
                ])->values()
                : [],
            'bisa_diubah' => $pendaftar ? $pendaftar->bisaDiubah($pengaturan) : $pengaturan->isBerlangsung(),
            'is_berkas_diterima' => $pendaftar && in_array($pendaftar->status, self::STATUS_BERKAS_DITERIMA, true),
            'slots' => $slots->map(fn (JadwalWawancara $s) => [
                'id' => $s->id,
                'tanggal' => $s->tanggal?->toDateString(),
                'tanggal_label' => $s->tanggal_indo,
                'jam' => $s->jam_range,
                'durasi_menit' => $s->durasi_menit,
                'mode' => $s->mode,
                'lokasi' => $s->lokasi,
                'dipilih' => $pendaftar && (int) $s->pendaftar_id === (int) $pendaftar->id,
            ])->values(),
        ];
    }

    private function simpanBerkas(?UploadedFile $file, string $folder, string $prefix): ?string
    {
        if (! $file || ! $file->isValid()) {
            return null;
        }

        $filename = $prefix.'_'.time().'_'.preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
        $destination = public_path('uploads/'.$folder);
        if (! file_exists($destination)) {
            mkdir($destination, 0755, true);
        }
        $file->move($destination, $filename);

        return 'uploads/'.$folder.'/'.$filename;
    }

    private function hapusBerkas(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/') && is_file(public_path($path))) {
            @unlink(public_path($path));
        }
    }
}
