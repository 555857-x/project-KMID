<?php

namespace App\Http\Controllers;

use App\Models\Divisi;
use App\Models\JadwalWawancara;
use App\Models\Pendaftar;
use App\Models\User;
use App\Rules\UgmEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PendaftarController extends Controller
{
    /**
     * Tampilkan daftar pendaftar dengan pencarian, filter status, dan filter divisi.
     */
    public function index(Request $request)
    {
        $query = Pendaftar::query();

        // Pencarian berdasarkan nama atau NIM
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nim', 'like', "%{$search}%");
            });
        }

        // Filter berdasarkan status
        if ($status = $request->input('status')) {
            if ($status !== 'Semua') {
                $query->where('status', $status);
            }
        }

        // Filter berdasarkan divisi pilihan (Pilihan 1, Pilihan 2, atau divisi diterima)
        if ($division = $request->input('division')) {
            if ($division !== 'Semua divisi') {
                $query->where(function ($q) use ($division) {
                    $q->where('division', $division)
                        ->orWhere('division_2', $division)
                        ->orWhere('accepted_division', $division);
                });
            }
        }

        $pendaftars = $query->latest()->get();

        $pendaftarDivisions = Pendaftar::query()
            ->get(['division', 'division_2', 'accepted_division'])
            ->flatMap(fn (Pendaftar $item) => [
                $item->division,
                $item->division_2,
                $item->accepted_division,
            ])
            ->filter(fn (?string $value) => ! empty($value))
            ->unique()
            ->values();

        $availableDivisions = Divisi::activeNames()
            ->merge($pendaftarDivisions)
            ->unique()
            ->values();

        // Ringkasan metrik statistik
        $metrics = [
            'total' => Pendaftar::count(),
            'mendaftar' => Pendaftar::where('status', 'Mendaftar')->count(),
            'lolos_berkas' => Pendaftar::where('status', 'Lolos Berkas')->count(),
            'lolos_wawancara' => Pendaftar::where('status', 'Lolos Wawancara')->count(),
            'tidak_lolos' => Pendaftar::where('status', 'Tidak Lolos')->count(),
            'diterima' => Pendaftar::where('status', 'Diterima')->count(),
        ];

        return view('admin.kelola-akun-pendaftar', compact('pendaftars', 'metrics', 'availableDivisions'));
    }

    /**
     * Tampilkan form tambah pendaftar baru.
     */
    public function create()
    {
        $divisions = Divisi::activeNames();

        return view('admin.tambah-pendaftar', compact('divisions'));
    }

    /**
     * Simpan pendaftar baru ke database.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'nim' => ['required', 'string', 'max:50', 'unique:pendaftars,nim'],
            'major' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:191', new UgmEmail],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'division' => ['required', 'string', 'max:100'],
            'cv_url' => ['nullable', 'url', 'max:255'],
            'status' => ['nullable', 'string', 'max:50'],
            'motivation' => ['nullable', 'string'],
            'role' => ['nullable', 'string', 'in:pendaftar,staff,admin'],
            'password' => ['nullable', 'string', 'min:8'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'nim.required' => 'NIM wajib diisi.',
            'nim.unique' => 'NIM ini sudah terdaftar.',
            'major.required' => 'Program studi wajib diisi.',
            'email.required' => 'Email UGM wajib diisi.',
            'division.required' => 'Divisi pilihan wajib dipilih.',
            'cv_url.url' => 'Format link berkas harus berupa URL yang valid (contoh: https://...).',
            'password.min' => 'Kata sandi akun minimal 8 karakter.',
        ]);

        if (empty($validated['status'])) {
            $validated['status'] = 'Mendaftar';
        }

        $role = $validated['role'] ?? 'pendaftar';
        $plainPassword = ! empty($validated['password']) ? $validated['password'] : 'password123';

        $pendaftar = Pendaftar::create([
            'name' => $validated['name'],
            'nim' => $validated['nim'],
            'major' => $validated['major'],
            'email' => $validated['email'],
            'phone_number' => $validated['phone_number'] ?? null,
            'division' => $validated['division'],
            'cv_url' => $validated['cv_url'] ?? null,
            'status' => $validated['status'],
            'motivation' => $validated['motivation'] ?? null,
        ]);

        // Buat atau sinkronkan akun User agar bisa langsung login
        $user = User::where('email', $validated['email'])->first();
        if ($user) {
            $user->update([
                'name' => $validated['name'],
                'password' => $plainPassword,
                'role' => $role,
                'nim' => $validated['nim'],
                'major' => $validated['major'],
                'phone_number' => $validated['phone_number'] ?? null,
                'is_active' => true,
            ]);
        } else {
            User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $plainPassword,
                'role' => $role,
                'nim' => $validated['nim'],
                'major' => $validated['major'],
                'phone_number' => $validated['phone_number'] ?? null,
                'is_active' => true,
            ]);
        }

        $isStaff = $request->is('staff*');
        $redirectRoute = $isStaff ? 'staff.pendaftar.index' : 'admin.pendaftar.index';
        $roleTitle = $role === 'admin' ? 'Administrator' : ($role === 'staff' ? 'Staff' : 'Pendaftar');

        return redirect()->route($redirectRoute)->with('success', "Akun {$roleTitle} '{$pendaftar->name}' berhasil ditambahkan! Akun dapat login menggunakan email '{$pendaftar->email}' dan kata sandi: '{$plainPassword}'.");
    }

    /**
     * Tampilkan detail pendaftar.
     */
    public function detail(Request $request)
    {
        $pendaftar = null;
        if ($request->filled('id')) {
            $pendaftar = Pendaftar::find($request->id);
        }
        if (! $pendaftar) {
            $pendaftar = Pendaftar::first();
        }

        $commitmentLetterMimeType = $pendaftar?->commitment_letter_path
            ? Storage::disk('local')->mimeType($pendaftar->commitment_letter_path)
            : null;

        $divisions = Divisi::activeNames();

        return view('admin.detail-pendaftar', compact('pendaftar', 'commitmentLetterMimeType', 'divisions'));
    }

    /**
     * Perbarui divisi pilihan pendaftar secara langsung oleh admin/staff.
     */
    public function updateDivision(Request $request, Pendaftar $pendaftar)
    {
        $validated = $request->validate([
            'division' => ['required', 'string', 'max:100'],
            'division_2' => ['nullable', 'string', 'max:100'],
        ], [
            'division.required' => 'Divisi pilihan 1 wajib dipilih.',
        ]);

        $oldDivision1 = $pendaftar->division;
        $oldDivision2 = $pendaftar->division_2;
        $newDivision1 = $validated['division'];
        $newDivision2 = $request->has('division_2')
            ? (! empty($validated['division_2']) ? $validated['division_2'] : null)
            : $pendaftar->division_2;

        $updateData = [
            'division' => $newDivision1,
            'division_2' => $newDivision2,
        ];

        if ($pendaftar->accepted_division === $oldDivision1) {
            $updateData['accepted_division'] = $newDivision1;
        } elseif (! empty($oldDivision2) && $pendaftar->accepted_division === $oldDivision2) {
            $updateData['accepted_division'] = $newDivision2;
        }

        $pendaftar->update($updateData);
        $keteranganDivisi2 = $newDivision2 ? ' · Pilihan 2: '.$newDivision2 : '';
        $pendaftar->catatRiwayat(
            'Divisi Pilihan Diperbarui Admin',
            'Divisi pilihan 1: '.$newDivision1.$keteranganDivisi2.'.'
        );

        return back()->with('success', 'Divisi pilihan '.$pendaftar->name.' berhasil diperbarui.');
    }

    /**
     * Perbarui status pendaftar (Terima, Tolak, Loloskan Berkas, atau keputusan per divisi).
     */
    public function updateStatus(Request $request, Pendaftar $pendaftar)
    {
        if ($request->filled('decision_slot')) {
            return $this->applySingleDivisionDecision($request, $pendaftar);
        }

        if ($request->has('division_1_decision') || $request->has('division_2_decision')) {
            return $this->applyBatchDivisionDecision($request, $pendaftar);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:Mendaftar,Lolos Berkas,Lolos Wawancara,Tidak Lolos,Diterima'],
            'accepted_division' => ['nullable', 'string', 'max:100'],
        ]);

        $newStatus = $validated['status'];
        $updateData = ['status' => $newStatus];
        $riwayatKeterangan = 'Status pendaftaran berubah menjadi '.$newStatus.'.';

        if ($newStatus === Pendaftar::STATUS_AWAL) {
            $updateData['division_1_status'] = null;
            $updateData['division_2_status'] = null;
            $updateData['accepted_division'] = null;
        } elseif ($newStatus === Pendaftar::DIVISI_LOLOS_BERKAS && empty($validated['accepted_division'])) {
            $updateData['division_1_status'] = null;
            $updateData['division_2_status'] = null;
            $updateData['accepted_division'] = null;
        } elseif ($newStatus === 'Tidak Lolos') {
            $updateData['division_1_status'] = Pendaftar::DIVISI_DITOLAK;
            $updateData['division_2_status'] = ! empty($pendaftar->division_2) ? Pendaftar::DIVISI_DITOLAK : null;
            $updateData['accepted_division'] = null;
        } elseif (in_array($newStatus, [Pendaftar::DIVISI_LOLOS_BERKAS, Pendaftar::DIVISI_LOLOS, Pendaftar::DIVISI_DITERIMA], true)) {
            $chosenDivision = ($validated['accepted_division'] ?? null) ?: $pendaftar->resolvedAcceptedDivision();
            $allowedDivisions = array_values(array_filter([$pendaftar->division, $pendaftar->division_2]));

            if (! in_array($chosenDivision, $allowedDivisions, true)) {
                return back()->withErrors([
                    'status' => 'Divisi yang dipilih harus sesuai dengan Pilihan 1 atau Pilihan 2 pendaftar.',
                ]);
            }

            $updateData['accepted_division'] = $chosenDivision;
            $isSecondChosen = ! empty($pendaftar->division_2) && $chosenDivision === $pendaftar->division_2 && $chosenDivision !== $pendaftar->division;

            if ($isSecondChosen) {
                $updateData['division_2_status'] = $newStatus;
                $updateData['division_1_status'] = Pendaftar::DIVISI_DITOLAK;
            } else {
                $updateData['division_1_status'] = $newStatus;
                if (! empty($pendaftar->division_2)) {
                    $updateData['division_2_status'] = Pendaftar::DIVISI_DITOLAK;
                }
            }

            $riwayatKeterangan = "Status pendaftaran berubah menjadi {$newStatus} pada divisi {$chosenDivision}.";
        }

        $pendaftar->update($updateData);
        $pendaftar->catatRiwayat('Status Diperbarui Admin', $riwayatKeterangan);

        $successDivisi = ! empty($updateData['accepted_division']) ? ' (Divisi: '.$updateData['accepted_division'].')' : '';

        return back()->with('success', 'Status pendaftar '.$pendaftar->name.' berhasil diubah menjadi '.$newStatus.$successDivisi.'.');
    }

    /**
     * Terapkan keputusan terima/tolak untuk salah satu divisi (Pilihan 1 atau Pilihan 2).
     */
    private function applySingleDivisionDecision(Request $request, Pendaftar $pendaftar)
    {
        $validated = $request->validate([
            'decision_slot' => ['required', 'integer', 'in:1,2'],
            'decision_action' => ['required', 'string', 'in:accept,reject'],
            'target_stage' => ['nullable', 'string', 'in:Lolos Berkas,Lolos Wawancara,Diterima'],
        ]);

        $slot = (int) $validated['decision_slot'];
        $action = $validated['decision_action'];
        $hasSecondDivision = ! empty($pendaftar->division_2);

        if ($slot === 2 && ! $hasSecondDivision) {
            return back()->withErrors([
                'status' => 'Pendaftar ini tidak memilih divisi kedua.',
            ]);
        }

        $chosenDivision = $slot === 2 ? $pendaftar->division_2 : $pendaftar->division;
        $slot1Status = $pendaftar->division_1_status ?: Pendaftar::DIVISI_MENUNGGU;
        $slot2Status = $hasSecondDivision ? ($pendaftar->division_2_status ?: Pendaftar::DIVISI_MENUNGGU) : null;

        $acceptedStatuses = [Pendaftar::DIVISI_LOLOS_BERKAS, Pendaftar::DIVISI_LOLOS, Pendaftar::DIVISI_DITERIMA];

        if ($action === 'accept') {
            $defaultStage = match ($pendaftar->status) {
                Pendaftar::STATUS_AWAL => Pendaftar::DIVISI_LOLOS_BERKAS,
                Pendaftar::DIVISI_LOLOS_BERKAS => Pendaftar::DIVISI_LOLOS,
                default => Pendaftar::DIVISI_DITERIMA,
            };
            $targetStage = $validated['target_stage'] ?? $defaultStage;

            if ($slot === 1) {
                $slot1Status = $targetStage;
                if ($hasSecondDivision) {
                    $slot2Status = Pendaftar::DIVISI_DITOLAK;
                }
            } else {
                $slot2Status = $targetStage;
                $slot1Status = Pendaftar::DIVISI_DITOLAK;
            }

            $pendaftar->update([
                'status' => $targetStage,
                'accepted_division' => $chosenDivision,
                'division_1_status' => $slot1Status,
                'division_2_status' => $slot2Status,
            ]);

            $pendaftar->catatRiwayat(
                "{$targetStage} · Pilihan {$slot}",
                "Pilihan {$slot} ({$chosenDivision}) dinyatakan {$targetStage} oleh admin/staff."
            );

            return back()->with('success', "{$pendaftar->name} dinyatakan {$targetStage} pada Divisi {$slot} ({$chosenDivision}).");
        }

        // Action === 'reject'
        if ($slot === 1) {
            $slot1Status = Pendaftar::DIVISI_DITOLAK;
        } else {
            $slot2Status = Pendaftar::DIVISI_DITOLAK;
        }

        $acceptedDivision = $pendaftar->accepted_division;
        if ($acceptedDivision === $chosenDivision) {
            $acceptedDivision = null;
        }

        if (! empty($acceptedDivision)) {
            $overallStatus = in_array($pendaftar->status, $acceptedStatuses, true)
                ? $pendaftar->status
                : Pendaftar::DIVISI_LOLOS_BERKAS;
        } elseif ($slot1Status === Pendaftar::DIVISI_DITOLAK && (! $hasSecondDivision || $slot2Status === Pendaftar::DIVISI_DITOLAK)) {
            $overallStatus = 'Tidak Lolos';
        } else {
            $overallStatus = Pendaftar::STATUS_AWAL;
        }

        $pendaftar->update([
            'status' => $overallStatus,
            'accepted_division' => $acceptedDivision,
            'division_1_status' => $slot1Status,
            'division_2_status' => $slot2Status,
        ]);

        $pendaftar->catatRiwayat(
            "Divisi {$slot} Ditolak",
            "Pilihan {$slot} ({$chosenDivision}) ditolak pada seleksi berkas. Status keseluruhan: {$overallStatus}."
        );

        return back()->with('success', "Pilihan {$slot} ({$chosenDivision}) untuk {$pendaftar->name} ditolak. Status saat ini: {$overallStatus}.");
    }

    /**
     * Terapkan keputusan sekaligus untuk Divisi 1 dan Divisi 2 dari modal.
     */
    private function applyBatchDivisionDecision(Request $request, Pendaftar $pendaftar)
    {
        $validated = $request->validate([
            'division_1_decision' => ['required', 'string', 'in:Menunggu,Lolos Berkas,Lolos Wawancara,Diterima,Ditolak'],
            'division_2_decision' => ['nullable', 'string', 'in:Menunggu,Lolos Berkas,Lolos Wawancara,Diterima,Ditolak'],
        ]);

        $hasSecondDivision = ! empty($pendaftar->division_2);
        $slot1Decision = $validated['division_1_decision'];
        $slot2Decision = $hasSecondDivision ? ($validated['division_2_decision'] ?? Pendaftar::DIVISI_MENUNGGU) : null;

        $acceptedStatuses = [Pendaftar::DIVISI_LOLOS_BERKAS, Pendaftar::DIVISI_LOLOS, Pendaftar::DIVISI_DITERIMA];
        $slot1Accepted = in_array($slot1Decision, $acceptedStatuses, true);
        $slot2Accepted = $hasSecondDivision && in_array($slot2Decision, $acceptedStatuses, true);

        if ($slot1Accepted && $slot2Accepted) {
            return back()->withErrors([
                'status' => 'Pendaftar hanya dapat diloloskan atau diterima pada satu divisi.',
            ]);
        }

        $acceptedDivision = null;
        if ($slot1Accepted) {
            $acceptedDivision = $pendaftar->division;
            $overallStatus = $slot1Decision;
            if ($hasSecondDivision) {
                $slot2Decision = Pendaftar::DIVISI_DITOLAK;
            }
        } elseif ($slot2Accepted) {
            $acceptedDivision = $pendaftar->division_2;
            $overallStatus = $slot2Decision;
            $slot1Decision = Pendaftar::DIVISI_DITOLAK;
        } elseif ($slot1Decision === Pendaftar::DIVISI_DITOLAK && (! $hasSecondDivision || $slot2Decision === Pendaftar::DIVISI_DITOLAK)) {
            $overallStatus = 'Tidak Lolos';
        } else {
            $overallStatus = Pendaftar::STATUS_AWAL;
        }

        $pendaftar->update([
            'status' => $overallStatus,
            'accepted_division' => $acceptedDivision,
            'division_1_status' => $slot1Decision,
            'division_2_status' => $slot2Decision,
        ]);

        $ringkasan = "Divisi 1 ({$pendaftar->division}): {$slot1Decision}";
        if ($hasSecondDivision) {
            $ringkasan .= " · Divisi 2 ({$pendaftar->division_2}): {$slot2Decision}";
        }
        $pendaftar->catatRiwayat('Keputusan Seleksi Per Divisi', $ringkasan.". Status akhir: {$overallStatus}.");

        $divisiInfo = $acceptedDivision ? " (Divisi {$acceptedDivision})" : '';

        return back()->with('success', "Keputusan seleksi {$pendaftar->name} disimpan: {$overallStatus}{$divisiInfo}.");
    }

    /**
     * Hapus data pendaftar beserta relasi jadwal dan berkas terunggah.
     */
    public function destroy(Request $request, Pendaftar $pendaftar)
    {
        $nama = $pendaftar->name;

        JadwalWawancara::where('pendaftar_id', $pendaftar->id)->update([
            'status' => 'Tersedia',
            'pendaftar_id' => null,
        ]);

        foreach ([$pendaftar->cv_url, $pendaftar->portfolio_url] as $path) {
            if ($path && str_starts_with($path, 'uploads/') && is_file(public_path($path))) {
                @unlink(public_path($path));
            }
        }

        if ($pendaftar->commitment_letter_path && Storage::disk('local')->exists($pendaftar->commitment_letter_path)) {
            Storage::disk('local')->delete($pendaftar->commitment_letter_path);
        }

        $pendaftar->delete();

        $redirectRoute = $request->is('staff*') ? 'staff.pendaftar.index' : 'admin.pendaftar.index';

        return redirect()->route($redirectRoute)->with('success', "Data pendaftar {$nama} berhasil dihapus.");
    }
}
