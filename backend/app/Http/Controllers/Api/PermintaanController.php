<?php

namespace App\Http\Controllers\Api;

use App\Enums\Peran;
use App\Enums\StatusPermintaan;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\PermintaanDetailResource;
use App\Http\Resources\Api\PermintaanResource;
use App\Models\Permintaan;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PermintaanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Permintaan::class);

        $validated = $request->validate([
            'status' => ['sometimes', 'nullable', Rule::enum(StatusPermintaan::class)],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        $query = Permintaan::query()->with('perangkatDaerah');

        if ($user->peran === Peran::Developer) {
            $query->where('developer_id', $user->id);
        } elseif ($user->peran === Peran::Operator) {
            $query->where('pemohon_id', $user->id)
                ->where('perangkat_daerah_id', $user->perangkat_daerah_id);
        }

        if (filled($validated['status'] ?? null)) {
            $query->where('status', $validated['status']);
        }

        $page = (int) ($validated['page'] ?? 1);
        $perPage = min((int) ($validated['per_page'] ?? 10), 50);
        $requests = $query->orderByDesc('id')->paginate($perPage, ['*'], 'page', $page);

        return ApiResponse::success(
            'Daftar permintaan berhasil diambil.',
            PermintaanResource::collection($requests->getCollection())->resolve($request),
            [
                'page' => $requests->currentPage(),
                'per_page' => $requests->perPage(),
                'total' => $requests->total(),
            ],
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $permintaan = Permintaan::query()
            ->with([
                'perangkatDaerah',
                'pemohon.perangkatDaerah',
                'developer.perangkatDaerah',
                'riwayatStatus.user',
                'lampiran',
            ])
            ->findOrFail($id);

        $this->authorize('view', $permintaan);

        return ApiResponse::success(
            'Detail permintaan berhasil diambil.',
            PermintaanDetailResource::make($permintaan)->resolve($request),
        );
    }
}
