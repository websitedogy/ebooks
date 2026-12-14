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
    <title>Page Not Found (404) | RASA Ebooks</title>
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
                <a class="nav-link" href="{{ url('/about') }}">About Us</a>
                <a class="nav-link" href="{{ url('/contact') }}">Contact Us</a>
            </nav>
        </div>
    </header>
    <main class="page-shell">
        <section class="error-page-card">
            <div class="eyebrow">HTTP 404 · Not Found</div>
            <h1>This page or eBook could not be found</h1>
            <p>The page or publication you requested may have been moved, renamed, or is not currently published in the open-access catalog.</p>
            <div class="error-page-actions">
                <a class="button-primary" href="{{ url('/') }}">Return to Homepage</a>
                <a class="button-outline" href="{{ url('/books') }}">Browse All Ebooks</a>
                <a class="button-outline" href="{{ url('/categories') }}">Browse by Subject</a>
                <a class="button-outline" href="{{ url('/authors') }}">Browse Authors</a>
            </div>
        </section>
    </main>
</body>
</html>
