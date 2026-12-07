<?php

namespace App\Livewire\Pages\Blog;

use App\Livewire\Pages\Blog\Concerns\ListsPosts;
use App\Support\Blog;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Category extends Component
{
    use ListsPosts;

    public string $slug = '';

    public function mount(string $slug): void
    {
        $this->slug = $slug;
    }

    public function render(): View
    {
        $categories = $this->blogCategories();
        $category = collect($categories)->firstWhere('slug', $this->slug);
        abort_if($category === null, 404);

        $basePath = Blog::categoryUrl($category['slug']);
        $description = $category['description']
            ?: $category['name'].': articles, tips and guides from the Mangrove Collection team about Sundarbans honey, fish and seafood.';
        $data = $this->listing($basePath, $categories, $category);

        $seo = Seo::make($category['name'].' — Blog', $description)
            ->jsonLd(Blog::listingJsonLd($category['name'], $description, $basePath, $data['posts']['data'], [
                ['name' => 'Blog', 'url' => route('blog')],
                ['name' => $category['name'], 'url' => $basePath],
            ]));

        return view('livewire.pages.blog.category', [
            ...$data,
            'title' => $category['name'],
            'description' => $description,
            'breadcrumb' => [['label' => 'Blog', 'href' => route('blog')], ['label' => $category['name']]],
        ])->layout('layouts::app', ['seo' => $this->listingSeo($seo, $basePath, $data['filters'])]);
    }
}
