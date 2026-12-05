<?php

namespace App\Http\Controllers;

use App\Models\Divisi;
use App\Models\Guidebook;
use App\Models\Persyaratan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PersyaratanController extends Controller
{
    /**
     * Tampilkan daftar persyaratan per divisi dan guidebook rekrutmen.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'Semua status');

        $persyaratans = Persyaratan::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('division', 'like', "%{$search}%")
                        ->orWhere('summary', 'like', "%{$search}%")
                        ->orWhere('details', 'like', "%{$search}%");
                });
            })
            ->when(
                in_array($status, [Persyaratan::STATUS_PUBLISHED, Persyaratan::STATUS_DRAFT], true),
                fn ($query) => $query->where('status', $status)
            )
            ->orderBy('id')
            ->get();

        $totalCount = Persyaratan::count();
        $publishedCount = Persyaratan::published()->count();
        $draftCount = Persyaratan::where('status', Persyaratan::STATUS_DRAFT)->count();
        $divisions = Divisi::activeNames();
        $activeGuidebook = Guidebook::where('is_active', true)->latest('id')->first();

        return view('admin.persyaratan-guidebook', compact(
            'persyaratans',
            'totalCount',
            'publishedCount',
            'draftCount',
            'divisions',
            'activeGuidebook',
            'search',
            'status'
        ));
    }

    /**
     * Tampilkan form tambah persyaratan divisi.
     */
    public function create(): View
    {
        $persyaratan = new Persyaratan([
            'status' => Persyaratan::STATUS_PUBLISHED,
        ]);
        $divisions = Divisi::activeNames();

        return view('admin.persyaratan-form', compact('persyaratan', 'divisions'));
    }

    /**
     * Tampilkan form edit persyaratan divisi.
     */
    public function edit(Persyaratan $persyaratan): View
    {
        $divisions = Divisi::activeNames();

        return view('admin.persyaratan-form', compact('persyaratan', 'divisions'));
    }

    /**
     * Simpan persyaratan divisi baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $persyaratan = Persyaratan::create($data);

        return redirect()
            ->route('admin.persyaratan-guidebook')
            ->with('success', "Persyaratan divisi '{$persyaratan->division}' berhasil ditambahkan.");
    }

    /**
     * Perbarui persyaratan divisi.
     */
    public function update(Request $request, Persyaratan $persyaratan): RedirectResponse
    {
        $data = $this->validated($request);
        $persyaratan->update($data);

        return redirect()
            ->route('admin.persyaratan-guidebook')
            ->with('success', "Persyaratan divisi '{$persyaratan->division}' berhasil diperbarui.");
    }

    /**
     * Hapus persyaratan divisi.
     */
    public function destroy(Persyaratan $persyaratan): RedirectResponse
    {
        $division = $persyaratan->division;
        $persyaratan->delete();

        return redirect()
            ->route('admin.persyaratan-guidebook')
            ->with('success', "Persyaratan divisi '{$division}' berhasil dihapus.");
    }

    /**
     * Unggah atau perbarui file PDF guidebook rekrutmen.
     */
    public function uploadGuidebook(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'version' => ['nullable', 'string', 'max:50'],
            'guidebook_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'title.required' => 'Judul guidebook wajib diisi.',
            'guidebook_file.required' => 'File PDF guidebook wajib dipilih.',
            'guidebook_file.mimes' => 'Guidebook harus berformat PDF.',
            'guidebook_file.max' => 'Ukuran file guidebook maksimal 10 MB.',
        ]);

        $file = $validated['guidebook_file'];
        $path = $file->store('guidebooks', 'public');
        $sizeInKb = max(1, (int) round($file->getSize() / 1024));
        $formattedSize = $sizeInKb >= 1024
            ? number_format($sizeInKb / 1024, 2).' MB'
            : $sizeInKb.' KB';

        $previousGuidebooks = Guidebook::where('is_active', true)->get();
        foreach ($previousGuidebooks as $old) {
            if ($old->file_path && Storage::disk('public')->exists($old->file_path)) {
                Storage::disk('public')->delete($old->file_path);
            }
            $old->update(['is_active' => false]);
        }

        Guidebook::create([
            'title' => $validated['title'],
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $formattedSize,
            'version' => $validated['version'] ?? 'v1.0',
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.persyaratan-guidebook')
            ->with('success', 'Guidebook rekrutmen berhasil diperbarui.');
    }

    /**
     * Validasi input form persyaratan.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'division' => ['required', 'string', 'max:100'],
            'summary' => ['required', 'string'],
            'details' => ['nullable', 'string'],
            'status' => ['required', Rule::in([Persyaratan::STATUS_PUBLISHED, Persyaratan::STATUS_DRAFT])],
        ], [
            'division.required' => 'Nama divisi wajib diisi.',
            'summary.required' => 'Ringkasan persyaratan wajib diisi.',
        ]);
    }
}
