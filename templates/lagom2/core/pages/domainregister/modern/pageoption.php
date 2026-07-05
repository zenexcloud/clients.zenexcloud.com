<?php

return [
    'display_name' => 'Modern',
    'preview'      => 'thumb.png',
    'variables' => [
        'skipMainBody' => true,
        'skipMainHeader' => true
    ],
    'settings'     => [
        'showFeaturedTLD' => [
            'type' => 'checkbox',
            'name' => 'showFeaturedTLD',
            'default' => '1',
            'label' => 'Show Featured TLDs',
            'tooltip' => "Choose whether you would like to show or hide featured TLDs on this page. Featured TLDs can be configured in Domain Pricing of the WHMCS admin area settings.",
        ],
        'showTLDCategoryFilter' => [
            'type' => 'checkbox',
            'name' => 'showTLDCategoryFilter',
            'default' => '1',
            'label' => 'Show TLDs Category Filter',
            'tooltip' => "Choose whether you would like to show or hide the category filter displayed in the TLD pricing table.",
        ],
        'SearchPrefix' => [
            'type' => 'checkbox',
            'name' => 'SearchPrefix',
            'label' => 'Show WWW Prefix for Domain Search',
            'tooltip' => "Shows a 'www.' prefix hint in front of the domain entry field for clarity. It does not affect validation or search results."
        ]
    ]
];