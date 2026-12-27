<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\Pemesanan;
use App\Models\ProdukTopUp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestApiTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'API Administrator',
            'email' => 'api-admin@example.com',
            'password' => 'admin-api-secret',
            'role' => 'admin',
        ]);
    }

    private function createProduct(string $code = 'DM99'): ProdukTopUp
    {
        return ProdukTopUp::create([
            'kode_produk' => $code,
            'jumlah_diamond' => 99,
            'harga' => 30000,
        ]);
    }

    public function test_public_api_can_read_product_catalog_and_returns_404_for_unknown_product(): void
    {
        $product = $this->createProduct();

        $this->getJson('/api/produk-topup')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.kode_produk', 'DM99');

        $this->getJson('/api/produk-topup/' . $product->id)
            ->assertOk()
            ->assertJsonPath('data.id', $product->id);

        $this->getJson('/api/produk-topup/99999')
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_public_order_api_creates_customer_and_order_without_login(): void
    {
        $product = $this->createProduct();

        $this->postJson('/api/pemesanan', [
            'nama' => 'Budi API',
            'email' => 'budi-api@example.com',
            'no_telepon' => '081234567890',
            'produk_topup_id' => $product->id,
            'user_id_game' => 'user-budi',
            'zone_id_game' => '1',
            'jumlah' => 2,
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_harga', 60000)
            ->assertJsonPath('data.status', 'menunggu_pembayaran');

        $customer = Pelanggan::where('email', 'budi-api@example.com')->firstOrFail();

        $this->assertDatabaseHas('pemesanan', [
            'pelanggan_id' => $customer->id,
            'produk_topup_id' => $product->id,
            'total_harga' => 60000,
        ]);

        $this->assertGuest();
    }

    public function test_public_order_api_returns_422_for_invalid_input(): void
    {
        $this->postJson('/api/pemesanan', [
            'nama' => '',
            'email' => 'not-an-email',
            'no_telepon' => '081234567890',
            'produk_topup_id' => 99999,
            'user_id_game' => '',
            'zone_id_game' => '',
            'jumlah' => 0,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'data', 'errors']);
    }

    public function test_admin_api_requires_valid_credentials_and_admin_role(): void
    {
        $this->getJson('/api/admin/pelanggan')
            ->assertUnauthorized()
            ->assertJsonPath('success', false);

        $this->createAdmin();
        $this->withBasicAuth('api-admin@example.com', 'wrong-password')
            ->getJson('/api/admin/pelanggan')
            ->assertUnauthorized();

        User::create([
            'name' => 'Customer',
            'email' => 'customer-api@example.com',
            'password' => 'customer-secret',
            'role' => 'customer',
        ]);

        $this->withBasicAuth('customer-api@example.com', 'customer-secret')
            ->getJson('/api/admin/pelanggan')
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_admin_can_perform_full_crud_on_products_through_api(): void
    {
        $this->createAdmin();

        $this->withBasicAuth('api-admin@example.com', 'admin-api-secret');

        $this->postJson('/api/admin/produk-topup', [
            'kode_produk' => 'DM172',
            'jumlah_diamond' => 172,
            'harga' => 50000,
        ])
            ->assertCreated()
            ->assertJsonPath('success', true);

        $product = ProdukTopUp::where('kode_produk', 'DM172')->firstOrFail();

        $this->getJson('/api/produk-topup/' . $product->id)
            ->assertOk()
            ->assertJsonPath('data.kode_produk', 'DM172');

        $this->putJson('/api/admin/produk-topup/' . $product->id, [
            'kode_produk' => 'DM172',
            'jumlah_diamond' => 180,
            'harga' => 55000,
        ])
            ->assertOk()
            ->assertJsonPath('data.jumlah_diamond', 180);

        $this->assertDatabaseHas('produk_topup', [
            'id' => $product->id,
            'jumlah_diamond' => 180,
            'harga' => 55000,
        ]);

        $this->deleteJson('/api/admin/produk-topup/' . $product->id)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('produk_topup', ['id' => $product->id]);
    }

    public function test_admin_can_read_update_and_delete_customers_and_orders(): void
    {
        $this->createAdmin();
        $product = $this->createProduct();
        $customer = Pelanggan::create([
            'nama' => 'Sinta',
            'email' => 'sinta@example.com',
            'no_telepon' => '081234567891',
        ]);
        $order = Pemesanan::create([
            'kode_pesanan' => 'ORD-API-001',
            'pelanggan_id' => $customer->id,
            'produk_topup_id' => $product->id,
            'user_id_game' => 'sinta-game',
            'zone_id_game' => '2',
            'jumlah' => 1,
            'harga_satuan' => $product->harga,
            'total_harga' => $product->harga,
            'status' => 'menunggu_pembayaran',
        ]);

        $this->withBasicAuth('api-admin@example.com', 'admin-api-secret');

        $this->getJson('/api/admin/pelanggan')->assertOk();
        $this->getJson('/api/admin/pelanggan/' . $customer->id)
            ->assertOk()
            ->assertJsonPath('data.email', 'sinta@example.com');

        $this->putJson('/api/admin/pelanggan/' . $customer->id, [
            'nama' => 'Sinta Updated',
            'email' => 'sinta@example.com',
            'no_telepon' => '081234567892',
        ])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Sinta Updated');

        // Customer cannot be deleted while an order still references it.
        $this->deleteJson('/api/admin/pelanggan/' . $customer->id)
            ->assertStatus(409);

        $this->getJson('/api/admin/pemesanan')->assertOk();
        $this->getJson('/api/admin/pemesanan/' . $order->id)
            ->assertOk()
            ->assertJsonPath('data.kode_pesanan', 'ORD-API-001');

        $this->putJson('/api/admin/pemesanan/' . $order->id, [
            'kode_pesanan' => 'ORD-API-001',
            'pelanggan_id' => $customer->id,
            'produk_topup_id' => $product->id,
            'user_id_game' => 'sinta-game',
            'zone_id_game' => '2',
            'jumlah' => 3,
            'status' => 'diproses',
        ])
            ->assertOk()
            ->assertJsonPath('data.total_harga', 90000)
            ->assertJsonPath('data.status', 'diproses');

        $this->deleteJson('/api/admin/pemesanan/' . $order->id)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->deleteJson('/api/admin/pelanggan/' . $customer->id)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('pemesanan', ['id' => $order->id]);
        $this->assertDatabaseMissing('pelanggan', ['id' => $customer->id]);
    }

    public function test_api_returns_404_for_missing_admin_resources(): void
    {
        $this->createAdmin();
        $this->withBasicAuth('api-admin@example.com', 'admin-api-secret');

        $this->getJson('/api/admin/pelanggan/99999')->assertNotFound();
        $this->getJson('/api/admin/pemesanan/99999')->assertNotFound();
        $this->putJson('/api/admin/produk-topup/99999', [
            'kode_produk' => 'DM99',
            'jumlah_diamond' => 99,
            'harga' => 30000,
        ])->assertNotFound();
    }
}
