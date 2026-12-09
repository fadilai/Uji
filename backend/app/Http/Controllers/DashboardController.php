<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Enums\Prioritas;
use App\Enums\StatusPermintaan;
use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('permintaan.index');
    }

    public function admin(Request $request): View
    {
        return $this->dashboard($request->user(), true);
    }

    public function developer(Request $request): View
    {
        return $this->dashboard($request->user());
    }

    public function operator(Request $request): View
    {
        return $this->dashboard($request->user());
    }

    private function dashboard(User $user, bool $isAdmin = false): View
    {
        $statusCounts = [];
        foreach (StatusPermintaan::cases() as $status) {
            $statusCounts[$status->value] = $this->requestsVisibleTo($user)
                ->where('status', $status->value)
                ->count();
        }

        $total = array_sum($statusCounts);
        $data = [
            'peran' => ucfirst($user->peran->value),
            'total' => $total,
            'statusCounts' => $statusCounts,
        ];

        if ($isAdmin) {
            $data['perangkatCounts'] = DB::table('permintaan')
                ->join('perangkat_daerah', 'perangkat_daerah.id', '=', 'permintaan.perangkat_daerah_id')
                ->whereNull('permintaan.deleted_at')
                ->select('perangkat_daerah.nama')
                ->selectRaw('COUNT(permintaan.id) as jumlah')
                ->groupBy('perangkat_daerah.id', 'perangkat_daerah.nama')
                ->orderBy('perangkat_daerah.nama')
                ->get();

            $data['prioritasCounts'] = [];
            foreach (Prioritas::cases() as $prioritas) {
                $data['prioritasCounts'][$prioritas->value] = Permintaan::query()
                    ->where('prioritas', $prioritas->value)
                    ->count();
            }
        }

        return view('dashboard', $data);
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
}
