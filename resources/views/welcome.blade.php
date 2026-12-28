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
        $formatCitationTitle = static function ($title, $subtitle): string {
            $title = trim((string) $title);
            $subtitle = trim((string) $subtitle);

            return $subtitle !== '' ? $title.': '.$subtitle : $title;
        };
        $citationFirstPage = null;
        $citationLastPage = null;

        if ($citationNode !== null) {
            $citationChapter = $citationNode->chapterRoot();
            $citationSubtitle = $citationChapter->subtitle;
            $citationTitle = $formatCitationTitle($citationNode->title, $citationSubtitle);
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
            $citationIsbn = $citationBook?->ebook_isbn ?: ($citationBook?->isbn ?: $citationBook?->print_isbn);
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
            $citationFirstPage = $citationNode->page_start ?? $citationChapter->page_start;
            $citationLastPage = $citationNode->page_end ?? $citationChapter->page_end;
        } elseif ($citationBook !== null) {
            $citationBook->loadMissing('contributors');
            $citationSubtitle = $citationBook->subtitle;
            $citationTitle = $formatCitationTitle($citationBook->title, $citationSubtitle);
            $citationAuthors = $citationBook->contributorNames();
            $citationDate = $citationBook->publication_date?->toDateString() ?: $citationBook->published_year;
            $citationIsbn = $citationBook->ebook_isbn ?: ($citationBook->isbn ?: $citationBook->print_isbn);
            $citationDoi = trim((string) ($citationBook->doi ?? ''));
            $citationDoiPrefix = $citationBook->doi_prefix ?: $publisherSettingsModel->doi_prefix;
            $citationPdfUrl = trim((string) ($citationBook->pdf_url ?? ''));
            if ($citationPdfUrl === '') {
                $citationPdfUrl = route('books.download', ['slug' => $citationBook->slug, 'format' => 'pdf'], false);
            }
        } elseif ($hasInitialNode) {
            $citationSubtitle = $initialNode['subtitle'] ?? '';
            $citationTitle = $formatCitationTitle(
                $initialNode['title'] ?? ($initialBook['title'] ?? ''),
                $citationSubtitle,
            );
            $citationAuthors = preg_split('/[\r\n]+/', (string) ($initialNode['citation_author'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $citationDate = $initialNode['citation_publication_date'] ?? ($initialBook['published_year'] ?? '');
            $citationIsbn = $initialNode['citation_isbn']
                ?? ($initialBook['ebook_isbn'] ?? ($initialBook['isbn'] ?? ($initialBook['print_isbn'] ?? null)));
            $citationDoi = trim((string) ($initialNode['citation_doi'] ?? ''));
            $citationDoiPrefix = ($initialBook['doi_prefix'] ?? '') ?: $publisherSettingsModel->doi_prefix;
            $citationPdfUrl = trim((string) ($initialNode['citation_pdf_url'] ?? ''));
            $citationFirstPage = $initialNode['page_start'] ?? null;
            $citationLastPage = $initialNode['page_end'] ?? null;
        } elseif (is_array($initialBook)) {
            $citationSubtitle = $initialBook['subtitle'] ?? '';
            $citationTitle = $formatCitationTitle($initialBook['title'] ?? '', $citationSubtitle);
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
            $citationIsbn = $initialBook['ebook_isbn'] ?? ($initialBook['isbn'] ?? ($initialBook['print_isbn'] ?? null));
            $citationDoi = trim((string) ($initialBook['doi'] ?? ''));
            $citationDoiPrefix = ($initialBook['doi_prefix'] ?? '') ?: $publisherSettingsModel->doi_prefix;
            $citationPdfUrl = trim((string) ($initialBook['pdf_url'] ?? ''));
            if ($citationPdfUrl === '') {
                $citationPdfUrl = route('books.download', ['slug' => $initialBook['slug'], 'format' => 'pdf'], false);
            }
            $rootNodes = collect($initialBook['outline_nodes'] ?? [])->where('depth', 1);
            $pageStarts = $rootNodes->pluck('page_start')->filter(fn ($page) => $page !== null && $page !== '');
            $pageEnds = $rootNodes->pluck('page_end')->filter(fn ($page) => $page !== null && $page !== '');
            $citationFirstPage = $pageStarts->isNotEmpty() ? $pageStarts->min() : null;
            $citationLastPage = $pageEnds->isNotEmpty() ? $pageEnds->max() : null;
        } else {
            $citationTitle = null;
            $citationSubtitle = null;
            $citationAuthors = [];
            $citationDate = null;
            $citationIsbn = null;
            $citationDoi = '';
            $citationDoiPrefix = $publisherSettingsModel->doi_prefix;
            $citationPdfUrl = '';
        }

        $citationPublisher = $citationBook?->publisher_name
            ?: (is_array($initialBook) ? ($initialBook['publisher_name'] ?? null) : null)
            ?: $publisherSettingsModel->publisher_name;
        $citationVolume = $citationBook?->volume_number ?? ($initialBook['volume_number'] ?? null);
        $citationIssue = $citationBook?->issue_number ?? ($initialBook['issue_number'] ?? null);
        $citationSeriesTitle = $citationBook?->series_name ?? ($initialBook['series_name'] ?? null);
        $citationIssn = $citationBook?->series_issn ?? ($initialBook['series_issn'] ?? null);
        $citationLanguage = $citationBook?->publication_language ?? ($initialBook['publication_language'] ?? null);
        $citationEdition = $citationBook?->edition_number
            ?? $citationBook?->volume_number
            ?? ($initialBook['edition_number'] ?? null)
            ?? ($initialBook['volume_number'] ?? null);
        $citationPublisherRinggold = trim((string) $publisherSettingsModel->publisher_ringgold);
        $citationPublisherIsni = trim((string) $publisherSettingsModel->publisher_isni);
        $citationPublisherIsniUrl = $citationPublisherIsni !== ''
            ? 'https://isni.org/isni/'.preg_replace('/\s+/', '', $citationPublisherIsni)
            : '';
        $citationDate = is_string($citationDate) ? str_replace('-', '/', $citationDate) : $citationDate;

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
        @if(filled($citationSubtitle))
            <meta name="citation_subtitle" content="{{ $citationSubtitle }}" data-rasa-citation>
        @endif
        <meta name="DC.Type" content="{{ $citationItemType }}" data-rasa-citation>
        @if(filled($citationPublisher))
            <meta name="DC.Publisher" content="{{ $citationPublisher }}" data-rasa-citation>
        @endif
        @if(filled($citationDate))
            <meta name="DC.Date" content="{{ str_replace('/', '-', $citationDate) }}" data-rasa-citation>
        @endif
        @if(filled($citationLanguage))
            <meta name="DC.Language" content="{{ $citationLanguage }}" data-rasa-citation>
        @endif
        @if(filled($citationIsbn))
            <meta name="DC.Identifier" content="{{ $citationIsbn }}" scheme="ISBN" data-rasa-citation>
        @endif
        @if($citationAuthorText !== '')
            <meta name="author" content="{{ $citationAuthorText }}" data-rasa-citation>
        @endif
        @foreach($citationAuthors as $citationAuthor)
            <meta name="citation_author" content="{{ $citationAuthor }}" data-rasa-citation>
            <meta name="DC.Creator" content="{{ $citationAuthor }}" data-rasa-citation>
        @endforeach
        @if(filled($citationDate))
            <meta name="citation_publication_date" content="{{ $citationDate }}" data-rasa-citation>
        @endif
        @if(filled($citationPublisher))
            <meta name="citation_publisher" content="{{ $citationPublisher }}" data-rasa-citation>
        @endif
        @if ($citationIsbn)
            <meta name="citation_isbn" content="{{ $citationIsbn }}" data-rasa-citation>
        @endif
        @if($citationItemType === 'Chapter' && filled($citationVolume))
            <meta name="citation_volume" content="{{ $citationVolume }}" data-rasa-citation>
        @endif
        @if($citationItemType === 'Chapter' && filled($citationIssue))
            <meta name="citation_issue" content="{{ $citationIssue }}" data-rasa-citation>
        @endif
        @if(filled($citationSeriesTitle))
            <meta name="citation_series_title" content="{{ $citationSeriesTitle }}" data-rasa-citation>
        @endif
        @if(filled($citationIssn))
            <meta name="DC.Identifier" content="{{ $citationIssn }}" scheme="ISSN" data-rasa-citation>
            @if($citationItemType === 'Chapter')
                <meta name="citation_issn" content="{{ $citationIssn }}" data-rasa-citation>
            @endif
        @endif
        @if(filled($citationEdition))
            <meta name="citation_edition_number" content="{{ $citationEdition }}" data-rasa-citation>
            <meta name="citation_edition" content="{{ $citationEdition }}" data-rasa-citation>
        @endif
        @if(filled($citationLanguage))
            <meta name="citation_language" content="{{ $citationLanguage }}" data-rasa-citation>
        @endif
        @if($citationItemType === 'Chapter' && filled($citationFirstPage))
            <meta name="citation_firstpage" content="{{ $citationFirstPage }}" data-rasa-citation>
        @endif
        @if($citationItemType === 'Chapter' && filled($citationLastPage))
            <meta name="citation_lastpage" content="{{ $citationLastPage }}" data-rasa-citation>
        @endif
        @if ($citationDoi)
            <meta name="citation_doi" content="{{ $citationDoi }}" data-rasa-citation>
            <meta name="DC.Identifier" content="{{ $citationDoi }}" scheme="DOI" data-rasa-citation>
        @endif
        @if ($citationPdfUrl)
            <meta name="citation_pdf_url" content="{{ $citationPdfUrl }}" data-rasa-citation>
        @endif
        @if(filled($seoMeta['canonical']))
            <meta name="citation_abstract_html_url" content="{{ $seoMeta['canonical'] }}" data-rasa-citation>
        @endif
        @if($citationPublisherRinggold !== '')
            <meta name="citation_publisher_ringgold" content="{{ $citationPublisherRinggold }}" data-rasa-citation>
        @endif
        @if($citationPublisherIsni !== '')
            <meta name="citation_publisher_isni" content="{{ $citationPublisherIsni }}" data-rasa-citation>
            <meta name="citation_publisher_isni_url" content="{{ $citationPublisherIsniUrl }}" data-rasa-citation>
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
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.tsx'])
</head>
<body>
    <div id="app">@include('partials.ssr-shell')</div>
</body>
</html>
