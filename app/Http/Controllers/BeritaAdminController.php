<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BeritaAdminController extends Controller
{
    public function index(Request $request): View
    {
        $kategori = array_key_exists($request->query('kategori'), Berita::KATEGORI) ? $request->query('kategori') : null;
        $status = in_array($request->query('status'), [Berita::STATUS_PUBLISHED, Berita::STATUS_DRAFT], true) ? $request->query('status') : null;
        $search = trim((string) $request->query('search', ''));

        $beritas = Berita::query()
            ->when($kategori, fn ($q) => $q->where('kategori', $kategori))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where('judul', 'like', "%{$search}%"))
            ->orderByRaw('published_at is null desc')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'total' => Berita::count(),
            'published' => Berita::where('status', Berita::STATUS_PUBLISHED)->count(),
            'draft' => Berita::where('status', Berita::STATUS_DRAFT)->count(),
        ];

        return view('admin.berita.index', compact('beritas', 'kategori', 'status', 'search', 'stats'));
    }

    public function create(): View
    {
        return view('admin.berita.form', ['berita' => new Berita([
            'kategori' => 'kegiatan',
            'status' => Berita::STATUS_DRAFT,
            'published_at' => now(),
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = Berita::uniqueSlug($data['judul']);
        $data['cover'] = $request->hasFile('cover') ? $request->file('cover')->store('berita', 'public') : null;

        Berita::create($data);

        return redirect()->route('admin.berita.index')->with('success', 'Berita berhasil ditambahkan.');
    }

    public function edit(Berita $berita): View
    {
        return view('admin.berita.form', compact('berita'));
    }

    public function update(Request $request, Berita $berita): RedirectResponse
    {
        $data = $this->validated($request, $berita);

        if ($data['judul'] !== $berita->judul) {
            $data['slug'] = Berita::uniqueSlug($data['judul'], $berita->id);
        }

        if ($request->hasFile('cover')) {
            $this->deleteUploadedCover($berita);
            $data['cover'] = $request->file('cover')->store('berita', 'public');
        } elseif ($request->boolean('hapus_cover')) {
            $this->deleteUploadedCover($berita);
            $data['cover'] = null;
        }

        $berita->update($data);

        return redirect()->route('admin.berita.index')->with('success', 'Berita berhasil diperbarui.');
    }

    public function destroy(Berita $berita): RedirectResponse
    {
        $this->deleteUploadedCover($berita);
        $berita->delete();

        return redirect()->route('admin.berita.index')->with('success', 'Berita berhasil dihapus.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Berita $berita = null): array
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:200'],
            'kategori' => ['required', Rule::in(array_keys(Berita::KATEGORI))],
            'label' => ['nullable', 'string', 'max:60'],
            'lokasi' => ['nullable', 'string', 'max:120'],
            'ringkasan' => ['required', 'string', 'max:300'],
            'isi' => ['required', 'string'],
            'tags' => ['nullable', 'string', 'max:300'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'status' => ['required', Rule::in([Berita::STATUS_PUBLISHED, Berita::STATUS_DRAFT])],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
        ], [
            'judul.required' => 'Judul berita wajib diisi.',
            'ringkasan.required' => 'Ringkasan wajib diisi.',
            'ringkasan.max' => 'Ringkasan maksimal 300 karakter.',
            'isi.required' => 'Isi berita wajib diisi.',
            'cover.image' => 'Cover harus berupa gambar.',
            'cover.mimes' => 'Cover harus JPG, PNG, atau WEBP.',
            'cover.max' => 'Ukuran cover maksimal 5 MB.',
        ]);

        $data['tags'] = Berita::parseTags($data['tags'] ?? '');
        $data['is_featured'] = $request->boolean('is_featured');
        unset($data['cover']);

        // Dipublikasikan tanpa tanggal = tayang sekarang
        if ($data['status'] === Berita::STATUS_PUBLISHED && empty($data['published_at'])) {
            $data['published_at'] = $berita?->published_at ?? now();
        }

        return $data;
    }

    private function deleteUploadedCover(Berita $berita): void
    {
        if ($berita->cover && ! Str::startsWith($berita->cover, ['images/', 'http://', 'https://'])) {
            Storage::disk('public')->delete($berita->cover);
        }
    }
}
