<?php

namespace App\Providers;

use App\Models\Book;
use App\Models\BookContributor;
use App\Models\BookMaterial;
use App\Models\BookMedia;
use App\Models\BookNode;
use App\Models\CategorySeo;
use App\Models\PublisherSetting;
use App\Models\SeoRedirect;
use App\Services\FrontendPayloadService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->isProduction()) {
            URL::forceScheme('https');
        }
        RateLimiter::for('proposal', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('contact', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        $invalidate = static function (): void {
            app(FrontendPayloadService::class)->bumpVersion();
        };

        foreach ([
            Book::class,
            BookNode::class,
            BookContributor::class,
            BookMaterial::class,
            BookMedia::class,
            PublisherSetting::class,
            CategorySeo::class,
            SeoRedirect::class,
        ] as $modelClass) {
            $modelClass::saved($invalidate);
            $modelClass::deleted($invalidate);
        }
    }
}
