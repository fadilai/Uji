<?php

namespace App\Http\Controllers;

use App\Enums\JenisPermintaan;
use App\Enums\Peran;
use App\Enums\Prioritas;
use App\Enums\StatusPermintaan;
use App\Http\Requests\CatatanProgresRequest;
use App\Http\Requests\SelesaikanPermintaanRequest;
use App\Http\Requests\SetujuiPermintaanRequest;
use App\Http\Requests\StorePermintaanRequest;
use App\Http\Requests\TolakPermintaanRequest;
use App\Http\Requests\UpdatePermintaanRequest;
use App\Http\Requests\VerifikasiPermintaanRequest;
use App\Models\Lampiran;
use App\Models\Permintaan;
use App\Models\User;
use App\Services\PermintaanStatusService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PermintaanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Permintaan::class);

        $user = $request->user();

        return view('permintaan.index', [
            'bolehMembuat' => $user->can('create', Permintaan::class),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Permintaan::class);

        $validated = Validator::make($request->query(), [
            'status' => ['nullable', Rule::enum(StatusPermintaan::class)],
        ], [
            'status.enum' => 'Filter status tidak valid.',
        ])->validate();

        $records = $this->requestsVisibleTo($request->user())
            ->with('perangkatDaerah')
            ->when(
                $validated['status'] ?? null,
                fn ($query, $status) => $query->where('status', $status),
            )
            ->latest()
            ->get()
            ->map(fn (Permintaan $item) => [
                'id' => $item->id,
                'nomor' => $item->nomor,
                'judul' => $item->judul,
                'perangkat_daerah' => $item->perangkatDaerah->nama,
                'status' => $item->status->value,
                'status_label' => $this->statusLabel($item->status),
                'prioritas' => $item->prioritas?->value ?? 'Belum ditentukan',
                'url' => route('permintaan.show', $item),
            ])
            ->values();

        return response()->json(['data' => $records]);
    }

    public function create(): View
    {
        $this->authorize('create', Permintaan::class);

        return view('permintaan.create', [
            'jenisPermintaan' => JenisPermintaan::cases(),
        ]);
    }

    public function store(
        StorePermintaanRequest $request,
        PermintaanStatusService $statusService,
    ): RedirectResponse {
        $data = $request->validated();
        $file = $data['lampiran'] ?? null;
        unset($data['lampiran']);
        $lampiran = $file instanceof UploadedFile ? $this->storeLampiran($file) : null;

        try {
            $permintaan = $statusService->createSubmitted(
                $data,
                $request->user(),
                $lampiran,
            );
        } catch (Throwable $exception) {
            if ($lampiran !== null) {
                Storage::disk('private')->delete($lampiran['path']);
            }

            throw $exception;
        }

        return redirect()
            ->route('permintaan.show', $permintaan)
            ->with('status', 'Permintaan berhasil diajukan.');
    }

    public function show(Permintaan $permintaan): View
    {
        $this->authorize('view', $permintaan);

        $permintaan->load([
            'perangkatDaerah',
            'pemohon',
            'developer',
            'lampiran',
            'riwayatStatus.user',
        ]);

        return view('permintaan.show', [
            'permintaan' => $permintaan,
            'developers' => User::query()
                ->where('peran', Peran::Developer->value)
                ->orderBy('nama')
                ->get(),
            'prioritas' => Prioritas::cases(),
        ]);
    }

    public function edit(Permintaan $permintaan): View
    {
        $this->authorize('update', $permintaan);

        return view('permintaan.edit', [
            'permintaan' => $permintaan,
            'jenisPermintaan' => JenisPermintaan::cases(),
        ]);
    }

    public function update(
        UpdatePermintaanRequest $request,
        Permintaan $permintaan,
    ): RedirectResponse {
        $this->authorize('update', $permintaan);

        $data = $request->validated();
        $file = $data['lampiran'] ?? null;
        unset($data['lampiran']);
        $lampiran = $file instanceof UploadedFile ? $this->storeLampiran($file) : null;

        try {
            DB::transaction(function () use ($data, $lampiran, $permintaan): void {
                $permintaan->update($data);

                if ($lampiran !== null) {
                    $permintaan->lampiran()->create($lampiran);
                }
            });
        } catch (Throwable $exception) {
            if ($lampiran !== null) {
                Storage::disk('private')->delete($lampiran['path']);
            }

            throw $exception;
        }

        return redirect()
            ->route('permintaan.show', $permintaan)
            ->with('status', 'Permintaan berhasil diperbarui.');
    }

    public function destroy(Permintaan $permintaan): RedirectResponse
    {
        $this->authorize('delete', $permintaan);

        $paths = $permintaan->lampiran()->pluck('path')->all();
        DB::transaction(fn () => $permintaan->delete());
        Storage::disk('private')->delete($paths);

        return redirect()
            ->route('permintaan.index')
            ->with('status', 'Permintaan berhasil dihapus.');
    }

    public function verify(
        VerifikasiPermintaanRequest $request,
        Permintaan $permintaan,
        PermintaanStatusService $statusService,
    ): RedirectResponse|JsonResponse {
        $this->authorize('verify', $permintaan);
        $permintaan = $statusService->transition(
            $permintaan,
            $request->user(),
            StatusPermintaan::Diverifikasi,
            $request->validated()['catatan'] ?? null,
        );

        return $this->statusUpdated($permintaan, 'Permintaan berhasil diverifikasi.');
    }

    public function reject(
        TolakPermintaanRequest $request,
        Permintaan $permintaan,
        PermintaanStatusService $statusService,
    ): RedirectResponse|JsonResponse {
        $this->authorize('reject', $permintaan);
        $permintaan = $statusService->transition(
            $permintaan,
            $request->user(),
            StatusPermintaan::Ditolak,
            $request->validated()['alasan_penolakan'],
        );

        return $this->statusUpdated($permintaan, 'Permintaan berhasil ditolak.');
    }

    public function approve(
        SetujuiPermintaanRequest $request,
        Permintaan $permintaan,
        PermintaanStatusService $statusService,
    ): RedirectResponse|JsonResponse {
        $this->authorize('approve', $permintaan);
        $data = $request->validated();
        $permintaan = $statusService->transition(
            $permintaan,
            $request->user(),
            StatusPermintaan::Disetujui,
            $data['catatan'] ?? null,
            Prioritas::from($data['prioritas']),
            (int) $data['developer_id'],
        );

        return $this->statusUpdated($permintaan, 'Permintaan berhasil disetujui dan ditugaskan.');
    }

    public function startWork(
        Permintaan $permintaan,
        PermintaanStatusService $statusService,
    ): RedirectResponse|JsonResponse {
        $this->authorize('startWork', $permintaan);
        $permintaan = $statusService->transition(
            $permintaan,
            request()->user(),
            StatusPermintaan::Dikerjakan,
        );

        return $this->statusUpdated($permintaan, 'Pengerjaan permintaan dimulai.');
    }

    public function addProgress(
        CatatanProgresRequest $request,
        Permintaan $permintaan,
        PermintaanStatusService $statusService,
    ): RedirectResponse|JsonResponse {
        $this->authorize('addProgress', $permintaan);
        $statusService->addProgressNote(
            $permintaan,
            $request->user(),
            $request->validated()['catatan'],
        );

        return $this->statusUpdated($permintaan, 'Catatan progres berhasil ditambahkan.');
    }

    public function complete(
        SelesaikanPermintaanRequest $request,
        Permintaan $permintaan,
        PermintaanStatusService $statusService,
    ): RedirectResponse|JsonResponse {
        $this->authorize('complete', $permintaan);
        $permintaan = $statusService->transition(
            $permintaan,
            $request->user(),
            StatusPermintaan::Selesai,
            $request->validated()['catatan'],
        );

        return $this->statusUpdated($permintaan, 'Permintaan berhasil diselesaikan.');
    }

    public function downloadAttachment(Lampiran $lampiran): StreamedResponse
    {
        $permintaan = $lampiran->permintaan()->firstOrFail();
        $this->authorize('downloadAttachment', $permintaan);

        $disk = Storage::disk('private');
        abort_unless($disk->exists($lampiran->path), 404, 'Berkas lampiran tidak ditemukan.');

        return $disk->download($lampiran->path, $lampiran->nama_file);
    }

    private function storeLampiran(UploadedFile $file): array
    {
        $path = $file->store('lampiran', 'private');

        if (! is_string($path)) {
            throw new RuntimeException('Lampiran gagal disimpan.');
        }

        return [
            'nama_file' => $file->getClientOriginalName(),
            'path' => $path,
            'ukuran' => (int) $file->getSize(),
            'tipe' => $file->getMimeType(),
        ];
    }

    private function statusUpdated(
        Permintaan $permintaan,
        string $message,
    ): RedirectResponse|JsonResponse {
        if (request()->expectsJson()) {
            $riwayat = $permintaan->riwayatStatus()
                ->with('user')
                ->latest('waktu')
                ->latest('id')
                ->firstOrFail();

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'status' => $permintaan->status->value,
                    'status_label' => $this->statusLabel($permintaan->status),
                    'riwayat' => [
                        'status_dari' => $riwayat->status_dari?->value ?? 'baru',
                        'status_ke' => $riwayat->status_ke->value,
                        'pelaku' => $riwayat->user->nama,
                        'catatan' => $riwayat->catatan ?? '—',
                        'waktu' => $riwayat->waktu->format('d-m-Y H:i'),
                    ],
                ],
            ]);
        }

        return redirect()
            ->route('permintaan.show', $permintaan)
            ->with('status', $message);
    }

    private function requestsVisibleTo(User $user): Builder
    {
        return Permintaan::query()
            ->when(
                $user->peran === Peran::Developer,
                fn ($query) => $query->where('developer_id', $user->id),
            )
            ->when(
                $user->peran === Peran::Operator,
                fn ($query) => $query
                    ->where('pemohon_id', $user->id)
                    ->where('perangkat_daerah_id', $user->perangkat_daerah_id),
            );
    }

    private function statusLabel(StatusPermintaan $status): string
    {
        return match ($status) {
            StatusPermintaan::Diajukan => 'Diajukan',
            StatusPermintaan::Diverifikasi => 'Diverifikasi',
            StatusPermintaan::Ditolak => 'Ditolak',
            StatusPermintaan::Disetujui => 'Disetujui',
            StatusPermintaan::Dikerjakan => 'Dikerjakan',
            StatusPermintaan::Selesai => 'Selesai',
        };
    }
}
