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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PermintaanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Permintaan::class);

        $user = $request->user();
        $permintaan = Permintaan::query()
            ->with('perangkatDaerah')
            ->when(
                $user->peran === Peran::Developer,
                fn ($query) => $query->where('developer_id', $user->id),
            )
            ->when(
                $user->peran === Peran::Operator,
                fn ($query) => $query
                    ->where('pemohon_id', $user->id)
                    ->where('perangkat_daerah_id', $user->perangkat_daerah_id),
            )
            ->latest()
            ->get();

        return view('permintaan.index', [
            'permintaan' => $permintaan,
            'bolehMembuat' => $user->can('create', Permintaan::class),
        ]);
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
    ): RedirectResponse {
        $this->authorize('verify', $permintaan);
        $statusService->transition(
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
    ): RedirectResponse {
        $this->authorize('reject', $permintaan);
        $statusService->transition(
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
    ): RedirectResponse {
        $this->authorize('approve', $permintaan);
        $data = $request->validated();
        $statusService->transition(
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
    ): RedirectResponse {
        $this->authorize('startWork', $permintaan);
        $statusService->transition(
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
    ): RedirectResponse {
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
    ): RedirectResponse {
        $this->authorize('complete', $permintaan);
        $statusService->transition(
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

    private function statusUpdated(Permintaan $permintaan, string $message): RedirectResponse
    {
        return redirect()
            ->route('permintaan.show', $permintaan)
            ->with('status', $message);
    }
}
