<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Turns API resources into plain arrays for Blade, so storefront views read
 * exactly the same fields (and computed values) the JSON API returns.
 */
final class Resources
{
    /**
     * @return array<string, mixed>
     */
    public static function one(JsonResource $resource): array
    {
        return json_decode($resource->toJson(), true) ?? [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function many(ResourceCollection $collection): array
    {
        return json_decode($collection->toJson(), true) ?? [];
    }

    /**
     * Paginated collection in the API's `{ data, meta }` shape.
     *
     * @return array{data: list<array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}}
     */
    public static function paginated(ResourceCollection $collection, LengthAwarePaginator $paginator): array
    {
        return [
            'data' => self::many($collection),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ];
    }
}
