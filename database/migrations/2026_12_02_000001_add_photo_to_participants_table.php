<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * UAS Project Akhir 15 - foto Participant.
 * Kolom photo menyimpan PATH relatif di disk "public" (contoh: participants/abc123.jpg),
 * bukan file-nya. NULL berarti Participant belum punya foto -> tampil default avatar.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Migration 2026_12_01_000001 sudah menambahkan kolom yang sama; tanpa pengaman ini
        // `php artisan migrate` pada database baru gagal "duplicate column name: photo".
        if (Schema::hasColumn('participants', 'photo')) {
            return;
        }

        Schema::table('participants', function (Blueprint $table) {
            $table->string('photo')->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        // Kolom dihapus oleh migration 2026_12_01_000001 (rollback berurutan terbalik).
        if (! Schema::hasColumn('participants', 'photo')) {
            return;
        }

        Schema::table('participants', function (Blueprint $table) {
            $table->dropColumn('photo');
        });
    }
};
