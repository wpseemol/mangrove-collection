<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Serves the React dashboard shell for every /dashboard/* path; React Router renders the page
 * and talks to /api/v1 with the shared session cookie.
 *
 * Customers who are already signed in on the storefront are sent to their account — the
 * dashboard is staff-only (admin / manager).
 */
class DashboardController extends Controller
{
    public function __invoke(): View|RedirectResponse
    {
        $user = auth()->user();

        if ($user && ! $user->isStaff()) {
            return redirect()->route('account');
        }

        return view('dashboard');
    }
}
