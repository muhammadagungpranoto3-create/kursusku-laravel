<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * UAS Project Akhir 16 - foto Course.
 * Kolom image menyimpan PATH relatif di disk "public" (contoh: courses/abc123.jpg).
 * NULL berarti Course belum punya foto -> tampil gambar pengganti.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('image')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('image');
        });
    }
};
