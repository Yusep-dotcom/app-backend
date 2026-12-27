<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Balita;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BalitaController extends Controller
{
    /**
     * Daftar kolom yang diizinkan untuk sorting (whitelist).
     */
    private const ALLOWED_SORTS = [
        'id',
        'nama_balita',
        'nik_balita',
        'tanggal_lahir',
        'berat_lahir_kg',
        'created_at',
    ];

    /**
     * Helper: Terapkan otorisasi role, scope wilayah kader, pencarian, dan filter.
     */
    private function buildFilteredQuery(Request $request, array $validated): Builder
    {
        $user = $request->user();

        $query = Balita::query()
            ->with(['wilayahDesa:id,nama_desa,kecamatan']);

        // Kunci data hanya pada desa tugas jika role adalah kader_posyandu
        if ($user?->role === 'kader_posyandu' && $user->wilayah_desa_id) {
            $query->where('wilayah_desa_id', $user->wilayah_desa_id);
        } elseif (!empty($validated['wilayah_desa_id'])) {
            $query->where('wilayah_desa_id', $validated['wilayah_desa_id']);
        }

        // Filter tambahan
        if (!empty($validated['jenis_kelamin'])) {
            $query->where('jenis_kelamin', $validated['jenis_kelamin']);
        }

        if (array_key_exists('asi_eksklusif', $validated) && $validated['asi_eksklusif'] !== null) {
            $query->where('asi_eksklusif', filter_var($validated['asi_eksklusif'], FILTER_VALIDATE_BOOLEAN));
        }

        // Pencarian (mendukung ?search= atau ?q=)
        $keyword = trim((string) ($validated['search'] ?? $validated['q'] ?? ''));
        if ($keyword !== '') {
            $query->where(function (Builder $q) use ($keyword) {
                $q->where('nik_balita', 'like', "%{$keyword}%")
                    ->orWhere('nama_balita', 'like', "%{$keyword}%")
                    ->orWhere('nama_orang_tua', 'like', "%{$keyword}%")
                    ->orWhereHas('wilayahDesa', function (Builder $wilayahQuery) use ($keyword) {
                        $wilayahQuery->where('nama_desa', 'like', "%{$keyword}%");
                    });
            });
        }

        // Sorting aman berdasarkan whitelist
        $sortBy = $validated['sort_by'] ?? 'created_at';
        $sortDirection = $validated['sort_direction'] ?? 'desc';
        $query->orderBy($sortBy, $sortDirection);

        return $query;
    }

    /**
     * GET /api/balitas
     * List Master Data Balita (Pagination + Filter + Sorting + Optional Search)
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            in_array($user?->role, ['administrator', 'petugas_gizi', 'kader_posyandu', 'kepala_puskesmas']),
            403,
            'Anda tidak memiliki akses untuk melihat daftar balita.'
        );

        $validated = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
            'q' => ['nullable', 'string', 'max:100'],
            'wilayah_desa_id' => ['nullable', 'integer', 'exists:wilayah_desas,id'],
            'jenis_kelamin' => ['nullable', 'in:Laki-laki,Perempuan'],
            'asi_eksklusif' => ['nullable', 'in:true,false,0,1'],
            'sort_by' => ['nullable', Rule::in(self::ALLOWED_SORTS)],
            'sort_direction' => ['nullable', 'in:asc,desc'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 15);
        $balitas = $this->buildFilteredQuery($request, $validated)->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Daftar data balita berhasil diambil',
            'data' => $balitas,
        ], 200);
    }

    /**
     * GET /api/balitas/search
     * Endpoint khusus pencarian Master Data Balita
     */
    public function search(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            in_array($user?->role, ['administrator', 'petugas_gizi', 'kader_posyandu', 'kepala_puskesmas']),
            403,
            'Anda tidak memiliki akses untuk mencari data balita.'
        );

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'wilayah_desa_id' => ['nullable', 'integer', 'exists:wilayah_desas,id'],
            'jenis_kelamin' => ['nullable', 'in:Laki-laki,Perempuan'],
            'asi_eksklusif' => ['nullable', 'in:true,false,0,1'],
            'sort_by' => ['nullable', Rule::in(self::ALLOWED_SORTS)],
            'sort_direction' => ['nullable', 'in:asc,desc'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 15);
        $balitas = $this->buildFilteredQuery($request, $validated)->paginate($perPage);

        // Return 404 Not Found jika hasil pencarian kosong
        if ($balitas->total() === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Data balita tidak ditemukan',
                'data' => [],
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Hasil pencarian data balita berhasil diambil',
            'data' => $balitas,
        ], 200);
    }

    /**
     * POST /api/balitas
     */
    public function store(Request $request): JsonResponse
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

        $balita = Balita::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data balita berhasil ditambahkan',
            'data' => $balita->load('wilayahDesa:id,nama_desa,kecamatan'),
        ], 201);
    }

    /**
     * GET /api/balitas/{balita}
     */
    public function show(Request $request, Balita $balita): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            in_array($user?->role, ['administrator', 'petugas_gizi', 'kader_posyandu', 'kepala_puskesmas']),
            403,
            'Anda tidak memiliki akses untuk melihat detail balita ini.'
        );

        if ($user?->role === 'kader_posyandu' && $user->wilayah_desa_id && $balita->wilayah_desa_id !== $user->wilayah_desa_id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke data balita dari desa lain.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail data balita berhasil diambil',
            'data' => $balita->load('wilayahDesa:id,nama_desa,kecamatan'),
        ], 200);
    }

    /**
     * PUT /api/balitas/{balita}
     */
    public function update(Request $request, Balita $balita): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            in_array($user?->role, ['administrator', 'petugas_gizi', 'kader_posyandu']),
            403,
            'Anda tidak memiliki akses untuk mengubah data balita.'
        );

        $validated = $request->validate([
            'wilayah_desa_id' => ['sometimes', 'required', 'exists:wilayah_desas,id'],
            'nik_balita' => [
                'sometimes',
                'required',
                'digits:16',
                Rule::unique('balitas', 'nik_balita')->ignore($balita->id),
            ],
            'nama_balita' => ['sometimes', 'required', 'string', 'max:150'],
            'nama_orang_tua' => ['sometimes', 'required', 'string', 'max:150'],
            'jenis_kelamin' => ['sometimes', 'required', 'in:Laki-laki,Perempuan'],
            'tanggal_lahir' => ['sometimes', 'required', 'date', 'before_or_equal:today'],
            'berat_lahir_kg' => ['sometimes', 'required', 'numeric', 'min:0.5', 'max:10'],
            'asi_eksklusif' => ['sometimes', 'required', 'boolean'],
        ]);

        if ($user?->role === 'kader_posyandu' && $user->wilayah_desa_id) {
            $validated['wilayah_desa_id'] = $user->wilayah_desa_id;
        }

        $balita->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data balita berhasil diperbarui',
            'data' => $balita->load('wilayahDesa:id,nama_desa,kecamatan'),
        ], 200);
    }

    /**
     * DELETE /api/balitas/{balita}
     */
    public function destroy(Request $request, Balita $balita): JsonResponse
    {
        abort_unless(
            in_array($request->user()?->role, ['administrator', 'kepala_puskesmas']),
            403,
            'Anda tidak memiliki akses untuk menghapus data balita.'
        );

        $balita->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data balita berhasil dihapus',
        ], 200);
    }
}
