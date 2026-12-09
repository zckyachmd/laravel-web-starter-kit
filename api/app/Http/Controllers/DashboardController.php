<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class DashboardController
{
    public function index(): View
    {
        return config('app.react_workspace') === true
            ? view('pages.workspace-react')
            : view('pages.workspace.dashboard.index', ['logoutUrl' => route('logout')]);
    }

    public function help(): View
    {
        return config('app.react_workspace') === true
            ? view('pages.workspace-react')
            : view('pages.workspace.help.index', ['logoutUrl' => route('logout')]);
    }
}
