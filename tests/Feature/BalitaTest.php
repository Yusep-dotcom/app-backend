<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\User;
use App\Models\WilayahDesa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BalitaTest extends TestCase
{
    use RefreshDatabase;

    private function buatWilayah(string $kode = '3207012001', string $nama = 'Sukamaju'): WilayahDesa
    {
        return WilayahDesa::create([
            'kode_desa' => $kode,
            'nama_desa' => $nama,
            'kecamatan' => 'Ciamis',
        ]);
    }

    private function payloadBalita(int $wilayahId, array $override = []): array
    {
        return array_merge([
            'wilayah_desa_id' => $wilayahId,
            'nik_balita' => '3207011234567890',
            'nama_balita' => 'Budi Santoso',
            'nama_orang_tua' => 'Siti Aminah',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '2024-05-10',
            'berat_lahir_kg' => 3.2,
            'asi_eksklusif' => true,
        ], $override);
    }

    public function test_admin_can_crud_balita(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        $wilayah = $this->buatWilayah();

        // Index
        $this->actingAs($admin)
            ->get(route('balitas.index'))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page->component('balitas/index'));

        // Create page
        $this->actingAs($admin)
            ->get(route('balitas.create'))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('balitas/create')
                ->has('wilayah_desas', 1));

        // Store
        $this->actingAs($admin)
            ->post(route('balitas.store'), $this->payloadBalita($wilayah->id))
            ->assertRedirect(route('balitas.index'))
            ->assertSessionHas('success', 'Data balita berhasil ditambahkan');

        $balita = Balita::where('nik_balita', '3207011234567890')->firstOrFail();

        // Show
        $this->actingAs($admin)
            ->get(route('balitas.show', $balita->id))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('balitas/show')
                ->where('balita.nama_balita', 'Budi Santoso')
                ->where('balita.nama_desa', 'Sukamaju'));

        // Edit page
        $this->actingAs($admin)
            ->get(route('balitas.edit', $balita->id))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('balitas/edit')
                ->where('balita.id', $balita->id));

        // Update
        $this->actingAs($admin)
            ->put(route('balitas.update', $balita->id), $this->payloadBalita($wilayah->id, [
                'nama_balita' => 'Budi Pratama',
                'berat_lahir_kg' => 3.5,
                'asi_eksklusif' => false,
            ]))
            ->assertRedirect(route('balitas.index'))
            ->assertSessionHas('success', 'Data balita berhasil diperbarui');

        $this->assertDatabaseHas('balitas', [
            'id' => $balita->id,
            'nama_balita' => 'Budi Pratama',
            'berat_lahir_kg' => 3.5,
            'asi_eksklusif' => false,
        ]);

        // Destroy
        $this->actingAs($admin)
            ->delete(route('balitas.destroy', $balita->id))
            ->assertRedirect(route('balitas.index'))
            ->assertSessionHas('success', 'Data balita berhasil dihapus');

        $this->assertDatabaseMissing('balitas', ['id' => $balita->id]);
    }

    public function test_kader_only_sees_and_creates_balita_in_their_own_wilayah(): void
    {
        $wilayahA = $this->buatWilayah('3207012001', 'Desa A');
        $wilayahB = $this->buatWilayah('3207012002', 'Desa B');

        $kader = User::factory()->create([
            'role' => 'kader_posyandu',
            'wilayah_desa_id' => $wilayahA->id,
        ]);

        Balita::create($this->payloadBalita($wilayahA->id, [
            'nik_balita' => '1111111111111111',
            'nama_balita' => 'Anak Desa A',
        ]));

        Balita::create($this->payloadBalita($wilayahB->id, [
            'nik_balita' => '2222222222222222',
            'nama_balita' => 'Anak Desa B',
        ]));

        // Index hanya tampilkan balita Desa A
        $this->actingAs($kader)
            ->get(route('balitas.index'))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->has('balitas.data', 1)
                ->where('balitas.data.0.nama_balita', 'Anak Desa A'));

        // Saat store mengirim wilayah B, controller memaksa masuk ke wilayah A
        $this->actingAs($kader)
            ->post(route('balitas.store'), $this->payloadBalita($wilayahB->id, [
                'nik_balita' => '3333333333333333',
                'nama_balita' => 'Anak Baru Kader',
            ]))
            ->assertRedirect(route('balitas.index'));

        $this->assertDatabaseHas('balitas', [
            'nik_balita' => '3333333333333333',
            'wilayah_desa_id' => $wilayahA->id,
        ]);
    }

    public function test_kepala_puskesmas_can_view_and_delete_but_cannot_create_or_update(): void
    {
        $kepala = User::factory()->create(['role' => 'kepala_puskesmas']);
        $wilayah = $this->buatWilayah();
        $balita = Balita::create($this->payloadBalita($wilayah->id));

        $this->actingAs($kepala)->get(route('balitas.index'))->assertOk();
        $this->actingAs($kepala)->get(route('balitas.show', $balita->id))->assertOk();
        $this->actingAs($kepala)->get(route('balitas.create'))->assertForbidden();
        $this->actingAs($kepala)->post(route('balitas.store'), $this->payloadBalita($wilayah->id))->assertForbidden();
        $this->actingAs($kepala)->get(route('balitas.edit', $balita->id))->assertForbidden();
        $this->actingAs($kepala)->put(route('balitas.update', $balita->id), $this->payloadBalita($wilayah->id))->assertForbidden();

        $this->actingAs($kepala)
            ->delete(route('balitas.destroy', $balita->id))
            ->assertRedirect(route('balitas.index'));
    }

    public function test_petugas_gizi_and_kader_cannot_delete_balita(): void
    {
        $wilayah = $this->buatWilayah();
        $balita = Balita::create($this->payloadBalita($wilayah->id));

        $petugas = User::factory()->create(['role' => 'petugas_gizi']);
        $kader = User::factory()->create(['role' => 'kader_posyandu', 'wilayah_desa_id' => $wilayah->id]);

        $this->actingAs($petugas)->delete(route('balitas.destroy', $balita->id))->assertForbidden();
        $this->actingAs($kader)->delete(route('balitas.destroy', $balita->id))->assertForbidden();
    }

    public function test_balita_store_validation_fails_for_invalid_data(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        $wilayah = $this->buatWilayah();

        Balita::create($this->payloadBalita($wilayah->id, ['nik_balita' => '3207011234567890']));

        $this->actingAs($admin)
            ->post(route('balitas.store'), [
                'wilayah_desa_id' => 9999,
                'nik_balita' => '3207011234567890', // duplikat
                'nama_balita' => '',
                'nama_orang_tua' => '',
                'jenis_kelamin' => 'Lainnya',
                'tanggal_lahir' => now()->addDay()->format('Y-m-d'),
                'berat_lahir_kg' => 15, // > 10
                'asi_eksklusif' => 'bukan-bool',
            ])
            ->assertSessionHasErrors([
                'wilayah_desa_id',
                'nik_balita',
                'nama_balita',
                'nama_orang_tua',
                'jenis_kelamin',
                'tanggal_lahir',
                'berat_lahir_kg',
                'asi_eksklusif',
            ]);
    }
}
