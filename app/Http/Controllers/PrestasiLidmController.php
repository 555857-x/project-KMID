<?php

namespace App\Http\Controllers;

use App\Models\Divisi;
use App\Models\PrestasiLidm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PrestasiLidmController extends Controller
{
    /**
     * Tampilkan daftar prestasi LIDM beserta pencarian dan filter.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'Semua status');
        $year = (string) $request->query('year', 'Semua tahun');

        $prestasis = PrestasiLidm::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('team_name', 'like', "%{$search}%")
                        ->orWhere('division', 'like', "%{$search}%");
                });
            })
            ->when(
                in_array($status, [PrestasiLidm::STATUS_PUBLISHED, PrestasiLidm::STATUS_DRAFT], true),
                fn ($query) => $query->where('status', $status)
            )
            ->when(
                is_numeric($year),
                fn ($query) => $query->where('year', (int) $year)
            )
            ->orderByDesc('year')
            ->latest('id')
            ->get();

        $totalCount = PrestasiLidm::count();
        $publishedCount = PrestasiLidm::published()->count();
        $availableYears = PrestasiLidm::query()
            ->select('year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');

        $divisions = Divisi::activeNames();

        return view('admin.prestasi-lidm', compact(
            'prestasis',
            'totalCount',
            'publishedCount',
            'availableYears',
            'divisions',
            'search',
            'status',
            'year'
        ));
    }

    /**
     * Tampilkan form tambah prestasi LIDM.
     */
    public function create(): View
    {
        $prestasi = new PrestasiLidm([
            'year' => now()->year,
            'status' => PrestasiLidm::STATUS_PUBLISHED,
        ]);
        $divisions = Divisi::activeNames();

        return view('admin.prestasi-lidm-form', compact('prestasi', 'divisions'));
    }

    /**
     * Tampilkan form edit prestasi LIDM.
     */
    public function edit(PrestasiLidm $prestasi): View
    {
        $divisions = Divisi::activeNames();

        return view('admin.prestasi-lidm-form', compact('prestasi', 'divisions'));
    }

    /**
     * Simpan prestasi LIDM baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $prestasi = PrestasiLidm::create($data);

        return redirect()
            ->route('admin.prestasi-lidm')
            ->with('success', "Prestasi '{$prestasi->title}' berhasil ditambahkan.");
    }

    /**
     * Perbarui data prestasi LIDM.
     */
    public function update(Request $request, PrestasiLidm $prestasi): RedirectResponse
    {
        $data = $this->validated($request);
        $prestasi->update($data);

        return redirect()
            ->route('admin.prestasi-lidm')
            ->with('success', "Prestasi '{$prestasi->title}' berhasil diperbarui.");
    }

    /**
     * Hapus data prestasi LIDM.
     */
    public function destroy(PrestasiLidm $prestasi): RedirectResponse
    {
        $title = $prestasi->title;
        $prestasi->delete();

        return redirect()
            ->route('admin.prestasi-lidm')
            ->with('success', "Prestasi '{$title}' berhasil dihapus.");
    }

    /**
     * Validasi input form prestasi LIDM.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'medal' => ['required', 'string', 'max:50'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'division' => ['required', 'string', 'max:150'],
            'team_name' => ['nullable', 'string', 'max:150'],
            'team_members' => ['nullable', 'string'],
            'supervisor' => ['nullable', 'string', 'max:150'],
            'status' => ['required', Rule::in([PrestasiLidm::STATUS_PUBLISHED, PrestasiLidm::STATUS_DRAFT])],
            'publication_target' => ['nullable', 'string', 'max:100'],
        ], [
            'title.required' => 'Judul karya prestasi wajib diisi.',
            'description.required' => 'Deskripsi karya prestasi wajib diisi.',
            'medal.required' => 'Medali / penghargaan wajib diisi.',
            'year.required' => 'Tahun prestasi wajib diisi.',
            'division.required' => 'Divisi wajib diisi.',
        ]);

        if (empty($validated['publication_target'])) {
            $validated['publication_target'] = 'Impact · Prestasi LIDM';
        }

        return $validated;
    }
}
