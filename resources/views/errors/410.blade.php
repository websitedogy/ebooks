<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#122946">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('downloads/logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('downloads/logo.png') }}">
    <title>Content Permanently Removed (410) | RASA Ebooks</title>
    @vite(['resources/css/app.css'])
</head>
<body>
    <div class="announcement">
        <strong>Knowledge is a shared resource.</strong>&nbsp; Discover open scholarship, freely available to everyone.
    </div>
    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="{{ url('/') }}" aria-label="RASA home">
                <span class="brand-mark">
                    <picture>
                        <source srcset="{{ asset('downloads/logo.webp') }}" type="image/webp">
                        <img src="{{ asset('downloads/logo.png') }}" alt="RASA Ebooks" width="76" height="76" decoding="async">
                    </picture>
                </span>
            </a>
            <nav class="main-nav" aria-label="Main navigation">
                <a class="nav-link" href="{{ url('/') }}">Home</a>
                <a class="nav-link" href="{{ url('/books') }}">Browse Ebooks</a>
                <a class="nav-link" href="{{ url('/categories') }}">Categories</a>
                <a class="nav-link" href="{{ url('/authors') }}">Authors</a>
            </nav>
        </div>
    </header>
    <main class="page-shell">
        <section class="error-page-card">
            <div class="eyebrow">HTTP 410 · Gone</div>
            <h1>This publication is no longer available</h1>
            <p>The requested resource has been permanently removed from the RASA Ebooks portal. Explore our active open-access publications below.</p>
            <div class="error-page-actions">
                <a class="button-primary" href="{{ url('/books') }}">Browse Active Ebooks</a>
                <a class="button-outline" href="{{ url('/') }}">Return to Homepage</a>
            </div>
        </section>
    </main>
</body>
</html>
