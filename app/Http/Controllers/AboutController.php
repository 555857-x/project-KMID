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

        // ?periode=Periode 2025/2026 - 2026/2027 (persis) atau ?periode=2025 (tahun mulai)
        if ($requestedPeriod = trim((string) $request->input('periode', ''))) {
            if ($periods->contains($requestedPeriod)) {
                $selectedPeriod = $requestedPeriod;
            } elseif (ctype_digit($requestedPeriod)) {
                $startYear = (int) $requestedPeriod;
                $matchedPeriod = $periods->first(
                    fn (string $period): bool => Kepengurusan::startYearOf($period) === $startYear
                );
                if ($matchedPeriod) {
                    $selectedPeriod = $matchedPeriod;
                }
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
