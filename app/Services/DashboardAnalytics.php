<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * UAS Project Akhir 16 - Advanced Analytics Dashboard.
 * Semua angka berasal dari query database (COUNT, SUM, GROUP BY, ORDER BY),
 * tidak ada angka yang ditulis manual.
 */
class DashboardAnalytics
{
    /** KPI 1-4 + dua dataset grafik. */
    public function summary(int $months = 6, int $topCourses = 8): array
    {
        return [
            'kpi' => $this->kpi(),
            'perCourse' => $this->enrollmentPerCourse($topCourses),
            'trend' => $this->enrollmentTrend($months),
            'months' => $months,
            'topCourses' => $topCourses,
        ];
    }

    /**
     * KPI tambahan:
     *  - totalEnrollment : COUNT enrollments
     *  - activeCourses   : COUNT courses berstatus open
     *  - topCourse       : course dengan enrollment terbanyak (GROUP BY + ORDER BY)
     *  - avgPerCourse    : total enrollment / total course
     *  - quotaUsage      : total enrollment / SUM(quota) seluruh course (persen)
     */
    public function kpi(): array
    {
        $totalEnrollment = Enrollment::count();
        $totalCourses = Course::count();
        $totalQuota = (int) Course::sum('quota');

        $top = $this->enrollmentPerCourse(1)->first();

        return [
            'totalEnrollment' => $totalEnrollment,
            'activeCourses' => Course::where('status', 'open')->count(),
            'topCourse' => $top?->name ?? '-',
            'topCourseTotal' => (int) ($top?->total ?? 0),
            'avgPerCourse' => $totalCourses > 0 ? round($totalEnrollment / $totalCourses, 1) : 0,
            'quotaUsage' => $totalQuota > 0 ? round($totalEnrollment / $totalQuota * 100, 1) : 0,
            'totalQuota' => $totalQuota,
        ];
    }

    /** Grafik 1 - jumlah enrollment per course, terbesar dulu. */
    public function enrollmentPerCourse(int $limit = 8)
    {
        return Enrollment::query()
            ->join('courses', 'courses.id', '=', 'enrollments.course_id')
            ->select('courses.id', 'courses.code', 'courses.name', DB::raw('COUNT(enrollments.id) as total'))
            ->groupBy('courses.id', 'courses.code', 'courses.name')
            ->orderByDesc('total')
            ->orderBy('courses.name')
            ->limit($limit)
            ->get();
    }

    /**
     * Grafik 2 - tren enrollment per bulan untuk N bulan terakhir (termasuk bulan ini).
     * Bulan tanpa pendaftaran tetap tampil bernilai 0, urutan dari bulan terlama ke terbaru.
     *
     * @return array<int, array{key: string, label: string, total: int}>
     */
    public function enrollmentTrend(int $months = 6): array
    {
        $start = CarbonImmutable::now()->startOfMonth()->subMonths($months - 1);

        // Ekspresi "tahun-bulan" berbeda antar driver database (MySQL di Laragon, SQLite di tes).
        $monthExpr = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', created_at)"
            : "DATE_FORMAT(created_at, '%Y-%m')";

        $counts = Enrollment::query()
            ->where('created_at', '>=', $start)
            ->select(DB::raw("{$monthExpr} as ym"), DB::raw('COUNT(*) as total'))
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $series = [];

        for ($i = 0; $i < $months; $i++) {
            $month = $start->addMonths($i);
            $key = $month->format('Y-m');

            $series[] = [
                'key' => $key,
                'label' => $month->locale('id')->translatedFormat('M Y'),
                'total' => (int) ($counts[$key] ?? 0),
            ];
        }

        return $series;
    }
}
