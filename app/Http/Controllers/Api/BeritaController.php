<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BeritaResource;
use App\Models\Berita;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BeritaController extends Controller
{
    /** GET /api/v1/berita?kategori=prestasi&tag=lidm-2024&q=robot&page=1 */
    public function index(Request $request): JsonResponse
    {
        $kategori = array_key_exists((string) $request->query('kategori'), Berita::KATEGORI) ? $request->query('kategori') : null;
        $tag = $request->filled('tag') ? Str::slug($request->query('tag')) : null;
        $q = trim((string) $request->query('q', ''));

        $beritas = Berita::published()
            ->when($kategori, fn ($query) => $query->where('kategori', $kategori))
            ->when($tag, fn ($query) => $query->withTag($tag))
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('judul', 'like', "%{$q}%")->orWhere('ringkasan', 'like', "%{$q}%");
            }))
            ->latestPublished()
            ->paginate(min(max($request->integer('per_page', 10), 1), 30));

        $popularTags = Berita::published()->pluck('tags')->flatten()->filter()
            ->countBy(fn ($t) => $t)->sortDesc()->take(10)->keys()->values();

        return response()->json([
            'data' => BeritaResource::collection($beritas->items()),
            'meta' => self::meta($beritas),
            'kategori' => collect(Berita::KATEGORI)->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values(),
            'popular_tags' => $popularTags,
        ]);
    }

    /** GET /api/v1/berita/{slug} */
    public function show(string $slug): JsonResponse
    {
        $berita = Berita::published()->where('slug', $slug)->firstOrFail();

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

        return response()->json([
            'data' => (new BeritaResource($berita))->full(),
            'related' => BeritaResource::collection($related),
        ]);
    }

    /** Info halaman untuk paginasi di aplikasi. */
    public static function meta($paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }
}
