<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * UAS Project Akhir 15 - Role Admin dan Operator.
 * Role lama "user" dipindahkan menjadi "operator" supaya akun lama tetap bisa masuk,
 * dan nilai default kolom role menjadi "operator" (hak akses terkecil di antara staff).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->whereNotIn('role', ['admin', 'operator'])
            ->update(['role' => 'operator']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('operator')->change();
        });
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'operator')->update(['role' => 'user']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('user')->change();
        });
    }
};
