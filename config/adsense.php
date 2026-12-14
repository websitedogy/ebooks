<?php

return [
    'enabled' => filter_var(env('ADSENSE_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'publisher_id' => env('ADSENSE_PUBLISHER_ID', ''),
    'auto_ads_enabled' => filter_var(env('ADSENSE_AUTO_ADS_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    'slots' => [
        'home_top' => env('ADSENSE_HOME_TOP_SLOT', ''),
        'home_middle' => env('ADSENSE_HOME_MIDDLE_SLOT', ''),
        'home_bottom' => env('ADSENSE_HOME_BOTTOM_SLOT', ''),
        'listing_top' => env('ADSENSE_LISTING_SLOT', ''),
        'listing_inline' => env('ADSENSE_LISTING_INLINE_SLOT', ''),
        'listing_sidebar' => env('ADSENSE_SIDEBAR_SLOT', ''),
        'detail_in_content' => env('ADSENSE_DETAIL_SLOT', ''),
        'detail_related' => env('ADSENSE_DETAIL_RELATED_SLOT', ''),
        'category_inline' => env('ADSENSE_CATEGORY_SLOT', ''),
        'category_sidebar' => env('ADSENSE_CATEGORY_SIDEBAR_SLOT', ''),
    ],
];
