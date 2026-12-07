<?php

namespace App\Livewire\Pages\Account;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class OrderDetail extends Component
{
    public string $orderNumber = '';

    public function mount(string $orderNumber): void
    {
        $this->orderNumber = $orderNumber;
    }

    public function render(): View
    {
        return view('livewire.pages.account.order-detail')
            ->layout('layouts::app', ['seo' => Seo::make('Order')->noindex()]);
    }
}
