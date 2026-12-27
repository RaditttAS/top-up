<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ReturnsJson;
use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Models\Pemesanan;
use App\Models\ProdukTopUp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PemesananController extends Controller
{
    use ReturnsJson;

    private const STATUSES = [
        'menunggu_pembayaran',
        'diproses',
        'berhasil',
        'gagal',
        'dibatalkan',
    ];

    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Pemesanan::class);

        $pemesanan = Pemesanan::with(['pelanggan', 'produkTopUp'])
            ->latest()
            ->get();

        return $this->success($pemesanan, 'Daftar pemesanan berhasil diambil.');
    }

    public function show(int $id): JsonResponse
    {
        $pemesanan = Pemesanan::with(['pelanggan', 'produkTopUp'])->find($id);

        if (! $pemesanan) {
            return $this->failure('Data pemesanan tidak ditemukan.', 404);
        }

        Gate::authorize('view', $pemesanan);

        return $this->success($pemesanan, 'Detail pemesanan berhasil ditemukan.');
    }

    /**
     * Endpoint publik untuk membuat pelanggan dan pemesanan dari order pelanggan.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'no_telepon' => [
                'required',
                'string',
                'max:20',
                'regex:/^[0-9+().\-\s]+$/',
            ],
            'produk_topup_id' => ['required', 'integer', 'exists:produk_topup,id'],
            'user_id_game' => ['required', 'string', 'max:30'],
            'zone_id_game' => ['required', 'string', 'max:20'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        if ($validator->fails()) {
            return $this->failure(
                'Validasi pemesanan gagal.',
                422,
                null,
                $validator->errors()->toArray()
            );
        }

        $validated = $validator->validated();

        $pemesanan = DB::transaction(function () use ($validated): Pemesanan {
            $produk = ProdukTopUp::findOrFail($validated['produk_topup_id']);

            $pelanggan = Pelanggan::firstOrCreate(
                ['email' => $validated['email']],
                [
                    'nama' => $validated['nama'],
                    'no_telepon' => $validated['no_telepon'],
                ]
            );

            $pelanggan->update([
                'nama' => $validated['nama'],
                'no_telepon' => $validated['no_telepon'],
            ]);

            do {
                $kodePesanan = 'ORD-' . strtoupper(Str::random(8));
            } while (Pemesanan::where('kode_pesanan', $kodePesanan)->exists());

            return Pemesanan::create([
                'kode_pesanan' => $kodePesanan,
                'pelanggan_id' => $pelanggan->id,
                'produk_topup_id' => $produk->id,
                'user_id_game' => $validated['user_id_game'],
                'zone_id_game' => $validated['zone_id_game'],
                'jumlah' => $validated['jumlah'],
                'harga_satuan' => $produk->harga,
                'total_harga' => $produk->harga * $validated['jumlah'],
                'status' => 'menunggu_pembayaran',
            ]);
        });

        $pemesanan->load(['pelanggan', 'produkTopUp']);

        return $this->success($pemesanan, 'Pemesanan berhasil dibuat.', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $pemesanan = Pemesanan::find($id);

        if (! $pemesanan) {
            return $this->failure('Data pemesanan tidak ditemukan.', 404);
        }

        Gate::authorize('update', $pemesanan);

        $validator = Validator::make($request->all(), [
            'kode_pesanan' => [
                'required',
                'string',
                'max:30',
                Rule::unique('pemesanan', 'kode_pesanan')->ignore($pemesanan->id),
            ],
            'pelanggan_id' => ['required', 'integer', 'exists:pelanggan,id'],
            'produk_topup_id' => ['required', 'integer', 'exists:produk_topup,id'],
            'user_id_game' => ['required', 'string', 'max:30'],
            'zone_id_game' => ['required', 'string', 'max:20'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);

        if ($validator->fails()) {
            return $this->failure(
                'Validasi perubahan pemesanan gagal.',
                422,
                null,
                $validator->errors()->toArray()
            );
        }

        $validated = $validator->validated();
        $produk = ProdukTopUp::findOrFail($validated['produk_topup_id']);
        $validated['harga_satuan'] = $produk->harga;
        $validated['total_harga'] = $produk->harga * $validated['jumlah'];

        $pemesanan->update($validated);
        $pemesanan->load(['pelanggan', 'produkTopUp']);

        return $this->success($pemesanan, 'Data pemesanan berhasil diperbarui.');
    }

    public function destroy(int $id): JsonResponse
    {
        $pemesanan = Pemesanan::find($id);

        if (! $pemesanan) {
            return $this->failure('Data pemesanan tidak ditemukan.', 404);
        }

        Gate::authorize('delete', $pemesanan);

        $pemesanan->delete();

        return $this->success(null, 'Data pemesanan berhasil dihapus.');
    }
}
