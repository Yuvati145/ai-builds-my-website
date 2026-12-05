<?php

return [
    'gemini' => [
        'key'     => env('GEMINI_API_KEY'),
        'model'   => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'base'    => 'https://generativelanguage.googleapis.com/v1beta',
        'timeout' => 120,
        'ca_bundle' => env('GEMINI_CA_BUNDLE'),
    ],

    'limits' => [
        'link_chars'   => 12000,  // max chars kept per fetched link
        'doc_chars'    => 15000,  // max chars kept per uploaded document
        'max_images_described' => 12,
    ],

    // Whitelisted Google Fonts (all support weights 400/600/700).
    'fonts' => [
        'Playfair Display', 'Lora', 'Fraunces', 'Cormorant Garamond',
        'Poppins', 'Inter', 'Montserrat', 'Outfit', 'Space Grotesk', 'DM Sans',
    ],

    'styles' => ['modern', 'elegant', 'playful', 'bold'],
];
