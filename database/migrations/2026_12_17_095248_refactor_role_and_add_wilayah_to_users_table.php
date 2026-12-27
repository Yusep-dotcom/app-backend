<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tambah kolom wilayah_desa_id jika belum ada
        if (! Schema::hasColumn('users', 'wilayah_desa_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('wilayah_desa_id')
                    ->nullable()
                    ->after('role')
                    ->constrained('wilayah_desas')
                    ->nullOnDelete();
            });
        }

        $driver = DB::getDriverName();

        // 2. Lepas constraint / ubah ke VARCHAR dulu agar UPDATE tidak kena Data Truncated
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement('ALTER TABLE users ALTER COLUMN role TYPE VARCHAR(50)');
        } elseif ($driver === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role VARCHAR(50) NOT NULL DEFAULT 'kader_posyandu'");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 50)->default('kader_posyandu')->change();
            });
        }

        // 3. Ubah nilai role lama ke role baru
        DB::table('users')->where('role', 'pasien')->update(['role' => 'kader_posyandu']);
        DB::table('users')->where('role', 'petugas_medis')->update(['role' => 'petugas_gizi']);

        // 4. Pasang kembali constraint / ENUM baru
        if ($driver === 'pgsql') {
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('administrator', 'kader_posyandu', 'petugas_gizi', 'kepala_puskesmas'))");
        } elseif ($driver === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('administrator', 'kader_posyandu', 'petugas_gizi', 'kepala_puskesmas') NOT NULL DEFAULT 'kader_posyandu'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement('ALTER TABLE users ALTER COLUMN role TYPE VARCHAR(50)');
        } elseif ($driver === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role VARCHAR(50) NOT NULL DEFAULT 'pasien'");
        }

        DB::table('users')->where('role', 'kader_posyandu')->update(['role' => 'pasien']);
        DB::table('users')->where('role', 'petugas_gizi')->update(['role' => 'petugas_medis']);

        if ($driver === 'pgsql') {
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('administrator', 'petugas_medis', 'kepala_puskesmas', 'pasien'))");
        } elseif ($driver === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('administrator', 'petugas_medis', 'kepala_puskesmas', 'pasien') NOT NULL DEFAULT 'pasien'");
        }

        if (Schema::hasColumn('users', 'wilayah_desa_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropConstrainedForeignId('wilayah_desa_id');
            });
        }
    }
};
