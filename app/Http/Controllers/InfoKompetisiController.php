<?php

namespace App\Http\Controllers;

use App\Models\InfoKompetisi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InfoKompetisiController extends Controller
{
    /**
     * Tampilkan daftar info kompetisi nasional beserta pencarian dan filter.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'Semua status');
        $year = (string) $request->query('year', 'Semua tahun');

        $kompetisis = InfoKompetisi::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('organizer', 'like', "%{$search}%");
                });
            })
            ->when(
                in_array($status, [InfoKompetisi::STATUS_PUBLISHED, InfoKompetisi::STATUS_DRAFT], true),
                fn ($query) => $query->where('status', $status)
            )
            ->when(
                is_numeric($year),
                fn ($query) => $query->where('year', (int) $year)
            )
            ->orderByDesc('year')
            ->latest('id')
            ->get();

        $totalCount = InfoKompetisi::count();
        $publishedCount = InfoKompetisi::published()->count();
        $availableYears = InfoKompetisi::query()
            ->select('year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');

        return view('admin.info-kompetisi-nasional', compact(
            'kompetisis',
            'totalCount',
            'publishedCount',
            'availableYears',
            'search',
            'status',
            'year'
        ));
    }

    /**
     * Tampilkan form tambah info kompetisi nasional.
     */
    public function create(): View
    {
        $infoKompetisi = new InfoKompetisi([
            'year' => now()->year,
            'status' => InfoKompetisi::STATUS_PUBLISHED,
        ]);

        return view('admin.info-kompetisi-form', compact('infoKompetisi'));
    }

    /**
     * Tampilkan form edit info kompetisi nasional.
     */
    public function edit(InfoKompetisi $infoKompetisi): View
    {
        return view('admin.info-kompetisi-form', compact('infoKompetisi'));
    }

    /**
     * Simpan info kompetisi baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $kompetisi = InfoKompetisi::create($data);

        return redirect()
            ->route('admin.info-kompetisi')
            ->with('success', "Info kompetisi '{$kompetisi->title}' berhasil ditambahkan.");
    }

    /**
     * Perbarui data info kompetisi.
     */
    public function update(Request $request, InfoKompetisi $infoKompetisi): RedirectResponse
    {
        $data = $this->validated($request);
        $infoKompetisi->update($data);

        return redirect()
            ->route('admin.info-kompetisi')
            ->with('success', "Info kompetisi '{$infoKompetisi->title}' berhasil diperbarui.");
    }

    /**
     * Hapus data info kompetisi.
     */
    public function destroy(InfoKompetisi $infoKompetisi): RedirectResponse
    {
        $title = $infoKompetisi->title;
        $infoKompetisi->delete();

        return redirect()
            ->route('admin.info-kompetisi')
            ->with('success', "Info kompetisi '{$title}' berhasil dihapus.");
    }

    /**
     * Validasi input form info kompetisi.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'organizer' => ['required', 'string', 'max:150'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'deadline' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:150'],
            'link' => ['nullable', 'url', 'max:255'],
            'link_label' => ['nullable', 'string', 'max:150'],
            'status' => ['required', Rule::in([InfoKompetisi::STATUS_PUBLISHED, InfoKompetisi::STATUS_DRAFT])],
        ], [
            'title.required' => 'Nama kompetisi wajib diisi.',
            'description.required' => 'Deskripsi kompetisi wajib diisi.',
            'organizer.required' => 'Penyelenggara wajib diisi.',
            'year.required' => 'Tahun kompetisi wajib diisi.',
            'deadline.required' => 'Tenggat kompetisi wajib diisi.',
            'link.url' => 'Tautan resmi harus berupa URL yang valid (contoh: https://...).',
        ]);

        if (empty($validated['link_label']) && ! empty($validated['link'])) {
            $host = parse_url($validated['link'], PHP_URL_HOST);
            $validated['link_label'] = is_string($host) && $host !== '' ? $host : $validated['link'];
        }

        return $validated;
    }
}
