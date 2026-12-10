<?php

namespace Database\Seeders;

use App\Services\CourseImageFiller;
use Illuminate\Database\Seeder;

/** UAS 16 - isi foto Course otomatis (sama dengan `php artisan courses:isi-foto`). */
class CourseImageSeeder extends Seeder
{
    public function run(): void
    {
        app(CourseImageFiller::class)->fill();
    }
}
