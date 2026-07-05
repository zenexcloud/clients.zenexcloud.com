<?php

return [
    'display_name' => 'Sidebar with News',
    'preview'      => 'thumb.png',
    'variables' => [
        'skipMainHeader' => true,
        'skipMainFooter' => true,
        'skipMainTop' => true,
        'noSocials' => true,
        'isFullPage' => true
    ],
    'settings'     => [
        'sidebarPosition'=> [
            'type'  => 'select',
            'name'  => 'sidebarPosition',
            'label' => 'Sidebar Position',
            'tooltip' => 'This option allows you to choose the position of the sidebar on your login page.',
            'options' => 'Left,Right',    
        ],
    ]
];