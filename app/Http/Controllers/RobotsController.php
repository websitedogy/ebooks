<?php

namespace App\Http\Controllers;

use App\Services\SeoService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class RobotsController extends Controller
{
    public function __construct(private readonly SeoService $seo)
    {
    }

    public function __invoke(Request $request): Response
    {
        if ($this->seo->isNoindexEnvironment($request)) {
            $body = "User-agent: *\nAllow: /\n";
        } else {
            $sitemapUrl = $this->seo->absoluteUrl('/sitemap.xml', [], $request);
            $body = implode("\n", [
                'User-agent: *',
                'Allow: /',
                'Allow: /build/',
                'Allow: /downloads/',
                'Allow: /books/*/cover',
                'Disallow: /admin',
                'Disallow: /admin/',
                'Disallow: /dashboard/',
                'Disallow: /login',
                'Disallow: /login/',
                'Disallow: /account',
                'Disallow: /account/',
                'Disallow: /auth/',
                'Disallow: /api/',
                'Disallow: /books?*',
                'Disallow: /books/*/download/',
                'Disallow: /books/*/citation/',
                'Disallow: /books/*/materials/',
                '',
                "Sitemap: {$sitemapUrl}",
                '',
            ]);
        }

        return response($body, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
