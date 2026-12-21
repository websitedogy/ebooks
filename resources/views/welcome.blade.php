<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#122946">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('downloads/logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('downloads/logo.png') }}">
    <link rel="preload" as="image" href="{{ asset('downloads/logo.webp') }}" type="image/webp" fetchpriority="high">
    @php
        $payloadService = app(\App\Services\FrontendPayloadService::class);
        $publisherSettingsModel = $payloadService->publisherSettings();
        $initialData = $initialData ?? null;
        $initialBook = $initialData['book'] ?? null;
        $initialNode = $initialData['node'] ?? null;
        $hasInitialNode = is_array($initialNode) && (($initialData['page'] ?? '') === 'reader') && request()->is('books/*/chapters/*');

        $seoService = app(\App\Services\SeoService::class);
        $seoMeta = $seoMeta ?? $seoService->build((string) ($initialData['page'] ?? 'home'), [
            'settings' => $publisherSettingsModel,
            'book' => $initialBook,
            'node' => $initialNode,
            'latestBooks' => $initialData['latestBooks'] ?? [],
            'books' => $initialData['paginatedBooks'] ?? ($initialData['books'] ?? []),
            'filters' => $initialData['filters'] ?? [],
            'pagination' => $initialData['pagination'] ?? [],
        ], request());

        $citationBook = $citationBook ?? null;
        $citationNode = $citationNode ?? null;
        $citationActive = $citationBook !== null || is_array($initialBook);

        if ($citationNode !== null) {
            $citationChapter = $citationNode->chapterRoot();
            $citationTitle = $citationNode->title;
            $citationAuthors = $citationBook?->book_type === 'edited'
                ? $citationChapter->authors()->pluck('full_name')->all()
                : ($citationBook?->contributorNames() ?? []);
            if ($citationAuthors === [] && $citationBook?->book_type === 'edited') {
                $citationAuthors = preg_split('/[\r\n;]+/', (string) $citationChapter->citation_author, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            }
            $citationDate = $citationNode->citation_publication_date
                ?: $citationChapter->citation_publication_date
                ?: $citationBook?->publication_date?->toDateString()
                ?: $citationBook?->published_year;
            $citationIsbn = $citationBook?->isbn;
            $citationDoi = trim((string) (
                $citationBook?->book_type === 'edited'
                    ? ($citationChapter->citation_doi ?: '')
                    : ($citationBook?->doi ?? '')
            ));
            $citationDoiPrefix = $citationBook?->doi_prefix ?: $publisherSettingsModel->doi_prefix;
            $citationPdfUrl = trim((string) (
                $citationNode->citation_pdf_url
                    ?: $citationChapter->citation_pdf_url
                    ?: $citationBook?->pdf_url
                    ?? ''
            ));
            if ($citationPdfUrl === '' && $citationBook) {
                $citationPdfUrl = route('books.download', ['slug' => $citationBook->slug, 'format' => 'pdf'], false);
            }
        } elseif ($citationBook !== null) {
            $citationBook->loadMissing('contributors');
            $citationTitle = $citationBook->title;
            $citationAuthors = $citationBook->contributorNames();
            $citationDate = $citationBook->publication_date?->toDateString() ?: $citationBook->published_year;
            $citationIsbn = $citationBook->isbn;
            $citationDoi = trim((string) ($citationBook->doi ?? ''));
            $citationDoiPrefix = $citationBook->doi_prefix ?: $publisherSettingsModel->doi_prefix;
            $citationPdfUrl = trim((string) ($citationBook->pdf_url ?? ''));
            if ($citationPdfUrl === '') {
                $citationPdfUrl = route('books.download', ['slug' => $citationBook->slug, 'format' => 'pdf'], false);
            }
        } elseif ($hasInitialNode) {
            $citationTitle = $initialNode['title'] ?? ($initialBook['title'] ?? '');
            $citationAuthors = preg_split('/[\r\n]+/', (string) ($initialNode['citation_author'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $citationDate = $initialNode['citation_publication_date'] ?? ($initialBook['published_year'] ?? '');
            $citationIsbn = $initialNode['citation_isbn'] ?? ($initialBook['isbn'] ?? null);
            $citationDoi = trim((string) ($initialNode['citation_doi'] ?? ''));
            $citationDoiPrefix = ($initialBook['doi_prefix'] ?? '') ?: $publisherSettingsModel->doi_prefix;
            $citationPdfUrl = trim((string) ($initialNode['citation_pdf_url'] ?? ''));
        } elseif (is_array($initialBook)) {
            $citationTitle = $initialBook['title'] ?? '';
            $roleKey = ($initialBook['book_type'] ?? 'authored') === 'edited' ? 'volume_editors' : 'book_authors';
            $roleNames = collect($initialBook[$roleKey] ?? [])->pluck('full_name')->filter()->all();
            $citationAuthors = $roleNames !== []
                ? $roleNames
                : array_values(array_filter(array_map(
                    'trim',
                    preg_split('/[\r\n;]+/', (string) ($initialBook['author'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [],
                )));
            $rawDate = $initialBook['publication_date'] ?? null;
            $citationDate = is_string($rawDate) && $rawDate !== ''
                ? substr($rawDate, 0, 10)
                : ($initialBook['published_year'] ?? '');
            $citationIsbn = $initialBook['isbn'] ?? null;
            $citationDoi = trim((string) ($initialBook['doi'] ?? ''));
            $citationDoiPrefix = ($initialBook['doi_prefix'] ?? '') ?: $publisherSettingsModel->doi_prefix;
            $citationPdfUrl = trim((string) ($initialBook['pdf_url'] ?? ''));
            if ($citationPdfUrl === '') {
                $citationPdfUrl = route('books.download', ['slug' => $initialBook['slug'], 'format' => 'pdf'], false);
            }
        } else {
            $citationTitle = null;
            $citationAuthors = [];
            $citationDate = null;
            $citationIsbn = null;
            $citationDoi = '';
            $citationDoiPrefix = $publisherSettingsModel->doi_prefix;
            $citationPdfUrl = '';
        }

        $citationDoi = preg_replace('/^(?:https?:\/\/(?:dx\.)?doi\.org\/|doi:\s*)/i', '', $citationDoi);
        if (! preg_match('/^'.preg_quote($citationDoiPrefix, '/').'\/\S+$/i', $citationDoi)) {
            $citationDoi = '';
        }
        if ($citationPdfUrl !== '' && ! preg_match('/^https?:\/\//i', $citationPdfUrl)) {
            $citationPdfUrl = str_starts_with($citationPdfUrl, '/') && ! str_starts_with($citationPdfUrl, '//')
                ? url($citationPdfUrl)
                : '';
        }
        $citationAuthors = array_values(array_filter(array_map(
            fn ($author) => trim((string) $author),
            $citationAuthors,
        )));
        $citationAuthorText = implode('; ', $citationAuthors);
        $citationItemType = $citationNode !== null || $hasInitialNode ? 'Chapter' : 'Book';
    @endphp
    <title>{{ $seoMeta['title'] }}</title>
    <meta name="description" content="{{ $seoMeta['description'] }}">
    <meta name="robots" content="{{ $seoMeta['robots'] }}">
    <link rel="canonical" href="{{ $seoMeta['canonical'] }}">
    @if(!empty($seoMeta['prev_url']))
        <link rel="prev" href="{{ $seoMeta['prev_url'] }}">
    @endif
    @if(!empty($seoMeta['next_url']))
        <link rel="next" href="{{ $seoMeta['next_url'] }}">
    @endif

    <meta property="og:site_name" content="{{ $seoMeta['site_name'] }}">
    <meta property="og:locale" content="en_US">
    <meta property="og:type" content="{{ $seoMeta['og_type'] }}">
    <meta property="og:title" content="{{ $seoMeta['og_title'] }}">
    <meta property="og:description" content="{{ $seoMeta['og_description'] }}">
    <meta property="og:url" content="{{ $seoMeta['canonical'] }}">
    <meta property="og:image" content="{{ $seoMeta['og_image'] }}">
    <meta property="og:image:alt" content="{{ $seoMeta['og_image_alt'] }}">
    @if(!empty($seoMeta['book_meta']['isbn']))
        <meta property="book:isbn" content="{{ $seoMeta['book_meta']['isbn'] }}">
    @endif
    @if(!empty($seoMeta['book_meta']['release_date']))
        <meta property="book:release_date" content="{{ $seoMeta['book_meta']['release_date'] }}">
    @endif
    @if(!empty($seoMeta['book_meta']['author']))
        <meta property="book:author" content="{{ $seoMeta['book_meta']['author'] }}">
    @endif

    <meta name="twitter:card" content="{{ $seoMeta['twitter_card'] }}">
    <meta name="twitter:title" content="{{ $seoMeta['og_title'] }}">
    <meta name="twitter:description" content="{{ $seoMeta['og_description'] }}">
    <meta name="twitter:image" content="{{ $seoMeta['og_image'] }}">
    <meta name="twitter:image:alt" content="{{ $seoMeta['og_image_alt'] }}">

    @if(!empty($seoMeta['google_verification']))
        <meta name="google-site-verification" content="{{ $seoMeta['google_verification'] }}">
    @endif
    @if(!empty($seoMeta['bing_verification']))
        <meta name="msvalidate.01" content="{{ $seoMeta['bing_verification'] }}">
    @endif

    @if ($citationActive)
        <meta name="citation_title" content="{{ $citationTitle }}" data-rasa-citation>
        <meta name="DC.Title" content="{{ $citationTitle }}" data-rasa-citation>
        <meta name="DC.Type" content="{{ $citationItemType }}" data-rasa-citation>
        @if($citationAuthorText !== '')
            <meta name="author" content="{{ $citationAuthorText }}" data-rasa-citation>
        @endif
        @foreach($citationAuthors as $citationAuthor)
            <meta name="citation_author" content="{{ $citationAuthor }}" data-rasa-citation>
            <meta name="DC.Creator" content="{{ $citationAuthor }}" data-rasa-citation>
        @endforeach
        <meta name="citation_publication_date" content="{{ $citationDate }}" data-rasa-citation>
        @if ($citationIsbn)
            <meta name="citation_isbn" content="{{ $citationIsbn }}" data-rasa-citation>
        @endif
        @if ($citationDoi)
            <meta name="citation_doi" content="{{ $citationDoi }}" data-rasa-citation>
        @endif
        @if ($citationPdfUrl)
            <meta name="citation_pdf_url" content="{{ $citationPdfUrl }}" data-rasa-citation>
        @endif
    @endif

    @if(!empty($seoMeta['schema_graph']))
        <script type="application/ld+json">{!! json_encode(['@@context' => 'https://schema.org', '@graph' => $seoMeta['schema_graph']], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" media="print" onload="this.media='all'" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display&display=swap">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display&display=swap"></noscript>

    @php
        $rasaAuthPayload = [
            'authenticated' => auth()->check(),
            'user' => auth()->user() ? [
                'name' => auth()->user()->name,
                'email' => auth()->user()->email,
                'avatar_url' => auth()->user()->avatar_url,
                'is_admin' => (bool) auth()->user()->is_admin,
            ] : null,
            'google_client_id' => trim((string) config('services.google.client_id')),
            'google_redirect_url' => route('auth.google.redirect', [], false),
            'google_one_tap_url' => route('auth.google.one_tap', [], false),
            'logout_url' => route('logout', [], false),
            'status' => session('status'),
        ];
        $rasaSeoMetaPayload = [
            'site_name' => $seoMeta['site_name'],
            'default_description' => config('seo.default_description'),
            'default_og_image' => $seoMeta['og_image'],
            'base_url' => $seoService->baseUrl(request()),
            'noindex_env' => $seoService->isNoindexEnvironment(request()),
        ];
        $adsenseConfig = app(\App\Services\AdSenseService::class)->publicConfig();
        $adsensePage = (string) ($initialData['page'] ?? '');
        $hasAdSenseContent = match ($adsensePage) {
            'home' => count($initialData['latestBooks'] ?? []) >= 4,
            'catalog' => count($initialData['paginatedBooks'] ?? []) >= 4,
            'category' => count($initialData['books'] ?? []) >= 4,
            'detail' => strlen(trim((string) ($initialBook['description'] ?? ''))) >= 300,
            default => false,
        };
        $loadAdSenseScript = $adsenseConfig['script_enabled']
            && (! $adsenseConfig['auto_ads_enabled'] || $hasAdSenseContent);
    @endphp
    @if($loadAdSenseScript)
        <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ urlencode($adsenseConfig['client_id']) }}" crossorigin="anonymous"></script>
    @endif
    <script>
        window.rasaPublisherSettings = @json($publisherSettingsModel->publicValues());
        window.rasaAuth = @json($rasaAuthPayload);
        window.rasaInitialData = @json($initialData);
        window.rasaSeoMeta = @json($rasaSeoMetaPayload);
        window.rasaAdsense = @json($adsenseConfig);
        window.rasaAssetUrls = @json([
            'logoWebp' => asset('downloads/logo.webp'),
            'logoFallback' => asset('downloads/logo.png'),
        ]);
    </script>
    @if(!empty($seoMeta['ga4_measurement_id']))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($seoMeta['ga4_measurement_id']) }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', @json($seoMeta['ga4_measurement_id']), { anonymize_ip: true });
        </script>
    @endif
    @if(!auth()->check() && filled(config('services.google.client_id')))
        <script src="https://accounts.google.com/gsi/client" async defer></script>
    @endif
    @if(($initialData['page'] ?? '') === 'home')
        <style>
            html.rasa-go-pending, html.rasa-go-pending body { overflow: hidden !important; background: #220309 !important; }
            html.rasa-go-pending #rasa-go-preboot {
                position: fixed; inset: 0; z-index: 1190; display: flex; align-items: center; justify-content: center;
                background: radial-gradient(circle at 50% 42%, #6d0e22 0%, #440714 48%, #22030a 100%);
            }
            html:not(.rasa-go-pending) #rasa-go-preboot { display: none; }
        </style>
        <script>
            (function () {
                try {
                    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    if (!reduced && window.sessionStorage.getItem('rasa_grand_opening_seen') !== '1') {
                        document.documentElement.classList.add('rasa-go-pending');
                        window.setTimeout(function () {
                            document.documentElement.classList.remove('rasa-go-pending');
                        }, 4000);
                    }
                } catch (e) {}
            })();
        </script>
    @endif
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.tsx'])
</head>
<body>
    @if(($initialData['page'] ?? '') === 'home')
        <div id="rasa-go-preboot" aria-hidden="true"></div>
    @endif
    <div id="app">@include('partials.ssr-shell')</div>
</body>
</html>
