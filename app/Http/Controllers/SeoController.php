<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * sitemap.xml, robots.txt and the web app manifest.
 */
class SeoController extends Controller
{
    public function sitemap(): Response
    {
        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>', 200, ['Content-Type' => 'application/xml']);
    }

    public function robots(): Response
    {
        return response("User-agent: *\nAllow: /\n\nSitemap: ".route('sitemap')."\n", 200, ['Content-Type' => 'text/plain']);
    }

    public function manifest(): JsonResponse
    {
        return response()->json(['name' => config('app.name')], 200, ['Content-Type' => 'application/manifest+json']);
    }
}
