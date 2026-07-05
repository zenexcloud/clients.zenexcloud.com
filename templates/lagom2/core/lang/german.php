<?php

return [
    'social' => [
        'social_network_acc'            => 'Melden Sie sich mit einem sozialen Netzwerkkonto an',
        'use_your_account'              => 'oder benutzen Sie Ihr Konto',
        'not_member'                    => 'Noch kein Kunde?',
        'fill_form_below'               => 'oder füllen Sie das untenstehende Formular aus',
        'social_network_signup'        => 'Soziales Netzwerkkonto verwenden (optional)',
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
        'already_registered'            => 'Schon bei uns registriert?',
        'sign_in'                       => 'Anmelden',
        'reset_password'                => 'Passwort zurücksetzen',
        'forgot'                        => 'Vergessen?',
        'at_least_pass'                 => 'mindestens 5 Zeichen',
        'security_question'             => 'Sicherheitsfrage',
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
        'available_departments'         => 'Verfügbare Abteilungen',
        'select_file'                   => 'Datei auswählen',
        'no_file_selected'              => 'Keine Datei ausgewählt',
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
        'view_quote'                    => 'Angebot anzeigen',
        'subscribe'                     => 'Abonnieren',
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
        'no_recent_tickets'             => 'Keine Tickets gefunden',
        'no_active_services'            => 'Keine aktiven Dienste gefunden',
        'no_unpaid_invoices'            => 'Keine unbezahlten Rechnungen gefunden',
        'no_recent_news'                => 'Keine aktuellen Nachrichten gefunden',
        'upgrade_not_available'         => 'Upgrade/Downgrade nicht verfügbar', 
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
                'monthly'               => 'mtl.',
                'quarterly'             => 'vj.',
                'semiannually'          => 'hj.',
                'annually'              => 'j.',
                'annually_multi'        => 'j.J.',
                'biennially'            => '2-jährlich',
                'triennially'           => '3-jährlich',
                'period'                => 'Per.',
            ],   
        ],
        'price_save'                    => 'Spare',
        'taxes'                         => 'Steuern',
        'search_domain'                 => 'Domainsuche',
        'try_again'                     => 'Try Again',
        'additional_services'           => 'Zusatzleitungen',
        'start_shopping'                => 'Einkaufen starten',
        'order_placed'                  => 'Bestellung aufgegeben',
        'featured'                      => 'Empfohlen',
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
        'order'                         => 'Bestellen / Mehr erfahren',
    ],

    'generals' => [
        'for'                           => 'For',
        'my_dashboard'                  => 'Mein Dashboard',
        'all_entries'                   => 'Alle Einträge',
        'contact_details'               => 'Kontaktdetails',
        'receive_emails'                => 'Empfangen von E-Mails',
        'menu'                          => 'Menü',
        'enable'                        => 'Aktivieren',
        'add_new'                       => 'Neue hinzufügen',
        "what_new"                      => "Was gibt's Neues",
        "currency"                      => "Währung",
        "clear_filters"                 => "Clear Filters",
        "filters"                       => "Filters",
        "generate"                      => "Generate",
    ],

    'affiliates' => [
        'visitors' => [
            'title'                     => 'Wir tracken die Besucher',
            'desc'                      => "Wir verfolgen die Besucher, die Sie an uns verweisen, mithilfe von Cookies, sodass die von Ihnen geworbenen Benutzer nicht sofort einkaufen müssen, damit Sie Ihre Provision erhalten.",
            'info'                      => 'Die Cookiedauer, nach dem ersten Besuch, beträgt 90 Tage.',
        ],
        'pay_commissions' => [
            'title'                     => 'Wir zahlen Provisionen',
            'desc'                      => 'Wir zahlen Provisionen für jede Anmeldung, die über Ihren benutzerdefinierten Anmeldelink erfolgt.',
            'info'                      => 'Wenn Sie mehr erfahren möchten, bitte',
        ], 
    ],

    'domains' => [
        'domains_selected'              => 'Domain(s) ausgewählt',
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
            'title'                     => 'Finden Sie Ihren Neuen Domainnamen',
            'example_domain'            => 'z.B. MeineWunschAdresse.de',
            'search'                    => 'suchen',
        ],
        'products'  => [
            'title'                     => 'Produkte für alle Geschäftsfelder',
            'product_btn'               => 'Jetzt starten'
        ],
        'latest_news'  => [
            'title'                     => 'News',
            'subtitle'                  => 'Neuigkeiten und Angebote entdecken!',
            'read_more'                 => 'mehr lesen',
        ],
        'testimonials'  => [
            'title'                     => 'Unsere Kunden sagen',
            'subtitle'                  => 'Erfahren Sie, warum uns die Kunden weltweit vertrauen',
        ],
        'features' => [
            'title'                     => 'Unsere Garantien für unsere managed Dienste',
            'subtitle'                  => 'mehr als nur Worte - kundennaher Kontakt und maßgeschneiderte Lösungen',
            'feature-1' => [
                'title'                 => '24/7 Experten Monitoring',
                'desc'                  => 'Überwacht proaktiv und ergreift Maßnahmen bevor Ihr Business beeinträchtigt wird.'
            ],
            'feature-2' => [
                'title'                 => 'Schnell & Zuverlässig',
                'desc'                  => 'Unsere Dienste sind alle auf dem neusten Stand der Technik und arbeiten 24/7 nur für Sie.'
            ],
            'feature-3' => [
                'title'                 => 'Super einfach zu bedienen',
                'desc'                  => 'Nicht nur unsere Webseite, sondern auch die Verwaltungsoberfläche Plesk, zur Verwaltung der managed Hosting Dienste, ist einfach zu bedienen.'
            ],
            'feature-4' => [
                'title'                 => '99,9% Betriebszeit',
                'desc'                  => 'Seit besetehen des Angebots konnten wir immer min. 99,9& Uptime erreichen. Maßgeschneiderte SLAs können wir Ihnen bei Bedarf ebenfalls anbieten.'
            ],
            'feature-5' => [
                'title'                 => 'Sichere Server',
                'desc'                  => 'Durch den Einsatz von aktuellen Patchlevels, IDS und IPS, sowie aktives Monitoring sind all unsere Dienste stets bestens abgesichert.'
            ],
            'feature-6' => [
                'title'                 => 'Support',
                'desc'                  => 'Umfassender Support. Sie haben immer einen persönlichen Ansprechpartner für all Ihre Fragen. Auch eine umfassende Wissensdatenbank steht zur Verfügung.',
            ],
            'feature-7' => [
                'title'                 => 'Hochleistung',
                'desc'                  => 'Sofortige Performance und sofortigen Schutz, ohne dass etwas getan werden muss. Alle Dienste werden mit genügend Reserven betrieben, d.h. keine vollen Server, die am Limit arbeiten.'
            ],
            'feature-8' => [
                'title'                 => 'Content Delivery Network (optional)',
                'desc'                  => 'Beschleunigen Sie Ihre Website, indem Sie sie weltweit verteilen und sie Ihren Besuchern vom nächsten Standort aus bereitstellen, um schnellere Seitenladegeschwindigkeiten zu erzielen, wo immer sie sich befinden.'
            ],
        ],
        'get_started' => [
            'title'                     => 'Werden Sie Kunde bei uns!',
            'subtitle'                  => 'Haben Sie noch Fragen zu unseren Dienstleistungen oder benötigen Sie Hilfe? Kein Problem!',
            'btn_contact_text'          => 'Kontaktieren Sie uns'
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
            'title'                     => 'Erstellen Sie selbst eine professionelle Webseite. Schnell!',
            'desc'                      => 'Einfache Tools für Ihre großen Ideen.',
            'desc_1'                    => 'Starten Sie noch heute Ihre kostenlose Website-Testversion.',
            'btn_pricing_text'          => 'Pläne und Preise anzeigen'
        ],
        'packages' => [
            "features_subtitle"         => 'Jedes Paket enthält diese Funktionen:',
        ],
        'templates' => [
            "show_more"                 => 'zeige mehr Templates',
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
            "title"                     => 'Smart Updates für WordPress',
        ],
    ],
    'footer_extended' => [
        "products"                      => 'Produkte',
        "privacy_policy"                => 'Datenschutzerklärung',
        "footer_desc"                   => 'Treten Sie in Kontakt mit uns!',
        "back_to_top"                   => 'nach oben',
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
        'trial_ends' => 'Der Test endet am:',
    ],
    'ox' => [
        'per_user'                      => 'pro Monat & Postfach',
    ],
    'upgrade' => [
        'max_value'                     => 'Maximaler Wert:'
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