<?php

return [
    'social' => [
        'social_network_acc'            => 'سجل دخول استخدام حسابك في التواصل الاجتماعي',
        'use_your_account'              => 'او استخدم حسابك',
        'not_member'                    => 'لاتملك حساب؟',
        'fill_form_below'               => 'او قم بتعبئة النموذج',
        'social_network_signup'        => 'استخدم حسابك في التواصل',
        "facebook"                      => 'الفيسبوك',
        "twitter"                       => 'اكس',
        "linkedin"                      => 'لنكتن',
        "messenger"                     => 'Messenger',
        "xtwitter"                      => 'X (Twitter)',
        "whatsapp"                      => 'WhatsApp',
        "reddit"                        => 'Reddit',
        "pinterest"                     => 'Pinterest',
        "email"                         => 'Email'
    ],

    'login' => [
        'already_registered'            => 'مسجل مسبقا؟',
        'sign_in'                       => 'دخول',
        'reset_password'                => 'استرجاع كلمة المرور',
        'forgot'                        => 'نسيت؟',
        'at_least_pass'                 => 'اقل شي 5 حروف',
        'security_question'             => 'السوال السري',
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
        'available_departments'         => 'الاقسام المتوفرة',
        'select_file'                   => 'اختر الملف',
        'no_file_selected'              => 'لم يتم اختيار ملفات',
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
        'close_ticket'                  => 'Close Ticket',        
        'need_help'                     => 'Need Help? Start Here',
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
        'view_quote'                    => 'مشهادة العرض',
        'subscribe'                     => 'اشترك',
        'invoice' => [
            'bank_transfer_details'     => 'معلومات التحويل البنكي',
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
        'no_recent_tickets'             => 'لايوجد تذاكر',
        'no_active_services'            => 'لايوجد خدمات',
        'no_unpaid_invoices'            => 'لايوجد فواتير',
        'no_recent_news'                => 'لاتوجد اخبار',
        'upgrade_not_available'         => 'الترقية او التخفيض غير متوفرة',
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
                'monthly'               => 'شهري',
                'quarterly'             => 'ربع سنوي',
                'semiannually'          => 'نصف سنوي',
                'annually'              => 'سنوي',
                'annually_multi'        => 'عدة سنوات',
                'biennially'            => 'سنتين',
                'triennially'           => 'ثلاث سنوات',
                'period'                => 'مدة',
            ],   
        ],
        'price_save'                    => 'حفظ',
        'taxes'                         => 'الضرائب',
        'search_domain'                 => 'ابحث عن دومين',
        'try_again'                     => 'حاول مجددا',
        'additional_services'           => 'خدمات اضافية',
        'start_shopping'                => 'ابدا بالتسوق',
        'order_placed'                  => 'تم ارسال الطلب',
        'featured'                      => 'مميزة',
        'change_domains_ipstag'         => 'يرجى التأكد من تغيير النطاقات الخاصة بك IPSTAG بمجرد تقديم هذا الطلب وليس قبل ذلك، وستكون العلامة في البريد الإلكتروني لتأكيد الطلب الخاص بك.',
        'domain_from_cart'              => 'الدومين من العربة',
        'use_own_domain'                => 'تملك دومين؟',
        'servername_example'            => 'مثال: example.com',
        'product_selected'              => 'الخطة المختارة',
        'assign_addons'                 => 'اضافات للدومين',
        'renew_all'                     => 'تجديد الكل',
        'renew_domains'                 => 'تجديد دوميناتك',
        'renew_all_success'             => 'كل االدومينات الان في عربة المشتروات',
        'renew_all_desc'                => 'لديك <b>%s دومين</b>. يمكنك تجديدهم مسبقا لراحة بالك . اضغط زر تجديد الكل لوضعهم في سلة المشتريات.</span>',
        'free_domain_terms' => [
            'title'                     => 'معلومات الدومين المجاني',
            'available_for_cycles'      => 'متوفر للخدمات المختارة',
            'one_type_product'          => 'متوفر مع اول طلب فقط.'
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
        'order'                         => 'طلب / معلومات اكثر',
    ],

    'generals' => [
        'for'                           => 'For',
        'my_dashboard'                  => 'لوحتي',
        'all_entries'                   => 'الكل',
        'contact_details'               => 'معلومات الاتصال',
        'receive_emails'                => 'استقبل بريد',
        'menu'                          => 'القائمة',
        'enable'                        => 'تفعسل',
        'add_new'                       => 'اضافة جديد',
        "what_new"                      => "مالجديد؟",
        "currency"                      => "العمله",
        "clear_filters"                 => "مسح التصفية",
        "filters"                       => "Filters",
        "generate"                      => "Generate",
    ],

    'affiliates' => [
        'visitors' => [
            'title'                     => 'نحن نسجل حركات الزوار',
            'desc'                      => "حن نتتبع الزوار الذين تحيلهم إلينا باستخدام ملفات تعريف الارتباط، لذلك لا يتعين على المستخدمين الذين تحيلهم الشراء على الفور حتى تتلقى عمولتك.",
            'info'                      => 'تستمر ملفات تعريف الارتباط لمدة تصل إلى 90 يومًا بعد الزيارة الأولى.',
        ],
        'pay_commissions' => [
            'title'                     => 'ندفع عمولة',
            'desc'                      => 'ندفع لك عمولة مع كل تسجيل ناجح عن طريق رابطك.',
            'info'                      => 'لمعلومات اكثر',
        ], 
    ],

    'domains' => [
        'domains_selected'              => 'دومين(s) المختار',
        'domains_hosting' => [
            'title'                     => 'اختر خطة الاستضافة لتبدا في بناء موقعك!',
            'desc'                      => 'الدومين <a href="/cart.php">لايوجد خطة استضافه له</a>, اختر احدد الخطط بالضغط علي الزر بالاسفل.',
            'btn_text'                  => 'اضافة خطة استضافة',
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
            'title'                     => 'العثور على نطاق جديد',
            'example_domain'            => 'مثال:exmple.com',
            'search'                    => 'بحث',
        ],
        'products'  => [
            'title'                     => 'منتجات لجميع المشاريع',
            'product_btn'               => 'ابدا هنا'
        ],
        'latest_news'  => [
            'title'                     => 'آخر الاخبار',
            'subtitle'                  => 'تابع آخر عروضنا!',
            'read_more'                 => 'قراءة المزيد',
        ],
        'testimonials'  => [
            'title'                     => 'ماذا قالوا عملائنا',
            'subtitle'                  => 'اعرف اكثر لماذا يثق فينا اكثر من 35000 عميل',
        ],
        'features' => [
            'title'                     => 'ضمناتنا',
            'subtitle'                  => 'اعرف اكثر لماذا يثق فينا اكثر من 35000 عميل',
            'feature-1' => [
                'title'                 => 'دعم محترف على مدار الساعة',
                'desc'                  => 'يراقب وينبهك بشكل استباقي لأي برامج ضارة يتم اكتشافها على موقع الويب الخاص بك.'
            ],
            'feature-2' => [
                'title'                 => 'سريع وموثوق',
                'desc'                  => 'إذا عثر الفحص على أي شيء، فسيقوم SiteLock بإزالة أي برامج ضارة معروفة بأمان تلقائيًا.'
            ],
            'feature-3' => [
                'title'                 => 'سهل الاستخدام للغاية',
                'desc'                  => 'يتحقق تلقائيًا من تطبيقاتك للتأكد من تحديثها وتأمينها ضد نقاط الضعف المعروفة.'
            ],
            'feature-4' => [
                'title'                 => 'ضمان وقت التشغيل بنسبة 100%',
                'desc'                  => 'احصل على الحماية ضد أهم 10 عيوب أمنية في تطبيقات الويب كما تم التعرف عليها من قبل OWASP، مشروع أمان تطبيقات الويب المفتوحة.'
            ],
            'feature-5' => [
                'title'                 => 'خوادم آمنة',
                'desc'                  => 'يحمي جدار حماية تطبيق الويب TrueShield™ موقع الويب الخاص بك من المتسللين والهجمات.'
            ],
            'feature-6' => [
                'title'                 => 'ضمان استعادة الأموال',
                'desc'                  => 'تساعد عمليات الفحص اليومية في اكتشاف البرامج الضارة مبكرًا قبل أن تتاح لمحركات البحث فرصة العثور عليها وإدراج موقعك في القائمة السوداء.',
            ],
            'feature-7' => [
                'title'                 => 'قوة في االاداء',
                'desc'                  => 'يمنحك الإعداد الفوري والمؤتمت بالكامل الحماية فورًا دون الحاجة إلى تثبيت أي شيءl.'
            ],
            'feature-8' => [
                'title'                 => 'شبكة توصيل المحتوى',
                'desc'                  => 'قم بتسريع موقع الويب الخاص بك عن طريق توزيعه عالميًا وتقديمه للزائرين من أقرب موقع للحصول على سرعات تحميل أسرع للصفحات أينما كانوا.'
            ],
        ],
        'get_started' => [
            'title'                     => 'هيا بنا نبدأ!',
            'subtitle'                  => 'Mauris blandit arcu nec tellus lobortis, vitae aliquam lectus varius. Nunc sed magna ac nisi ultrices aliquam a ac turpis. Proin sagittis vel ipsum vitae luctus.',
            'btn_contact_text'          => 'اتصل بنا'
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
            'title'                     => 'نشاء موقع ويب احترافي. سريع!',
            'desc'                      => 'أدوات بسيطة لأفكارك الكبيرة.',
            'desc_1'                    => 'ابدأ تجربتك المجانية لموقع الويب اليوم.',
            'btn_pricing_text'          => 'عرض الخطط والتسعير'
        ],
        'packages' => [
            "features_subtitle"         => 'تتضمن كل حزمة هذه الميزات المذهلة:',
        ],
        'templates' => [
            "show_more"                 => 'عرض المزيد من القوالب',
        ],
    ],
    'cpanelseo' => [
        'banner' => [
            'desc'                      => 'دعنا نتأكد من أن الأشخاص يكتشفون ما يجعل شركتك رائعة من خلال عمليات البحث التي يقومون بها عبر الإنترنت باستخدام cPanel SEO.',
        ],
        'seo_features'              => 'مميزات محركات البحث في السيبانل',
        'seo_who_can'               => 'من يمكنه استخدام cPanel SEO؟',
        'easier_way'                => 'لحسن الحظ، هناك طريقة أسهل:',
        'easier_way_2'              => 'دعنا نتأكد من أن الأشخاص يكتشفون ما يجعل شركتك رائعة من خلال عمليات البحث التي يقومون بها عبر الإنترنت باستخدام cPanel SEO.',
        'btn_pricing_text'          => 'مشاهدة الخطط والاسعار'
    ],
    'wptoolkit' => [
        'smart_updates' => [
            "title"                     => 'التحديث الذكي للورد بريس',
        ],
    ],
    'footer_extended' => [
        "products"                      => 'الخدمات',
        "privacy_policy"                => 'سياسة الخصوصية',
        "footer_desc"                   => 'تواصل معنا',
        "back_to_top"                   => 'العوده للاعلى',
    ],
    'extensions' => [
        "operating_hours"                      => 'ساعات العمل:',
    ],
    'hide_incactive_services' => [
        'services' => [
            'hide'                      => 'اخفي <b>%s</b> الخدمات الغير فعالة',
            'hidden'                    => '<b>%s</b> تم اخفاء الخدمة',
            'hidden_plural'             => '<b>%s</b> تم اخفاء الخدمات'
        ]
    ],
    'restock_notifier' => [
        'be_notified'                   => "سوف يتم تنبيهك!",
        'on_restock'                    => 'اعلمني عند التوفر!'
    ],
    'manage_ssl' => [
        'issued'                        => "اصدرت"
    ],
    'threesixty' => [
        'url'                           => "الرابط",
        'location'                      => 'الموقع'
    ],
    'services' => [
        'trial_ends'                    => 'انتهت الخدمة المجانية في :',
    ],
    'ox' => [
        'per_user'                      => 'للمشترك الواحد',
    ],
    'upgrade' => [
        'max_value'                     => 'اعلى رقم:'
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