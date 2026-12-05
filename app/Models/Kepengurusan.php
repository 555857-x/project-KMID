<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Kepengurusan extends Model
{
    use HasFactory;

    public const GROUP_PEMBINA = 'Pembina Komunitas';

    public const GROUP_BPH = 'Badan Pengurus Harian (BPH)';

    public const GROUP_DIVISI = 'Koordinator Divisi';

    public const STATUS_PUBLISHED = 'Dipublikasikan';

    public const STATUS_DRAFT = 'Draf';

    /** Format wajib nilai kolom period, contoh: "Periode 2025/2026". */
    public const PERIOD_REGEX = '/^Periode \d{4}\/\d{4}$/';

    protected $table = 'kepengurusans';

    protected $fillable = [
        'name',
        'email',
        'department',
        'group',
        'position',
        'period',
        'order',
        'status',
        'photo_url',
    ];

    /* ---------- Scope ---------- */

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function scopeForPeriod(Builder $query, string $period): Builder
    {
        return $query->where('period', $period);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('order')->orderBy('id');
    }

    /* ---------- Helper periode ---------- */

    /** 2025 -> "Periode 2025/2026" */
    public static function periodLabel(int $startYear): string
    {
        return self::formatPeriodRange($startYear, $startYear + 1);
    }

    /** (2025, 2026) -> "Periode 2025/2026" */
    public static function formatPeriodRange(int $startYear, int $endYear): string
    {
        return 'Periode '.$startYear.'/'.$endYear;
    }

    /** "Periode 2025/2026" -> 2026. Format salah -> null. */
    public static function endYearOf(?string $period): ?int
    {
        if ($period && preg_match('/\d{4}\/(\d{4})/', $period, $match)) {
            return (int) $match[1];
        }

        return null;
    }

    /**
     * Rapikan input periode agar format seperti "2024/2025" atau "2024-2025"
     * otomatis menjadi "Periode 2024/2025".
     */
    public static function normalizePeriod(?string $period): ?string
    {
        $trimmed = trim((string) $period);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^(?:Periode\s+)?(\d{4})\s*[\/\-]\s*(\d{4})$/i', $trimmed, $match)) {
            return 'Periode '.$match[1].'/'.$match[2];
        }

        return $trimmed;
    }

    /**
     * Saran periode berikutnya setelah periode terbaru di database.
     */
    public static function suggestedNextPeriod(): string
    {
        $latest = self::availablePeriods()->first();
        $startYear = self::startYearOf($latest) ?? (int) now()->year;

        return self::periodLabel($startYear + 1);
    }

    /** "Periode 2025/2026" -> 2025. Format salah -> null. */
    public static function startYearOf(?string $period): ?int
    {
        if ($period && preg_match('/(\d{4})\/\d{4}/', $period, $match)) {
            return (int) $match[1];
        }

        return null;
    }

    /** Urutkan daftar periode dari yang terbaru. */
    public static function sortPeriods(Collection $periods): Collection
    {
        return $periods
            ->filter()
            ->unique()
            ->sortByDesc(function (string $period): int {
                $startYear = self::startYearOf($period) ?? 0;
                $endYear = self::endYearOf($period) ?? 0;

                return ($startYear * 10000) + $endYear;
            })
            ->values();
    }

    /**
     * Daftar periode yang benar-benar ada di database,
     * diurutkan dari periode paling awal (pertama) ke paling akhir.
     */
    public static function availableFilterTerms(): Collection
    {
        return self::availablePeriods()
            ->sortBy(fn (string $period): int => self::startYearOf($period) ?? 0)
            ->values();
    }

    /**
     * Saring koleksi periode yang berada dalam rentang tahun mulai [fromYear, toYear].
     */
    public static function periodsInRange(Collection $periods, ?int $fromYear, ?int $toYear): Collection
    {
        if ($fromYear !== null && $toYear !== null && $fromYear > $toYear) {
            [$fromYear, $toYear] = [$toYear, $fromYear];
        }

        return $periods->filter(function (string $period) use ($fromYear, $toYear): bool {
            $periodYear = self::startYearOf($period);
            if ($periodYear === null) {
                return false;
            }

            if ($fromYear !== null && $periodYear < $fromYear) {
                return false;
            }
            if ($toYear !== null && $periodYear > $toYear) {
                return false;
            }

            return true;
        })->values();
    }

    /**
     * Periode yang benar-benar punya data.
     * $publishedOnly = true untuk halaman publik.
     */
    public static function availablePeriods(bool $publishedOnly = false): Collection
    {
        $query = self::query()->select('period')->distinct();

        if ($publishedOnly) {
            $query->published();
        }

        return self::sortPeriods($query->pluck('period'));
    }

    /**
     * Pilihan periode untuk form admin:
     * periode yang sudah ada + tahun lalu, tahun ini, tahun depan.
     */
    public static function periodOptions(?string $mustInclude = null): Collection
    {
        $year = (int) now()->year;

        return self::sortPeriods(
            self::availablePeriods()->merge([
                self::periodLabel($year - 1),
                self::periodLabel($year),
                self::periodLabel($year + 1),
                $mustInclude,
            ])
        );
    }
}
