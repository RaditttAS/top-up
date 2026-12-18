<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'password' => 'admin-secret',
            'role' => 'admin',
        ]);
    }

    public function test_halaman_login_admin_tersedia_bagi_tamu(): void
    {
        $this->get(route('admin.login'))->assertOk();
    }

    public function test_admin_dapat_login_dengan_kredensial_valid(): void
    {
        $admin = $this->createAdmin();

        $this->post(route('admin.login.process'), [
            'email' => 'admin@example.com',
            'password' => 'admin-secret',
        ])->assertRedirect(route('pemesanan.index'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_login_ditolak_untuk_kredensial_tidak_valid(): void
    {
        $this->createAdmin();

        $this->from(route('admin.login'))
            ->post(route('admin.login.process'), [
                'email' => 'admin@example.com',
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_akun_non_admin_tidak_dapat_login_ke_panel_admin(): void
    {
        User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'customer-secret',
            'role' => 'customer',
        ]);

        $this->from(route('admin.login'))
            ->post(route('admin.login.process'), [
                'email' => 'customer@example.com',
                'password' => 'customer-secret',
            ])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout_admin_mengakhiri_sesi_dan_halaman_terlindungi_memerlukan_login_lagi(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();

        $this->get(route('pemesanan.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_yang_sudah_login_dialihkan_dari_halaman_login(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('admin.login'))
            ->assertRedirect('/admin/pemesanan');
    }
}
