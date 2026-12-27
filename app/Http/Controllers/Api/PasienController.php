<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pasien;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PasienController extends Controller
{
    /**
     * Whitelist kolom yang diizinkan untuk sorting.
     */
    private const ALLOWED_SORT_COLUMNS = [
        'id',
        'nik',
        'tanggal_lahir',
        'jenis_kelamin',
        'created_at',
    ];

    /**
     * List Master Data Pasien (dengan pagination, filter, sorting, dan pencarian opsional).
     * GET /api/pasiens
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeStaffAccess($request);

        $validated = $request->validate([
            'page'           => ['nullable', 'integer', 'min:1'],
            'per_page'       => ['nullable', 'integer', 'min:1', 'max:100'],
            'q'              => ['nullable', 'string', 'max:100'],
            'search'         => ['nullable', 'string', 'max:100'],
            'jenis_kelamin'  => ['nullable', 'string', 'in:Laki-laki,Perempuan'],
            'sort_by'        => ['nullable', 'string', 'in:' . implode(',', self::ALLOWED_SORT_COLUMNS)],
            'sort_direction' => ['nullable', 'string', 'in:asc,desc'],
        ]);

        $keyword = trim((string) ($validated['q'] ?? $validated['search'] ?? ''));
        $perPage = (int) ($validated['per_page'] ?? 10);
        $sortBy = $validated['sort_by'] ?? 'created_at';
        $sortDirection = $validated['sort_direction'] ?? 'desc';

        $query = $this->buildBaseQuery($keyword, $validated['jenis_kelamin'] ?? null)
            ->orderBy($sortBy, $sortDirection);

        $paginator = $query->paginate($perPage)->withQueryString();

        return $this->paginatedResponse(
            $paginator,
            'Data master pasien berhasil diambil'
        );
    }

    /**
     * Search Master Data Pasien berdasarkan kata kunci.
     * GET /api/pasiens/search?q=keyword
     */
    public function search(Request $request): JsonResponse
    {
        $this->authorizeStaffAccess($request);

        $validated = $request->validate([
            'q'              => ['nullable', 'string', 'max:100'],
            'search'         => ['nullable', 'string', 'max:100'],
            'page'           => ['nullable', 'integer', 'min:1'],
            'per_page'       => ['nullable', 'integer', 'min:1', 'max:50'],
            'jenis_kelamin'  => ['nullable', 'string', 'in:Laki-laki,Perempuan'],
            'sort_by'        => ['nullable', 'string', 'in:' . implode(',', self::ALLOWED_SORT_COLUMNS)],
            'sort_direction' => ['nullable', 'string', 'in:asc,desc'],
        ]);

        $keyword = trim((string) ($validated['q'] ?? $validated['search'] ?? ''));
        $perPage = (int) ($validated['per_page'] ?? 10);
        $sortBy = $validated['sort_by'] ?? 'created_at';
        $sortDirection = $validated['sort_direction'] ?? 'desc';

        $query = $this->buildBaseQuery($keyword, $validated['jenis_kelamin'] ?? null)
            ->orderBy($sortBy, $sortDirection);

        $paginator = $query->paginate($perPage)->withQueryString();

        return $this->paginatedResponse(
            $paginator,
            $keyword !== ''
                ? "Hasil pencarian pasien untuk kata kunci '{$keyword}'"
                : 'Data master pasien berhasil diambil'
        );
    }

    /**
     * Membangun query Eloquent dengan eager loading dan grouped search.
     */
    private function buildBaseQuery(string $keyword, ?string $jenisKelamin): Builder
    {
        return Pasien::query()
            ->select([
                'id',
                'user_id',
                'nik',
                'tanggal_lahir',
                'jenis_kelamin',
                'alamat',
                'no_telepon',
                'created_at',
                'updated_at',
            ])
            ->with(['user:id,name,email,role'])
            ->when($jenisKelamin !== null, function (Builder $query) use ($jenisKelamin) {
                $query->where('jenis_kelamin', $jenisKelamin);
            })
            ->when($keyword !== '', function (Builder $query) use ($keyword) {
                $escaped = addcslashes($keyword, '%_\\');
                $isExactNik = preg_match('/^\d{16}$/', $keyword) === 1;

                $query->where(function (Builder $q) use ($keyword, $escaped, $isExactNik) {
                    if ($isExactNik) {
                        $q->where('nik', $keyword);
                    } else {
                        $q->where('nik', 'like', "{$escaped}%")
                            ->orWhere('no_telepon', 'like', "%{$escaped}%")
                            ->orWhere('alamat', 'like', "%{$escaped}%")
                            ->orWhereHas('user', function (Builder $userQuery) use ($escaped) {
                                $userQuery->where('name', 'like', "%{$escaped}%")
                                    ->orWhere('email', 'like', "%{$escaped}%");
                            });
                    }
                });
            });
    }

    /**
     * Format response JSON standar dengan metadata pagination.
     */
    private function paginatedResponse($paginator, string $message): JsonResponse
    {
        $items = collect($paginator->items())->map(fn(Pasien $pasien) => [
            'id'            => $pasien->id,
            'user_id'       => $pasien->user_id,
            'nik'           => $pasien->nik,
            'name'          => $pasien->user?->name,
            'email'         => $pasien->user?->email,
            'tanggal_lahir' => $pasien->tanggal_lahir?->format('Y-m-d'),
            'jenis_kelamin' => $pasien->jenis_kelamin,
            'alamat'        => $pasien->alamat,
            'no_telepon'    => $pasien->no_telepon,
            'created_at'    => $pasien->created_at?->toISOString(),
        ]);

        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $items,
            'meta'    => [
                'current_page' => $paginator->currentPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'last_page'    => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * Pastikan hanya role staf Puskesmas yang boleh mengakses daftar seluruh pasien.
     */
    private function authorizeStaffAccess(Request $request): void
    {
        $role = $request->user()?->role;

        abort_unless(
            in_array($role, ['administrator', 'petugas_medis', 'kepala_puskesmas'], true),
            403,
            'Anda tidak memiliki hak akses untuk melihat data master pasien.'
        );
    }
}
