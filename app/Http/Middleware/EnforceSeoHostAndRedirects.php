<?php

namespace App\Http\Middleware;

use App\Models\SeoRedirect;
use App\Services\SeoService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnforceSeoHostAndRedirects
{
    public function __construct(private readonly SeoService $seo)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD'], true)) {
            if (app()->environment('production') || config('seo.enforce_https_www')) {
                $targetHost = (string) config('seo.canonical_host', 'www.ebooks.rasaedu.org');
                $needsHttps = ! $request->isSecure();
                $needsCanonicalHost = strcasecmp($request->getHost(), $targetHost) !== 0;

                if ($needsHttps || $needsCanonicalHost) {
                    $uri = $request->getRequestUri();

                    return redirect()->away('https://'.$targetHost.$uri, 301);
                }
            }

            $rawPath = '/'.ltrim($request->getPathInfo(), '/');
            if ($rawPath !== '/' && str_ends_with($rawPath, '/')) {
                $stripped = rtrim($rawPath, '/');
                $query = $request->getQueryString();

                return redirect()->to($stripped.($query ? '?'.$query : ''), 301);
            }

            if (! $request->is('admin', 'admin/*', 'api/*', 'login', 'auth/*', 'up')) {
                $normalized = SeoRedirect::normalizePath($rawPath);
                if ($this->hasRedirectsTable()) {
                    $rule = SeoRedirect::query()
                        ->where('source_path', $normalized)
                        ->where('is_active', true)
                        ->first();

                    if ($rule) {
                        if ($rule->status_code === 410) {
                            abort(410, 'This resource has been permanently removed.');
                        }
                        if ($rule->status_code === 301 && filled($rule->target_path)) {
                            $target = str_starts_with($rule->target_path, 'http')
                                ? $rule->target_path
                                : url($rule->target_path);

                            return redirect()->to($target, 301);
                        }
                    }
                }
            }
        }

        /** @var Response $response */
        $response = $next($request);

        if ($this->shouldSendNoindexHeader($request)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }

    private static ?bool $redirectsTableExists = null;

    private function hasRedirectsTable(): bool
    {
        if (self::$redirectsTableExists !== null) {
            return self::$redirectsTableExists;
        }

        try {
            $exists = Schema::hasTable('seo_redirects');
            if ($exists) {
                self::$redirectsTableExists = true;
            }

            return $exists;
        } catch (\Throwable) {
            return false;
        }
    }

    private function shouldSendNoindexHeader(Request $request): bool
    {
        if ($this->seo->isNoindexEnvironment($request)) {
            return true;
        }

        return $request->is(
            'admin',
            'admin/*',
            'login',
            'account',
            'auth/*',
            'api/*',
            'books/*/download/*',
            'books/*/citation/*',
            'books/*/materials/*'
        );
    }
}
