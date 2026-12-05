<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use App\Models\InfoKompetisi;
use App\Models\PrestasiLidm;
use Illuminate\View\View;

/**
 * Halaman publik yang mengambil isi dari data Berita sesuai kategorinya.
 */
class PageController extends Controller
{
    public function information(): View
    {
        // Carousel: berita unggulan dulu, sisanya diisi berita terbaru (maks 5)
        $featured = Berita::published()->where('is_featured', true)->latestPublished()->limit(5)->get();
        if ($featured->count() < 5) {
            $featured = $featured->concat(
                Berita::published()->whereNotIn('id', $featured->pluck('id'))->latestPublished()->limit(5 - $featured->count())->get()
            );
        }

        $kompetisi = Berita::published()->where('kategori', 'kompetisi')->latestPublished()
            ->paginate(6, ['*'], 'kompetisi')->fragment('prestasi');

        $infoKompetisis = InfoKompetisi::published()
            ->orderByDesc('year')
            ->latest('id')
            ->get();

        return view('information', compact('featured', 'kompetisi', 'infoKompetisis'));
    }

    public function activities(): View
    {
        $galeri = Berita::published()->whereIn('kategori', ['kegiatan', 'prestasi'])->latestPublished()
            ->paginate(5, ['*'], 'galeri')->fragment('galeri');

        return view('activities', compact('galeri'));
    }

    public function impact(): View
    {
        $prestasi = Berita::published()->where('kategori', 'prestasi')->latestPublished()
            ->paginate(6, ['*'], 'prestasi')->fragment('prestasi');

        $prestasiLidms = PrestasiLidm::published()
            ->orderByDesc('year')
            ->latest('id')
            ->get();

        return view('impact', compact('prestasi', 'prestasiLidms'));
    }
}
