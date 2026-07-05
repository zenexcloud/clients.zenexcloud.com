<?php

return [
    'social' => [
        'social_network_acc'            => 'Login met je social media account',
        'use_your_account'              => 'of gebruik je account',
        'not_member'                    => 'Nog geen klant?',
        'fill_form_below'               => 'of vul het onderstaande formulier in',
        'social_network_signup'        => 'Gebruik je social media account (optioneel)',
        "facebook"                      => 'Facebook',
        "twitter"                       => 'Twitter',
        "linkedin"                      => 'LinkedIn',
        "messenger"                     => 'Messenger',
        "xtwitter"                      => 'X (Twitter)',
        "whatsapp"                      => 'WhatsApp',
        "reddit"                        => 'Reddit',
        "pinterest"                     => 'Pinterest',
        "email"                         => 'Email'
    ],

    'login' => [
        'already_registered'            => 'Ben je al klant van ons?',
        'sign_in'                       => 'Login',
        'reset_password'                => 'reset je wachtwoord',
        'forgot'                        => 'Vergeten?',
        'at_least_pass'                 => 'tenminste 5 karakters',
        'security_question'             => 'Veiligheidsvraag',
    ],
    'time' => [
        'ago'                           => '{x} ago',
        'just_now'                      => 'Just now',
        'day'                           => 'Day',
        'days'                          => 'Days',
        'hour'                          => 'Hour',
        'hours'                         => 'Hours',
        'minute'                        => 'Minute',
        'minutes'                       => 'Minutes',
        'seconds'                       => 'Seconds',
        'hours_short'                   => 'Hrs',
        'minutes_short'                 => 'Min',
        'seconds_short'                 => 'Sec',
    ],
    'support' => [
        'available_departments'         => 'Beschikbare afdelingen',
        'select_file'                   => 'Selecteer bestand',
        'no_file_selected'              => 'Geen bestand geselecteerd',
        'support_ticket_send'           => 'Send Message',
        'cc_recipients_tab' => [
            'desc'                      => 'Add email addresses to <strong>send a copy of all ticket replies</strong> to additional recipients. This is useful for keeping team members or third parties informed throughout the conversation.',
            'add_recipients'            => 'Add CC Recipient',
            'modal_desc'                => '<strong>Are you sure you want to remove this CC recipient from the ticket?</strong> They will no longer receive updates or replies related to this conversation.',
            'no_data'                   => 'No additional recipients have been added to this ticket.',
            'placeholder'               => 'Enter email address to add as CC',
        ],
        'attachements_tab' => [
            'desc'                      => 'This tab displays <strong>all file attachments added throughout the support ticket</strong> thread. You can view and download any files shared during the conversation from this section.',
            'add'                       => 'Add Attachments...',
            'no_data'                   => 'No attachments have been added to this ticket yet.',
        ],
        'additional_tab' => [
            'desc'                      => 'This tab displays all <strong>additional information</strong> you provided when submitting the ticket. These details help our support team better understand your request and assist you more efficiently.',
        ],
        'ticket_details'                => 'Ticket Details',
        'ticket_messages'               => 'Ticket Messages',
        'ticket_settings'               => 'Ticket Settings',
        'close_ticket'                  => 'Close Ticket',        'need_help'                     => 'Need Help? Start Here',
        'choose_support_department'     => 'Choose a Support Department',
        'open_ticket' => [
            'ticket_creator'            => 'Ticket Creator',
            'ticket_department'         => 'Ticket Department',
            'related_product'           => 'Related Product',
        ],
        'close_ticket_modal' => [
            'modal_title'               => 'Close Support Ticket',
            'modal_desc'                => '<strong class="font-weight-medium">Are you sure you want to close this ticket?</strong> You will no longer receive replies unless the ticket is reopened.',
            'modal_info'                => 'This action can be reversed by reopening the ticket later if needed.',
        ],
        'kb_search_sidebar' => [
            'desc'                      => 'Suggestions will appear as you type your ticket message.',
            'placeholder'               => 'Search in knowledgebase...',
            'no_data_desc'              => 'Make sure you have entered the correct phrase and that it contains no typos',
        ],
        'continue_editing'              => 'Continue Editing',
    ],

    'billing' => [
        'view_quote'                    => 'Bekijk offerte',
        'subscribe'                     => 'Abonneren',
        'invoice' => [
            'bank_transfer_details'     => 'Bank Transfer Details',
        ],
    ],
        
    'darkmode' => [
        'enable'                        => 'Switch to Dark Mode',
        'disable'                       => 'Switch to Light Mode',
    ],

    'sensitive_data' => [
        'tooltip'                       => 'Sensitive Data </br> assigned to this ticket',
    ],

    'promocode' => [
        'header_label'                  =>'Promo code has been applied to your session!',
        'header_tooltip'                =>'The promo code has been added to your cart and will be applied to the eligible product at checkout.',
    ],

    'nodata' => [
        'no_recent_tickets'             => 'Geen recente tickets gevonden',
        'no_active_services'            => 'Geen actieve services gevonden',
        'no_unpaid_invoices'            => 'Geen onbetaalde facturen gevonden',
        'no_recent_news'                => 'Geen recent nieuws gevonden',
        'upgrade_not_available'         => 'Upgrade/downgrade is niet beschikbaar',
        'no_articles_found'             => 'No matching articles found',
        'no_articles_found_message'     => 'Check your spelling or try using different keywords',
    ],

    'no_data_table' => [
        'search' => [
            'products' => [
                'title'       => 'No Products & Services Found',
            ],
            'domains' => [
                'title'       => 'No Domains Found',
            ],
            'invoices' => [
                'title'       => 'No Invoices Found',
            ],
            'tickets' => [
                'title'       => 'No Tickets Found',
            ],
            'emails' => [
                'title'       => 'No E-Mails Found',
            ],
            'description' => 'Nothing matches the applied criteria. Try adjusting the filters.',
        ],
        'filtered' => [
            'products' => [
                'description' => 'You do not have any active products.',
            ],
            'domains' => [
                'description' => 'You do not have any registered domains.',
            ],
            'invoices' => [
                'description' => 'You do not have any invoices to pay',
            ],
            'tickets' => [
                'description' => 'You do not have any ticket.',
            ],
            'emails' => [
                'description' => 'You do not have any emails.',
            ],
        ],
        'empty' => [
            'products' => [
                'description' => 'It appears you do not have any products/services with us yet.',
            ],
            'invoices' => [
                'description' => 'You do not have any invoices to pay.',
            ],
            'tickets' => [
                'description' => 'You do not have any tictket.',
            ],
            'emails' => [
                'description' => 'You do not have any emails.',
            ],
        ],
    ],

    'order' =>  [
        'period' => [
            'short' => [
                'monthly'               => 'maand',
                'quarterly'             => 'kwartaal',
                'semiannually'          => 'halfjaar',
                'annually'              => 'jaar',
                'annually_multi'        => 'jaren',
                'biennially'            => 'twee jaar',
                'triennially'           => 'drie jaar',
                'period'                => 'per',
            ],
        ],
        'price_save'                    => 'Bespaar',
        'taxes'                         => 'Belasting',
        'search_domain'                 => 'Search domain',
        'try_again'                     => 'Try Again',
        'additional_services'           => 'Extra services',
        'start_shopping'                => 'Nu bestellen',
        'order_placed'                  => 'Bestelling geplaatst',
        'featured'                      => 'Uitgelicht',
        'change_domains_ipstag'         => 'Please ensure that you change your domains IPSTAG once you have placed this order and not before, the tag will be in your order confirmation email.',
        'domain_from_cart'              => 'Domain From Cart',
        'use_own_domain'                => 'Use Own Domain',
        'servername_example'            => 'servername.example.com',
        'product_selected'              => 'Selected Product',
        'assign_addons'                 => 'Assign Addons to the Domain',
        'renew_all'                     => 'Renew All',
        'renew_domains'                 => 'Renew Your Domains',
        'renew_all_success'             => 'All Domains Have Been Added to the Cart',
        'renew_all_desc'                => 'You have <b>%s domains up for renewal</b>. Renew them all at once to ensure continuous service and avoid interruptions. Click button to add them to the cart.</span>',
        'free_domain_terms' => [
            'title'                     => 'Free Domain Registration Details',
            'available_for_cycles'      => 'Available for selected product billing cycles',
            'one_type_product'          => 'Available only with the first product of this category in your order.'
        ],
        'beforeRenewLimit'              => 'Before renew limit days',
        'include_vat'                    => '(inc. VAT)',
        'exclude_vat'                    => '(ex. VAT)',
        'place_order'                    => 'Place Order',
        'configuration_summary'         => 'Configuration Summary',
        'configuration_total_due'       => 'Configuration Total Due Today',
        'clear_cart_modal' => [
            'title'                     => 'Clear Cart',
            'desc'                      => 'You are about to remove <b>all products</b> from your cart. Are you sure you want to continue? Please note that <b>this action cannot be undone.</b>',
        ],
        'remove_item_modal' => [
            'title'                     => 'Remove Product',
            'desc'                      => 'Are you sure you want to remove selected product from your cart? Please note that this <b>action cannot be undone.</b>',
        ],
        'promocode_removed'             => 'The promotion code has been removed. Your order total has been updated.'
    ],

    'market_connect' => [
        'order'                         => 'Bestel / meer informatie',
    ],

    'generals' => [
        'for'                           => 'For',
        'my_dashboard'                  => 'Mijn dashboard',
        'all_entries'                   => 'Alles',
        'contact_details'               => 'Contact gegevens',
        'receive_emails'                => 'Ontvang onze nieuwsbrief',
        'menu'                          => 'Menu',
        'enable'                        => 'Inschakelen',
        'add_new'                       => 'Add New',
        "what_new"                      => "What's new",
        "currency"                      => "Currency",
        "clear_filters"                 => "Clear Filters",
        "filters"                       => "Filters",
        "generate"                      => "Generate",
    ],

    'affiliates' => [
        'visitors' => [
            'title'                     => 'We track the visitors',
            'desc'                      => "We track the visitors you refer to us using cookies, so users you refer don't have to purchase instantly for you to receive your commission.",
            'info'                      => 'Cookies last for up to 90 days following the initial visit.',
        ],
        'pay_commissions' => [
            'title'                     => 'We pay commissions',
            'desc'                      => 'We pay commissions for every signup that comes via your custom signup link.',
            'info'                      => 'If you would like to find out more, please',
        ], 
    ],

    'domains' => [
        'domains_selected'              => 'domain(s) selected',
        'domains_hosting' => [
            'title'                     => 'Assign hosting package to start building your website with few simple steps!',
            'desc'                      => 'Domain name has <a href="/cart.php">no hosting assigned</a>, click below button to quickly assign hosting package.',
            'btn_text'                  => 'Add Hosting Package',
        ],
        'domains_go_to'                  => 'Go to:',
        'ai_search'  => [
            'title'                     => 'Find your domain:',
            'ai-tab-title'              => 'AI Generator',
            'classic-tab-title'         => 'Classic Search',
            'no_data_title'             => 'We couldn’t find any suggestions this time',
            'no_data_description'       => 'Try rephrasing your search or using different words to see more results',
            'reset_search'              => 'Reset Search',
            'input_placeholder'         => 'e.g. Hosting for small businesses',
        ],
    ],

    'homepage' => [
        'find_domain'  => [
            'title'                     => 'Vind Je Nieuwe Domeinnaam',
            'example_domain'            => 'Typ hier je gewenste domeinnaam',
            'search'                    => 'Search',
        ],
        'products'  => [
            'title'                     => 'Products For All Businesses',
            'product_btn'               => 'Get Started Now'
        ],
        'latest_news'  => [
            'title'                     => 'Latest News',
            'subtitle'                  => 'Check our latest news and offers!',
            'read_more'                 => 'Read More',
        ],
        'testimonials'  => [
            'title'                     => 'Our Customers Say',
            'subtitle'                  => 'Learn why we are trusted by over 35,000 clients worldwides',
        ],
        'features' => [
            'title'                     => 'Our Guarantees',
            'subtitle'                  => 'Learn why we are trusted by over 35,000 clients worldwides',
            'feature-1' => [
                'title'                 => '24/7 Expert Support',
                'desc'                  => 'Proactively monitors for and alerts you about any malware that is detected on your website.'
            ],
            'feature-2' => [
                'title'                 => 'Fast & Reliable',
                'desc'                  => 'If a scan finds anything, SiteLock will safely remove any known malware automatically.'
            ],
            'feature-3' => [
                'title'                 => 'Super Easy to Use',
                'desc'                  => 'Automatically checks your applications to ensure they are up-to-date and secured against known vulnerabilities.'
            ],
            'feature-4' => [
                'title'                 => '100% Uptime Guaranteed',
                'desc'                  => 'Get protection against the top 10 web app security flaws as recognised by OWASP, the Open Web Application Security Project.'
            ],
            'feature-5' => [
                'title'                 => 'Secure Servers',
                'desc'                  => 'The TrueShield™ Web Application Firewall protects your website against hackers and attacks.'
            ],
            'feature-6' => [
                'title'                 => 'Money-back Guarantee',
                'desc'                  => 'Daily scans help detect malware early before search engines have a chance to find it and blacklist your site.',
            ],
            'feature-7' => [
                'title'                 => 'High Performance',
                'desc'                  => 'Instant and fully automated setup gives you protection immediately without anything to install.'
            ],
            'feature-8' => [
                'title'                 => 'Content Delivery Network',
                'desc'                  => 'Speed up your website by distributing it globally and serving it to your visitors from the closest location for faster page load speeds wherever they are.'
            ],
        ],
        'get_started' => [
            'title'                     => 'Let’s Get Started!',
            'subtitle'                  => 'Mauris blandit arcu nec tellus lobortis, vitae aliquam lectus varius. Nunc sed magna ac nisi ultrices aliquam a ac turpis. Proin sagittis vel ipsum vitae luctus.',
            'btn_contact_text'          => 'Contact Us'
        ]
    ],
    'sslCertificates' => [
        'packages' => [
            'dv' => [
                "description"           => 'Domain validation only. Issued in minutes. Ideal for blogs, social media & personal websites.',
            ],
            'ov' => [
                "description"           => 'Basic identity verification. Ideal for small business websites and pages accepting sensitive information.',
            ],
            'ev' => [
                "description"           => 'Full identity verification. Ideal for Business & Ecommerce sites looking to provide maximum visitor confidence.',
            ],
        ],
    ],
    'sitebuilder' => [
        'banner' => [
            'title'                     => 'Build a professional website. Fast!',
            'desc'                      => 'Simple tools for your big ideas.',
            'desc_1'                    => 'Start your free website trial today.',
            'btn_pricing_text'          => 'View Plans & Pricing'
        ],
        'packages' => [
            "features_subtitle"         => 'Every Package Includes These Amazing Features:',
        ],
        'templates' => [
            "show_more"                 => 'Show More Templates',
        ]
    ],
    'cpanelseo' => [
        'banner' => [
            'desc'                      => 'Let us ensure that people are finding out what makes YOUR company great from their searches online using cPanel SEO.',
        ],
        'seo_features'              => 'cPanel SEO Features',
        'seo_who_can'              => 'Who Can Use cPanel SEO?',
        'easier_way'                => 'Luckily, there is an easier way:',
        'easier_way_2'              => 'let us ensure that people are finding out what makes YOUR company great from their searches online using cPanel SEO.',
        'btn_pricing_text'          => 'View Plans & Pricing'
    ],    
    'wptoolkit' => [
        'smart_updates' => [
            "title"                     => 'Smart Updates For WordPress',
        ],
    ],
    'footer_extended' => [
        "products"                      => 'Products',
        "privacy_policy"                => 'Privacy Policy',
        "footer_desc"                   => 'Get in touch with us!',
        "back_to_top"                   => 'Back to top',
    ],
    'extensions' => [
        "operating_hours"                      => 'Operating Hours:',
    ],
    'hide_incactive_services' => [
        'services' => [
            'hide'                      => 'Hide <b>%s</b> inactive services',
            'hidden'                    => '<b>%s</b> inactive services has been hidden',
            'hidden_plural'             => '<b>%s</b> inactive services have been hidden'
        ]
    ],
    'restock_notifier' => [
        'be_notified'                   => "You'll be notified!",
        'on_restock'                    => 'Notify on restock!'
    ],
    'manage_ssl' => [
        'issued'                        => "Issued"
    ],
    'threesixty' => [
        'url'                           => "URL",
        'location'                      => 'Location'
    ],
    'services' => [
        'trial_ends'                    => 'Trial Ends at:',
    ],
    'ox' => [
        'per_user'                      => 'per user',
    ],
    'upgrade' => [
        'max_value'                     => 'Max Value:'
    ],
    'hide_incactive_tickets' => [
        'tickets' => [
            'hide'                      => 'Hide <b>%s</b> inactive tickets',
            'hidden'                    => '<b>%s</b> inactive ticket has been hidden',
            'hidden_plural'             => '<b>%s</b> inactive tickets have been hidden'
        ]
    ],
    'contact_form' => [
        'success_message_desc'          => 'We’ve received it and our team will get back to you as soon as possible',
        'send_again'                    => 'Send Another Message'
    ],
    'cancellation' => [
        'details'                       => 'Cancellation Details',
        'chosen_product'                => 'Chosen Product',
        'reason'                        => 'Describe the reason for the cancellation',
        'associated_domain'             => 'Associated Domain Cancellation',
        'domain_desc'                   => 'You also have an active domain registration for the domain associated with this product.  </br> This domain is due to renew on %s at a cost of %s for %s Year/s.',
        'domainconfirm_label'           => "I confirm that I want to cancel the renewal of the associated domain as well.",
        'domainconfirm_note'            => 'The domain will be canceled and will expire at the end of the current registration.'
    ],
    'network_status' => [
        'all_entries_excl_resolved'     => 'All Entries excl. Resolved'
    ]
];