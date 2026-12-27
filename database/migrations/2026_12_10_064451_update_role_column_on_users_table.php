<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ubah ke string dulu agar aman jika ada data lama, lalu batasi nilai role baru
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('pasien')->change();
        });

        DB::table('users')->where('role', 'admin')->update(['role' => 'administrator']);
        DB::table('users')->where('role', 'manager')->update(['role' => 'kepala_puskesmas']);
        DB::table('users')->where('role', 'user')->update(['role' => 'pasien']);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['administrator', 'pasien', 'petugas_medis', 'kepala_puskesmas'])
                ->default('pasien')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('user')->change();
        });
    }
};
