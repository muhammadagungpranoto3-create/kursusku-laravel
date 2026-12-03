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
        Schema::table('participants', function (Blueprint $table) {
            $table->string('photo')->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->dropColumn('photo');
        });
    }
};
