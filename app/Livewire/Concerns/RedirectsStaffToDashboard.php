<?php

namespace App\Livewire\Concerns;

/**
 * Account pages are for customers; signed-in staff are sent to the dashboard instead (it shares the session).
 */
trait RedirectsStaffToDashboard
{
    public function mountRedirectsStaffToDashboard(): void
    {
        if (auth()->user()?->isStaff()) {
            $this->redirect(route('dashboard'));
        }
    }
}
