<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ReturnsJson;
use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PelangganController extends Controller
{
    use ReturnsJson;

    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Pelanggan::class);

        $pelanggan = Pelanggan::withCount('pemesanan')
            ->orderBy('nama')
            ->get();

        return $this->success($pelanggan, 'Daftar pelanggan berhasil diambil.');
    }

    public function show(int $id): JsonResponse
    {
        $pelanggan = Pelanggan::with('pemesanan.produkTopUp')->find($id);

        if (! $pelanggan) {
            return $this->failure('Data pelanggan tidak ditemukan.', 404);
        }

        Gate::authorize('view', $pelanggan);

        return $this->success($pelanggan, 'Detail pelanggan berhasil ditemukan.');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $pelanggan = Pelanggan::find($id);

        if (! $pelanggan) {
            return $this->failure('Data pelanggan tidak ditemukan.', 404);
        }

        Gate::authorize('update', $pelanggan);

        $validator = Validator::make($request->all(), [
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('pelanggan', 'email')->ignore($pelanggan->id),
            ],
            'no_telepon' => [
                'required',
                'string',
                'max:20',
                'regex:/^[0-9+().\-\s]+$/',
            ],
        ]);

        if ($validator->fails()) {
            return $this->failure(
                'Validasi data pelanggan gagal.',
                422,
                null,
                $validator->errors()->toArray()
            );
        }

        $pelanggan->update($validator->validated());

        return $this->success($pelanggan->fresh(), 'Data pelanggan berhasil diperbarui.');
    }

    public function destroy(int $id): JsonResponse
    {
        $pelanggan = Pelanggan::find($id);

        if (! $pelanggan) {
            return $this->failure('Data pelanggan tidak ditemukan.', 404);
        }

        Gate::authorize('delete', $pelanggan);

        if ($pelanggan->pemesanan()->exists()) {
            return $this->failure(
                'Pelanggan tidak dapat dihapus karena masih memiliki pemesanan.',
                409
            );
        }

        $pelanggan->delete();

        return $this->success(null, 'Data pelanggan berhasil dihapus.');
    }
}
