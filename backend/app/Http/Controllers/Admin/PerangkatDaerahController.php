<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePerangkatDaerahRequest;
use App\Http\Requests\UpdatePerangkatDaerahRequest;
use App\Models\PerangkatDaerah;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PerangkatDaerahController extends Controller
{
    public function index(): View
    {
        return view('admin.perangkat-daerah.index', [
            'perangkatDaerah' => PerangkatDaerah::query()
                ->withCount(['users', 'permintaan'])
                ->orderBy('nama')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.perangkat-daerah.create');
    }

    public function store(StorePerangkatDaerahRequest $request): RedirectResponse
    {
        PerangkatDaerah::query()->create($request->validated());

        return redirect()
            ->route('admin.perangkat-daerah.index')
            ->with('status', 'Perangkat daerah berhasil ditambahkan.');
    }

    public function edit(PerangkatDaerah $perangkatDaerah): View
    {
        return view('admin.perangkat-daerah.edit', [
            'perangkatDaerah' => $perangkatDaerah,
        ]);
    }

    public function update(
        UpdatePerangkatDaerahRequest $request,
        PerangkatDaerah $perangkatDaerah,
    ): RedirectResponse {
        $perangkatDaerah->update($request->validated());

        return redirect()
            ->route('admin.perangkat-daerah.index')
            ->with('status', 'Data perangkat daerah berhasil diperbarui.');
    }

    public function destroy(PerangkatDaerah $perangkatDaerah): RedirectResponse
    {
        if (! PerangkatDaerah::query()->where('id', '!=', $perangkatDaerah->id)->exists()) {
            return back()->withErrors([
                'perangkat_daerah' => 'Setidaknya satu perangkat daerah aktif harus dipertahankan.',
            ]);
        }

        $perangkatDaerah->delete();

        return redirect()
            ->route('admin.perangkat-daerah.index')
            ->with('status', 'Perangkat daerah berhasil dinonaktifkan.');
    }
}
