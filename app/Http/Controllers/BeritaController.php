<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BeritaController extends Controller
{
    /** Halaman daftar berita, bisa disaring per kategori, tag (keyword), dan kata kunci pencarian. */
    public function index(Request $request): View
    {
        $kategori = array_key_exists($request->query('kategori'), Berita::KATEGORI) ? $request->query('kategori') : null;
        $tag = $request->filled('tag') ? Str::slug($request->query('tag')) : null;
        $q = trim((string) $request->query('q', ''));

        $beritas = Berita::published()
            ->when($kategori, fn ($query) => $query->where('kategori', $kategori))
            ->when($tag, fn ($query) => $query->withTag($tag))
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('judul', 'like', "%{$q}%")->orWhere('ringkasan', 'like', "%{$q}%");
            }))
            ->latestPublished()
            ->paginate(9)
            ->withQueryString();

        // Nama tag asli (bukan slug) untuk ditampilkan di chip filter aktif
        $tagLabel = $tag ? collect($beritas->items())
            ->flatMap(fn (Berita $b) => $b->tags ?? [])
            ->first(fn ($t) => Str::slug($t) === $tag) ?? Str::headline($tag) : null;

        $popularTags = Berita::published()->pluck('tags')->flatten()->filter()
            ->countBy(fn ($t) => $t)->sortDesc()->take(10)->keys();

        return view('berita.index', compact('beritas', 'kategori', 'tag', 'tagLabel', 'q', 'popularTags'));
    }

    public function show(Berita $berita): View
    {
        abort_unless(
            $berita->status === Berita::STATUS_PUBLISHED && $berita->published_at && $berita->published_at->lte(now()),
            404
        );

        // Berita terkait: tag yang sama dulu, lalu kategori yang sama
        $slugs = $berita->tagSlugs();
        $related = Berita::published()
            ->where('id', '!=', $berita->id)
            ->where(function ($w) use ($berita, $slugs) {
                $w->where('kategori', $berita->kategori);
                foreach ($slugs as $s) {
                    $w->orWhere('tag_index', 'like', "%,{$s},%");
                }
            })
            ->latestPublished()
            ->limit(12)
            ->get()
            ->sortByDesc(fn (Berita $b) => count(array_intersect($slugs, $b->tagSlugs())))
            ->take(3)
            ->values();

        return view('berita.show', compact('berita', 'related'));
    }
}
