<?php

namespace App\Console\Commands;

use App\Services\CourseImageFiller;
use Illuminate\Console\Command;

class FillCourseImages extends Command
{
    protected $signature = 'courses:isi-foto {--semua : timpa juga course yang sudah punya foto}';

    protected $description = 'Isi foto semua Course otomatis sesuai topiknya (foto manual tidak ditimpa)';

    public function handle(CourseImageFiller $filler): int
    {
        $result = $filler->fill((bool) $this->option('semua'));

        $this->info("Selesai: {$result['filled']} course diisi foto, {$result['skipped']} dilewati (sudah punya foto).");

        return self::SUCCESS;
    }
}
