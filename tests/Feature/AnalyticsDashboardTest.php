<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Participant;
use App\Services\DashboardAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** UAS Project Akhir 16 - Advanced Analytics Dashboard + grafik. */
class AnalyticsDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function course(string $code, int $quota = 10, string $status = 'open'): Course
    {
        return Course::create([
            'code' => $code, 'name' => "Course {$code}", 'fee' => 1000, 'quota' => $quota,
            'start_date' => '2026-12-30', 'status' => $status,
        ]);
    }

    private function enroll(Course $course, string $email, ?string $when = null): Enrollment
    {
        $p = Participant::firstOrCreate(['email' => $email], ['name' => 'P '.$email]);
        $e = Enrollment::create(['participant_id' => $p->id, 'course_id' => $course->id, 'status' => 'registered']);

        if ($when) {
            $e->forceFill(['created_at' => $when, 'updated_at' => $when])->save();
        }

        return $e;
    }

    public function test_kpi_cocok_dengan_data_database(): void
    {
        $a = $this->course('A', 10);
        $b = $this->course('B', 30);
        $this->course('C', 10, 'closed');
        foreach (['1', '2', '3'] as $n) {
            $this->enroll($a, "a{$n}@t.test");
        }
        $this->enroll($b, 'b1@t.test');

        $kpi = app(DashboardAnalytics::class)->kpi();

        $this->assertSame(4, $kpi['totalEnrollment']);
        $this->assertSame(2, $kpi['activeCourses']);          // A dan B open
        $this->assertSame('Course A', $kpi['topCourse']);
        $this->assertSame(3, $kpi['topCourseTotal']);
        $this->assertEquals(1.3, $kpi['avgPerCourse']);       // 4 / 3 course
        $this->assertEquals(8.0, $kpi['quotaUsage']);         // 4 / 50 kuota
    }

    public function test_grafik_enrollment_per_course_terurut_terbesar_dulu(): void
    {
        $a = $this->course('A');
        $b = $this->course('B');
        $this->enroll($a, 'x1@t.test');
        foreach (['y1', 'y2', 'y3'] as $n) {
            $this->enroll($b, "{$n}@t.test");
        }

        $rows = app(DashboardAnalytics::class)->enrollmentPerCourse();

        $this->assertSame(['Course B', 'Course A'], $rows->pluck('name')->all());
        $this->assertSame([3, 1], $rows->pluck('total')->map(fn ($v) => (int) $v)->all());
    }

    public function test_grafik_per_course_dibatasi_jumlah_course_teratas(): void
    {
        foreach (range(1, 10) as $i) {
            $this->enroll($this->course("K{$i}"), "k{$i}@t.test");
        }

        $this->assertCount(8, app(DashboardAnalytics::class)->enrollmentPerCourse(8));
    }

    public function test_trend_enam_bulan_kronologis_dan_bulan_kosong_bernilai_nol(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10));
        $c = $this->course('T', 50);
        $this->enroll($c, 't1@t.test', '2026-10-05 09:00:00');
        $this->enroll($c, 't2@t.test', '2026-10-20 09:00:00');
        $this->enroll($c, 't3@t.test', '2026-12-02 09:00:00');
        $this->enroll($c, 't4@t.test', '2026-01-02 09:00:00'); // di luar 6 bulan terakhir

        $trend = app(DashboardAnalytics::class)->enrollmentTrend(6);

        $this->assertSame(['2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12'], array_column($trend, 'key'));
        $this->assertSame([0, 0, 0, 2, 0, 1], array_column($trend, 'total'));
    }

    public function test_dashboard_staff_menampilkan_kpi_dan_dua_grafik(): void
    {
        $this->actingAsRole('admin');
        $this->enroll($this->course('D'), 'd1@t.test');

        $this->get(route('dashboard'))->assertOk()
            ->assertSee('Total Enrollment')->assertSee('Course Paling Diminati')
            ->assertSee('Rata-rata Enrollment / Course')->assertSee('Pemakaian Total Kuota')
            ->assertSee('Enrollment per Course')->assertSee('Trend Enrollment 6 Bulan')
            ->assertSee('<polyline', false);
    }

    public function test_dashboard_ikut_berubah_saat_ada_enrollment_baru(): void
    {
        $this->actingAsRole('operator');
        $c = $this->course('N');
        $this->enroll($c, 'n1@t.test');

        $this->get(route('dashboard'))->assertSee('1 dari 10 kursi', false);

        $this->enroll($c, 'n2@t.test');

        $this->get(route('dashboard'))->assertSee('2 dari 10 kursi', false);
    }

    public function test_dashboard_tanpa_data_tidak_error(): void
    {
        $this->actingAsRole('admin');

        $this->get(route('dashboard'))->assertOk()->assertSee('Belum ada data enrollment.');
    }

    public function test_user_biasa_tidak_melihat_analytics(): void
    {
        $this->actingAsRole('user');

        $this->get(route('dashboard'))->assertOk()->assertDontSee('Analytics Dashboard');
    }
}
