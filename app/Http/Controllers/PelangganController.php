<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Facades\Gate;

class PelangganController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Pelanggan::class);

        $pelanggan = Pelanggan::withCount('pemesanan')->latest()->get();

        return view('pelanggan.index', compact('pelanggan'));
    }

    public function create(): View
    {
        Gate::authorize('create', Pelanggan::class);

        return view('pelanggan.create');
    }

    public function show(Pelanggan $pelanggan): View
    {
        Gate::authorize('view', $pelanggan);

        $pelanggan->load('pemesanan.produkTopUp');

        return view('pelanggan.show', compact('pelanggan'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Pelanggan::class);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:pelanggan,email'],
            'no_telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+().\-\s]+$/'],
        ], [
            'nama.required' => 'Nama pelanggan wajib diisi.',
            'nama.max' => 'Nama pelanggan maksimal :max karakter.',
            'email.required' => 'Email pelanggan wajib diisi.',
            'email.email' => 'Format email pelanggan tidak valid.',
            'email.unique' => 'Email pelanggan sudah terdaftar.',
            'no_telepon.required' => 'Nomor telepon wajib diisi.',
            'no_telepon.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, +, -, titik, dan tanda kurung.',
        ]);

        Pelanggan::create($validated);

        return redirect()->route('pelanggan.index')->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function edit(Pelanggan $pelanggan): View
    {
        Gate::authorize('update', $pelanggan);

        return view('pelanggan.edit', compact('pelanggan'));
    }

    public function update(Request $request, Pelanggan $pelanggan): RedirectResponse
    {
        Gate::authorize('update', $pelanggan);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('pelanggan', 'email')->ignore($pelanggan->id)],
            'no_telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+().\-\s]+$/'],
        ], [
            'nama.required' => 'Nama pelanggan wajib diisi.',
            'nama.max' => 'Nama pelanggan maksimal :max karakter.',
            'email.required' => 'Email pelanggan wajib diisi.',
            'email.email' => 'Format email pelanggan tidak valid.',
            'email.unique' => 'Email pelanggan sudah terdaftar.',
            'no_telepon.required' => 'Nomor telepon wajib diisi.',
            'no_telepon.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, +, -, titik, dan tanda kurung.',
        ]);

        $pelanggan->update($validated);

        return redirect()->route('pelanggan.index')->with('success', 'Pelanggan berhasil diperbarui.');
    }

    public function destroy(Pelanggan $pelanggan): RedirectResponse
    {
        Gate::authorize('delete', $pelanggan);

        if ($pelanggan->pemesanan()->exists()) {
            return back()->with('error', 'Pelanggan tidak dapat dihapus karena masih memiliki pemesanan.');
        }

        $pelanggan->delete();

        return redirect()->route('pelanggan.index')->with('success', 'Pelanggan berhasil dihapus.');
    }
}
