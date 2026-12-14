<?php

return [
    'site_name' => env('SEO_SITE_NAME', 'RASA Ebooks'),
    'title_separator' => ' | ',
    'canonical_url' => rtrim((string) env('SEO_CANONICAL_URL', 'https://www.ebooks.rasaedu.org'), '/'),
    'canonical_host' => env('SEO_CANONICAL_HOST', 'www.ebooks.rasaedu.org'),
    'enforce_https_www' => (bool) env('SEO_ENFORCE_HTTPS_WWW', false),

    'default_description' => env(
        'SEO_DEFAULT_DESCRIPTION',
        'Discover peer-reviewed open-access academic ebooks, monographs, and edited volumes from RASA Ebooks—free to read, download, and cite worldwide.'
    ),
    'default_og_image' => env('SEO_DEFAULT_OG_IMAGE', '/downloads/og-default.jpg'),

    'google_site_verification' => env('SEO_GOOGLE_SITE_VERIFICATION', ''),
    'bing_site_verification' => env('SEO_BING_VERIFICATION', ''),
    'ga4_measurement_id' => env('SEO_GA4_MEASUREMENT_ID', ''),

    'catalog_per_page' => 12,
    'sitemap_cache_ttl' => 600,

    'default_categories' => [
        'Art & Architecture' => [
            'slug' => 'art-and-architecture',
            'description' => 'Open-access scholarly books, monographs, and visual culture studies on design, architecture, urbanism, and art history.',
        ],
        'History' => [
            'slug' => 'history',
            'description' => 'Peer-reviewed open-access historical books, archival research, and global histories freely available to read and cite.',
        ],
        'Literature' => [
            'slug' => 'literature',
            'description' => 'Open-access academic books on literature, language, comparative studies, critical theory, and textual scholarship.',
        ],
        'Science' => [
            'slug' => 'science',
            'description' => 'Peer-reviewed open-access scientific books, field research, and interdisciplinary natural science monographs.',
        ],
        'Social Sciences' => [
            'slug' => 'social-sciences',
            'description' => 'Open-access research books covering public policy, sociology, public health, economics, and society.',
        ],
    ],
];
