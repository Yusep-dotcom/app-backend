<?php

namespace Tests\Feature;

use App\Models\Pasien;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasienManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_medis_can_create_pasien_with_user_account(): void
    {
        $petugas = User::factory()->create(['role' => 'petugas_medis']);

        $response = $this->actingAs($petugas)->post('/pasiens', [
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'password' => 'password123',
            'nik' => '3207011234560001',
            'tanggal_lahir' => '1990-05-15',
            'jenis_kelamin' => 'Perempuan',
            'alamat' => 'Jl. Jenderal Sudirman No. 12, Ciamis',
            'no_telepon' => '081234567890',
        ]);

        $response->assertRedirect('/pasiens');
        $this->assertDatabaseHas('users', [
            'email' => 'siti@example.com',
            'role' => 'pasien',
        ]);
        $this->assertDatabaseHas('pasiens', [
            'nik' => '3207011234560001',
            'jenis_kelamin' => 'Perempuan',
        ]);
    }

    public function test_pasien_cannot_access_pasien_index(): void
    {
        $pasienUser = User::factory()->create(['role' => 'pasien']);

        $this->actingAs($pasienUser)
            ->get('/pasiens')
            ->assertStatus(403);
    }

    public function test_petugas_medis_cannot_delete_pasien(): void
    {
        $petugas = User::factory()->create(['role' => 'petugas_medis']);
        $user = User::factory()->create(['role' => 'pasien']);
        $pasien = Pasien::create([
            'user_id' => $user->id,
            'nik' => '3207011234560002',
            'tanggal_lahir' => '1988-08-10',
            'jenis_kelamin' => 'Laki-laki',
            'alamat' => 'Ciamis',
            'no_telepon' => '081298765432',
        ]);

        $this->actingAs($petugas)
            ->delete("/pasiens/{$pasien->id}")
            ->assertStatus(403);
    }

    public function test_administrator_and_kepala_puskesmas_can_delete_pasien(): void
    {
        $kepala = User::factory()->create(['role' => 'kepala_puskesmas']);
        $user = User::factory()->create(['role' => 'pasien']);
        $pasien = Pasien::create([
            'user_id' => $user->id,
            'nik' => '3207011234560003',
            'tanggal_lahir' => '1985-01-20',
            'jenis_kelamin' => 'Laki-laki',
            'alamat' => 'Ciamis',
            'no_telepon' => '081200001111',
        ]);

        $this->actingAs($kepala)
            ->delete("/pasiens/{$pasien->id}")
            ->assertRedirect('/pasiens');

        $this->assertDatabaseMissing('pasiens', ['id' => $pasien->id]);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }
}
