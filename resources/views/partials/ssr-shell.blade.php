@php
    $ssrPage = $initialData['page'] ?? 'home';
    $ssrBook = $initialData['book'] ?? null;
    $ssrNode = $initialData['node'] ?? null;
    $ssrBooks = $initialData['paginatedBooks'] ?? ($initialData['books'] ?? ($initialData['latestBooks'] ?? []));
    $ssrCategories = $initialData['categories'] ?? [];
    $ssrCategory = $initialData['categoryDetail'] ?? null;
    $ssrAuthors = $initialData['authors'] ?? [];
    $ssrAuthor = $initialData['authorDetail'] ?? null;
    $ssrRelated = $initialData['relatedBooks'] ?? [];
    $ssrPagination = $initialData['pagination'] ?? null;
    $ssrOrcidUrl = static function ($value): ?string {
        $orcidId = trim((string) $value);

        return preg_match('/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/i', $orcidId)
            ? 'https://orcid.org/'.$orcidId
            : null;
    };
@endphp
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="{{ url('/') }}" aria-label="RASA home">
            <span class="brand-mark">
                <picture>
                    <source srcset="{{ asset('downloads/logo.webp') }}" type="image/webp">
                    <img src="{{ asset('downloads/logo.png') }}" alt="RASA Ebooks" width="76" height="76" fetchpriority="high" decoding="async">
                </picture>
            </span>
            <span class="brand-wordmark"><strong>RASA Ebooks</strong><small>OPEN ACCESS PUBLISHING</small></span>
        </a>
        <nav class="main-nav" aria-label="Main navigation">
            <a class="nav-link" href="{{ url('/') }}">Home</a>
            <a class="nav-link" href="{{ url('/about') }}">About Us</a>
            <a class="nav-link" href="{{ url('/books') }}">Browse Ebooks</a>
            <a class="nav-link" href="{{ url('/categories') }}">Categories</a>
            <a class="nav-link" href="{{ url('/authors') }}">Authors</a>
            <a class="nav-link" href="{{ url('/faqs') }}">FAQs</a>
            <a class="nav-link" href="{{ url('/policies') }}">Policies</a>
            <a class="nav-link" href="{{ url('/contact') }}">Contact Us</a>
            <a class="nav-link nav-link-proposal" href="{{ url('/submit-proposal') }}">Submit Proposal</a>
        </nav>
    </div>
</header>
<main class="page-shell">
    @if ($ssrPage === 'home')
        <section class="hero">
            <div class="hero-inner">
                <div class="hero-emblem" aria-hidden="true">
                    <div class="hero-emblem-frame">
                        <span>RASA</span>
                        <strong>Open-Access Ebooks</strong>
                        <small>Academic Publishing</small>
                    </div>
                </div>
                <div class="hero-copy-block">
                    <div class="hero-eyebrow">Refined Scholarship · Global Access</div>
                    <h1>RASA Ebooks</h1>
                    <p class="hero-copy">An open-access academic publishing platform for peer-reviewed books, monographs, and edited volumes. Free to read, download, and cite worldwide.</p>
                </div>
            </div>
        </section>
        @if (!empty($ssrBooks))
            <section class="section">
                <h2>Latest Open-Access Releases</h2>
                <ul>
                    @foreach ($ssrBooks as $item)
                        <li>
                            <a href="{{ url('/books/'.$item['slug']) }}">{{ $item['title'] }}</a>
                            <span> — {{ $item['author'] }} ({{ $item['published_year'] }})</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
        @if (!empty($ssrCategories))
            <section class="section">
                <h2>Browse Ebooks by Subject</h2>
                <ul>
                    @foreach ($ssrCategories as $cat)
                        <li><a href="{{ url('/categories/'.$cat['slug']) }}">{{ $cat['name'] }}</a></li>
                    @endforeach
                </ul>
            </section>
        @endif
    @elseif ($ssrPage === 'catalog')
        <div class="catalog-header-inner">
            <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="{{ url('/') }}">Home</a><span>Browse Ebooks</span></nav>
            <h1>Browse Ebooks</h1>
            <p>Discover peer-reviewed open-access ebooks from across disciplines.</p>
            <ul>
                @foreach ($ssrBooks as $item)
                    <li>
                        <a href="{{ url('/books/'.$item['slug']) }}">{{ $item['title'] }}</a>
                        @if (!empty($item['category_slug']))
                            · <a href="{{ url('/categories/'.$item['category_slug']) }}">{{ $item['category'] }}</a>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if (is_array($ssrPagination) && ($ssrPagination['last_page'] ?? 1) > 1)
                <nav aria-label="Pagination">
                    @for ($p = 1; $p <= $ssrPagination['last_page']; $p++)
                        <a href="{{ $p === 1 ? url('/books') : url('/books?page='.$p) }}">Page {{ $p }}</a>
                    @endfor
                </nav>
            @endif
        </div>
    @elseif ($ssrPage === 'categories')
        <div class="catalog-header-inner">
            <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="{{ url('/') }}">Home</a><span>Categories</span></nav>
            <h1>Book Subjects &amp; Academic Categories</h1>
            <ul>
                @foreach ($ssrCategories as $cat)
                    <li>
                        <a href="{{ url('/categories/'.$cat['slug']) }}">{{ $cat['name'] }}</a>
                        <p>{{ $cat['description'] }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    @elseif ($ssrPage === 'category' && is_array($ssrCategory))
        <div class="catalog-header-inner">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Home</a>
                <a href="{{ url('/categories') }}">Categories</a>
                <span>{{ $ssrCategory['name'] }}</span>
            </nav>
            <h1>{{ $ssrCategory['name'] }} Open-Access Ebooks</h1>
            <p>{{ $ssrCategory['description'] }}</p>
            <ul>
                @foreach ($ssrBooks as $item)
                    <li><a href="{{ url('/books/'.$item['slug']) }}">{{ $item['title'] }}</a></li>
                @endforeach
            </ul>
            @if (is_array($ssrPagination) && ($ssrPagination['last_page'] ?? 1) > 1)
                <nav aria-label="Pagination">
                    @for ($p = 1; $p <= $ssrPagination['last_page']; $p++)
                        <a href="{{ $p === 1 ? url('/categories/'.$ssrCategory['slug']) : url('/categories/'.$ssrCategory['slug'].'?page='.$p) }}">Page {{ $p }}</a>
                    @endfor
                </nav>
            @endif
        </div>
    @elseif ($ssrPage === 'authors')
        <div class="catalog-header-inner">
            <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="{{ url('/') }}">Home</a><span>Authors</span></nav>
            <h1>Authors &amp; Volume Editors</h1>
            <ul>
                @foreach ($ssrAuthors as $authorItem)
                    @php($authorOrcidUrl = $ssrOrcidUrl($authorItem['orcid_id'] ?? null))
                    <li><a href="{{ $authorOrcidUrl ?: url('/authors/'.$authorItem['slug']) }}" @if($authorOrcidUrl) target="_blank" rel="noreferrer" @endif>{{ $authorItem['name'] }}</a> ({{ $authorItem['book_count'] }})</li>
                @endforeach
            </ul>
        </div>
    @elseif ($ssrPage === 'author' && is_array($ssrAuthor))
        <div class="catalog-header-inner">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Home</a>
                <a href="{{ url('/authors') }}">Authors</a>
                <span>{{ $ssrAuthor['name'] }}</span>
            </nav>
            @php($authorOrcidUrl = $ssrOrcidUrl($ssrAuthor['orcid_id'] ?? null))
            <h1>@if($authorOrcidUrl)<a href="{{ $authorOrcidUrl }}" target="_blank" rel="noreferrer">{{ $ssrAuthor['name'] }}</a>@else{{ $ssrAuthor['name'] }}@endif</h1>
            @if (!empty($ssrAuthor['institution']))<p>{{ $ssrAuthor['institution'] }}</p>@endif
            @if (!empty($ssrAuthor['biography']))<p>{{ $ssrAuthor['biography'] }}</p>@endif
            @if ($authorOrcidUrl)<p><strong>ORCID:</strong> <a href="{{ $authorOrcidUrl }}" target="_blank" rel="noreferrer">{{ $ssrAuthor['orcid_id'] }}</a></p>@endif
            <h2>Published Ebooks &amp; Volumes</h2>
            <ul>
                @foreach ($ssrAuthor['books'] ?? [] as $item)
                    <li><a href="{{ url('/books/'.$item['slug']) }}">{{ $item['title'] }}</a></li>
                @endforeach
            </ul>
        </div>
    @elseif ($ssrPage === 'detail' && is_array($ssrBook))
        <article class="detail-layout">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Home</a>
                <a href="{{ url('/books') }}">Browse Ebooks</a>
                <a href="{{ url('/categories/'.($ssrBook['category_slug'] ?? \Illuminate\Support\Str::slug((string) ($ssrBook['category'] ?? 'books')))) }}">{{ $ssrBook['category'] }}</a>
                <span>{{ $ssrBook['title'] }}</span>
            </nav>
            <h1>{{ $ssrBook['title'] }}</h1>
            @if (!empty($ssrBook['subtitle']))<p>{{ $ssrBook['subtitle'] }}</p>@endif
            @if (!empty($ssrBook['cover_image']))
                <img src="{{ $ssrBook['cover_image'] }}" alt="{{ $ssrBook['cover_alt_text'] ?? ('Cover of '.$ssrBook['title']) }}" width="205" height="290">
            @endif
            @if (!empty($ssrBook['description']))
                <h2>About this book</h2>
                <p>{{ $ssrBook['description'] }}</p>
            @endif
            @if (!empty($ssrBook['author_profiles']))
                <h2>Authors &amp; Editors</h2>
                <ul>
                    @foreach ($ssrBook['author_profiles'] as $ap)
                        @php($authorOrcidUrl = $ssrOrcidUrl($ap['orcid_id'] ?? null))
                        <li><a href="{{ $authorOrcidUrl ?: url('/authors/'.$ap['slug']) }}" @if($authorOrcidUrl) target="_blank" rel="noreferrer" @endif>{{ $ap['name'] }}</a></li>
                    @endforeach
                </ul>
            @endif
            <p><a href="{{ url('/books/'.$ssrBook['slug'].'/read') }}">Read Online</a></p>
            @if (!empty($ssrRelated))
                <section>
                    <h2>Related Ebooks</h2>
                    <ul>
                        @foreach ($ssrRelated as $rel)
                            <li><a href="{{ url('/books/'.$rel['slug']) }}">{{ $rel['title'] }}</a></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </article>
    @elseif ($ssrPage === 'reader' && is_array($ssrBook))
        <article class="reader-main">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Home</a>
                <a href="{{ url('/books/'.$ssrBook['slug']) }}">{{ $ssrBook['title'] }}</a>
                <span>{{ is_array($ssrNode) ? $ssrNode['title'] : 'Read Online' }}</span>
            </nav>
            <h1>{{ is_array($ssrNode) ? ($ssrNode['title'].' — '.$ssrBook['title']) : $ssrBook['title'] }}</h1>
            @if (is_array($ssrNode) && !empty($ssrNode['abstract']))
                <h2>Abstract</h2>
                <p>{{ $ssrNode['abstract'] }}</p>
            @endif
            @if (is_array($ssrNode) && !empty($ssrNode['content_html']))
                <div>{!! $ssrNode['content_html'] !!}</div>
            @endif
        </article>
    @elseif ($ssrPage === 'about')
        <div class="about-panel"><h1>About RASA Ebooks</h1><p>{{ $seoMeta['description'] ?? '' }}</p></div>
    @elseif ($ssrPage === 'proposal')
        <div class="about-panel"><h1>Submit a Book Proposal</h1><p>{{ $seoMeta['description'] ?? '' }}</p></div>
    @elseif ($ssrPage === 'faqs')
        <div class="about-panel"><h1>Frequently Asked Questions (FAQs)</h1><p>{{ $seoMeta['description'] ?? '' }}</p></div>
    @elseif ($ssrPage === 'policies')
        <div class="about-panel"><h1>Policies</h1><p>{{ $seoMeta['description'] ?? '' }}</p></div>
    @elseif ($ssrPage === 'contact')
        <div class="about-panel"><h1>Contact RASA Ebooks</h1><p>{{ $seoMeta['description'] ?? '' }}</p></div>
    @endif
</main>
