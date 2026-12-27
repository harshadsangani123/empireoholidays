<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Canonical Domain
    |--------------------------------------------------------------------------
    |
    | Used for canonical URLs, share images, the sitemap and structured data.
    | It is deliberately independent of APP_URL, so a staging or wrongly
    | configured environment never publishes a different domain.
    |
    */

    'domain' => 'https://www.empireoholidays.com',

    'site_name' => 'Empireo Holidays',

    // 1200x630 image used when a page has no image of its own.
    'default_image' => '/images/empireo-holidays-share.jpg',

    'logo' => '/images/empireo-holidays-share.jpg',

    'description_length' => 155,

    /*
    |--------------------------------------------------------------------------
    | Page Defaults
    |--------------------------------------------------------------------------
    |
    | Used when the matching CMS page has no meta_title / meta_description.
    |
    */

    'pages' => [
        'home' => [
            'title' => 'Honeymoon, Family & Group Tour Packages | Empireo Holidays',
            'description' => 'Plan honeymoon, family and group tours across India and abroad with Empireo Holidays. Get a free quote on WhatsApp.',
        ],
        'about' => [
            'title' => 'About Us | Empireo Holidays',
            'description' => 'Learn about Empireo Holidays, a travel company planning domestic and international holidays around your preferences.',
        ],
        'international' => [
            'title' => 'International Tour Packages | Empireo Holidays',
            'description' => 'Browse international tour packages from Empireo Holidays for couples, families and groups, and send an inquiry for the trip you like.',
        ],
        'domestic' => [
            'title' => 'India Tour Packages | Empireo Holidays',
            'description' => 'Browse domestic tour packages across India from Empireo Holidays for couples, families and groups, and send an inquiry for your trip.',
        ],
        'contact' => [
            'title' => 'Contact Us | Empireo Holidays',
            'description' => 'Contact Empireo Holidays by phone, email or WhatsApp to plan your next domestic or international holiday.',
        ],
    ],

];
