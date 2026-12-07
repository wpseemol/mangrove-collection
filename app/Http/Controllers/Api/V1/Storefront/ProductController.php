<?php

namespace App\Http\Controllers\Api\V1\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Rules\SafeText;
use App\Support\Catalog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    /**
     * Query params: q, category (comma-separated slugs), tag, featured, min_price, max_price,
     * sort (latest|oldest|price_asc|price_desc|popular|rating|name), per_page.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100', new SafeText],
            'category' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9_\-]+(,[A-Za-z0-9_\-]+)*$/'],
            'tag' => ['nullable', 'string', 'max:50', new SafeText],
            'featured' => ['nullable', 'boolean'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'sort' => ['nullable', 'in:latest,oldest,price_asc,price_desc,popular,rating,name'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        $products = Catalog::productQuery($request->only(['q', 'category', 'tag', 'featured', 'min_price', 'max_price', 'sort']))
            ->paginate((int) $request->query('per_page', 20))
            ->withQueryString();

        return ProductResource::collection($products);
    }

    public function show(string $slug): ProductResource
    {
        $product = Product::query()
            ->published()
            ->where('slug', $slug)
            ->with(['category', 'variants', 'images'])
            ->firstOrFail();

        return new ProductResource($product);
    }

    public function related(string $slug): AnonymousResourceCollection
    {
        $product = Product::query()->published()->where('slug', $slug)->firstOrFail();

        $related = Product::query()
            ->published()
            ->with(['category', 'variants'])
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->orderByDesc('popularity')
            ->limit(8)
            ->get();

        return ProductResource::collection($related);
    }
}
