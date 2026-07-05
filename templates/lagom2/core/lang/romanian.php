<?php

return [
    'social' => [
        'social_network_acc'            => 'Conectați-vă folosind contul de rețea socială',
        'use_your_account'              => 'sau folosiți contul dvs',
        'not_member'                    => 'Nu aveți încă un cont?',
        'fill_form_below'               => 'sau completați formularul de mai jos',
        'social_network_signup'        => 'Utilizați contul social (opțional)',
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
        'already_registered'            => 'Sunteți deja înregistrat la noi?',
        'sign_in'                       => 'Conectați-vă',
        'reset_password'                => 'Resetează parola',
        'forgot'                        => 'Ați uitat?',
        'at_least_pass'                 => 'cel putin 5 caractere',
        'security_question'             => 'Întrebare de securitate',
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
        'available_departments'         => 'Departamente disponibile',
        'select_file'                   => 'Selectați Fișier',
        'no_file_selected'              => 'Niciun fisier selectat',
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
        'view_quote'                    => 'Vedeți oferta',
        'subscribe'                     => 'Abonați-vă',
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
        'no_recent_tickets'             => 'Nu s-au găsit tichete recente',
        'no_active_services'            => 'Nu s-au găsit servicii active',
        'no_unpaid_invoices'            => 'Nu au fost găsite facturi neplătite',
        'no_recent_news'                => 'Nu au fost găsite știri recente',
        'upgrade_not_available'         => 'Upgrade/Downgrade nu este disponibil',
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
                'monthly'               => 'lună',
                'quarterly'             => 'trimestrial',
                'semiannually'          => 'semestrial',
                'annually'              => 'anual',
                'annually_multi'        => 'ani',
                'biennially'            => 'bianual',
                'triennially'           => 'trienal',
                'period'                => '/',
            ],   
        ],
        'price_save'                    => 'Economisiți',
        'taxes'                         => 'Taxe',
        'search_domain'                 => 'Căutare domeniu',
        'try_again'                     => 'Try Again',
        'additional_services'           => 'Servicii aditionale',
        'start_shopping'                => 'Începeți comanda',
        'order_placed'                  => 'Comandă plasată',
        'featured'                      => 'Recomandat',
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
        'order'                         => 'Comandă / Află mai multe',
    ],

    'generals' => [
        'for'                           => 'For',
        'my_dashboard'                  => 'Panoul meu de control',
        'all_entries'                   => 'Toate înregistrările',
        'contact_details'               => 'Detalii de contact',
        'receive_emails'                => 'Primiți e-mailuri',
        'menu'                          => 'Meniu',
        'enable'                        => 'Activare',
        'add_new'                       => 'Adăugare',
        "what_new"                      => "Ce este nou",
        "currency"                      => "Moneda",
        "clear_filters"                 => "Clear Filters",
        "filters"                       => "Filters",
        "generate"                      => "Generate",
    ],

    'affiliates' => [
        'visitors' => [
            'title'                     => 'Urmărim vizitatorii',
            'desc'                      => "Urmărim vizitatorii la care ne recomandați folosind cookie-uri, astfel încât utilizatorii pe care îi trimiteți către site-ul nostru nu trebuie să cumpere imediat pentru ca dvs. să vă primiți comisionul.",
            'info'                      => 'Cookie-urile sunt valide până la 90 de zile după vizita inițială.',
        ],
        'pay_commissions' => [
            'title'                     => 'Platim comisioane',
            'desc'                      => 'Plătim comisioane pentru fiecare comandă care se efectuează prin linkul dvs. personalizat.',
            'info'                      => 'Dacă doriți să aflați mai multe, vă rugăm',
        ], 
    ],

    'domains' => [
        'domains_selected'              => 'domeniile selectate',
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
            'title'                     => 'Căutați Un Nou Domeniu',
            'example_domain'            => 'ex. exemplu.com',
            'search'                    => 'Căutare',
        ], 
        'products'  => [
            'title'                     => 'Produse pentru toate companiile',
            'product_btn'               => 'Începeți acum'
        ],
        'latest_news'  => [
            'title'                     => 'Începeți acum',
            'subtitle'                  => 'Urmăriți cele mai recente știri și oferte!',
            'read_more'                 => 'Află mai mult',
        ],
        'testimonials'  => [
            'title'                     => 'Ce spun clienții',
            'subtitle'                  => 'Aflați de ce clienți din întreaga lume au încredere în noi',
        ],
        'features' => [
            'title'                     => 'Garantiile noastre',
            'subtitle'                  => 'Learn why we are trusted by over 35,000 clients worldwides',
            'feature-1' => [
                'title'                 => 'Asistență expertă 24/7',
                'desc'                  => 'Monitorizează în mod proactiv și vă alertează cu privire la orice malware detectat pe site-ul dvs.'
            ],
            'feature-2' => [
                'title'                 => 'Rapid și fiabil',
                'desc'                  => 'Dacă o scanare găsește ceva, SiteLock va elimina în siguranță orice malware cunoscut în mod automat.'
            ],
            'feature-3' => [
                'title'                 => 'Super ușor de folosit',
                'desc'                  => 'Verifică automat aplicațiile dvs. pentru a se asigura că sunt actualizate și securizate împotriva vulnerabilităților cunoscute.'
            ],
            'feature-4' => [
                'title'                 => '100% Uptime garantat',
                'desc'                  => 'Obțineți protecție împotriva primelor 10 defecte de securitate a aplicațiilor web, așa cum sunt recunoscute de OWASP (Open Web Application Security Project).'
            ],
            'feature-5' => [
                'title'                 => 'Servere securizate',
                'desc'                  => 'TrueShield™ Web Application Firewall vă protejează site-ul împotriva hackerilor și atacurilor.'
            ],
            'feature-6' => [
                'title'                 => 'Garanție de rambursare a banilor',
                'desc'                  => 'Scanările zilnice ajută la detectarea devreme a programelor malware înainte ca motoarele de căutare să aibă șansa de a-l găsi și de a vă lista site-ul pe lista neagră.',
            ],
            'feature-7' => [
                'title'                 => 'Performanță ridicată',
                'desc'                  => 'Configurarea instantanee și complet automatizată vă oferă protecție imediată, fără nimic de instalat.'
            ],
            'feature-8' => [
                'title'                 => 'Rețeaua de livrare de conținut',
                'desc'                  => 'Accelerați site-ul dvs. distribuindu-l pe o rețea globală și oferindu-l vizitatorilor din cea mai apropiată locație pentru viteze mai mari de încărcare a paginii, oriunde s-ar afla.'
            ],
        ],
        'get_started' => [
            'title'                     => 'Să începem!',
            'subtitle'                  => 'Mauris blandit arcu nec tellus lobortis, vitae aliquam lectus varius. Nunc sed magna ac nisi ultrices aliquam a ac turpis. Proin sagittis vel ipsum vitae luctus.',
            'btn_contact_text'          => 'Contactați-ne'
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
            'title'                     => 'Creați un site web profesional. Rapid!',
            'desc'                      => 'Instrumente simple pentru idei mari.',
            'desc_1'                    => 'Începeți versiunea gratuită a site-ului dvs. astăzi.',
            'btn_pricing_text'          => 'Pachete și Prețuri'
        ],
        'packages' => [
            "features_subtitle"         => 'Fiecare pachet include aceste caracteristici uimitoare:',
        ],
        'templates' => [
            "show_more"                 => 'Afișați mai multe template-uri',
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
            "title"                     => 'Actualizări inteligente pentru WordPress',
        ],
    ],
    'footer_extended' => [
        "products"                      => 'Produse',
        "privacy_policy"                => 'Politica de Confidențialitate',
        "footer_desc"                   => 'Luați legătura cu noi!',
        "back_to_top"                   => 'Înapoi sus',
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