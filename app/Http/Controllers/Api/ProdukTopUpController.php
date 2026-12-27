<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ReturnsJson;
use App\Http\Controllers\Controller;
use App\Models\ProdukTopUp;
use App\Rules\KodeProdukRule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProdukTopUpController extends Controller
{
    use ReturnsJson;

    public function index(): JsonResponse
    {
        $produk = ProdukTopUp::orderBy('jumlah_diamond')->get([
            'id',
            'kode_produk',
            'jumlah_diamond',
            'harga',
            'created_at',
            'updated_at',
        ]);

        return $this->success($produk, 'Daftar produk top up berhasil diambil.');
    }

    public function show(int $id): JsonResponse
    {
        $produk = ProdukTopUp::find($id);

        if (! $produk) {
            return $this->failure('Produk top up tidak ditemukan.', 404);
        }

        return $this->success($produk, 'Detail produk top up berhasil ditemukan.');
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', ProdukTopUp::class);

        $validator = Validator::make($request->all(), [
            'kode_produk' => [
                'required',
                'string',
                'max:20',
                'unique:produk_topup,kode_produk',
                new KodeProdukRule,
            ],
            'jumlah_diamond' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'harga' => ['required', 'integer', 'min:1', 'max:9000000000000'],
        ]);

        if ($validator->fails()) {
            return $this->failure(
                'Validasi data produk gagal.',
                422,
                null,
                $validator->errors()->toArray()
            );
        }

        $produk = ProdukTopUp::create($validator->validated());

        return $this->success($produk, 'Produk top up berhasil ditambahkan.', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $produk = ProdukTopUp::find($id);

        if (! $produk) {
            return $this->failure('Produk top up tidak ditemukan.', 404);
        }

        Gate::authorize('update', $produk);

        $validator = Validator::make($request->all(), [
            'kode_produk' => [
                'required',
                'string',
                'max:20',
                Rule::unique('produk_topup', 'kode_produk')->ignore($produk->id),
                new KodeProdukRule,
            ],
            'jumlah_diamond' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'harga' => ['required', 'integer', 'min:1', 'max:9000000000000'],
        ]);

        if ($validator->fails()) {
            return $this->failure(
                'Validasi data produk gagal.',
                422,
                null,
                $validator->errors()->toArray()
            );
        }

        $produk->update($validator->validated());

        return $this->success($produk->fresh(), 'Produk top up berhasil diperbarui.');
    }

    public function destroy(int $id): JsonResponse
    {
        $produk = ProdukTopUp::find($id);

        if (! $produk) {
            return $this->failure('Produk top up tidak ditemukan.', 404);
        }

        Gate::authorize('delete', $produk);

        if ($produk->pemesanan()->exists()) {
            return $this->failure(
                'Produk tidak dapat dihapus karena masih digunakan dalam pemesanan.',
                409
            );
        }

        $produk->delete();

        return $this->success(null, 'Produk top up berhasil dihapus.');
    }
}
