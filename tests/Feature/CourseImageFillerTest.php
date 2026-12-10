<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Services\CourseImageFiller;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseImageFillerTest extends TestCase
{
    use RefreshDatabase;

    private function course(string $code, string $name, ?string $image = null): Course
    {
        return Course::create(['code' => $code, 'name' => $name, 'fee' => 0, 'quota' => 10,
            'start_date' => '2026-12-30', 'status' => 'open', 'image' => $image]);
    }

    public function test_topik_dipilih_dari_nama_course(): void
    {
        $map = [
            'Pemrograman Laravel dasar' => 'laravel', 'Dasar pemrograman PHP' => 'php',
            'Database MYSQL-dasar' => 'mysql', 'desain antarmuka WEB' => 'ui',
            'HTML dan CSS dasar' => 'html', 'JavaScript Dasar' => 'javascript',
            'jQuery dan Ajax' => 'ajax', 'REST API Dasar' => 'api',
            'Pemrograman python dasar' => 'python', 'Bootstrap UI' => 'bootstrap',
            'Web Dasar' => 'web', 'Kelas Lain' => 'umum',
        ];

        foreach ($map as $name => $topic) {
            $this->assertSame($topic, CourseImageFiller::topicFor(new Course(['name' => $name, 'code' => 'X'])), $name);
        }
    }

    public function test_command_mengisi_foto_kosong_dan_tidak_menimpa_foto_manual(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('courses/manual.png', 'x');
        $manual = $this->course('A', 'Dasar pemrograman PHP', 'courses/manual.png');
        $kosong = $this->course('B', 'Laravel Dasar');

        $this->artisan('courses:isi-foto')->assertSuccessful();

        $this->assertSame('courses/manual.png', $manual->fresh()->image);
        $this->assertTrue($kosong->fresh()->hasImage());
        Storage::disk('public')->assertExists($kosong->fresh()->image);
    }
}
