<?php

namespace App\Http\Controllers;

use App\Models\Divisi;
use App\Models\JadwalWawancara;
use App\Models\Pewawancara;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PewawancaraController extends Controller
{
    /**
     * Tampilkan halaman kelola daftar pewawancara.
     */
    public function index(): View
    {
        $pewawancaras = Pewawancara::query()->ordered()->get();
        $divisis = Divisi::query()->active()->ordered()->get();

        // Hitung berapa slot jadwal yang mencantumkan nama pewawancara
        $allSlotInterviewers = JadwalWawancara::query()->pluck('pewawancara');
        $slotCounts = [];
        foreach ($pewawancaras as $pewawancara) {
            $needle = strtolower(trim($pewawancara->name));
            $slotCounts[$pewawancara->id] = $allSlotInterviewers->filter(function ($raw) use ($needle) {
                $parts = array_map(fn ($p) => strtolower(trim($p)), preg_split('/\s*(?:&|,|\/|\bdan\b)\s*/i', (string) $raw));
                return in_array($needle, $parts, true);
            })->count();
        }

        return view('admin.pewawancara', compact('pewawancaras', 'divisis', 'slotCounts'));
    }

    /**
     * Simpan pewawancara baru (mendukung form redirect maupun AJAX JSON dari Tambah Jadwal).
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $this->validatePewawancara($request);
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        $pewawancara = Pewawancara::create($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Pewawancara \"{$pewawancara->name}\" berhasil ditambahkan.",
                'pewawancara' => $pewawancara,
            ], 201);
        }

        return redirect()
            ->route($this->routeName($request, 'pendaftar.pewawancara'))
            ->with('success', "Pewawancara \"{$pewawancara->name}\" berhasil ditambahkan.");
    }

    /**
     * Perbarui data pewawancara dan sinkronkan nama jika berubah.
     */
    public function update(Request $request, Pewawancara $pewawancara): RedirectResponse
    {
        $validated = $this->validatePewawancara($request, $pewawancara);
        $validated['is_active'] = $request->boolean('is_active');

        $oldName = $pewawancara->name;

        DB::transaction(function () use ($pewawancara, $validated, $oldName): void {
            $pewawancara->update($validated);

            if ($oldName !== $validated['name']) {
                JadwalWawancara::query()
                    ->where('pewawancara', $oldName)
                    ->update(['pewawancara' => $validated['name']]);
            }
        });

        return redirect()
            ->route($this->routeName($request, 'pendaftar.pewawancara'))
            ->with('success', "Data pewawancara \"{$pewawancara->name}\" berhasil diperbarui.");
    }

    /**
     * Aktifkan atau nonaktifkan pewawancara.
     */
    public function toggleStatus(Request $request, Pewawancara $pewawancara): RedirectResponse
    {
        $newState = ! $pewawancara->is_active;
        $pewawancara->update(['is_active' => $newState]);

        $statusText = $newState ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route($this->routeName($request, 'pendaftar.pewawancara'))
            ->with('success', "Pewawancara \"{$pewawancara->name}\" berhasil {$statusText}.");
    }

    /**
     * Hapus pewawancara dari daftar master.
     */
    public function destroy(Request $request, Pewawancara $pewawancara): RedirectResponse
    {
        $name = $pewawancara->name;
        $pewawancara->delete();

        return redirect()
            ->route($this->routeName($request, 'pendaftar.pewawancara'))
            ->with('success', "Pewawancara \"{$name}\" berhasil dihapus dari daftar.");
    }

    /**
     * Validasi input tambah/edit pewawancara.
     *
     * @return array<string, mixed>
     */
    private function validatePewawancara(Request $request, ?Pewawancara $ignore = null): array
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'division' => trim((string) $request->input('division')) ?: null,
        ]);

        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('pewawancaras', 'name')->ignore($ignore?->id),
            ],
            'division' => ['nullable', 'string', 'max:100'],
        ], [
            'name.required' => 'Nama pewawancara wajib diisi.',
            'name.max' => 'Nama pewawancara maksimal 150 karakter.',
            'name.unique' => 'Pewawancara dengan nama ini sudah terdaftar.',
            'division.max' => 'Nama divisi/bidang maksimal 100 karakter.',
        ]);
    }

    private function routeName(Request $request, string $suffix): string
    {
        $prefix = $request->is('staff*') ? 'staff.' : 'admin.';

        return $prefix.$suffix;
    }
}
