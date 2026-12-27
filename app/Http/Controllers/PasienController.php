<?php

namespace App\Http\Controllers;

use App\Models\Pasien;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PasienController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        abort_unless(
            in_array($request->user()?->role, ['administrator', 'petugas_medis', 'kepala_puskesmas']),
            403,
            'Anda tidak memiliki akses untuk melihat daftar pasien.'
        );

        $search = $request->search;

        $pasiens = Pasien::query()
            ->with('user')
            ->when($search, function ($query) use ($search) {
                $query->where('nik', 'like', "%{$search}%")
                    ->orWhere('no_telepon', 'like', "%{$search}%")
                    ->orWhere('alamat', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('pasiens/index', [
            'pasiens' => $pasiens->through(fn(Pasien $pasien) => [
                'id' => $pasien->id,
                'user_id' => $pasien->user_id,
                'name' => $pasien->user?->name ?? '-',
                'email' => $pasien->user?->email ?? '-',
                'nik' => $pasien->nik,
                'tanggal_lahir' => $pasien->tanggal_lahir?->format('Y-m-d'),
                'jenis_kelamin' => $pasien->jenis_kelamin,
                'alamat' => $pasien->alamat,
                'no_telepon' => $pasien->no_telepon,
                's_url' => route('pasiens.show', $pasien->id),
                'e_url' => route('pasiens.edit', $pasien->id),
                'd_url' => route('pasiens.destroy', $pasien->id),
            ]),
            'filters' => [
                'search' => $search,
            ],
            'c_url' => route('pasiens.create'),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        abort_unless(
            in_array($request->user()?->role, ['administrator', 'petugas_medis']),
            403,
            'Hanya administrator dan petugas medis yang dapat menambah data pasien.'
        );

        return Inertia::render('pasiens/create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        abort_unless(
            in_array($request->user()?->role, ['administrator', 'petugas_medis']),
            403,
            'Hanya administrator dan petugas medis yang dapat menambah data pasien.'
        );

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'email',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'min:8',
            ],
            'nik' => [
                'required',
                'digits:16',
                'unique:pasiens,nik',
            ],
            'tanggal_lahir' => [
                'required',
                'date',
                'before_or_equal:today',
            ],
            'jenis_kelamin' => [
                'required',
                'in:Laki-laki,Perempuan',
            ],
            'alamat' => [
                'required',
                'string',
            ],
            'no_telepon' => [
                'required',
                'string',
                'max:20',
            ],
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => 'pasien',
            ]);

            Pasien::create([
                'user_id' => $user->id,
                'nik' => $validated['nik'],
                'tanggal_lahir' => $validated['tanggal_lahir'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'alamat' => $validated['alamat'],
                'no_telepon' => $validated['no_telepon'],
            ]);
        });

        return redirect()
            ->route('pasiens.index')
            ->with('success', 'Data pasien berhasil ditambahkan');
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Pasien $pasien)
    {
        $authUser = $request->user();

        $isAuthorized = in_array($authUser?->role, ['administrator', 'petugas_medis', 'kepala_puskesmas'])
            || ($authUser?->role === 'pasien' && $pasien->user_id === $authUser->id);

        abort_unless($isAuthorized, 403, 'Anda tidak memiliki akses untuk melihat detail pasien ini.');

        $pasien->load('user');

        return Inertia::render('pasiens/show', [
            'pasien' => [
                'id' => $pasien->id,
                'user_id' => $pasien->user_id,
                'name' => $pasien->user?->name ?? '-',
                'email' => $pasien->user?->email ?? '-',
                'nik' => $pasien->nik,
                'tanggal_lahir' => $pasien->tanggal_lahir?->format('Y-m-d'),
                'jenis_kelamin' => $pasien->jenis_kelamin,
                'alamat' => $pasien->alamat,
                'no_telepon' => $pasien->no_telepon,
            ],
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, Pasien $pasien)
    {
        abort_unless(
            in_array($request->user()?->role, ['administrator', 'petugas_medis']),
            403,
            'Anda tidak memiliki akses untuk mengedit data pasien.'
        );

        $pasien->load('user');

        return Inertia::render('pasiens/edit', [
            'pasien' => [
                'id' => $pasien->id,
                'user_id' => $pasien->user_id,
                'name' => $pasien->user?->name ?? '',
                'email' => $pasien->user?->email ?? '',
                'nik' => $pasien->nik,
                'tanggal_lahir' => $pasien->tanggal_lahir?->format('Y-m-d') ?? '',
                'jenis_kelamin' => $pasien->jenis_kelamin,
                'alamat' => $pasien->alamat,
                'no_telepon' => $pasien->no_telepon,
            ],
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Pasien $pasien)
    {
        abort_unless(
            in_array($request->user()?->role, ['administrator', 'petugas_medis']),
            403,
            'Anda tidak memiliki akses untuk mengubah data pasien.'
        );

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($pasien->user_id),
            ],
            'nik' => [
                'required',
                'digits:16',
                Rule::unique('pasiens', 'nik')->ignore($pasien->id),
            ],
            'tanggal_lahir' => [
                'required',
                'date',
                'before_or_equal:today',
            ],
            'jenis_kelamin' => [
                'required',
                'in:Laki-laki,Perempuan',
            ],
            'alamat' => [
                'required',
                'string',
            ],
            'no_telepon' => [
                'required',
                'string',
                'max:20',
            ],
        ]);

        DB::transaction(function () use ($validated, $pasien) {
            if ($pasien->user) {
                $pasien->user->update([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                ]);
            }

            $pasien->update([
                'nik' => $validated['nik'],
                'tanggal_lahir' => $validated['tanggal_lahir'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'alamat' => $validated['alamat'],
                'no_telepon' => $validated['no_telepon'],
            ]);
        });

        return redirect()
            ->route('pasiens.index')
            ->with('success', 'Data pasien berhasil diperbarui');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Pasien $pasien)
    {
        abort_unless(
            in_array($request->user()?->role, ['administrator', 'kepala_puskesmas']),
            403,
            'Anda tidak memiliki akses untuk menghapus data pasien.'
        );

        DB::transaction(function () use ($pasien) {
            $user = $pasien->user;
            $pasien->delete();

            if ($user && $user->role === 'pasien') {
                $user->delete();
            }
        });

        return redirect()
            ->route('pasiens.index')
            ->with('success', 'Data pasien berhasil dihapus');
    }
}
