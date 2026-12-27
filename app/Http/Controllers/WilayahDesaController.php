<?php

namespace App\Http\Controllers;

use App\Models\WilayahDesa;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class WilayahDesaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        abort_unless(
            in_array($request->user()?->role, ['administrator', 'petugas_gizi', 'kepala_puskesmas']),
            403,
            'Anda tidak memiliki akses untuk melihat daftar wilayah desa.'
        );

        $search = $request->search;

        $wilayahDesas = WilayahDesa::query()
            ->when($search, function ($query) use ($search) {
                $query->where('kode_desa', 'like', "%{$search}%")
                    ->orWhere('nama_desa', 'like', "%{$search}%")
                    ->orWhere('kecamatan', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('wilayah-desas/index', [
            'wilayah_desas' => $wilayahDesas->through(fn(WilayahDesa $wilayah) => [
                'id' => $wilayah->id,
                'kode_desa' => $wilayah->kode_desa,
                'nama_desa' => $wilayah->nama_desa,
                'kecamatan' => $wilayah->kecamatan,
                's_url' => route('wilayah-desas.show', $wilayah->id),
                'e_url' => route('wilayah-desas.edit', $wilayah->id),
                'd_url' => route('wilayah-desas.destroy', $wilayah->id),
            ]),
            'filters' => [
                'search' => $search,
            ],
            'c_url' => route('wilayah-desas.create'),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        abort_unless(
            $request->user()?->role === 'administrator',
            403,
            'Hanya administrator yang dapat menambah data wilayah desa.'
        );

        return Inertia::render('wilayah-desas/create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        abort_unless(
            $request->user()?->role === 'administrator',
            403,
            'Hanya administrator yang dapat menambah data wilayah desa.'
        );

        $validated = $request->validate([
            'kode_desa' => [
                'required',
                'string',
                'max:30',
                'unique:wilayah_desas,kode_desa',
            ],
            'nama_desa' => [
                'required',
                'string',
                'max:150',
            ],
            'kecamatan' => [
                'required',
                'string',
                'max:150',
            ],
        ]);

        WilayahDesa::create($validated);

        return redirect()
            ->route('wilayah-desas.index')
            ->with('success', 'Data wilayah desa berhasil ditambahkan');
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, WilayahDesa $wilayahDesa)
    {
        abort_unless(
            in_array($request->user()?->role, ['administrator', 'petugas_gizi', 'kepala_puskesmas']),
            403,
            'Anda tidak memiliki akses untuk melihat detail wilayah desa ini.'
        );

        return Inertia::render('wilayah-desas/show', [
            'wilayah_desa' => [
                'id' => $wilayahDesa->id,
                'kode_desa' => $wilayahDesa->kode_desa,
                'nama_desa' => $wilayahDesa->nama_desa,
                'kecamatan' => $wilayahDesa->kecamatan,
                'created_at' => $wilayahDesa->created_at?->format('Y-m-d H:i'),
                'updated_at' => $wilayahDesa->updated_at?->format('Y-m-d H:i'),
            ],
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, WilayahDesa $wilayahDesa)
    {
        abort_unless(
            $request->user()?->role === 'administrator',
            403,
            'Hanya administrator yang dapat mengedit data wilayah desa.'
        );

        return Inertia::render('wilayah-desas/edit', [
            'wilayah_desa' => [
                'id' => $wilayahDesa->id,
                'kode_desa' => $wilayahDesa->kode_desa,
                'nama_desa' => $wilayahDesa->nama_desa,
                'kecamatan' => $wilayahDesa->kecamatan,
            ],
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, WilayahDesa $wilayahDesa)
    {
        abort_unless(
            $request->user()?->role === 'administrator',
            403,
            'Hanya administrator yang dapat mengubah data wilayah desa.'
        );

        $validated = $request->validate([
            'kode_desa' => [
                'required',
                'string',
                'max:30',
                Rule::unique('wilayah_desas', 'kode_desa')->ignore($wilayahDesa->id),
            ],
            'nama_desa' => [
                'required',
                'string',
                'max:150',
            ],
            'kecamatan' => [
                'required',
                'string',
                'max:150',
            ],
        ]);

        $wilayahDesa->update($validated);

        return redirect()
            ->route('wilayah-desas.index')
            ->with('success', 'Data wilayah desa berhasil diperbarui');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, WilayahDesa $wilayahDesa)
    {
        abort_unless(
            $request->user()?->role === 'administrator',
            403,
            'Hanya administrator yang dapat menghapus data wilayah desa.'
        );

        $wilayahDesa->delete();

        return redirect()
            ->route('wilayah-desas.index')
            ->with('success', 'Data wilayah desa berhasil dihapus');
    }
}
