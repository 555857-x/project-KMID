<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BeritaResource;
use App\Models\Berita;
use App\Models\Divisi;
use App\Models\Guidebook;
use App\Models\InfoKompetisi;
use App\Models\Kepengurusan;
use App\Models\PengaturanPendaftaran;
use App\Models\Persyaratan;
use App\Models\PrestasiLidm;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Konten dinamis halaman publik. Logika sama dengan PageController & AboutController (web).
 */
class KontenController extends Controller
{
    /** Carousel (maks 5, unggulan dulu) + info kompetisi (6 per halaman). */
    public function information(Request $request): JsonResponse
    {
        $featured = Berita::published()->where('is_featured', true)->latestPublished()->limit(5)->get();
        if ($featured->count() < 5) {
            $featured = $featured->concat(
                Berita::published()->whereNotIn('id', $featured->pluck('id'))->latestPublished()->limit(5 - $featured->count())->get()
            );
        }

        $kompetisi = Berita::published()->where('kategori', 'kompetisi')->latestPublished()->paginate(6);

        return response()->json([
            'carousel' => BeritaResource::collection($featured),
            'kompetisi' => BeritaResource::collection($kompetisi->items()),
            'kompetisi_meta' => BeritaController::meta($kompetisi),
            'info_kompetisi' => InfoKompetisi::published()->orderByDesc('year')->latest('id')->get()
                ->map(fn (InfoKompetisi $i) => [
                    'id' => $i->id,
                    'title' => $i->title,
                    'description' => $i->description,
                    'organizer' => $i->organizer,
                    'year' => $i->year,
                    'deadline' => $i->deadline,
                    'notes' => $i->notes,
                    'link' => $i->link,
                    'link_label' => $i->link_label,
                ])->values(),
        ]);
    }

    /** Galeri aktivitas: berita kategori kegiatan + prestasi (5 per halaman). */
    public function activities(): JsonResponse
    {
        $galeri = Berita::published()->whereIn('kategori', ['kegiatan', 'prestasi'])->latestPublished()->paginate(5);

        return response()->json([
            'galeri' => BeritaResource::collection($galeri->items()),
            'galeri_meta' => BeritaController::meta($galeri),
        ]);
    }

    /** Prestasi LIDM: berita kategori prestasi (6 per halaman). */
    public function impact(): JsonResponse
    {
        $prestasi = Berita::published()->where('kategori', 'prestasi')->latestPublished()->paginate(6);

        return response()->json([
            'prestasi' => BeritaResource::collection($prestasi->items()),
            'prestasi_meta' => BeritaController::meta($prestasi),
            'prestasi_lidm' => PrestasiLidm::published()->orderByDesc('year')->latest('id')->get()
                ->map(fn (PrestasiLidm $p) => [
                    'id' => $p->id,
                    'title' => $p->title,
                    'description' => $p->description,
                    'medal' => $p->medal,
                    'year' => $p->year,
                    'division' => $p->division,
                    'team_name' => $p->team_name,
                    'team_members' => $p->team_members,
                    'supervisor' => $p->supervisor,
                ])->values(),
        ]);
    }

    /** Struktur kepengurusan per periode. ?periode=2025 untuk "Periode 2025/2026". */
    public function kepengurusan(Request $request): JsonResponse
    {
        $periods = Kepengurusan::availablePeriods(publishedOnly: true);
        $selected = $periods->first();

        if ($startYear = $request->integer('periode')) {
            $label = Kepengurusan::periodLabel($startYear);
            if ($periods->contains($label)) {
                $selected = $label;
            }
        }

        $members = $selected
            ? Kepengurusan::published()->forPeriod($selected)->ordered()->get()
            : collect();

        $map = fn ($group) => $members->where('group', $group)->values()->map(fn (Kepengurusan $k) => [
            'id' => $k->id,
            'name' => $k->name,
            'email' => $k->email,
            'department' => $k->department,
            'position' => $k->position,
            'photo_url' => BeritaResource::publicUrl($k->photo_url),
        ]);

        return response()->json([
            'periods' => $periods->map(fn ($p) => ['label' => $p, 'start_year' => Kepengurusan::startYearOf($p)])->values(),
            'selected_period' => $selected,
            'pembina' => $map(Kepengurusan::GROUP_PEMBINA),
            'bph' => $map(Kepengurusan::GROUP_BPH),
            'kadiv' => $map(Kepengurusan::GROUP_DIVISI),
        ]);
    }

    /** Divisi aktif + persyaratan per divisi + guidebook aktif (halaman Join KMID). */
    public function divisi(): JsonResponse
    {
        $persyaratan = Persyaratan::published()->get()->keyBy('division');
        $guidebook = Guidebook::where('is_active', true)->latest('id')->first();

        return response()->json([
            'divisi' => Divisi::activeNames()->map(fn (string $nama) => [
                'nama' => $nama,
                'ringkasan' => $persyaratan->get($nama)?->summary,
                'detail' => $persyaratan->get($nama)?->details,
            ])->values(),
            'guidebook' => $guidebook ? [
                'title' => $guidebook->title,
                'version' => $guidebook->version,
                'file_name' => $guidebook->file_name,
                'file_size' => $guidebook->file_size,
                'url' => Storage::disk('public')->url($guidebook->file_path),
            ] : null,
        ]);
    }

    /** Status open recruitment untuk halaman Join / Information (tanpa login). */
    public function pengaturanPendaftaran(): JsonResponse
    {
        return response()->json(self::pengaturanData(PengaturanPendaftaran::current()));
    }

    public static function pengaturanData(PengaturanPendaftaran $p): array
    {
        return [
            'is_open' => (bool) $p->is_open,
            'berlangsung' => $p->isBerlangsung(),
            'alasan_tutup' => $p->alasanTutup(),
            'tanggal_mulai' => $p->tanggal_mulai?->toDateString(),
            'tanggal_selesai' => $p->tanggal_selesai?->toDateString(),
            'tanggal_selesai_label' => $p->tanggalSelesaiLabel(),
            'persyaratan' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $p->persyaratan)))),
        ];
    }
}
