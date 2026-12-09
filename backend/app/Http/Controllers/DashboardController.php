<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('permintaan.index');
    }

    public function admin(): View
    {
        return view('dashboard', ['peran' => 'Admin']);
    }

    public function developer(): View
    {
        return view('dashboard', ['peran' => 'Developer']);
    }

    public function operator(): View
    {
        return view('dashboard', ['peran' => 'Operator']);
    }
}
