<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WilayahDesa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WilayahDesaController extends Controller
{
    /**
     * Daftar kolom yang diizinkan untuk sorting (whitelist).
     */
    private const ALLOWED_SORTS = [
        'id',
        'kode_desa',
        'nama_desa',
        'kecamatan',
        'created_at',
    ];

    /**
     * Helper: Terapkan otorisasi scope kader, pencarian, filter, dan sorting.
     */
    private function buildFilteredQuery(Request $request, array $validated): Builder
    {
        $user = $request->user();

        $query = WilayahDesa::query()
            ->select(['id', 'kode_desa', 'nama_desa', 'kecamatan', 'created_at', 'updated_at']);

        // Jika kader_posyandu, batasi hanya pada desa tugasnya
        if ($user?->role === 'kader_posyandu' && $user->wilayah_desa_id) {
            $query->where('id', $user->wilayah_desa_id);
        }

        // Filter kecamatan jika dikirim
        if (!empty($validated['kecamatan'])) {
            $query->where('kecamatan', 'like', "%{$validated['kecamatan']}%");
        }

        // Pencarian grouped where (mendukung ?search= atau ?q=)
        $keyword = trim((string) ($validated['search'] ?? $validated['q'] ?? ''));
        if ($keyword !== '') {
            $query->where(function (Builder $q) use ($keyword) {
                $q->where('kode_desa', 'like', "%{$keyword}%")
                    ->orWhere('nama_desa', 'like', "%{$keyword}%")
                    ->orWhere('kecamatan', 'like', "%{$keyword}%");
            });
        }

        // Sorting aman berdasarkan whitelist
        $sortBy = $validated['sort_by'] ?? 'created_at';
        $sortDirection = $validated['sort_direction'] ?? 'desc';
        $query->orderBy($sortBy, $sortDirection);

        return $query;
    }

    /**
     * GET /api/wilayah-desas
     * List Master Data Wilayah Desa (Pagination + Filter + Sorting + Optional Search)
     */
    public function index(Request $request): JsonResponse
    {
        abort_unless(
            in_array($request->user()?->role, ['administrator', 'petugas_gizi', 'kader_posyandu', 'kepala_puskesmas']),
            403,
            'Anda tidak memiliki akses untuk melihat daftar wilayah desa.'
        );

        $validated = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
            'q' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:150'],
            'sort_by' => ['nullable', Rule::in(self::ALLOWED_SORTS)],
            'sort_direction' => ['nullable', 'in:asc,desc'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 15);
        $wilayahDesas = $this->buildFilteredQuery($request, $validated)->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Daftar data wilayah desa berhasil diambil',
            'data' => $wilayahDesas,
        ], 200);
    }

    /**
     * GET /api/wilayah-desas/search
     * Endpoint khusus pencarian Master Data Wilayah Desa
     */
    public function search(Request $request): JsonResponse
    {
        abort_unless(
            in_array($request->user()?->role, ['administrator', 'petugas_gizi', 'kader_posyandu', 'kepala_puskesmas']),
            403,
            'Anda tidak memiliki akses untuk mencari data wilayah desa.'
        );

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:150'],
            'sort_by' => ['nullable', Rule::in(self::ALLOWED_SORTS)],
            'sort_direction' => ['nullable', 'in:asc,desc'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 15);
        $wilayahDesas = $this->buildFilteredQuery($request, $validated)->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => $wilayahDesas->total() > 0
                ? 'Hasil pencarian data wilayah desa berhasil diambil'
                : 'Data wilayah desa tidak ditemukan',
            'data' => $wilayahDesas,
        ], 200);
    }

    /**
     * POST /api/wilayah-desas
     */
    public function store(Request $request): JsonResponse
    {
        abort_unless(
            $request->user()?->role === 'administrator',
            403,
            'Hanya administrator yang dapat menambah data wilayah desa.'
        );

        $validated = $request->validate([
            'kode_desa' => ['required', 'string', 'max:30', 'unique:wilayah_desas,kode_desa'],
            'nama_desa' => ['required', 'string', 'max:150'],
            'kecamatan' => ['required', 'string', 'max:150'],
        ]);

        $wilayahDesa = WilayahDesa::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data wilayah desa berhasil ditambahkan',
            'data' => $wilayahDesa,
        ], 201);
    }

    /**
     * GET /api/wilayah-desas/{wilayah_desa}
     */
    public function show(Request $request, WilayahDesa $wilayahDesa): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            in_array($user?->role, ['administrator', 'petugas_gizi', 'kader_posyandu', 'kepala_puskesmas']),
            403,
            'Anda tidak memiliki akses untuk melihat detail wilayah desa ini.'
        );

        if ($user?->role === 'kader_posyandu' && $user->wilayah_desa_id && $wilayahDesa->id !== $user->wilayah_desa_id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke wilayah desa lain.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail data wilayah desa berhasil diambil',
            'data' => $wilayahDesa,
        ], 200);
    }

    /**
     * PUT /api/wilayah-desas/{wilayah_desa}
     */
    public function update(Request $request, WilayahDesa $wilayahDesa): JsonResponse
    {
        abort_unless(
            $request->user()?->role === 'administrator',
            403,
            'Hanya administrator yang dapat mengubah data wilayah desa.'
        );

        $validated = $request->validate([
            'kode_desa' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                Rule::unique('wilayah_desas', 'kode_desa')->ignore($wilayahDesa->id),
            ],
            'nama_desa' => ['sometimes', 'required', 'string', 'max:150'],
            'kecamatan' => ['sometimes', 'required', 'string', 'max:150'],
        ]);

        $wilayahDesa->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data wilayah desa berhasil diperbarui',
            'data' => $wilayahDesa,
        ], 200);
    }

    /**
     * DELETE /api/wilayah-desas/{wilayah_desa}
     */
    public function destroy(Request $request, WilayahDesa $wilayahDesa): JsonResponse
    {
        abort_unless(
            $request->user()?->role === 'administrator',
            403,
            'Hanya administrator yang dapat menghapus data wilayah desa.'
        );

        $wilayahDesa->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data wilayah desa berhasil dihapus',
        ], 200);
    }
}
