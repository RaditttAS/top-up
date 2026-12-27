# Aplikasi Manajemen Top Up Game

Aplikasi Laravel untuk menampilkan form pemesanan top up secara publik dan menyediakan panel administrator untuk mengelola data pelanggan, pemesanan, serta produk top up.

## Rancangan ERD

```mermaid
erDiagram
    PELANGGAN ||--o{ PEMESANAN : membuat
    PRODUK_TOPUP ||--o{ PEMESANAN : dipilih
    PELANGGAN {
        bigint id PK
        varchar nama
        varchar email UK
        varchar no_telepon
        timestamps created_at
        timestamps updated_at
    }
    PRODUK_TOPUP {
        bigint id PK
        varchar kode_produk UK
        int jumlah_diamond
        bigint harga
        timestamps created_at
        timestamps updated_at
    }
    PEMESANAN {
        bigint id PK
        varchar kode_pesanan UK
        bigint pelanggan_id FK
        bigint produk_topup_id FK
        varchar user_id_game
        varchar zone_id_game
        int jumlah
        bigint harga_satuan
        bigint total_harga
        enum status
        timestamps created_at
        timestamps updated_at
    }
```

Satu pelanggan atau produk dapat memiliki banyak pemesanan. Harga satuan dan total disimpan pada pemesanan; total dihitung otomatis dari harga produk dan jumlah paket. Pelanggan dan produk yang sudah digunakan dalam pemesanan tidak dapat dihapus.

## Menjalankan aplikasi

1. Install dependency dengan `composer install`.
2. Salin `.env.example` menjadi `.env`, lalu sesuaikan konfigurasi database.
3. Isi `ADMIN_NAME`, `ADMIN_EMAIL`, dan `ADMIN_PASSWORD` pada `.env`. Gunakan password yang kuat dan jangan mengunggah file `.env` ke GitHub.
4. Buat application key dengan `php artisan key:generate`.
5. Untuk database baru/kosong, jalankan migration dan semua data contoh menggunakan `php artisan migrate --seed`.
6. Jalankan aplikasi menggunakan `php artisan serve`.

Jika database lokal sudah berisi data pelanggan, produk, dan pemesanan dari versi sebelumnya, cukup jalankan `php artisan migrate`, lalu buat akun admin saja menggunakan `php artisan db:seed --class=AdminSeeder`. Cara ini menghindari penyisipan ulang data contoh yang sudah tersedia.

Konfigurasi database contoh menggunakan SQLite. Atur `DB_CONNECTION` dan variabel database terkait di `.env` bila menggunakan MySQL.

Seeder tersedia pada direktori `database/seeders`: `AdminSeeder`, `PelangganSeeder`, `ProdukTopUpSeeder`, dan `PemesananSeeder`. `DatabaseSeeder` menjalankannya sesuai urutan dependensi. `AdminSeeder` mengambil kredensial dari konfigurasi `config/admin.php`, yang nilainya berasal dari variabel `.env`. Seeder akan menolak dijalankan jika `ADMIN_PASSWORD` belum diisi.

## Panel admin dan autentikasi

- Form pemesanan pelanggan tersedia secara publik melalui `/` dan `/skinku`. Pelanggan tidak perlu membuat akun atau login untuk membuat pesanan melalui `POST /pesan`.
- Halaman login khusus admin tersedia di `/admin/login`.
- Setelah login berhasil, admin diarahkan ke halaman daftar pemesanan di `/admin/pemesanan`.
- Pengelolaan pemesanan tersedia di `/admin/pemesanan`.
- Pengelolaan pelanggan tersedia di `/admin/pelanggan`.
- Pengelolaan produk top up tersedia di `/admin/produk-topup`.
- Semua route CRUD dikelompokkan di bawah middleware `auth` dan middleware khusus `admin`. Pengguna yang belum login diarahkan ke login admin, sedangkan akun yang login tetapi bukan admin mendapatkan respons 403 jika mencoba mengakses halaman pengelolaan.
- Login menggunakan email dan password, `Auth::attempt()`, validasi input, regenerasi session setelah berhasil, serta pembatasan percobaan login.
- Logout menggunakan formulir HTTP POST dengan `@csrf`, kemudian menjalankan `Auth::logout()`, invalidasi session, dan regenerasi token CSRF.
- Tidak tersedia registrasi akun admin dari halaman publik.

## Halaman aplikasi

- `/skinku` menampilkan formulir pemesanan top up. Produk yang tersedia diambil dari tabel produk top up.
- `/admin/pemesanan`, `/admin/pelanggan`, dan `/admin/produk-topup` menyediakan CRUD masing-masing tabel yang hanya dapat digunakan admin.
- Pemesanan yang dibuat melalui halaman publik akan menyimpan data pelanggan berdasarkan email dan data pemesanannya.
- Data pelanggan atau produk yang sudah dipakai dalam pemesanan tidak dapat dihapus.

Setiap form memiliki validasi, dan pesan keberhasilan atau kesalahan ditampilkan pada halaman.

## Pengujian

Jalankan seluruh pengujian dengan:

```bash
php artisan test
```

Feature test mencakup login admin, login gagal, penolakan akun non-admin, logout, proteksi route CRUD, serta proses pemesanan publik tanpa login.


## Otorisasi administrator

Panel pengelolaan dilindungi oleh kombinasi middleware `auth` dan middleware khusus `admin`. Middleware memastikan hanya akun dengan `role = admin` yang dapat memasuki area `/admin/*`. Setelah itu, Policy menilai izin untuk setiap aksi berdasarkan model yang dikelola.

| Data | Lihat daftar/detail | Tambah | Ubah | Hapus |
|---|---|---|---|---|
| Pelanggan | Admin | Ditolak | Admin | Admin |
| Pemesanan | Admin | Ditolak | Admin | Admin |
| Produk Top Up | Admin | Admin | Admin | Admin |

Data pelanggan dan pemesanan tidak dapat dibuat dari panel admin. Keduanya terbentuk melalui formulir order publik di `/skinku` dan proses `POST /pesan`. Admin hanya dapat melihat, mengubah, dan menghapus data yang sudah terbentuk. Produk top up tetap dapat dikelola melalui seluruh operasi CRUD oleh admin.

Policy disimpan di `app/Policies` dan didaftarkan pada `AppServiceProvider`. Controller memanggil `Gate::authorize()` sebelum menjalankan operasi, sehingga request yang tidak diizinkan ditolak dengan HTTP 403. Direktif Blade `@can` digunakan agar tombol yang tidak diizinkan tidak ditampilkan; penyembunyian tombol ini hanya untuk antarmuka dan bukan pengganti pemeriksaan server-side.

Feature test mencakup larangan membuat pelanggan dan pemesanan dari panel admin, keberhasilan pengelolaan produk, serta penolakan akses akun non-admin. Jalankan pengujian menggunakan `php artisan test`.


## REST API SkinKu

Aplikasi menyediakan REST API berbasis JSON untuk menghubungkan aplikasi web/mobile atau client lain dengan data SkinKu. API menggunakan endpoint berbasis resource, HTTP Method, validasi input, dan status code yang sesuai. Seluruh route API didaftarkan pada routes/api.php dan memiliki prefix /api.

### Endpoint publik

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | /api/produk-topup | Mengambil katalog produk top up. |
| GET | /api/produk-topup/{id} | Mengambil detail produk top up. |
| POST | /api/pemesanan | Membuat order pelanggan dan data pelanggan terkait. |

### Endpoint administrator

Endpoint berikut dibatasi hingga 60 request per menit dan membutuhkan HTTP Basic Authentication dengan email dan password akun admin. Di Postman, pilih tab Authorization lalu Basic Auth. Setiap request harus menyertakan header Accept: application/json. Gunakan HTTPS saat API diakses melalui jaringan publik.

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | /api/admin/pelanggan | Mengambil daftar pelanggan. |
| GET | /api/admin/pelanggan/{id} | Mengambil detail pelanggan. |
| PUT | /api/admin/pelanggan/{id} | Memperbarui pelanggan. |
| DELETE | /api/admin/pelanggan/{id} | Menghapus pelanggan jika tidak memiliki pemesanan. |
| GET | /api/admin/pemesanan | Mengambil daftar pemesanan. |
| GET | /api/admin/pemesanan/{id} | Mengambil detail pemesanan. |
| PUT | /api/admin/pemesanan/{id} | Memperbarui pemesanan. |
| DELETE | /api/admin/pemesanan/{id} | Menghapus pemesanan. |
| POST | /api/admin/produk-topup | Menambahkan produk. |
| PUT | /api/admin/produk-topup/{id} | Memperbarui produk. |
| DELETE | /api/admin/produk-topup/{id} | Menghapus produk jika tidak digunakan pesanan. |

Pembuatan pelanggan dan pemesanan tidak disediakan pada kelompok endpoint admin. Data pelanggan dan pemesanan terbentuk melalui endpoint publik POST /api/pemesanan, sama seperti proses order pada aplikasi. Produk top up dapat dikelola penuh oleh admin. Endpoint daftar dan detail produk bersifat publik agar aplikasi client dapat menampilkan katalog.

### Format response

Response sukses dan gagal menggunakan struktur JSON yang konsisten, yaitu success, message, dan data. Response validasi menambahkan properti errors. Kode status yang digunakan antara lain 200 (berhasil), 201 (data dibuat), 401 (kredensial tidak valid), 403 (bukan admin), 404 (data tidak ditemukan), 409 (data masih memiliki relasi), dan 422 (validasi gagal).

### Menjalankan dan memeriksa API

Jalankan perintah berikut:

    php artisan optimize:clear
    php artisan route:list --path=api
    php artisan serve

Pengujian otomatis REST API:

    php artisan test --filter=RestApiTest

API tidak memerlukan package tambahan atau migration baru. Middleware Basic Auth memverifikasi email dan password admin untuk setiap request tanpa membuat sesi browser.
