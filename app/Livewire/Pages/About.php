<?php

namespace App\Livewire\Pages;

use App\Support\CmsContent;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Every block is edited on the dashboard's "About page" screen; defaults fill in until it is saved.
 */
class About extends Component
{
    public function render(): View
    {
        $page = CmsContent::page('about');

        $seo = Seo::make(
            ($page['meta_title'] ?? null) ?: 'About Us — Our Sundarbans Story',
            ($page['meta_description'] ?? null) ?: 'How Mangrove Collection works with Sundarbans fishermen and honey collectors to bring fresh, natural food to homes across Bangladesh — fairly and without middlemen.',
        )->path('/about');

        return view('livewire.pages.about', [
            'title' => $page['title'] ?? 'About us',
            'content' => CmsContent::about($page['sections'] ?? null),
        ])->layout('layouts::app', ['seo' => $seo]);
    }
}
