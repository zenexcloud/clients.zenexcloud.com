<?php

return [

    'ox' => [
        'per_user'                      => 'por usuário',
    ],
	
    'social' => [
        'social_network_acc'            => 'Login usando uma rede social',
        'use_your_account'              => 'ou use a sua conta',
        'not_member'                    => 'Ainda não está registado?',
        'fill_form_below'               => 'ou preencha o seguinte formulário',
        'social_network_signup'        => 'Usar uma rede social (opcional)',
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
        'already_registered'            => 'Já tem uma conta connosco?',
        'sign_in'                       => 'Entrar',
        'reset_password'                => 'Recuperar senha',
        'forgot'                        => 'Esqueceu a senha?',
        'at_least_pass'                 => 'pelo menos 5 caracteres',
        'security_question'             => 'Questão de segurança',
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
        'available_departments'         => 'Departamentos disponiveis',
        'select_file'                   => 'Selecionar ficheiro',
        'no_file_selected'              => 'Nenhum ficheiro selecionado',
        'reply_staff'                   => 'Lagom Equipe de Suporte',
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
        'view_quote'                    => 'Ver orçamento',
        'subscribe'                     => 'Se inscrever',
        'invoice' => [
            'bank_transfer_details'     => 'Detalhes Bancários',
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
        'no_recent_tickets'             => 'Sem tickets recentes encontrados',
        'no_active_services'            => 'Sem tickets activos encontrados',
        'no_unpaid_invoices'            => 'Sem faturas por pagar',
        'no_recent_news'                => 'Sem noticias',
        'upgrade_not_available'         => 'Upgrade/Downgrade não disponivel',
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
                'monthly'               => 'mês',
                'quarterly'             => 'trimestre',
                'semiannually'          => 'semestre',
                'annually'              => 'ano',
                'annually_multi'        => 'anos',
                'biennially'            => 'bi-anual',
                'triennially'           => 'tri-anual',
                'period'                => 'por',
            ],   
        ],
        'price_save'                    => 'Poupança',
        'taxes'                         => 'Taxas',
        'search_domain'                 => 'Procurar dominio',
        'try_again'                     => 'Try Again',
        'additional_services'           => 'Serviços adicionais',
        'start_shopping'                => 'Iniciar compras',
        'order_placed'                  => 'Encomenda colocada',
        'featured'                      => 'Destaque',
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
        'order'                         => 'Encomendar / Ver mais',
    ],

    'generals' => [
        'for'                           => 'For',
        'my_dashboard'                  => 'Dashboard',
        'all_entries'                   => 'Todas as entradas',
        'contact_details'               => 'Contactos',
        'receive_emails'                => 'E-mails recebidos',
        'menu'                          => 'Menu',
        'enable'                        => 'Activar',
        'add_new'                       => 'Adicionar Novo',
        "what_new"                      => "O que há de novo",
        "currency"                      => "Moeda",
        "clear_filters"                 => "Clear Filters",
        "filters"                       => "Filters",
        "generate"                      => "Generate",
        
    ],

    'affiliates' => [
        'visitors' => [
            'title'                     => 'Visita inicial',
            'desc'                      => "Ao referir um cliente hoje, o cliente não necessita de efectuar a compra para que receba a sua comissão.",
            'info'                      => 'O cliente tem 90 dias para o fazer apartir da primeira visita ao site com o seu link personalizado de revendedor.',
        ],
        'pay_commissions' => [
            'title'                     => 'Receba as suas comissões',
            'desc'                      => 'Nos pagamos comissões por cada compra de um cliente seu através do link de inscrição personalizado.',
            'info'                      => 'Se pretender saber mais, por favor',
        ], 
    ],

    'domains' => [
        'domains_selected'              => 'dominio(s) selecionados',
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
            'title'                     => 'Encontre O Seu Novo Domínio',
            'example_domain'            => 'ex. exemplo.com',
            'search'                    => 'Pesquisar',
        ],
        'products'  => [
            'title'                     => 'Produtos para todas as Empresas',
            'product_btn'               => 'Começar Agora'
        ],
        'latest_news'  => [
            'title'                     => 'Últimas Notícias',
            'subtitle'                  => 'Confira nossas últimas novidades e ofertas!',
            'read_more'                 => 'Ler Mais',
        ],
        'testimonials'  => [
            'title'                     => 'Nossos clientes dizem',
            'subtitle'                  => 'Saiba por que somos confiados por mais de 35.000 clientes em todo o mundo',
        ],
        'features' => [
            'title'                     => 'Nossas Garantias',
            'subtitle'                  => 'Saiba por que somos confiados por mais de 35.000 clientes em todo o mundo',
            'feature-1' => [
                'title'                 => 'Suporte 24/7',
                'desc'                  => 'Monitorize e alerta proativamente sobre qualquer malware que seja detetado no seu website.'
            ],
            'feature-2' => [
                'title'                 => 'Rápido e Confiável',
                'desc'                  => 'Se uma varredura encontrar algo, o SiteLock removerá com segurança qualquer malware conhecido automaticamente.'
            ],
            'feature-3' => [
                'title'                 => 'Super Fácil de Usar',
                'desc'                  => 'Verifica automaticamente seus aplicativos para garantir que estejam actualizados e protegidos contra vulnerabilidades conhecidas.'
            ],
            'feature-4' => [
                'title'                 => '100% Uptime Garantido',
                'desc'                  => 'Obtenha proteção contra as 10 principais falhas de segurança de aplicativos da web, conforme reconhecido pelo OWASP, o Open Web Application Security Project.'
            ],
            'feature-5' => [
                'title'                 => 'Servidores Seguros',
                'desc'                  => 'O TrueShield ™ Web Application Firewall protege seu site contra hackers e ataques.'
            ],
            'feature-6' => [
                'title'                 => 'Garantia de devolução de dinheiro',
                'desc'                  => 'Varreduras diárias ajudam a detectar malware antes que os mecanismos de pesquisa tenham a chance de localizá-lo e colocar seu site na lista negra.',
            ],
            'feature-7' => [
                'title'                 => 'Alta Performance',
                'desc'                  => 'A configuração instantânea e totalmente automatizada oferece proteção imediata, sem nada para instalar.'
            ],
            'feature-8' => [
                'title'                 => 'Rede de distribuição de Conteúdo',
                'desc'                  => 'Acelere o seu site distribuindo-o globalmente e exibindo-o aos visitantes do local mais próximo para velocidades de carregamento de página mais rápidas, onde quer que estejam.'
            ],
        ],
        'get_started' => [
            'title'                     => 'Vamos Começar!',
            'subtitle'                  => 'Mauris blandit arcu nec tellus lobortis, vitae aliquam lectus varius. Nunc sed magna ac nisi ultrices aliquam a ac turpis. Proin sagittis vel ipsum vitae luctus.',
            'btn_contact_text'          => 'Contacte-nos'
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
            'title'                     => 'Crie um site profissional. Rápido!',
            'desc'                      => 'Ferramentas simples para suas grandes ideias.',
            'desc_1'                    => 'Comece seu teste gratuito hoje.',
            'btn_pricing_text'          => 'Ver Planos e Preços'
        ],
        'packages' => [
            "features_subtitle"         => 'Cada pacote inclui estes recursos surpreendentes:',
        ],
        'templates' => [
            "show_more"                 => 'Mostrar mais modelos',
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
            "title"                     => 'Actualizações inteligentes para WordPress',
        ],
    ],
    'footer_extended' => [
        "products"                      => 'Produtos',
        "privacy_policy"                => 'Política de Privacidade',
        "footer_desc"                   => 'Entre em Contacto',
        "back_to_top"                   => 'Voltar ao Topo',
    ],
    'extensions' => [
        "operating_hours"               => 'Horas de Funcionamento:',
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