<?php

namespace App\Livewire\Pages\Blog;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Index extends Component
{
    public function render(): View
    {
        return view('livewire.pages.blog.index')
            ->layout('layouts::app', ['seo' => Seo::make('Blog')->noindex()]);
    }
}
