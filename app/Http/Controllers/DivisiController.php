<?php

namespace App\Http\Controllers;

use App\Models\Divisi;
use App\Models\Pendaftar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DivisiController extends Controller
{
    /**
     * Tampilkan dashboard kelola divisi pendaftaran.
     */
    public function index(): View
    {
        $divisis = Divisi::query()->ordered()->get();
        $pendaftarCounts = Pendaftar::query()
            ->selectRaw('division, count(*) as total')
            ->groupBy('division')
            ->pluck('total', 'division');

        $nextOrder = (Divisi::query()->max('order') ?? 0) + 1;

        return view('admin.divisi', compact('divisis', 'pendaftarCounts', 'nextOrder'));
    }

    /**
     * Tambah divisi pendaftaran baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateDivisi($request);
        $validated['order'] = $validated['order'] ?? ((Divisi::query()->max('order') ?? 0) + 1);
        $validated['is_active'] = $request->boolean('is_active', true);

        $divisi = Divisi::create($validated);

        return redirect()
            ->route($this->routeName($request, 'pendaftar.divisi'))
            ->with('success', "Divisi \"{$divisi->name}\" berhasil ditambahkan dan otomatis tersedia di form pendaftaran.");
    }

    /**
     * Perbarui divisi dan sinkronkan nama divisi pada data pendaftar yang sudah ada.
     */
    public function update(Request $request, Divisi $divisi): RedirectResponse
    {
        $validated = $this->validateDivisi($request, $divisi);
        $validated['order'] = $validated['order'] ?? $divisi->order;
        $validated['is_active'] = $request->boolean('is_active');

        $oldName = $divisi->name;
        $updatedPendaftarCount = 0;

        DB::transaction(function () use ($divisi, $validated, $oldName, &$updatedPendaftarCount): void {
            $divisi->update($validated);

            if ($oldName !== $validated['name']) {
                $updatedPendaftarCount = Pendaftar::query()
                    ->where('division', $oldName)
                    ->update(['division' => $validated['name']]);

                Pendaftar::query()
                    ->where('division_2', $oldName)
                    ->update(['division_2' => $validated['name']]);
            }
        });

        $message = "Divisi \"{$divisi->name}\" berhasil diperbarui.";
        if ($updatedPendaftarCount > 0) {
            $message .= " {$updatedPendaftarCount} data pendaftar otomatis ikut diperbarui.";
        }

        return redirect()
            ->route($this->routeName($request, 'pendaftar.divisi'))
            ->with('success', $message);
    }

    /**
     * Aktifkan atau nonaktifkan divisi dengan satu klik.
     */
    public function toggleStatus(Request $request, Divisi $divisi): RedirectResponse
    {
        $newState = ! $divisi->is_active;
        $divisi->update(['is_active' => $newState]);

        $statusText = $newState ? 'diaktifkan dan tampil di pendaftaran' : 'dinonaktifkan dan disembunyikan dari pendaftaran';

        return redirect()
            ->route($this->routeName($request, 'pendaftar.divisi'))
            ->with('success', "Divisi \"{$divisi->name}\" berhasil {$statusText}.");
    }

    /**
     * Hapus divisi dari daftar pilihan.
     */
    public function destroy(Request $request, Divisi $divisi): RedirectResponse
    {
        $name = $divisi->name;
        $divisi->delete();

        return redirect()
            ->route($this->routeName($request, 'pendaftar.divisi'))
            ->with('success', "Divisi \"{$name}\" berhasil dihapus dari daftar pilihan.");
    }

    /**
     * Validasi input tambah/edit divisi.
     *
     * @return array<string, mixed>
     */
    private function validateDivisi(Request $request, ?Divisi $ignore = null): array
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
        ]);

        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('divisis', 'name')->ignore($ignore?->id),
            ],
            'order' => ['nullable', 'integer', 'min:1'],
        ], [
            'name.required' => 'Nama divisi wajib diisi.',
            'name.max' => 'Nama divisi maksimal 100 karakter.',
            'name.unique' => 'Divisi dengan nama ini sudah ada.',
            'order.integer' => 'Urutan harus berupa angka.',
            'order.min' => 'Urutan minimal 1.',
        ]);
    }

    private function routeName(Request $request, string $suffix): string
    {
        $prefix = $request->is('staff*') ? 'staff.' : 'admin.';

        return $prefix.$suffix;
    }
}
