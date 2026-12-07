<?php

namespace App\Livewire\Pages;

use App\Support\CmsContent;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class PrivacyPolicy extends Component
{
    public function render(): View
    {
        $page = CmsContent::page('privacy-policy');

        $seo = Seo::make(
            ($page['meta_title'] ?? null) ?: 'Privacy Policy',
            ($page['meta_description'] ?? null) ?: 'How Mangrove Collection collects, uses and protects your personal information when you shop with us.',
        )->path('/privacy-policy');

        return view('livewire.pages.privacy-policy', ['page' => $page])
            ->layout('layouts::app', ['seo' => $seo]);
    }
}
