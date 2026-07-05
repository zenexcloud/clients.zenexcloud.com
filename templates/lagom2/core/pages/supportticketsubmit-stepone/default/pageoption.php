<?php

return [
    'display_name' => 'Default',
    'preview'      => 'thumb.png',
    'settings'     => [
        'hideSidebar' => [
            'type' => 'checkbox',
            'name' => 'hideSidebar',
            'label' => 'Hide Sidebar',
            'tooltip' => "Choose whether you would like to show or hide the content sidebar available on this page."    
        ],
        'hideKnowledgebaseSearchbar' => [
            'type' => 'checkbox',
            'name' => 'hideKnowledgebaseSearchbar',
            'label' => 'Hide Knowledgebase Searchbar',
            'tooltip' => "Do not want to show the Knowledgebase search field on the department selection page? Enable this option to hide it."     
        ],
    ]
];