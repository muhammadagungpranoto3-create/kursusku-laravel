<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * UAS Project Akhir 16 - Audit Log aktivitas Admin/Staff.
 * Satu baris = satu aksi CREATE / UPDATE / DELETE pada Course, Participant, atau Enrollment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            // nullable: akun staff boleh dihapus, log-nya tetap tersimpan.
            // Pendaftaran publik (Visitor) juga dicatat tanpa user.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 10);             // CREATE / UPDATE / DELETE
            $table->string('module', 30);             // Course / Participant / Enrollment
            $table->unsignedBigInteger('record_id')->nullable();
            $table->string('description', 255);
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index('created_at');
            $table->index(['module', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
