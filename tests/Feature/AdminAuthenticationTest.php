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

    public function test_admin_login_page_is_available_to_guests(): void
    {
        $this->get(route('admin.login'))->assertOk();
    }

    public function test_admin_can_login_with_valid_credentials(): void
    {
        $admin = $this->createAdmin();

        $this->post(route('admin.login.process'), [
            'email' => 'admin@example.com',
            'password' => 'admin-secret',
        ])->assertRedirect(route('pemesanan.index'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_login_is_rejected_for_invalid_credentials(): void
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

    public function test_non_admin_account_cannot_login_to_admin_panel(): void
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

    public function test_admin_logout_ends_session_and_protected_pages_require_login_again(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();

        $this->get(route('pemesanan.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_admin_is_redirected_away_from_login_page(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('admin.login'))
            ->assertRedirect('/admin/pemesanan');
    }
}
