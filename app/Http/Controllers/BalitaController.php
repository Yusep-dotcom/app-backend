<?php

namespace App\Http\Controllers;

use App\Models\Balita;
use App\Models\WilayahDesa;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class BalitaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        abort_unless(
            in_array($user?->role, ['administrator', 'petugas_gizi', 'kader_posyandu', 'kepala_puskesmas']),
            403,
            'Anda tidak memiliki akses untuk melihat daftar balita.'
        );

        $search = $request->search;

        $balitas = Balita::query()
            ->with('wilayahDesa')
            ->when($user?->role === 'kader_posyandu' && $user->wilayah_desa_id, function ($query) use ($user) {
                $query->where('wilayah_desa_id', $user->wilayah_desa_id);
            })
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nik_balita', 'like', "%{$search}%")
                        ->orWhere('nama_balita', 'like', "%{$search}%")
                        ->orWhere('nama_orang_tua', 'like', "%{$search}%")
                        ->orWhereHas('wilayahDesa', function ($wilayahQuery) use ($search) {
                            $wilayahQuery->where('nama_desa', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('balitas/index', [
            'balitas' => $balitas->through(fn(Balita $balita) => [
                'id' => $balita->id,
                'wilayah_desa_id' => $balita->wilayah_desa_id,
                'nama_desa' => $balita->wilayahDesa?->nama_desa ?? '-',
                'nik_balita' => $balita->nik_balita,
                'nama_balita' => $balita->nama_balita,
                'nama_orang_tua' => $balita->nama_orang_tua,
                'jenis_kelamin' => $balita->jenis_kelamin,
                'tanggal_lahir' => $balita->tanggal_lahir?->format('Y-m-d'),
                'berat_lahir_kg' => $balita->berat_lahir_kg,
                'asi_eksklusif' => $balita->asi_eksklusif,
                's_url' => route('balitas.show', $balita->id),
                'e_url' => route('balitas.edit', $balita->id),
                'd_url' => route('balitas.destroy', $balita->id),
            ]),
            'filters' => [
                'search' => $search,
            ],
            'c_url' => route('balitas.create'),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $user = $request->user();

        abort_unless(
            in_array($user?->role, ['administrator', 'petugas_gizi', 'kader_posyandu']),
            403,
            'Anda tidak memiliki akses untuk menambah data balita.'
        );

        $wilayahDesas = WilayahDesa::query()
            ->when($user?->role === 'kader_posyandu' && $user->wilayah_desa_id, function ($query) use ($user) {
                $query->where('id', $user->wilayah_desa_id);
            })
            ->orderBy('nama_desa')
            ->get(['id', 'nama_desa', 'kecamatan']);

        return Inertia::render('balitas/create', [
            'wilayah_desas' => $wilayahDesas,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        abort_unless(
            in_array($user?->role, ['administrator', 'petugas_gizi', 'kader_posyandu']),
            403,
            'Anda tidak memiliki akses untuk menambah data balita.'
        );

        $validated = $request->validate([
            'wilayah_desa_id' => ['required', 'exists:wilayah_desas,id'],
            'nik_balita' => ['required', 'digits:16', 'unique:balitas,nik_balita'],
            'nama_balita' => ['required', 'string', 'max:150'],
            'nama_orang_tua' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', 'in:Laki-laki,Perempuan'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'berat_lahir_kg' => ['required', 'numeric', 'min:0.5', 'max:10'],
            'asi_eksklusif' => ['required', 'boolean'],
        ]);

        if ($user?->role === 'kader_posyandu' && $user->wilayah_desa_id) {
            $validated['wilayah_desa_id'] = $user->wilayah_desa_id;
        }

        Balita::create($validated);

        return redirect()
            ->route('balitas.index')
            ->with('success', 'Data balita berhasil ditambahkan');
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Balita $balita)
    {
        $user = $request->user();

        abort_unless(
            in_array($user?->role, ['administrator', 'petugas_gizi', 'kader_posyandu', 'kepala_puskesmas']),
            403,
            'Anda tidak memiliki akses untuk melihat detail balita ini.'
        );

        $balita->load('wilayahDesa');

        return Inertia::render('balitas/show', [
            'balita' => [
                'id' => $balita->id,
                'wilayah_desa_id' => $balita->wilayah_desa_id,
                'nama_desa' => $balita->wilayahDesa?->nama_desa ?? '-',
                'kecamatan' => $balita->wilayahDesa?->kecamatan ?? '-',
                'nik_balita' => $balita->nik_balita,
                'nama_balita' => $balita->nama_balita,
                'nama_orang_tua' => $balita->nama_orang_tua,
                'jenis_kelamin' => $balita->jenis_kelamin,
                'tanggal_lahir' => $balita->tanggal_lahir?->format('Y-m-d'),
                'berat_lahir_kg' => $balita->berat_lahir_kg,
                'asi_eksklusif' => $balita->asi_eksklusif,
            ],
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, Balita $balita)
    {
        $user = $request->user();

        abort_unless(
            in_array($user?->role, ['administrator', 'petugas_gizi', 'kader_posyandu']),
            403,
            'Anda tidak memiliki akses untuk mengedit data balita.'
        );

        $wilayahDesas = WilayahDesa::query()
            ->when($user?->role === 'kader_posyandu' && $user->wilayah_desa_id, function ($query) use ($user) {
                $query->where('id', $user->wilayah_desa_id);
            })
            ->orderBy('nama_desa')
            ->get(['id', 'nama_desa', 'kecamatan']);

        return Inertia::render('balitas/edit', [
            'balita' => [
                'id' => $balita->id,
                'wilayah_desa_id' => (string) $balita->wilayah_desa_id,
                'nik_balita' => $balita->nik_balita,
                'nama_balita' => $balita->nama_balita,
                'nama_orang_tua' => $balita->nama_orang_tua,
                'jenis_kelamin' => $balita->jenis_kelamin,
                'tanggal_lahir' => $balita->tanggal_lahir?->format('Y-m-d') ?? '',
                'berat_lahir_kg' => $balita->berat_lahir_kg,
                'asi_eksklusif' => $balita->asi_eksklusif,
            ],
            'wilayah_desas' => $wilayahDesas,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Balita $balita)
    {
        $user = $request->user();

        abort_unless(
            in_array($user?->role, ['administrator', 'petugas_gizi', 'kader_posyandu']),
            403,
            'Anda tidak memiliki akses untuk mengubah data balita.'
        );

        $validated = $request->validate([
            'wilayah_desa_id' => ['required', 'exists:wilayah_desas,id'],
            'nik_balita' => [
                'required',
                'digits:16',
                Rule::unique('balitas', 'nik_balita')->ignore($balita->id),
            ],
            'nama_balita' => ['required', 'string', 'max:150'],
            'nama_orang_tua' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', 'in:Laki-laki,Perempuan'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'berat_lahir_kg' => ['required', 'numeric', 'min:0.5', 'max:10'],
            'asi_eksklusif' => ['required', 'boolean'],
        ]);

        if ($user?->role === 'kader_posyandu' && $user->wilayah_desa_id) {
            $validated['wilayah_desa_id'] = $user->wilayah_desa_id;
        }

        $balita->update($validated);

        return redirect()
            ->route('balitas.index')
            ->with('success', 'Data balita berhasil diperbarui');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Balita $balita)
    {
        abort_unless(
            in_array($request->user()?->role, ['administrator', 'kepala_puskesmas']),
            403,
            'Anda tidak memiliki akses untuk menghapus data balita.'
        );

        $balita->delete();

        return redirect()
            ->route('balitas.index')
            ->with('success', 'Data balita berhasil dihapus');
    }
}
