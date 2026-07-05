<?php

return [
    'social' => [
        'social_network_acc'            => 'Acessar usando uma conta de rede social',
        'use_your_account'              => 'ou usar sua conta',
        'not_member'                    => 'Não possui uma conta ainda?',
        'fill_form_below'               => 'ou preencha o formulário abaixo',
        'social_network_signup'        => 'Usar conta da rede social (opcional)',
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
        'already_registered'            => 'Já possui uma conta?',
        'sign_in'                       => 'Acessar',
        'reset_password'                => 'Resetar Senha',
        'forgot'                        => 'Esqueceu a Senha?',
        'at_least_pass'                 => 'ao menos 5 caracteres',
        'security_question'             => 'Questão de Segurança',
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
        'available_departments'         => 'Departamentos Disponíveis',
        'select_file'                   => 'Selecionar Arquivo',
        'no_file_selected'              => 'Nenhum arquivo selecionado',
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
        'view_quote'                    => 'Visualizar Cotação',
        'subscribe'                     => 'Assinar',
        'invoice' => [
            'bank_transfer_details'     => 'Detalhes para Transferência Bancária',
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
        'no_recent_tickets'             => 'Nenhum Ticket Recente',
        'no_active_services'            => 'Nenhum Serviço Ativo',
        'no_unpaid_invoices'            => 'Nenhuma Fatura em Aberto',
        'no_recent_news'                => 'Nenhuma Notícia Recente',
        'upgrade_not_available'         => 'Upgrade/Downgrade não disponível',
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
                'monthly'               => 'mensal',
                'quarterly'             => 'trimestral',
                'semiannually'          => 'semestral',
                'annually'              => 'anual',
                'annually_multi'        => 'anos',
                'biennially'            => 'bianual',
                'triennially'           => 'trianual',
                'period'                => 'período',
            ],
        ],
        'price_save'                    => 'Desconto',
        'taxes'                         => 'Taxas',
        'search_domain'                 => 'Pesquisar domínio',
        'try_again'                     => 'Try Again',
        'additional_services'           => 'Serviços adicionais',
        'start_shopping'                => 'Iniciar Pedido',
        'order_placed'                  => 'Pedido Realizado',
        'featured'                      => 'Destaque',
        'change_domains_ipstag'         => 'Por favor, certifique-se de alterar o IPSTAG do seu domínio apenas depois de realizar este pedido, a tag estará disponível no e-mail de confirmação deste pedido.',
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
        'order'                         => 'Pedido / Saiba Mais',
    ],

    'generals' => [
        'for'                           => 'For',
        'my_dashboard'                  => 'Painel do Cliente',
        'all_entries'                   => 'Todos os Ítens',
        'contact_details'               => 'Detalhes de Contato',
        'receive_emails'                => 'E-mails Recebidos',
        'menu'                          => 'Menu',
        'enable'                        => 'Habilitar',
        'add_new'                       => 'Adicionar Novo',
        "what_new"                      => "O que há de novo?",
        "currency"                      => "Moeda",
        "clear_filters"                 => "Clear Filters",
        "filters"                       => "Filters",
        "generate"                      => "Generate",
    ],

    'affiliates' => [
        'visitors' => [
            'title'                     => 'Nós monitoramos os visitantes',
            'desc'                      => "Nós monitoraremos os visitantes que você nos recomendar usando cookies para que os usuários não tenham que realizar uma compra imediatamente para que você receba sua comissão.",
            'info'                      => 'Os cookies duram até 90 dias após a visita inicial.',
        ],
        'pay_commissions' => [
            'title'                     => 'Nós pagamos comissão',
            'desc'                      => 'Nós pagamos comissão para cada assinatura proveniente do seu link de assinatura personalizado.',
            'info'                      => 'Se desejar receber mais informações, por favor',
        ],
    ],

    'domains' => [
        'domains_selected'              => 'domínio(s) selecionados',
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
            'title'                     => 'Encontre o seu Domínio',
            'example_domain'            => 'Ex.: dominio.com.br',
            'search'                    => 'Pesquisar',
        ],
        'products'  => [
            'title'                     => 'Produtos para Todos os Negócios',
            'product_btn'               => 'Comece Agora'
        ],
        'latest_news'  => [
            'title'                     => 'Últimas Notícias',
            'subtitle'                  => 'Veja nossas últimas notícias e promoções!',
            'read_more'                 => 'Leia Mais',
        ],
        'testimonials'  => [
            'title'                     => 'Depoimentos',
            'subtitle'                  => 'Saiba por que temos a confiança de mais de 35.000 clientes em todo o mundo',
        ],
        'features' => [
            'title'                     => 'Nossas Garantias',
            'subtitle'                  => 'Saiba por que temos a confiança de mais de 35.000 clientes em todo o mundo',
            'feature-1' => [
                'title'                 => 'Suporte Especializado 24/7',
                'desc'                  => 'Monitora proativamente e alerta você sobre qualquer malware detectado em seu site.'
            ],
            'feature-2' => [
                'title'                 => 'Rápido & Confiável',
                'desc'                  => 'Se uma verificação encontrar algo, o SiteLock removerá automaticamente qualquer malware conhecido com segurança.'
            ],
            'feature-3' => [
                'title'                 => 'Super Fácil de Usar',
                'desc'                  => 'Verifica automaticamente seus aplicativos para garantir que estejam atualizados e protegidos contra vulnerabilidades conhecidas.'
            ],
            'feature-4' => [
                'title'                 => 'Garantia de 100% de Uptime',
                'desc'                  => 'Obtenha proteção contra as 10 principais falhas de segurança de aplicativos da Web reconhecidas pelo OWASP, o Open Web Application Security Project.'
            ],
            'feature-5' => [
                'title'                 => 'Servidores Seguros',
                'desc'                  => 'O TrueShield™ Web Application Firewall protege seu site contra hackers e ataques.'
            ],
            'feature-6' => [
                'title'                 => 'Garantia de Reembolso',
                'desc'                  => 'As verificações diárias ajudam a detectar malware antes que os mecanismos de pesquisa tenham a chance de encontrá-lo e colocar seu site na lista negra.',
            ],
            'feature-7' => [
                'title'                 => 'Alta Perfomance',
                'desc'                  => 'A configuração instantânea e totalmente automatizada oferece proteção imediata sem nada para instalar.'
            ],
            'feature-8' => [
                'title'                 => 'Content Delivery Network (CDN)',
                'desc'                  => 'Acelere seu site distribuindo-o globalmente e servindo-o aos seus visitantes do local mais próximo para velocidades de carregamento de página mais rápidas onde quer que estejam.'
            ],
        ],
        'get_started' => [
            'title'                     => 'Vamos Iniciar!',
            'subtitle'                  => 'Mauris blandit arcu nec tellus lobortis, vitae aliquam lectus varius. Nunc sed magna ac nisi ultrices aliquam a ac turpis. Proin sagittis vel ipsum vitae luctus.',
            'btn_contact_text'          => 'Fale Conosco'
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
            'title'                     => 'Construa um site profissional. Rapidamente!',
            'desc'                      => 'Ferramentas simples para suas grandes ideias.',
            'desc_1'                    => 'Inicie seu período de testes grátis hoje.',
            'btn_pricing_text'          => 'Visualizar Planos & Preços'
        ],
        'packages' => [
            "features_subtitle"         => 'Cada Pacote Inclui Estes Incriveis Recursos:',
        ],
        'templates' => [
            "show_more"                 => 'Exibir Mais Templates',
        ]
    ],
    'cpanelseo' => [
        'banner' => [
            'desc'                      => 'Vamos garantir que as pessoas descubram o que torna SUA empresa excelente a partir de suas pesquisas online usando o cPanel SEO.',
        ],
        'seo_features'              => 'Recursos do cPanel SEO',
        'seo_who_can'              => 'Quem pode usar o cPanel SEO?',
        'easier_way'                => 'Felizmente, existe uma maneira mais fácil:',
        'easier_way_2'              => 'vamos garantir que as pessoas estão descobrindo o que torna a SUA empresa excelente a partir de suas pesquisas online usando o cPanel SEO.',
        'btn_pricing_text'          => 'Visualizar Planos & Preços'
    ],
    'wptoolkit' => [
        'smart_updates' => [
            "title"                     => 'Smart Updates para WordPress',
        ],
    ],
    'footer_extended' => [
        "products"                      => 'Produtos',
        "privacy_policy"                => 'Política de Privacidade',
        "footer_desc"                   => 'Entre em contato conosco!',
        "back_to_top"                   => 'Voltar ao topo',
    ],
    'extensions' => [
        "operating_hours"                      => 'Horário de Funcionamento:',
    ],
    'hide_incactive_services' => [
        'services' => [
            'hide'                      => 'Hide <b>%s</b> inactive services',
            'hidden'                    => '<b>%s</b> inactive services has been hidden',
            'hidden_plural'             => '<b>%s</b> inactive services have been hidden'
        ]
    ],
    'restock_notifier' => [
        'be_notified'                   => "Você será informado!",
        'on_restock'                    => 'Informar quando disponível!'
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