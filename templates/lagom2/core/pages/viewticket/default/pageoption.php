<?php

return [
    'display_name' => 'Default',
    'preview'      => 'thumb.png',
    'variables' => [
        'page_layout' => 'new'
    ],
    'settings'     => [
        'hideTicketPriority' => [
            'type' => 'checkbox',
            'name' => 'hideTicketPriority',
            'label' => 'Hide Ticket Priority',
            'tooltip' => "When option will be activated 'Priority' select will be hidden from the ticket sidebar."    
        ],
        'collapsedTabs' => [
            'type' => 'checkbox',
            'name' => 'collapsedTabs',
            'label' => 'Enable Collapsible Tabs in Ticket Settings',
            'tooltip' => "Once enabled, elements in 'Ticket Settings' section will be hidden once page is loaded, clicking on specific tab will callapse its body, clicking again on the same tab will allow to hide the body."    
        ],
    ]
];