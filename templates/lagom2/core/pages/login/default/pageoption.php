<?php

return [
    'display_name' => 'Default',
    'preview'      => 'thumb.png',
    'settings'     => [
        'showLogo' => [
            'type'  => 'checkbox',
            'name'  => 'showLogo',
            'label' => 'Show Logo',
            'tooltip' => "Choose whether you would like to show your logo above the login box.",
        ],
        'isFullPage' => [
            'type' => 'checkbox',
            'name' => 'isFullPage',
            'label' => 'Hide Navigation & Footer',
            'tooltip' => "Decide whether you would like to hide the Lagom theme navigation and footer."    
        ],
    ]
];