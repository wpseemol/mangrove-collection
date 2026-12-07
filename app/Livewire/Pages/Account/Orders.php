<?php

namespace App\Livewire\Pages\Account;

use App\Http\Resources\OrderResource;
use App\Livewire\Concerns\RedirectsStaffToDashboard;
use App\Support\Resources;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Orders extends Component
{
    use RedirectsStaffToDashboard;
    use WithPagination;

    public function render(): View
    {
        $paginator = auth()->user()->orders()
            ->with(['items', 'latestPayment'])
            ->latest()
            ->paginate(10);

        return view('livewire.pages.account.orders', [
            'orders' => Resources::paginated(OrderResource::collection($paginator), $paginator),
        ])->layout('layouts::app', ['seo' => Seo::make('Orders | My account')->noindex()]);
    }
}
