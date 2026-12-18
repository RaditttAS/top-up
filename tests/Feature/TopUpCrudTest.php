<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\Pemesanan;
use App\Models\ProdukTopUp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TopUpCrudTest extends TestCase
{
    use RefreshDatabase;

    private function loginAsAdmin(): User
    {
        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin-test@example.com',
            'password' => 'password-test',
            'role' => 'admin',
        ]);

        $this->actingAs($admin);

        return $admin;
    }

    public function test_form_pemesanan_pelanggan_bersifat_publik_tetapi_halaman_crud_admin_memerlukan_akses_admin(): void
    {
        $this->get('/')->assertRedirect(route('home'));
        $this->get(route('home'))->assertOk();

        $this->get(route('pemesanan.index'))->assertRedirect(route('admin.login'));
        $this->get(route('pelanggan.index'))->assertRedirect(route('admin.login'));
        $this->get(route('produk-topup.index'))->assertRedirect(route('admin.login'));

        $this->loginAsAdmin();

        $this->get(route('pemesanan.index'))->assertOk();
        $this->get(route('pelanggan.index'))->assertOk();
        $this->get(route('produk-topup.index'))->assertOk();
    }

    public function test_pelanggan_dan_pemesanan_dapat_dibuat_dari_form_publik_tanpa_login(): void
    {
        $produk = ProdukTopUp::create([
            'kode_produk' => 'DM99',
            'jumlah_diamond' => 99,
            'harga' => 30000,
        ]);

        $this->post(route('pemesanan.place'), [
            'nama' => 'Budi',
            'email' => 'budi@example.com',
            'no_telepon' => '081234567890',
            'produk_topup_id' => $produk->id,
            'user_id_game' => 'user-budi',
            'zone_id_game' => '1',
            'jumlah' => 2,
        ])->assertRedirect(route('home'));

        $pelanggan = Pelanggan::where('email', 'budi@example.com')->firstOrFail();
        $this->assertSame('Budi', $pelanggan->nama);
        $this->assertDatabaseHas('pemesanan', [
            'pelanggan_id' => $pelanggan->id,
            'total_harga' => 60000,
            'status' => 'menunggu_pembayaran',
        ]);
        $this->assertGuest();
    }

    public function test_aturan_validasi_diterapkan_pada_form_pemesanan_publik(): void
    {
        $produk = ProdukTopUp::create([
            'kode_produk' => 'DM86',
            'jumlah_diamond' => 86,
            'harga' => 20000,
        ]);

        $this->from(route('home'))
            ->post(route('pemesanan.place'), [
                'nama' => 'Sinta',
                'email' => 'sinta@example.com',
                'no_telepon' => '081234567891',
                'produk_topup_id' => 999,
                'user_id_game' => '123456',
                'zone_id_game' => '123',
                'jumlah' => 0,
            ])
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors(['produk_topup_id', 'jumlah']);
    }

    public function test_pesan_validasi_indonesia_dikembalikan_untuk_pemesanan_publik_dan_crud_produk(): void
    {
        $this->from(route('home'))
            ->post(route('pemesanan.place'), [
                'nama' => '',
                'email' => 'bukan-email',
                'no_telepon' => '081234567890',
                'produk_topup_id' => 999,
                'user_id_game' => '',
                'zone_id_game' => '',
                'jumlah' => 0,
            ])
            ->assertSessionHasErrors([
                'nama' => 'Nama pelanggan wajib diisi.',
                'email' => 'Format email tidak valid.',
                'produk_topup_id' => 'Produk top up yang dipilih tidak tersedia.',
                'jumlah' => 'Jumlah pembelian minimal 1.',
            ]);

        $this->loginAsAdmin();

        $this->post(route('produk-topup.store'), [
            'kode_produk' => 'XX',
            'jumlah_diamond' => 0,
            'harga' => 0,
        ])->assertSessionHasErrors([
            'kode_produk' => 'Kode Produk harus menggunakan format DM diikuti minimal 2 angka, contohnya DM86 atau DM172.',
            'jumlah_diamond' => 'Jumlah diamond minimal 1.',
            'harga' => 'Harga minimal Rp1.',
        ]);

        $this->post(route('produk-topup.store'), [
            'kode_produk' => 'DM86',
            'jumlah_diamond' => 'seratus',
            'harga' => '75000',
        ])->assertSessionHasErrors([
            'jumlah_diamond' => 'Jumlah diamond harus berupa angka bulat.',
        ]);
    }

    public function test_admin_tidak_dapat_membuat_pelanggan_atau_pemesanan_tetapi_dapat_melihat_mengubah_dan_menghapusnya(): void
    {
        $this->loginAsAdmin();

        $produk = ProdukTopUp::create([
            'kode_produk' => 'DM99',
            'jumlah_diamond' => 99,
            'harga' => 30000,
        ]);

        $pelanggan = Pelanggan::create([
            'nama' => 'Budi',
            'email' => 'budi@example.com',
            'no_telepon' => '081234567890',
        ]);

        $pemesanan = Pemesanan::create([
            'kode_pesanan' => 'ORD-EXAMPLE-01',
            'pelanggan_id' => $pelanggan->id,
            'produk_topup_id' => $produk->id,
            'user_id_game' => 'user-budi',
            'zone_id_game' => '1',
            'jumlah' => 2,
            'harga_satuan' => $produk->harga,
            'total_harga' => 60000,
            'status' => 'menunggu_pembayaran',
        ]);

        // Pelanggan dan pemesanan tidak boleh dibuat melalui panel admin.
        $this->get(route('pelanggan.create'))->assertForbidden();
        $this->post(route('pelanggan.store'), [
            'nama' => 'Pelanggan Baru',
            'email' => 'baru@example.com',
            'no_telepon' => '081234567890',
        ])->assertForbidden();
        $this->assertDatabaseMissing('pelanggan', ['email' => 'baru@example.com']);

        $this->get(route('pemesanan.create'))->assertForbidden();
        $this->post(route('pemesanan.store'), [
            'kode_pesanan' => 'ORD-ADMIN-CREATE',
            'pelanggan_id' => $pelanggan->id,
            'produk_topup_id' => $produk->id,
            'user_id_game' => 'user-budi',
            'zone_id_game' => '1',
            'jumlah' => 1,
            'status' => 'menunggu_pembayaran',
        ])->assertForbidden();
        $this->assertDatabaseMissing('pemesanan', ['kode_pesanan' => 'ORD-ADMIN-CREATE']);

        // Admin tetap dapat melihat, mengubah, dan menghapus data pelanggan.
        $this->get(route('pelanggan.index'))
            ->assertOk()
            ->assertDontSee('Tambah Pelanggan');
        $this->get(route('pelanggan.show', $pelanggan))->assertOk();
        $this->get(route('pelanggan.edit', $pelanggan))->assertOk();

        $this->put(route('pelanggan.update', $pelanggan), [
            'nama' => 'Budi Updated',
            'email' => 'budi@example.com',
            'no_telepon' => '081234567891',
        ])->assertRedirect(route('pelanggan.index'));

        $this->assertDatabaseHas('pelanggan', [
            'id' => $pelanggan->id,
            'nama' => 'Budi Updated',
        ]);

        // Admin tetap dapat melihat, mengubah, dan menghapus data pemesanan.
        $this->get(route('pemesanan.index'))
            ->assertOk()
            ->assertDontSee('Tambah Pemesanan');
        $this->get(route('pemesanan.show', $pemesanan))->assertOk();
        $this->get(route('pemesanan.edit', $pemesanan))->assertOk();

        $this->put(route('pemesanan.update', $pemesanan), [
            'kode_pesanan' => 'ORD-EXAMPLE-01',
            'pelanggan_id' => $pelanggan->id,
            'produk_topup_id' => $produk->id,
            'user_id_game' => 'user-budi',
            'zone_id_game' => '1',
            'jumlah' => 3,
            'status' => 'diproses',
        ])->assertRedirect(route('pemesanan.index'));

        $this->assertDatabaseHas('pemesanan', [
            'id' => $pemesanan->id,
            'total_harga' => 90000,
            'status' => 'diproses',
        ]);

        $this->delete(route('pemesanan.destroy', $pemesanan))
            ->assertRedirect(route('pemesanan.index'));
        $this->delete(route('pelanggan.destroy', $pelanggan))
            ->assertRedirect(route('pelanggan.index'));

        $this->assertDatabaseMissing('pemesanan', ['id' => $pemesanan->id]);
        $this->assertDatabaseMissing('pelanggan', ['id' => $pelanggan->id]);
    }

    public function test_admin_dapat_melakukan_crud_lengkap_pada_produk_top_up(): void
    {
        $this->loginAsAdmin();

        $this->get(route('produk-topup.index'))
            ->assertOk()
            ->assertSee('Tambah Produk');

        $this->get(route('produk-topup.create'))->assertOk();

        $this->post(route('produk-topup.store'), [
            'kode_produk' => 'DM172',
            'jumlah_diamond' => 172,
            'harga' => 50000,
        ])->assertRedirect(route('produk-topup.index'));

        $produk = ProdukTopUp::where('kode_produk', 'DM172')->firstOrFail();

        $this->get(route('produk-topup.show', $produk))->assertOk();
        $this->get(route('produk-topup.edit', $produk))->assertOk();

        $this->put(route('produk-topup.update', $produk), [
            'kode_produk' => 'DM172',
            'jumlah_diamond' => 180,
            'harga' => 55000,
        ])->assertRedirect(route('produk-topup.index'));

        $this->assertDatabaseHas('produk_topup', [
            'id' => $produk->id,
            'jumlah_diamond' => 180,
            'harga' => 55000,
        ]);

        $this->delete(route('produk-topup.destroy', $produk))
            ->assertRedirect(route('produk-topup.index'));

        $this->assertDatabaseMissing('produk_topup', ['id' => $produk->id]);
    }

    public function test_non_admin_yang_sudah_login_tidak_dapat_mengakses_atau_mengubah_sumber_daya_admin(): void
    {
        $customer = User::create([
            'name' => 'Customer Account',
            'email' => 'customer@example.com',
            'password' => 'password-test',
            'role' => 'customer',
        ]);

        $produk = ProdukTopUp::create([
            'kode_produk' => 'DM86',
            'jumlah_diamond' => 86,
            'harga' => 20000,
        ]);

        $this->actingAs($customer);

        $this->get(route('pemesanan.index'))->assertForbidden();
        $this->get(route('pelanggan.index'))->assertForbidden();
        $this->get(route('produk-topup.index'))->assertForbidden();

        $this->post(route('produk-topup.store'), [
            'kode_produk' => 'DM99',
            'jumlah_diamond' => 99,
            'harga' => 30000,
        ])->assertForbidden();

        $this->assertDatabaseMissing('produk_topup', ['kode_produk' => 'DM99']);
        $this->assertDatabaseHas('produk_topup', ['id' => $produk->id]);
    }
}
