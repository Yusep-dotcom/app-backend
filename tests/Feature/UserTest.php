<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_index_and_search_users(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Utama',
            'email' => 'admin@puskesmas.test',
            'role' => 'administrator',
        ]);

        User::factory()->create([
            'name' => 'Kepala Satu',
            'email' => 'kepala@puskesmas.test',
            'role' => 'kepala_puskesmas',
        ]);

        $this->actingAs($admin)
            ->get(route('users.index', ['search' => 'Kepala']))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('users/index')
                ->has('users.data', 1)
                ->where('users.data.0.email', 'kepala@puskesmas.test'));
    }

    public function test_can_create_update_and_delete_non_admin_user(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);

        // Store
        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'User Baru',
                'email' => 'baru@puskesmas.test',
                'password' => 'password123',
                'role' => 'kepala_puskesmas',
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success', 'User berhasil ditambahkan');

        $user = User::where('email', 'baru@puskesmas.test')->firstOrFail();

        // Edit page
        $this->actingAs($admin)
            ->get(route('users.edit', $user->id))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('users/edit')
                ->where('user.id', $user->id));

        // Update
        $this->actingAs($admin)
            ->put(route('users.update', $user->id), [
                'name' => 'User Update',
                'email' => 'baru@puskesmas.test',
                'role' => 'kepala_puskesmas',
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success', 'User berhasil diperbarui');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'User Update',
        ]);

        // Destroy
        $this->actingAs($admin)
            ->delete(route('users.destroy', $user->id))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success', 'User berhasil dihapus');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_administrator_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        $otherAdmin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)
            ->from(route('users.index'))
            ->delete(route('users.destroy', $otherAdmin->id))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error', 'Administrator tidak boleh dihapus');

        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id]);
    }

    public function test_user_store_validation_fails(): void
    {
        $admin = User::factory()->create([
            'email' => 'exist@puskesmas.test',
            'role' => 'administrator',
        ]);

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => '',
                'email' => 'exist@puskesmas.test',
                'password' => '123',
                'role' => 'role_tidak_valid',
            ])
            ->assertSessionHasErrors(['name', 'email', 'password', 'role']);
    }
}
