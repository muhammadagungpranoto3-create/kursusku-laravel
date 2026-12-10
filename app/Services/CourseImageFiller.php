<?php

namespace App\Services;

use App\Models\Course;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * UAS Project Akhir 16 - mengisi foto Course otomatis.
 * Gambar sampul per topik ada di database/seeders/course-images/. Topik dipilih dari nama
 * course (Laravel, PHP, MySQL, dst). Foto yang sudah diupload manual TIDAK ditimpa,
 * kecuali $replaceAll = true.
 */
class CourseImageFiller
{
    /** Urutan penting: topik yang lebih spesifik dicek lebih dulu. */
    private const TOPICS = [
        'laravel' => '/laravel/',
        'python' => '/python|\bpy\b/',
        'ajax' => '/ajax|jquery/',
        'javascript' => '/javascript|\bjs\b/',
        'mysql' => '/mysql|database|\bsql\b|\bdb\b/',
        'php' => '/php/',
        'bootstrap' => '/bootstrap/',
        'api' => '/\bapi\b|rest/',
        'html' => '/html|css/',
        'ui' => '/desain|antarmuka|\bui\b/',
        'web' => '/\bweb\b/',
    ];

    public static function directory(): string
    {
        return database_path('seeders/course-images');
    }

    public static function topicFor(Course $course): string
    {
        $text = mb_strtolower($course->name.' '.$course->code);

        foreach (self::TOPICS as $topic => $pattern) {
            if (preg_match($pattern, $text)) {
                return $topic;
            }
        }

        return 'umum';
    }

    /** @return array{filled:int, skipped:int} */
    public function fill(bool $replaceAll = false): array
    {
        $filled = 0;
        $skipped = 0;

        foreach (Course::orderBy('id')->get() as $course) {
            if (! $replaceAll && $course->hasImage()) {
                $skipped++;

                continue;
            }

            $source = self::directory().'/'.self::topicFor($course).'.jpg';

            if (! is_file($source)) {
                $skipped++;

                continue;
            }

            $path = 'courses/'.Str::random(40).'.jpg';
            Storage::disk('public')->put($path, file_get_contents($source));

            $old = $course->image;
            $course->forceFill(['image' => $path])->save();

            if ($replaceAll && $old && $old !== $path) {
                Course::deleteImageFile($old);
            }

            $filled++;
        }

        return ['filled' => $filled, 'skipped' => $skipped];
    }
}
