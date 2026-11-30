<?php

namespace App\Http\Controllers;

use App\Models\Kepengurusan;
use Illuminate\Http\Request;

class AboutController extends Controller
{
    public function index(Request $request)
    {
        // Hanya periode yang punya pengurus berstatus Dipublikasikan
        $periods = Kepengurusan::availablePeriods(publishedOnly: true);

        // Default: periode terbaru
        $selectedPeriod = $periods->first();

        // ?periode=2025 -> "Periode 2025/2026", hanya kalau periode itu ada
        if ($startYear = $request->integer('periode')) {
            $label = Kepengurusan::periodLabel($startYear);
            if ($periods->contains($label)) {
                $selectedPeriod = $label;
            }
        }

        $members = $selectedPeriod
            ? Kepengurusan::published()->forPeriod($selectedPeriod)->ordered()->get()
            : collect();

        $pembina = $members->where('group', Kepengurusan::GROUP_PEMBINA)->values();
        $bph = $members->where('group', Kepengurusan::GROUP_BPH)->values();
        $kadiv = $members->where('group', Kepengurusan::GROUP_DIVISI)->values();

        return view('about', compact('periods', 'selectedPeriod', 'pembina', 'bph', 'kadiv'));
    }
}
