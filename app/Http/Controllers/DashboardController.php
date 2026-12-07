<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/**
 * Serves the React dashboard shell for every /dashboard/* path; React Router renders the page
 * and talks to /api/v1 with the shared session cookie.
 */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard');
    }
}
