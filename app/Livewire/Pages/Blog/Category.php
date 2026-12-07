<?php

namespace App\Livewire\Pages\Blog;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Category extends Component
{
    public string $slug = '';

    public function mount(string $slug): void
    {
        $this->slug = $slug;
    }

    public function render(): View
    {
        return view('livewire.pages.blog.category')
            ->layout('layouts::app', ['seo' => Seo::make('Blog category')->noindex()]);
    }
}
