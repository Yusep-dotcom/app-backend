<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WilayahDesa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WilayahDesaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_wilayah_desa(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);

        // Store
        $this->actingAs($admin)
            ->post(route('wilayah-desas.store'), [
                'kode_desa' => '3207012001',
                'nama_desa' => 'Sukamaju',
                'kecamatan' => 'Ciamis',
            ])
            ->assertRedirect(route('wilayah-desas.index'))
            ->assertSessionHas('success', 'Data wilayah desa berhasil ditambahkan');

        $wilayah = WilayahDesa::where('kode_desa', '3207012001')->firstOrFail();

        // Index & search
        $this->actingAs($admin)
            ->get(route('wilayah-desas.index', ['search' => 'Sukamaju']))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('wilayah-desas/index')
                ->has('wilayah_desas.data', 1)
                ->where('wilayah_desas.data.0.kode_desa', '3207012001'));

        // Show
        $this->actingAs($admin)
            ->get(route('wilayah-desas.show', $wilayah->id))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('wilayah-desas/show')
                ->where('wilayah_desa.nama_desa', 'Sukamaju'));

        // Edit page
        $this->actingAs($admin)
            ->get(route('wilayah-desas.edit', $wilayah->id))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('wilayah-desas/edit')
                ->where('wilayah_desa.id', $wilayah->id));

        // Update
        $this->actingAs($admin)
            ->put(route('wilayah-desas.update', $wilayah->id), [
                'kode_desa' => '3207012001',
                'nama_desa' => 'Sukamaju Baru',
                'kecamatan' => 'Ciamis',
            ])
            ->assertRedirect(route('wilayah-desas.index'))
            ->assertSessionHas('success', 'Data wilayah desa berhasil diperbarui');

        $this->assertDatabaseHas('wilayah_desas', [
            'id' => $wilayah->id,
            'nama_desa' => 'Sukamaju Baru',
        ]);

        // Destroy
        $this->actingAs($admin)
            ->delete(route('wilayah-desas.destroy', $wilayah->id))
            ->assertRedirect(route('wilayah-desas.index'))
            ->assertSessionHas('success', 'Data wilayah desa berhasil dihapus');

        $this->assertDatabaseMissing('wilayah_desas', ['id' => $wilayah->id]);
    }

    public function test_petugas_gizi_and_kepala_puskesmas_can_only_view(): void
    {
        $wilayah = WilayahDesa::create([
            'kode_desa' => '3207012002',
            'nama_desa' => 'Mekarjaya',
            'kecamatan' => 'Ciamis',
        ]);

        foreach (['petugas_gizi', 'kepala_puskesmas'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('wilayah-desas.index'))->assertOk();
            $this->actingAs($user)->get(route('wilayah-desas.show', $wilayah->id))->assertOk();
            $this->actingAs($user)->get(route('wilayah-desas.create'))->assertForbidden();
            $this->actingAs($user)->post(route('wilayah-desas.store'), [
                'kode_desa' => '999999',
                'nama_desa' => 'Test',
                'kecamatan' => 'Test',
            ])->assertForbidden();
            $this->actingAs($user)->get(route('wilayah-desas.edit', $wilayah->id))->assertForbidden();
            $this->actingAs($user)->put(route('wilayah-desas.update', $wilayah->id), [
                'kode_desa' => '3207012002',
                'nama_desa' => 'Ubah',
                'kecamatan' => 'Ciamis',
            ])->assertForbidden();
            $this->actingAs($user)->delete(route('wilayah-desas.destroy', $wilayah->id))->assertForbidden();
        }
    }

    public function test_kader_posyandu_cannot_access_wilayah_desa(): void
    {
        $kader = User::factory()->create(['role' => 'kader_posyandu']);

        $this->actingAs($kader)->get(route('wilayah-desas.index'))->assertForbidden();
        $this->actingAs($kader)->post(route('wilayah-desas.store'), [
            'kode_desa' => '3207012003',
            'nama_desa' => 'Desa Test',
            'kecamatan' => 'Ciamis',
        ])->assertForbidden();
    }

    public function test_kode_desa_must_be_unique(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        WilayahDesa::create([
            'kode_desa' => '3207012001',
            'nama_desa' => 'Sukamaju',
            'kecamatan' => 'Ciamis',
        ]);

        $this->actingAs($admin)
            ->post(route('wilayah-desas.store'), [
                'kode_desa' => '3207012001',
                'nama_desa' => 'Duplikat',
                'kecamatan' => 'Ciamis',
            ])
            ->assertSessionHasErrors(['kode_desa']);
    }
}
