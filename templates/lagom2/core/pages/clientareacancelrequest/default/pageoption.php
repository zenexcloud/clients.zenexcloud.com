<?php

return [
    'display_name' => 'Default',
    'preview'      => 'thumb.png',
    'settings'     => [
        'hideOptionImmediate' => [
            'type' => 'checkbox',
            'name' => 'hideOptionImmediate',
            'label' => 'Hide Immediate Cancellation',
            'tooltip' => "Enable this setting to remove the 'Immediate' cancellation option"    
        ],
        'hideSidebar' => [
            'type' => 'checkbox',
            'name' => 'hideSidebar',
            'label' => 'Hide Sidebar',
            'tooltip' => "Choose whether you would like to show or hide the content sidebar available on this page."
        ],
    ]
];