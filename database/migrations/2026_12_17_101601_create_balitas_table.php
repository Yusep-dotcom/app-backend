<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('balitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wilayah_desa_id')
                ->constrained('wilayah_desas')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('nik_balita', 16)->unique();
            $table->string('nama_balita', 150);
            $table->string('nama_orang_tua', 150);
            $table->string('jenis_kelamin', 20);
            $table->date('tanggal_lahir');
            $table->float('berat_lahir_kg');
            $table->boolean('asi_eksklusif')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('balitas');
    }
};
