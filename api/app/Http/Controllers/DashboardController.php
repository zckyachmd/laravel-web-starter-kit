<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class DashboardController
{
    public function index(): View
    {
        return view('pages.workspace.dashboard.index', ['logoutUrl' => route('logout')]);
    }

    public function pilot(): View
    {
        return view('pages.workspace.dashboard.index', [
            'logoutUrl' => route('logout'),
            'dashboardPilot' => true,
        ]);
    }

    public function pilotHelp(): View
    {
        return view('pages.workspace.help.index', [
            'logoutUrl' => route('logout'),
            'helpPilot' => true,
        ]);
    }

    public function help(): View
    {
        return view('pages.workspace.help.index', ['logoutUrl' => route('logout')]);
    }
}
