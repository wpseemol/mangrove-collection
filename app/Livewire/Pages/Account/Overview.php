<?php

namespace App\Livewire\Pages\Account;

use App\Http\Resources\OrderResource;
use App\Livewire\Concerns\RedirectsStaffToDashboard;
use App\Support\Resources;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Overview extends Component
{
    use RedirectsStaffToDashboard;

    public function render(): View
    {
        $user = auth()->user();

        return view('livewire.pages.account.overview', [
            'user' => $user,
            'ordersCount' => $user->orders()->count(),
            'addressesCount' => $user->addresses()->count(),
            'recentOrders' => Resources::many(OrderResource::collection(
                $user->orders()->with(['items', 'latestPayment'])->latest()->limit(5)->get()
            )),
        ])->layout('layouts::app', ['seo' => Seo::make('My account')->noindex()]);
    }
}
