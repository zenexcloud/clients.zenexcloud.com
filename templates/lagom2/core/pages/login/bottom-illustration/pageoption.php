<?php

return [
    'display_name' => 'Bottom Illustration',
    'preview'      => 'thumb.png',
    'variables' => [
        'skipMainHeader' => true,
        'skipMainFooter' => true,
        'skipMainTop' => true,
        'noSocials' => true,
        'isFullPage' => true
    ],
    'settings'     => [
        'bottomIllustration'=> [
            'type'  => 'select',
            'name'  => 'bottomIllustration',
            'label' => 'Choose Bottom Illustration',
            'tooltip' => 'Choose the image you want to use.',
            'options' => 'Illustration 1, Illustration 2',    
        ],
    ]
];