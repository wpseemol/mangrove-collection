<?php

namespace App\Livewire\Pages;

use App\Support\CmsContent;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Terms extends Component
{
    public function render(): View
    {
        $page = CmsContent::page('terms');

        $seo = Seo::make(
            ($page['meta_title'] ?? null) ?: 'Terms & Conditions',
            ($page['meta_description'] ?? null) ?: 'The terms that apply when you shop with Mangrove Collection, including orders, payment, delivery and returns.',
        )->path('/terms');

        return view('livewire.pages.terms', ['page' => $page])
            ->layout('layouts::app', ['seo' => $seo]);
    }
}
