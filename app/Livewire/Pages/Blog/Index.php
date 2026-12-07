<?php

namespace App\Livewire\Pages\Blog;

use App\Livewire\Pages\Blog\Concerns\ListsPosts;
use App\Services\BlogService;
use App\Support\Blog;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Exceptions\HttpResponseException;
use Livewire\Component;

class Index extends Component
{
    use ListsPosts;

    public const TITLE = 'Blog — Sundarbans Honey, Fish Guides & Healthy Recipes';

    public const DESCRIPTION = 'Honey health benefits, sea and river fish buying guides, crab and prawn recipes, storage tips and stories from the Sundarbans, written by the Mangrove Collection team.';

    public function mount(): void
    {
        // Old storefront URL: /blog/?category=slug
        $category = request()->query('category');

        if (is_string($category) && app(BlogService::class)->validSlug($category)) {
            throw new HttpResponseException(redirect()->route('blog.category', ['slug' => $category], 301));
        }
    }

    public function render(): View
    {
        $basePath = route('blog');
        $data = $this->listing($basePath, $this->blogCategories(), withFeatured: true);

        $seo = Seo::make(self::TITLE, self::DESCRIPTION)
            ->keywords(['Sundarbans honey benefits', 'how to choose fresh fish', 'hilsa recipe', 'mud crab recipe', 'raw honey storage', 'Mangrove Collection blog'])
            ->jsonLd(Blog::listingJsonLd('Mangrove Collection Blog', self::DESCRIPTION, $basePath, $data['posts']['data'], [
                ['name' => 'Blog', 'url' => $basePath],
            ]));

        return view('livewire.pages.blog.index', [
            ...$data,
            'title' => 'Stories, guides & recipes from the Sundarbans',
            'description' => 'How to spot pure honey, choose the freshest fish, cook crab and prawn at home, and meet the people who collect them.',
            'breadcrumb' => [['label' => 'Blog']],
        ])->layout('layouts::app', ['seo' => $this->listingSeo($seo, $basePath, $data['filters'])]);
    }
}
