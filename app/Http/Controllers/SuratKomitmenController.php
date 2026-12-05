<?php

namespace App\Http\Controllers;

use App\Models\Pendaftar;
use App\Models\PengaturanPendaftaran;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SuratKomitmenController extends Controller
{
    private const STATUSES = ['Lolos Wawancara', 'Diterima'];

    public function show(Request $request): View
    {
        $pendaftar = $this->eligiblePendaftar($request);
        $pendaftar->loadMissing(['riwayats', 'jadwalWawancara']);
        $pengaturan = PengaturanPendaftaran::current();

        return view('pendaftar.lolos', [
            'pendaftar' => $pendaftar,
            'templateAvailable' => is_file(public_path('documents/surat-komitmen.pdf')),
            'periodeBerlangsung' => $pengaturan->isBerlangsung(),
        ]);
    }

    public function upload(Request $request): RedirectResponse
    {
        $pendaftar = $this->eligiblePendaftar($request);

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
            throw new RuntimeException('Surat komitmen gagal disimpan. Silakan coba lagi.');
        }

        $pendaftar->update(['commitment_letter_path' => $path]);

        if ($oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return redirect()->route('pendaftar.lolos')
            ->with('success', 'Surat komitmen berhasil diunggah. Silakan lanjutkan konfirmasi melalui WhatsApp.');
    }

    public function showUploadedLetter(Request $request, Pendaftar $pendaftar): BinaryFileResponse
    {
        abort_unless(in_array($request->user()?->role, ['admin', 'staff'], true), 403);

        $path = $pendaftar->commitment_letter_path;
        $prefix = 'surat-komitmen/'.$pendaftar->id.'/';

        abort_unless($path && str_starts_with($path, $prefix), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        $mimeType = $disk->mimeType($path);
        abort_unless(in_array($mimeType, ['application/pdf', 'image/jpeg', 'image/png'], true), 404);

        return response()->file($disk->path($path), [
            'Content-Disposition' => 'inline; filename="surat-komitmen-'.$pendaftar->id.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);
    }

    private function eligiblePendaftar(Request $request): Pendaftar
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->role === 'pendaftar', 403);

        $pendaftar = Pendaftar::where('email', $user->email)->first();

        abort_unless(
            $pendaftar && in_array($pendaftar->status, self::STATUSES, true),
            403
        );

        return $pendaftar;
    }
}
