<?php

/*
 * ******************************************
  RS Studio Menu Hooks
  1. Namespaces
  2. Primary Navbar
  3. Secondary Navbar
  4. Footer
  5. Functions
    5.1. Get Display Rule
    5.2. Generate Menu
  6. Additional Navbar Hooks  
 * ******************************************
 */


/*
 * ******************************************
   1. Namespaces
 * ******************************************
 */

use RSThemes\Helpers\StringConverter;
use RSThemes\Helpers\Lang as RsLang;
use RSThemes\Helpers\AddonHelper;
use RSThemes\Models\Display;
use RSThemes\Models\Icon;
use RSThemes\Models\Menu as RsMenu;
use RSThemes\Models\DisplayRule;
use RSThemes\Models\Page;
use RSThemes\Processors\MenuProcessor;
use RSThemes\Template\Layout\MainMenuLayout;
use RSThemes\Template\Template;
use WHMCS\Product\Group as ProductGroup;
use WHMCS\Database\Capsule;
use WHMCS\MarketConnect\Service;
use WHMCS\View\Menu\Item as MenuItem;
use RSThemes\Models\Settings;
use RSThemes\Models\HtmlCache;

/*
 * ******************************************
   2. Primary Navbar
 * ******************************************
*/

function searchTemplateFile($filename){
    $filenameToTemplateFile = [
        "cart"=> [
            "template" => "viewcart",
            "specified" => [
                ["template"=>"domainregister","rule"=>["a"=>"add","domain"=>"register"]],
                ["template"=>"domaintransfer","rule"=>["a"=>"add","domain"=>"transfer"]],
                ["template"=>"complete","rule"=>["a"=>"complete"]],
                ["template"=>"configuredomains","rule"=>["a"=>"confdomains"]],
                ["template"=>"fraudcheck","rule"=>["a"=>"fraudcheck"]],
                ["template"=>"configureproduct","rule"=>["a"=>"confproduct"]],
                ["template"=>"addons","rule"=>["gid"=>"addons"]],
            ]
        ],
        "register"=> [
            "template" => "clientregister"
        ],
        "submitticket"=> [
            "template" => "supportticketsubmit-stepone",
            "specified" => [
                ["template"=>"supportticketsubmit-steptwo","rule"=>["step"=>"2"]],
                ["template"=>"supportticketsubmit-confirm","rule"=>["step"=>"3"]],
                ["template"=>"supportticketsubmit-confirm","rule"=>["step"=>"4"]],
            ]
        ],
        "supporttickets"=> [
            "template" => "supportticketslist"
        ]
    ];
    if(!isset($filenameToTemplateFile[$filename])) {
        return $filename;
    }
    $pageName = $filenameToTemplateFile[$filename]['template'];
    if(isset($filenameToTemplateFile[$filename]['specified'])) {
        foreach ($filenameToTemplateFile[$filename]['specified'] as $templateVerify) {
            foreach ($templateVerify['rule'] as $get => $name) {
                if (isset($_GET[$get]) && $_GET[$get] == $name) {
                    if (array_key_last($templateVerify['rule']) == $get) {
                        $pageName = $templateVerify['template'];
                    }
                } else
                    break;
            }
        }
    }
    return $pageName;
}

function lagomMenuLoader()
{
    global $smarty;
    $vars = $smarty->getTemplateVars();
    \RSThemes\Helpers\GetHomeVars::getCurrentUrl($vars); //PreCache
    $pageName = $vars['templatefile'];

    global $pageFileName;
    if (isset($pageFileName) && "custom_page_template.php" == $pageFileName && isset($_GET['cmsid'])) {
        $page = Page::where('id', $_GET['cmsid'])->first();
        $pageName = $page->name;
        $pageWebsite = $page;
    } else {
        if (!isset($vars['templatefile'])) {
            $pageName = searchTemplateFile($vars['filename']);
        }
        if ($pageName === 'lagompage') {
            $pageFileName = $vars['filename'] . '.php';
            foreach (Page::all() as $page) {
                if ($page->custom_page && isset($page->settings['filename']) && $page->settings['filename'] == $pageFileName) {
                    $pageName = $page->name;
                    $pageWebsite = $page;
                }
            }
        }else{
            $pageTemp = Page::where('name', $pageName)->first();
            if($pageTemp){
                $pageWebsite = $pageTemp;
            }
        }
        if ($pageName === 'lagompage') {
            exit;
        } else if ($pageName == "error/page-not-found") {
            $activeDisplay = \RSThemes\Models\Display::where('active', true)->value('name');
            if ($activeDisplay == 'CMS') {
                foreach (\RSThemes\Models\Page::all() as $page) {
                    if ($page->custom_page && $page->url == "404") {
                        $pageName = $page->name;
                        $pageWebsite = $page;
                        break;
                    }
                }
            }
        }
    }
    $customMenu = false;
    if (isset($page)) {
        if($page->display_type == "website") {
            if ($page->type == "promo" && isset($page->settings) && isset($page->settings['promo']) && isset($page->settings['promo']['promotionNavType'])) {
                $promoData = $page->settings['promo'];
                $customMenu = $promoData['promotionNavType'];
                if ($customMenu == "Only Logo")
                    return;
            }
        }
    }
    $rule = getDisplayRule($pageName, (($customMenu) ? $customMenu : ((isset($vars['isOnePageOrder']) || (isset($_GET['m']) && $_GET['m'] == "DomainOrdersExtended")) ? "Order Process" : false)));
    if (isset($GLOBALS['CMSLanguage'])) {
        foreach($vars['locales'] as $locale){
            if($locale['language'] == $GLOBALS['CMSLanguage'])
                $activeLocale = $locale;
        }
        if(isset($activeLocale)) {
            $vars['language'] = $GLOBALS['CMSLanguage'];
            $vars['activeLocale'] = $activeLocale;
        }
    }
    return [
        "pageWebsite" => $pageWebsite ?? false,
        "customMenu" => $customMenu,
        "rule" => $rule,
        "vars" => $vars,
        "pageName" => $pageName,
    ];
}

add_hook('ClientAreaPage', 1, function() {
    $data = lagomMenuLoader();

    if (!$data || !isset($data['rule'])) {
        return;
    }
    
    $rule = $data['rule'];
    $customMenu = $data['customMenu'] ?? false;
    $vars = $data['vars'] ?? [];
    $pageWebsite = $data['pageWebsite'] ?? null;
    $language = $vars['language'] ?? null;

    if (!$rule || !$language) {
        return;
    }

    $userType = $rule->loggedIn ? "user" : "guest";
    $cacheKey = $rule->id . "_" . $userType;
    $footer = false;
    if ($rule->name === "Website" || $customMenu) {
        foreach (['primary', 'secondary', 'footer'] as $menuType) {
            if($menuType == "footer"){
                foreach (['primary', 'secondary', 'social'] as $menuSubType) {
                    $cache = menuGetCache($menuType.$menuSubType, $language, $cacheKey);
                    if (!$cache) {
                        if(!$footer)$footer = generateRsFooter($rule, $vars);
                        $cache = menuCache($menuType.$menuSubType, $language, $cacheKey, $pageWebsite, true, $footer);
                    }
                    if ($cache) {
                        $dataReturn[$menuType.$menuSubType . "NavbarHtmlCache"] = $cache;
                    }
                }
            }else{
                $cache = menuGetCache($menuType, $language, $cacheKey);
                if (!$cache) {
                    $cache = menuCache($menuType, $language, $cacheKey, $pageWebsite, true, $footer);
                }
                if ($cache) {
                    $dataReturn[$menuType . "NavbarHtmlCache"] = $cache;
                }
            }
        }
        return $dataReturn;
    }

// Fallback case
    foreach (['primary', 'secondary', 'footer'] as $menuType) {
        if($menuType == "footer"){
            foreach (['primary', 'secondary', 'social'] as $menuSubType) {
                $cache = menuGetCache($menuType.$menuSubType, $language, $cacheKey);
                if (!$cache) {
                    if(!$footer)$footer = generateRsFooter($rule, $vars);
                    $cache = menuCache($menuType.$menuSubType, $language, $cacheKey, $pageWebsite, true, $footer);
                }
                if ($cache) {
                    $dataReturn[$menuType.$menuSubType . "NavbarHtmlCache"] = $cache;
                }
            }
        }else {
            $cache = menuCache($menuType, $language, $cacheKey, $pageWebsite, true, $footer);
            if ($cache) {
                $dataReturn[$menuType . "NavbarHtmlCache"] = $cache;
            }
        }
    }

    return $dataReturn;
});

add_hook('ClientAreaPrimaryNavbar', 0, function() {
    $data = lagomMenuLoader();

    if (!$data || !isset($data['rule'])) {
        return;
    }

    $rule = $data['rule'];
    $customMenu = $data['customMenu'] ?? false;
    $vars = $data['vars'] ?? [];
    $language = $vars['language'] ?? null;
    $pageName = $data['pageName'] ?? null;

    if (!$rule || !$language || !$pageName) {
        return;
    }

    if($rule->name == "Website" || $customMenu) {
        $cache = menuGetCache("primary", $language, $rule->id."_".(($rule->loggedIn)?"user":"guest"));
        if ($cache) return;
    }
    $rsThemesPrimaryMenu = RsMenu::find($rule->main_menu_id);
    if (!is_null($rsThemesPrimaryMenu) && $rsThemesPrimaryMenu->active) {
        $primaryNavbar = Menu::primaryNavbar();
        $navbarType = "primary";
        $template = new Template($vars['template']);
        $page = \RSThemes\Models\Page::where('name', $pageName)->first();
        if(isset($page->settings) && isset($page->settings['layoutEnabled']) && $page->settings['layoutEnabled']){
            $activeLayout = $page->settings['layout_mainmenu'];
        }else {
            $activeLayout = $template->getActiveLayout($rule->navigation_layout, 'rsmenulayout');
        }
        $mainMenuLayout = new MainMenuLayout($template, $activeLayout);
        $layout = [
            'name' => $mainMenuLayout->getName(),
            'type' => $mainMenuLayout->getType(),
            'theme_layout' => $mainMenuLayout->getThemeLayout(),
        ];
        generateRsMenu($primaryNavbar, $rsThemesPrimaryMenu, $language, $layout, $vars, $navbarType);
    }
    if($rule->name == "Website" || $customMenu)
        menuCache("primary", $language, $rule->id."_".(($rule->loggedIn)?"user":"guest"), $data['pageWebsite'] ?? null);
    return;
});

/*
 * ******************************************
   3. Secondary Navbar
 * ******************************************
 */

add_hook('ClientAreaSecondaryNavbar', 0, function() {
    $data = lagomMenuLoader();
    
    if (!$data || !isset($data['rule'])) {
        return;
    }

    $rule = $data['rule'];
    $customMenu = $data['customMenu'] ?? false;
    $vars = $data['vars'] ?? [];
    $language = $vars['language'] ?? null;
    $pageName = $data['pageName'] ?? null;

    if (!$rule || !$language || !$pageName) {
        return;
    }
    if($rule->name == "Website" || $customMenu) {
        $cache = menuGetCache("secondary", $language, $rule->id."_".(($rule->loggedIn)?"user":"guest"));
        if ($cache) return;
    }
    $rsThemesSecondaryMenu = RsMenu::find($rule->secondary_menu_id);
    if (isset($rsThemesSecondaryMenu)) {
        $secondaryNavbar = Menu::secondaryNavbar();
        $navbarType = "secondary";
        $template = new Template($vars['template']);
        $page = \RSThemes\Models\Page::where('name', $pageName)->first();
        if(isset($page->settings) && isset($page->settings['layoutEnabled']) && $page->settings['layoutEnabled']){
            $activeLayout = $page->settings['layout_mainmenu'];
        }else {
            $activeLayout = $template->getActiveLayout($rule->navigation_layout, 'rsmenulayout');
        }
        $mainMenuLayout = new MainMenuLayout($template, $activeLayout);
        $layout = [
            'name' => $mainMenuLayout->getName(),
            'type' => $mainMenuLayout->getType(),
            'theme_layout' => $mainMenuLayout->getThemeLayout(),
        ];
        generateRsMenu($secondaryNavbar, $rsThemesSecondaryMenu, $language, $layout, $vars, $navbarType);
    }
    if($rule->name == "Website" || $customMenu)
        menuCache("secondary", $language, $rule->id."_".(($rule->loggedIn)?"user":"guest"), $data['pageWebsite'] ?? null);
});

/*
 * ******************************************
   4. Footer
 * ******************************************
 */

add_hook('ClientAreaPage', 0, function($vars) {
    $multiLang = \RSThemes\Models\Settings::getValue('cms_language_urls');
    $pageName = $vars['templatefile'];
    if(isset($GLOBALS['CMSLanguage'])){
        $language = $GLOBALS['CMSLanguage'];
    }else
        $language = $vars['language'];
    global $pageFileName;
    if(isset($pageFileName) && "custom_page_template.php" == $pageFileName && isset($_GET['cmsid'])) {
        $page = Page::where('id', $_GET['cmsid'])->first();
        $pageName = $page->name;
    } else {
        if ($pageName === 'lagompage') {
            $pageFileName = $vars['filename'] . '.php';
            foreach (Page::all() as $page) {
                if ($page->custom_page && isset($page->settings['filename']) && $page->settings['filename'] == $pageFileName) {
                    $pageName = $page->name;
                }
            }
        } else if ($pageName == "error/page-not-found") {
            $activeDisplay = \RSThemes\Models\Display::where('active', true)->value('name');
            if ($activeDisplay == 'CMS') {
                foreach (\RSThemes\Models\Page::all() as $page) {
                    if ($page->custom_page && $page->url == "404") {
                        $pageName = $page->name;
                        break;
                    }
                }
            }
        }
    }
    $customMenu = false;
    $pageWebsite = NULL;
    if(isset($page) && $page->display_type == "website"){
        $pageWebsite = $page;
        if($page->type == "promo" && isset($page->settings) && isset($page->settings['promo']) && isset($page->settings['promo']['promotionNavType'])) {
            $promoData = $page->settings['promo'];
            if($customMenu != "Only Logo")
                $customMenu = $promoData['promotionNavType'];
            //if($customMenu == "Only Logo")
            //    return;
        }
    }
    $rule = getDisplayRule($pageName,(($customMenu)?$customMenu:((isset($vars['isOnePageOrder']) || (isset($_GET['m']) && $_GET['m'] == "DomainOrdersExtended"))?"Order Process":false)));
    if($rule->name == "Website" || $customMenu) {
        $cacheprimary = menuGetCache("footerprimary", $language, $rule->id."_".(($rule->loggedIn)?"user":"guest"));
        $cachesecondary = menuGetCache("footersecondary", $language, $rule->id."_".(($rule->loggedIn)?"user":"guest"));
        $cachesocial = menuGetCache("footersocial", $language, $rule->id."_".(($rule->loggedIn)?"user":"guest"));
        if (!$cacheprimary || !$cachesecondary || !$cachesocial) {
            $footer = generateRsFooter($rule, $vars);
            menuCache("footerprimary", $language, $rule->id."_".(($rule->loggedIn)?"user":"guest"), $pageWebsite, false, $footer);
            menuCache("footersecondary", $language, $rule->id."_".(($rule->loggedIn)?"user":"guest"), $pageWebsite, false, $footer);
            menuCache("footersocial", $language, $rule->id."_".(($rule->loggedIn)?"user":"guest"), $pageWebsite, false, $footer);

        }
    }
});

function generateRsFooter($rule, $vars){
    $multiLang = \RSThemes\Models\Settings::getValue('cms_language_urls');
    $rsFooterMenu = RsMenu::find($rule->footer_menu_id);
    if (isset($rsFooterMenu)) {
        if(isset($GLOBALS['CMSLanguage'])){
            $language = $GLOBALS['CMSLanguage'];
        }else
            $language = $vars['language'];
        $client = Menu::context('client');
        $userStatus = 'Logged-Out';
        if (!is_null($client)) {
            $userStatus = 'Logged-In';
        }
        $routes = json_decode(file_get_contents(ROOTDIR . DS . 'templates' . DS . 'lagom2' . DS . 'core' . DS . 'config' . DS  . 'routing' . DS . 'routes.json'), true);
        $rsFooter = [];
        foreach ($rsFooterMenu->parents as $parent) {
            $clientStatus = $parent->content->display_settings['client-status'];
            $footerItemLocation = strtolower($parent->content->display_settings['footer-position']); //primary / secondary

            if (($clientStatus === $userStatus || $clientStatus === 'All') && $parent->active) {

                $parentOrder = $parent->order;
                $itemStyle = $parent->content->display_settings['style']['layout'];
                $customLabel = false;

                /* WHMCS Pages */
                if ($parent->content->type->name == 'WHMCS Page') {
                    if(isset($parent->content->content_settings['pageslug'])){
                        $pageName = $parent->content->content_settings['pageslug'];
                        $page = Page::where('slug', $pageName)->first();
                    }else {
                        $pageName = $parent->content->content_settings['page'];
                        $page = Page::where('id', $pageName)->first();
                    }
                    $url = 'index.php';
                    $pageEnabled = true;
                    $name = '';
                    if ($page) {
                        $name = MenuProcessor::getMenuItemLabel($parent, $language);
                        if ($page->custom_page) {
                            if(\RSThemes\Helpers\AddonHelper::isExtensionEnabled("CMS") && $multiLang){
                                $pageUrls = $page->getPageUrl();
                                if(isset($pageUrls[\RSThemes\Helpers\CMSHelper::getCurrentLangName()]))
                                    $url = \RSThemes\Helpers\CMSHelper::getCurrentLangUrl().$pageUrls[\RSThemes\Helpers\CMSHelper::getCurrentLangName()];
                                else
                                    $url = \RSThemes\Helpers\CMSHelper::getCurrentLangUrl().$page->url;
                                //$url = $page->url;
                            }
                            else
                                $url = $page->url;
                        } else {
                            if (isset($routes[$page->name]['page'])) {
                                $url = $routes[$page->name]['page'];
                            }
                            if (isset($routes[$page->name]['routePath'])) {
                                $url = routePath($routes[$page->name]['routePath']);
                            }
                            $pageConfig = MenuProcessor::getWhmcsPageConfiguration($page);
                            if (!$pageConfig['enabled']) {
                                $pageEnabled = false;
                            }
                        }
                        $url = AddonHelper::convertUri($url);
                        /*if ((strpos($url, 'http') === false) && (substr($url, 0, 1) != '/') && (substr($url, 0, 1) != '#') && (strpos($url, 'javascript') === false)) {
                            $url = $vars['systemurl'] . $url;
                        }*/
                    }
                    if ($pageEnabled) {
                        $rsFooter[$footerItemLocation][$parentOrder]['item'] = MenuProcessor::getMenuItemName($parent);
                        // if ($itemStyle != 'icon'){
                        if (isset($parent->content->display_settings['label_text']) && $itemStyle != 'icon'){
                            $customLabelText = MenuProcessor::getMenuItemCommonTranslation($parent->content->display_settings['label_text'], $language);
                        }
                        if (isset($customLabelText) && $customLabelText && $customLabelText != '' && $itemStyle != 'icon'){
                            $labelType = $parent->content->display_settings['label_type'];
                            $customLabel = '<span class="label label-'.$labelType.' label-xxs label-rounded">'.$customLabelText.'</span>';
                            $template = $name . $customLabel;
                        }
                        else{
                            $template = $name;
                        }

                        $rsFooter[$footerItemLocation][$parentOrder]['name'] = $template = $name . $customLabel;
                        // }
                        $rsFooter[$footerItemLocation][$parentOrder]['url'] = $url;
                    }
                }
                /* Custom Link */
                if ($parent->content->type->name == 'Custom Link' || $parent->content->type->name == "Homepage") {
                    $url = 'index.php';
                    if (!empty($parent->content->content_settings['link'])) {
                        $url = $parent->content->content_settings['link'];
                        /*if ((strpos($url, 'http') === false) && (substr($url, 0, 1) != '/') && (substr($url, 0, 1) != '#') && (strpos($url, 'javascript') === false)) {
                            $url = $vars['systemurl'] . $url;
                        }*/
                        $url = AddonHelper::convertUri($url);
                    }
                    $rsFooter[$footerItemLocation][$parentOrder]['item'] = MenuProcessor::getMenuItemName($parent);
                    // if ($itemStyle != 'icon'){
                    if (isset($parent->content->display_settings['label_text'])){
                        $customLabelText = MenuProcessor::getMenuItemCommonTranslation($parent->content->display_settings['label_text'], $language);
                    }
                    if (isset($customLabelText) && $customLabelText && $customLabelText != '' && $itemStyle != 'icon'){
                        $labelType = $parent->content->display_settings['label_type'];
                        $customLabel = '<span class="label label-'.$labelType.' label-xxs label-rounded">'.$customLabelText.'</span>';

                        $template = MenuProcessor::getMenuItemLabel($parent, $language) . $customLabel;
                    }
                    else{
                        $template = MenuProcessor::getMenuItemLabel($parent, $language);

                    }


                    $rsFooter[$footerItemLocation][$parentOrder]['name'] = $template;
                    // }
                    $rsFooter[$footerItemLocation][$parentOrder]['url'] = $url;
                }

                /* Language */
                if ($parent->content->type->name == 'Language' && $vars['languagechangeenabled']) {
                    $parentLabel = '<span>'.$vars['activeLocale']['localisedName'].'</span>';
                    $flag = false;
                    if ($itemStyle == "icon"){
                        $parentLabel = false;
                    }
                    if ($itemStyle  == 'icon-text' || $itemStyle == "icon"){
                        $flag = '<span class="language-flag flag-' . $vars['activeLocale']['language'] . '">' . '<img class="lazyload" aria-hidden="true" alt="' . ucfirst($vars['activeLocale']['language']) . '" data-src="' . $vars['WEB_ROOT'] . '/templates/' . $vars['template'] . '/assets/img/flags/' . $vars["activeLocale"]["language"] . '.svg" />' . '</span>';
                    }
                    $rsFooter[$footerItemLocation][$parentOrder]['type'] = 'language';
                    $rsFooter[$footerItemLocation][$parentOrder]['item'] = $parentLabel;
                    $rsFooter[$footerItemLocation][$parentOrder]['name'] = $flag.$parentLabel;
                    $rsFooter[$footerItemLocation][$parentOrder]['ariaLabel'] = Lang::trans('chooselanguage');
                }

                /* Currencies */
                if ($parent->content->type->name == 'Currency Switcher') {
                    $parentLabel = '<span>'.$vars['activeCurrency']['prefix'].' '.$vars['activeCurrency']['code'].'</span>';

                    if ($itemStyle == "icon"){
                        $parentLabel = false;
                    }

                    $rsFooter[$footerItemLocation][$parentOrder]['type'] = "currencies";
                    $rsFooter[$footerItemLocation][$parentOrder]['item'] = "currencies";
                    $rsFooter[$footerItemLocation][$parentOrder]['name'] = $parentLabel;
                    $rsFooter[$footerItemLocation][$parentOrder]['ariaLabel'] = Lang::trans('choosecurrency');
                }

                /*** Item Font Icon ***/
                if (isset($parent->content->content_settings['icon']) && !empty($parent->content->content_settings['icon'])) {
                    $itemIcon = $parent->content->content_settings['icon'];
                    if ($itemStyle == 'icon-text' || $itemStyle == 'icon') {
                        $rsFooter[$footerItemLocation][$parentOrder]['icon'] = $itemIcon;
                    }
                }

                /*** Item Image Icon ***/
                if (isset($parent->content->content_settings['predefined_icon']) && !empty($parent->content->content_settings['predefined_icon'])) {
                    $predefinedIcon = $parent->content->content_settings['predefined_icon'];
                    if (str_contains($predefinedIcon, '.tpl')) {
                        $iconPath = __DIR__ ."/../../assets/svg-icon/{$predefinedIcon}";
                    }
                    else{
                        $iconPath = __DIR__ ."/../../assets/svg-icon/{$predefinedIcon}.tpl";
                    }
                    $iconExists = false;
                    $iconHtml = '';

                    if (file_exists($iconPath)) {
                        $iconHtml = file_get_contents($iconPath);
                        $iconExists = true;
                    }

                    if (($itemStyle == 'icon' || $itemStyle == 'icon-text') && $iconExists) {
                        $rsFooter[$footerItemLocation][$parentOrder]['predefined_icon'] =  $iconHtml;
                    }
                }

                /*** Item Media Library ***/
                if (isset($parent->content->content_settings['media']) && !empty($parent->content->content_settings['media'])) {
                    $iconPath = __DIR__ ."/../../assets/img/page-manager/".$parent->content->content_settings['media'];
                    if (file_exists($iconPath)) {
                        if (isset($parent->content->content_settings['alternative_text_enabled']) && $parent->content->content_settings['alternative_text_enabled'] == 1){
                            if (isset($parent->content->content_settings['alternative_text_translations'])){
                                $altText = MenuProcessor::getMenuItemCommonTranslation($parent->content->content_settings['alternative_text_translations'], $language);
                            }
                        } else {
                            $altText = $parent->content->content_settings['media'];
                        }

                        $iconHtml = '<img class="lazyload" data-src="'.$vars['WEB_ROOT'].'/templates/'.$vars['template'].'/assets/img/page-manager/'.$parent->content->content_settings['media'].'" alt="'.$altText.'"/>';
                        $iconExists = true;
                    }
                    if (($itemStyle == 'icon' || $itemStyle == 'icon-text') && $iconExists) {
                        $rsFooter[$footerItemLocation][$parentOrder]['media'] =  $iconHtml;
                    }
                }

                /* Item Style */
                if ($itemStyle){
                    $rsFooter[$footerItemLocation][$parentOrder]['style'] =  $itemStyle;
                }

                /* Custom Classes */
                if (isset($parent->content->display_settings['custom-data-classes'])) {
                    $rsFooter[$footerItemLocation][$parentOrder]['custom_classes'] =  $parent->content->display_settings['custom-data-classes'];
                }

                /* Target Blank */
                if (isset($parent->content->display_settings['target']) && $parent->content->display_settings['target'] == "1") {
                    $rsFooter[$footerItemLocation][$parentOrder]['target_blank'] = true;
                }
                /* rel attributes */
                $relParts = [];
                if (isset($parent->content->display_settings['noopener']) && $parent->content->display_settings['noopener'] == "1") {
                    $relParts[] = 'noopener';
                }
                if (isset($parent->content->display_settings['noreferrer']) && $parent->content->display_settings['noreferrer'] == "1") {
                    $relParts[] = 'noreferrer';
                }
                if (!empty($relParts)) {
                    $rsFooter[$footerItemLocation][$parentOrder]['rel'] = implode(' ', $relParts);
                }

                if ($parent->children_count > 0) { //item children
                    foreach ($parent->children as $child) {
                        $childClientStatus = $child->content->display_settings['client-status'];
                        if (($childClientStatus === $userStatus || $childClientStatus === 'All') && $child->active) {
                            $childOrder = $child->order * 100;
                            $itemStyle = $child->content->display_settings['style']['layout'];
                            $customChildLabel = false;

                            if ($child->content->type->name == 'WHMCS Page') {
                                if(isset($child->content->content_settings['pageslug'])){
                                    $childPageName = $child->content->content_settings['pageslug'];
                                    $childPage = Page::where('slug', $childPageName)->first();
                                }else {
                                    $childPageName = $child->content->content_settings['page'];
                                    $childPage = Page::where('id', $childPageName)->first();
                                }
                                $url = 'index.php';
                                $name = '';
                                $item = '';
                                $childPageEnabled = true;
                                if ($childPage) {
                                    $item = MenuProcessor::getMenuItemName($child);
                                    $name = MenuProcessor::getMenuItemLabel($child, $language);
                                    if ($childPage->custom_page) {
                                        if(\RSThemes\Helpers\AddonHelper::isExtensionEnabled("CMS") && $multiLang){
                                            $childPageUrls = $childPage->getPageUrl();
                                            if(isset($childPageUrls[\RSThemes\Helpers\CMSHelper::getCurrentLangName()]))
                                                $url = \RSThemes\Helpers\CMSHelper::getCurrentLangUrl().$childPageUrls[\RSThemes\Helpers\CMSHelper::getCurrentLangName()];
                                            else
                                                $url = \RSThemes\Helpers\CMSHelper::getCurrentLangUrl().$childPage->url;
                                            //$url = $childPage->url;
                                        }
                                        else
                                            $url = $childPage->url;
                                    } else {
                                        if (isset($routes[$childPage->name]['page'])) {
                                            $url = $routes[$childPage->name]['page'];
                                        }
                                        if (isset($routes[$childPage->name]['routePath'])) {
                                            $url = routePath($routes[$childPage->name]['routePath']);
                                        }
                                        $pageConfig = MenuProcessor::getWhmcsPageConfiguration($childPage);
                                        if (!$pageConfig['enabled']) {
                                            $childPageEnabled = false;
                                        }
                                    }
                                    /*if ((strpos($url, 'http') === false) && (substr($url, 0, 1) != '/') && (substr($url, 0, 1) != '#') && (strpos($url, 'javascript') === false)) {
                                        $url = $vars['systemurl'] . $url;
                                    }*/
                                    $url = AddonHelper::convertUri($url);
                                }
                                if ($childPageEnabled) {
                                    $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder]['item'] = $item;
                                    // if ($itemStyle != 'icon'){
                                    if (isset($child->content->display_settings['label_text']) && $itemStyle != 'icon'){
                                        $customLabelText = MenuProcessor::getMenuItemCommonTranslation($child->content->display_settings['label_text'], $language);
                                    }
                                    if (isset($customLabelText) && $customLabelText && $customLabelText != '' && $itemStyle != 'icon'){
                                        $labelType = $child->content->display_settings['label_type'];
                                        $customLabel = '<span class="label label-'.$labelType.' label-xxs label-rounded">'.$customLabelText.'</span>';
                                        $template = $name . $customLabel;
                                    }
                                    else{
                                        $template = $name;
                                    }
                                    $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder]['name'] = $template;
                                    // }
                                    $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder]['url'] = $url;
                                }
                            }
                            if ($child->content->type->name == 'Custom Link' || $child->content->type->name == "Homepage") {
                                $url = 'index.php';
                                if (isset($child->content->content_settings['link'])) {
                                    $url = $child->content->content_settings['link'];
                                    /*if ((strpos($url, 'http') === false) && (substr($url, 0, 1) != '/') && (substr($url, 0, 1) != '#') && (strpos($url, 'javascript') === false)) {
                                        $url = $vars['systemurl'] . $url;
                                    }*/
                                    $url = AddonHelper::convertUri($url);
                                }
                                $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder]['item'] = MenuProcessor::getMenuItemName($child);
                                // if ($itemStyle != 'icon'){
                                if (isset($child->content->display_settings['label_text'])){
                                    $customLabelText = MenuProcessor::getMenuItemCommonTranslation($child->content->display_settings['label_text'], $language);
                                }
                                if (isset($customLabelText) && $customLabelText && $customLabelText != '' && $itemStyle != 'icon'){
                                    $labelType = $child->content->display_settings['label_type'];
                                    $customLabel = '<span class="label label-'.$labelType.' label-xxs label-rounded">'.$customLabelText.'</span>';

                                    $template = MenuProcessor::getMenuItemLabel($child, $language) . $customLabel;
                                }
                                else{

                                    $template = MenuProcessor::getMenuItemLabel($child, $language);
                                }
                                $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder]['name'] = $template;
                                // }
                                $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder]['url'] = $url;
                            }
                            if ($child->content->type->name == 'Predefined List') {
                                $list = $child->content->content_settings['list'];
                                $listOffset = 0;
                                if ($list == 'Product Groups') {
                                    foreach (ProductGroup::notHidden()->sorted()->get() as $group) {
                                        // if ($itemStyle != 'icon'){
                                        $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder + $listOffset]['name'] = $group->name;
                                        // }
                                        $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder + $listOffset]['url'] = $group->getRoutePath();
                                        $listOffset++;
                                    }
                                }
                                if ($list == 'Client Details') {
                                    if (!is_null($client)) {
                                        $clientDetails = $client->fullName . '-' . $client->email;
                                        // if ($itemStyle != 'icon'){
                                        $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder]['name'] = $clientDetails ;
                                        // }
                                        $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder]['url'] = 'clientarea.php?action=details';
                                    }
                                }
                                if ($list == 'Download Categories') {
                                    $downloadCats = Capsule::table('tbldownloadcats')->where('hidden', '')->orWhere('hidden', 0)->get();
                                    foreach ($downloadCats as $downloadCat) {
                                        $uri = trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $downloadCat->name), '-');
                                        // if ($itemStyle != 'icon'){
                                        $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder + $listOffset]['name'] = $downloadCat->name;
                                        // }
                                        $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder + $listOffset]['url'] = 'index.php?rp=/download/category/'.$downloadCat->id.'/' .$uri.'.html';
                                        $listOffset++;
                                    }
                                }
                                if ($list == 'Knowledgebase Categories') {
                                    $knowledgebaseCats = Capsule::table('tblknowledgebasecats')->where('hidden', '')->orWhere('hidden', 0)->get();
                                    foreach ($knowledgebaseCats as $knowledgebaseCat) {
                                        $uri = trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $knowledgebaseCat->name), '-');
                                        // if ($itemStyle != 'icon'){
                                        $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder + $listOffset]['name'] = $knowledgebaseCat->name;
                                        // }
                                        $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder + $listOffset]['url'] = 'index.php?rp=/knowledgebase/'.$knowledgebaseCat->id.'/'.$uri;
                                        $listOffset++;
                                    }
                                }

                                /*** Predefined List - MarketConnect Products ***/
                                if ($list == 'MarketConnect Products' && \WHMCS\MarketConnect\MarketConnect::hasActiveServices()) {

                                    $marketConnectProducts = \WHMCS\MarketConnect\MarketConnect::getMenuItems(false);
                                    foreach ($marketConnectProducts as $marketConnectProduct) {
                                        // if ($itemStyle != 'icon'){
                                        $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder + $listOffset]['name'] = $marketConnectProduct['label'];
                                        // }
                                        $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder + $listOffset]['url'] = $marketConnectProduct['uri'];
                                        $listOffset++;
                                    }

                                }

                                if ($list == 'Ticket Departments') {
                                    $departments = \RSThemes\Models\TicketDepartments::orderBy('order')->get();
                                    foreach ($departments as $department) {
                                        if ($userStatus == 'Logged-Out' && $department->clientsonly == "on"){}
                                        else{
                                            // if ($itemStyle != 'icon'){
                                            $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder + $listOffset]['name'] = $department->name;
                                            // }
                                            $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder + $listOffset]['url'] = 'submitticket.php?step=2&deptid=' . $department->id;
                                            $listOffset++;
                                        }
                                    }
                                }
                            }
                            /*** Item Font Icon ***/
                            if (isset($child->content->content_settings['icon']) && !empty($child->content->content_settings['icon'])) {
                                $itemIcon = $child->content->content_settings['icon'];
                                if ($itemStyle == 'icon-text' || $itemStyle == 'icon') {
                                    $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder]['icon'] = $itemIcon;
                                }

                            }
                            /*** Item Image Icon ***/

                            if (isset($child->content->content_settings['predefined_icon']) && !empty($child->content->content_settings['predefined_icon'])) {
                                $predefinedIcon = $child->content->content_settings['predefined_icon'];
                                if (str_contains($predefinedIcon, '.tpl')) {
                                    $iconPath = __DIR__ ."/../../assets/svg-icon/{$predefinedIcon}";
                                }
                                else{
                                    $iconPath = __DIR__ ."/../../assets/svg-icon/{$predefinedIcon}.tpl";
                                }
                                $iconExists = false;
                                $iconHtml = '';


                                if (file_exists($iconPath)) {
                                    $iconHtml = file_get_contents($iconPath);
                                    $iconExists = true;
                                }

                                if (($itemStyle == 'icon' || $itemStyle == 'icon-text') && $iconExists) {
                                    $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder]['predefined_icon'] =  $iconHtml;
                                }
                            }

                            /*** Item Media Library ***/
                            if (isset($child->content->content_settings['media']) && !empty($child->content->content_settings['media'])) {
                                $iconPath = __DIR__ ."/../../assets/img/page-manager/".$child->content->content_settings['media'];
                                if (file_exists($iconPath)) {
                                    if (isset($child->content->content_settings['alternative_text_enabled']) && $child->content->content_settings['alternative_text_enabled'] == 1){
                                        if (isset($child->content->content_settings['alternative_text_translations'])){
                                            $altText = MenuProcessor::getMenuItemCommonTranslation($child->content->content_settings['alternative_text_translations'], $language);
                                        }
                                    } else {
                                        $altText = $child->content->content_settings['media'];
                                    }

                                    $iconHtml = '<img class="lazyload" data-src="'.$vars['WEB_ROOT'].'/templates/'.$vars['template'].'/assets/img/page-manager/'.$child->content->content_settings['media'].'" alt="'.$altText.'"/>';
                                    $iconExists = true;
                                }
                                if (($itemStyle == 'icon' || $itemStyle == 'icon-text') && $iconExists) {
                                    $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder]['media'] =  $iconHtml;
                                }
                            }

                            /* Item Type */
                            if ($itemStyle){
                                $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder]['style'] =  $itemStyle;
                            }

                            /* Custom Classes */
                            if (isset($child->content->display_settings['custom-data-classes'])) {
                                $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder]['custom_classes'] =  $child->content->display_settings['custom-data-classes'];
                            }

                            /* Target Blank */
                            if (isset($child->content->display_settings['target']) && $child->content->display_settings['target'] == "1") {
                                $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder]['target_blank'] = true;
                            }
                            /* rel attributes */
                            $childRelParts = [];
                            if (isset($child->content->display_settings['noopener']) && $child->content->display_settings['noopener'] == "1") {
                                $childRelParts[] = 'noopener';
                            }
                            if (isset($child->content->display_settings['noreferrer']) && $child->content->display_settings['noreferrer'] == "1") {
                                $childRelParts[] = 'noreferrer';
                            }
                            if (!empty($childRelParts)) {
                                $rsFooter[$footerItemLocation][$parentOrder]['children'][$childOrder]['rel'] = implode(' ', $childRelParts);
                            }
                        }
                    }
                    if(isset($rsFooter[$footerItemLocation][$parentOrder]['children']) && is_array($rsFooter[$footerItemLocation][$parentOrder]['children']))
                        ksort($rsFooter[$footerItemLocation][$parentOrder]['children']);
                }
            }
        }
        return $rsFooter;
    }
}

/*
 * ******************************************
   5. Functions
 * ******************************************
 */



/* ******************************************
   5.1. Get Display Rule
 * ******************************************/

function getDisplayRule($pageName, $forceRule = false) {
    $display = Display::where('active', true)->first();
    $ruleLogin = isset($_SESSION['uid']) || (isset($_SESSION['login_auth_tk']) && !is_null($_SESSION['login_auth_tk']));
    if ($display->name == 'Default') {
        if ($ruleLogin) {
            $rule = DisplayRule::where('name', 'Existing Client')->first();
        } else {
            $rule = DisplayRule::where('name', 'Guest Client')->first();
        }
    } else { //CMS etc
        if($forceRule) {
            $rule = DisplayRule::where("display_id", $display->id)->where('name', $forceRule)->first();
        }
        if(!$rule) {
            $page = Page::where('name', $pageName)->first();
            if (!is_null($page))
                $rule = DisplayRule::where("display_id", $display->id)->where('slug', $page->display_type)->first();
            if (!$rule) {
                if (isset(Template::$staticPageNameRules[$pageName])) {
                    $rule = DisplayRule::where("display_id", $display->id)->where('name', Template::$staticPageNameRules[$pageName])->first();
                } else {
                    $rule = DisplayRule::where("display_id", $display->id)->where('name', 'Client Portal')->first();
                }
            }
        }
    }
    if ($rule) {
        $rule->loggedIn = $ruleLogin;
    }
    return $rule;
}

/* ******************************************
   5.2. Generate Menu
 * ******************************************/

function generateRsMenu($navbar, $menu, $language, $layout, $vars, $navbarType) {
    $multiLang = \RSThemes\Models\Settings::getValue('cms_language_urls');
    /*** Remove Current Menu ***/
    if (!is_null($navbar->getChildren())) {
        foreach ($navbar->getChildren() as $navbarItem){
            $navbar->removeChild($navbarItem->getName());
        }
    }

    /*** Check User Status ***/

    $client = Menu::context('client');

    $userStatus = 'Logged-Out';
    if (!is_null($client) || !is_null($_SESSION['login_auth_tk'])) {
        $userStatus = 'Logged-In';
    }

    /*** Get WHMCS Pages Routes ***/
    $routes = json_decode(file_get_contents(ROOTDIR . DS . 'templates' . DS . $vars['template'] . DS . 'core' . DS . 'config' . DS  . 'routing' . DS . 'routes.json'), true);
    $conditionalLinks = \WHMCS\ClientArea::getConditionalLinks();

    /*** Items ***/
    foreach ($menu->parents as $parent) {
        $clientStatus = $parent->content->display_settings['client-status'];
        $themeLayouts = $parent->content->display_settings['theme-layout'];

        /*** Set Items - Check User Status / Theme Layouts / Active State ***/
        if (($clientStatus == $userStatus || $clientStatus == 'All') &&
            (in_array($layout['theme_layout'], $themeLayouts) || in_array('All', $themeLayouts)) &&
            $parent->active) {

            /*** Declareate variables ***/
            $parentName = '';
            $parentLabel = '';
            if(isset($parent->content->display_settings['position']))
                $position = $parent->content->display_settings['position'];
            else
                $position = null;
            $positionRightClass = '';
            $buildInClasses = '';
            $customLabel = false;
            $customLabelText = false;
            $megaMenuGraphic = false;
            $megaMenuDescription = false;
            if ($parent->content->display_settings['dropdown'] == "horizontal"){
                $buildInClasses = ' dropdown-horizontal';
            }
            if ($parent->content->display_settings['dropdown'] == "extended"){
                $buildInClasses = ' dropdown-extended';
            }
            if ($parent->content->display_settings['dropdown'] == "mega"){
                $buildInClasses = ' dropdown-mega';
            }
            $parentOrder = $parent->order;
            if ($position === 'right') {
                $parentOrder = $parent->order * 100 ;
                $positionRightClass = "is-right";
            }
            $uri = 'index.php';

            /*** Item Type - WHMCS Page ***/
            if ($parent->content->type->name == 'WHMCS Page') {
                $parentName = MenuProcessor::getMenuItemName($parent);
                $parentLabel = MenuProcessor::getMenuItemLabel($parent, $language);
                if(isset($parent->content->content_settings['pageslug'])){
                    $parentPageName = $parent->content->content_settings['pageslug'];
                    $parentPage = Page::where('slug', $parentPageName)->first();
                }else {
                    $parentPageName = $parent->content->content_settings['page'];
                    $parentPage = Page::where('id', $parentPageName)->first();
                }
                $pageEnabled = true;

                if ($parentPage) {
                    if ($parentPage->custom_page) {
                        if(\RSThemes\Helpers\AddonHelper::isExtensionEnabled("CMS") && $multiLang){
                            $pageUrls = $parentPage->getPageUrl();
                            if(isset($pageUrls[\RSThemes\Helpers\CMSHelper::getCurrentLangName()]))
                                $uri = \RSThemes\Helpers\CMSHelper::getCurrentLangUrl().$pageUrls[\RSThemes\Helpers\CMSHelper::getCurrentLangName()];
                            else
                                $uri = \RSThemes\Helpers\CMSHelper::getCurrentLangUrl().$parentPage->url;
                        }
                        else
                            $uri = $parentPage->url;
                    } else {
                        if (isset($routes[$parentPage->name])) {
                            if (isset($routes[$parentPage->name]['page'])) {
                                $uri = $routes[$parentPage->name]['page'];
                            }
                            if (isset($routes[$parentPage->name]['routePath'])) {
                                $uri = routePath($routes[$parentPage->name]['routePath']);
                            }
                        }
                        $pageConfig = MenuProcessor::getWhmcsPageConfiguration($parentPage->name);
                        if (!$pageConfig['enabled']) {
                            $pageEnabled = false;
                        }
                    }
                    if (isset($parent->content->display_settings['label_text'])){
                        $customLabelText = MenuProcessor::getMenuItemCommonTranslation($parent->content->display_settings['label_text'], $language);
                    }

                    if (isset($customLabelText) && $customLabelText && $customLabelText != ''){
                        $labelType = $parent->content->display_settings['label_type'];
                        $customLabel = '<span class="label label-'.$labelType.' label-xxs label-rounded">'.$customLabelText.'</span>';
                        $template = $parentLabel . $customLabel;
                    }
                    else{
                        $template = $parentLabel;
                    }



                    if ($pageEnabled) {
                        $navbar->addChild($parentName)
                            ->setLabel($template)
                            ->setUri($uri)
                            ->setOrder($parentOrder);
                    }
                }
            }

            /*** Item Type - Custom Link ***/
            if ($parent->content->type->name == 'Custom Link' || $parent->content->type->name == "Homepage") {
                $parentName = MenuProcessor::getMenuItemName($parent);
                $parentLabel = MenuProcessor::getMenuItemLabel($parent, $language);
                $uri = 'index.php';
                if (!empty($parent->content->content_settings['link'])) {
                    $uri = $parent->content->content_settings['link'];
                }

                if (isset($parent->content->display_settings['label_text'])){
                    $customLabelText = MenuProcessor::getMenuItemCommonTranslation($parent->content->display_settings['label_text'], $language);
                }

                if (isset($customLabelText) && $customLabelText && $customLabelText != ''){
                    $labelType = $parent->content->display_settings['label_type'];
                    $customLabel = '<span class="label label-'.$labelType.' label-xxs label-rounded">'.$customLabelText.'</span>';
                    $template = $parentLabel . $customLabel;
                }
                else{
                    $template = $parentLabel;
                }

                $navbar->addChild($parentName)
                    ->setLabel($template)
                    ->setUri($uri)
                    ->setOrder($parentOrder);
            }

            if ($parent->content->type->name == 'Client Account') {
                $parentName = 'My Account';
                $parentLabel = Lang::trans('myaccount', [], null, $language);
                if (isset($parent->content->display_settings['style'])) {
                    $itemStyle = $parent->content->display_settings['style'][$layout['type']];
                    if ($itemStyle['layout'] == 'icon') {
                        if ($navbarType == "primary"){
                            $buildInClasses .= ' nav-item-icon-only';
                        }
                        else{
                            $parentLabel = false;
                            $buildInClasses .= ' nav-item-icon-only';
                        }
                    }
                }
                $uri = '#';
                $buildInClasses = " my-account";
                if (!empty($parent->content->content_settings['link'])) {
                    $uri = $parent->content->content_settings['link'];
                }
                $navbar->addChild('Account')
                    ->setLabel($parentLabel)
                    ->setUri($uri)
                    ->setOrder($parentOrder);
            }

            /*** Item Type - WHMCS Notifications ***/
            if ($parent->content->type->name == 'WHMCS Notifications') {
                $parentName = MenuProcessor::getMenuItemName($parent);
                $parentLabel = MenuProcessor::getMenuItemLabel($parent, $language);
                if (isset($parent->content->display_settings['style'])) {
                    $itemStyle = $parent->content->display_settings['style'][$layout['type']];
                    if ($itemStyle['layout'] == 'icon') {
                        if ($navbarType == "primary"){
                            $buildInClasses .= ' nav-item-icon-only';
                        }
                        else{
                            $parentLabel = false;
                            $buildInClasses .= ' nav-item-icon-only';
                        }
                    }
                }
                if (!is_null($client)) {
                    $uri = '#';
                    $navbar->addChild($parentName)
                        ->setLabel($parentLabel)
                        ->setUri($uri)
                        ->setOrder($parentOrder)
                        ->setAttribute('notificationDropdown', true);
                    $alerts = new WHMCS\User\Client\AlertFactory($client);
                    $clientAlerts = $alerts->build();
                    $navigationOffset = 0;

                    if ($clientAlerts->count() > 0){
                        $navbar
                            ->getChild($parentName)
                            ->addChild("Alert_{$navigationOffset}", [
                                'bodyHtml' => '<li class="client-alerts-header">'.Lang::trans('notifications', [], null, $language).'</li>'
                            ]);

                        $navigationOffset++;

                        foreach ($clientAlerts as $clientAlert) {
                            $navbar
                                ->getChild($parentName)
                                ->addChild("Alert_{$navigationOffset}", [
                                    'icon' => 'fa-ticket lm lm-info text-' . $clientAlert->getSeverity(),
                                    'label' => '<div>' . $clientAlert->getMessage() . '</div>',
                                    'uri' => $clientAlert->getLink(),
                                    'order' => $navigationOffset
                                ]);
                            $navigationOffset++;
                        }
                        $navbar
                            ->getChild($parentName)
                            ->setBadge('<span class="nav-badge badge badge-primary badge-dot badge-icon"><span>'.Lang::trans('notificationsnew').'</span></span>');
                    }
                    else{
                        $navbar
                            ->getChild($parentName)
                            ->addChild("Alert_{$navigationOffset}", [
                                'bodyHtml' => '<li class="none"><div class="none-icon">'.file_get_contents('templates/'.$vars['template'].'/assets/svg-icon/notification.tpl').'</div><span class="text-light">'.Lang::trans('notificationsnone').'</span></li>'
                            ]);
                    }
                }
            }

            /*** Item Type - Language ***/
            if ($parent->content->type->name == 'Language' && $vars['languagechangeenabled']) {
                $parentName = "Language-{$parent->id}";
                $parentLabel = $vars['activeLocale']['localisedName'];
                $flag = false;
                if (isset($parent->content->display_settings['style'])) {
                    $itemStyle = $parent->content->display_settings['style'][$layout['type']];
                    if ($itemStyle['layout'] == 'icon') {
                        if ($navbarType == "primary"){
                            $buildInClasses .= ' nav-item-icon-only';
                        }
                        else{
                            $parentLabel = false;
                        }
                    }
                    if ($itemStyle['layout'] == 'text') {
                        $buildInClasses .= ' nav-item-text-only';
                    }
                    $flag = '<span class="language-flag flag-' . $vars['activeLocale']['language'] . '">' . '<img class="lazyload" aria-hidden="true" data-src="' . $vars['WEB_ROOT'] . '/templates/' . $vars['template'] . '/assets/img/flags/' . $vars['activeLocale']['language'] . '.svg"' . ' alt="' . ucfirst($vars['activeLocale']['language']) . '" />'. '</span>';
                }
                $navbar->addChild($parentName)
                    ->setLabel($parentLabel)
                    ->setUri($uri)
                    ->setOrder($parentOrder)
                    ->setAttribute('languageDropdown', true)
                    ->setAttribute('ariaLabel', Lang::trans('chooselanguage'))
                    ->setHeadingHtml($flag);
            }

            /* Currencies */
            if ($parent->content->type->name == 'Currency Switcher') {
                $parentName = "Currencies-{$parent->id}";
                $rslang = RsLang::factory(AddonHelper::getTemplate()->getFullPath());
                $currencyLang = $rslang->trans('generals.currency');
                $parentLabel = $vars['activeCurrency']['code'];
                $buildInClasses .= ' nav-item-currency';

                if (isset($parent->content->display_settings['style'])) {
                    $itemStyle = $parent->content->display_settings['style'][$layout['type']];
                    if ($itemStyle['layout'] == 'icon') {
                        if ($navbarType == "primary"){
                            $buildInClasses .= ' nav-item-icon-only';
                        }
                        else{
                            $parentLabel = false;
                            $buildInClasses .= ' nav-item-icon-only';
                        }
                    }
                }

                $navbar->addChild($parentName)
                    ->setLabel($parentLabel)
                    ->setUri($uri)
                    ->setOrder($parentOrder)
                    ->setAttribute('currencyDropdown', true)
                    ->setAttribute('ariaLabel', Lang::trans('choosecurrency'));
            }

            /* Currencies */
            if ($parent->content->type->name == 'Mode Switcher') {
                $parentName = "ModeSwitcher-{$parent->id}";
                $displayModeSwitcher = Settings::where('setting', 'display_mode_switcher')->first();
                $displayModeSwitcherEnabled = (bool) $displayModeSwitcher->value;
                $darkModeEnabledValue = false; //default value
                $rslang = RsLang::factory(AddonHelper::getTemplate()->getFullPath());
                $darkModeSwitchLang = $rslang->trans('darkmode.enable');
                $lightModeSwitchLang = $rslang->trans('darkmode.disable');
                $theme = Capsule::table('rstheme_themes')->where('name', 'lagom2')->first();
                $styleName = $theme->active_style;
                if (isset($_GET['rsstyle'])) {
                    $styleName = $_GET['rsstyle'];
                } else if (isset($_SESSION['rsstyle'])) {
                    $styleName = $_SESSION['rsstyle'];
                }
                if ($displayModeSwitcherEnabled && $styleName != "futuristic"){
                    $displayModeType = Settings::where('setting', 'display_mode_type')->first();
                    $displayModeSwitcherEnabled = $displayModeType->value;
                    if ($displayModeSwitcherEnabled == "switcher"){
                        if (isset($_COOKIE['lagom_client_theme_dark_mode'])) { //get cookie value
                            $darkModeEnabledValue = filter_var($_COOKIE['lagom_client_theme_dark_mode'] ?? 'false', FILTER_VALIDATE_BOOLEAN);
                        } else{
                            $displayModeDefault = Settings::where('setting', 'display_mode_default')->first();
                            if ($displayModeDefault){
                                $displayModeDefaultValue = $displayModeDefault->value;
                            }
                            $darkModeEnabledValue = false; //default value
                            if ($displayModeDefaultValue && $displayModeDefaultValue == 'dark'){
                                $darkModeEnabledValue = true;
                            }
                        }
                        if ($darkModeEnabledValue){
                            $switchChecked = 'checked';
                        } else {
                            $switchChecked = '';
                        }
                        $modeSwitcherTemplate = '<label class="switch switch--text switch--dark-mode" data-toggle="tooltip" data-placement="bottom" data-original-title="" data-dark-tooltip="'.$darkModeSwitchLang.'" data-light-tooltip="'.$lightModeSwitchLang.'">
                            <input class="switch__checkbox" tabindex="0" type="checkbox" name="display_mode_switcher" value="1" '.$switchChecked.' data-lagom-display-mode-switcher aria-label=""/>
                            <span class="switch__container">
                                <span class="switch__handle">
                                    <svg width="10" height="12" viewBox="0 0 10 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M6.81304 12C3.19407 12 0.25 9.3085 0.25 6C0.25 2.6915 3.19407 0 6.81304 0C7.84891 0 8.79836 0.2485 9.75 0.5895C8.13768 0.8415 4.62536 2.2225 4.62536 6C4.62536 9.727 7.86149 11.104 9.75 11.4105C8.92962 11.8335 7.84891 12 6.81304 12Z" fill="var(--brand-primary)"/>
                                    </svg>
                                </span>
                            </span>
                        </label>';
                        $buildInClasses .= ' dark-mode-switcher';

                        $navbar->addChild($parentName)
                            ->setBodyHtml($modeSwitcherTemplate)
                            ->setOrder($parentOrder)
                            ->setAttribute('modeSwitcher', true);

                    }
                }
            }
            if(\RSThemes\Helpers\AddonHelper::isExtensionEnabled("SupportHours")) {
                if(class_exists("\RSThemes\Models\SupportHoursWorkhours") && \RSThemes\Models\SupportHoursWorkhours::where("activated",1)->count()) {
                    if ($parent->content->type->name == 'Support Hours') {
                        $buildInClasses .= ' dropdown dropdown dropdown-select-list dropdown-support-hours';
                        $hover_triggered_submenu_expansion = Settings::where("setting", "hover_triggered_submenu_expansion")->first();
                        if ($hover_triggered_submenu_expansion && $hover_triggered_submenu_expansion->value == "enabled"){
                            $buildInClasses .= " dropdown-menu-hover";
                        }
                        $parentName = "SupportHours-{$parent->id}";
                        $parentLabel = MenuProcessor::getMenuItemLabel($parent, $language);
                        $supportHoursTemplate = '{$supportHours label="'.addslashes($parentLabel).'"}';
                        $navbar->addChild($parentName)
                            ->setBodyHtml($supportHoursTemplate)
                            ->setOrder($parentOrder);
                    }
                }
            }

            if (isset($parent->content->display_settings['dropdown']) && $parent->content->display_settings['dropdown'] == "mega"){
                $navItem = $navbar->getChild($parentName);
                if($navItem) {
                    $dropdownGraphic = $parent->content->display_settings['dropdown_graphic'];
                    $dropdownDesc = $parent->content->display_settings['dropdown_description'];

                    //$
                    if (isset($dropdownGraphic['icon']) && !empty($dropdownGraphic['icon'])) {
                        $megaMenuGraphic = '<i class="' . $dropdownGraphic['icon'] . '"></i>';
                    } elseif (isset($dropdownGraphic['predefined_icon']) && !empty($dropdownGraphic['predefined_icon'])) {
                        if (str_contains($dropdownGraphic['predefined_icon'], '.tpl')) {
                            $iconPath = __DIR__ . "/../../assets/svg-icon/{$dropdownGraphic['predefined_icon']}";
                        } else {
                            $iconPath = __DIR__ . "/../../assets/svg-icon/{$dropdownGraphic['predefined_icon']}.tpl";
                        }
                        if (file_exists($iconPath)) {
                            $megaMenuGraphic = str_replace('-default-not-menu-id', (string) random_int(100000, 999999999), file_get_contents($iconPath));
                        }
                    } elseif (isset($dropdownGraphic['predefined_illustration']) && !empty($dropdownGraphic['predefined_illustration'])) {
                        if (str_contains($dropdownGraphic['predefined_illustration'], '.tpl')) {
                            $iconPath = __DIR__ . "/../../assets/svg-illustrations/{$dropdownGraphic['predefined_illustration']}";
                        } else {
                            $iconPath = __DIR__ . "/../../assets/svg-illustrations/{$dropdownGraphic['predefined_illustration']}.tpl";
                        }

                        if (file_exists($iconPath)) {
                            $megaMenuGraphic = '<div class="dropdown-menu-sidebar-graphic predefined-graphic">' . str_replace('-default-not-menu-id', (string) random_int(100000, 999999999), file_get_contents($iconPath)) . '</div>';
                        }
                    } elseif ((isset($dropdownGraphic['media']) && !empty($dropdownGraphic['media']))) {
                        if (isset($dropdownGraphic['alternative_text_enabled']) && $dropdownGraphic['alternative_text_enabled'] == 1){
                            if (isset($dropdownGraphic['alternative_text_translations'])){
                                $altText = MenuProcessor::getMenuItemCommonTranslation($dropdownGraphic['alternative_text_translations'], $language);
                            }
                        } else {
                            $altText = $dropdownGraphic['media'];
                        }

                        $megaMenuGraphic = '<div class="dropdown-menu-sidebar-graphic"><img class="lazyload hidden" data-src="' . $vars['WEB_ROOT'] . '/templates/' . $vars['template'] . '/assets/img/page-manager/' . $dropdownGraphic['media'] . '" alt="' . $altText . '"/></div>';
                    }
                    if (isset($dropdownDesc) && !empty($dropdownDesc)) {
                        $translateDropdownDescription = MenuProcessor::getMenuItemCommonTranslation($dropdownDesc, $language);
                        if ($translateDropdownDescription && !empty($translateDropdownDescription)) {
                            $megaMenuDescription = '<div class="dropdown-menu-sidebar-desc">' . html_entity_decode(MenuProcessor::getMenuItemCommonTranslation($dropdownDesc, $language)) . '</div>';
                        }
                    }

                    $footerHtml = $megaMenuGraphic . $megaMenuDescription;

                    $navItem->setFooterHtml($footerHtml);
                }
            }

            /*** Item Style ***/
            if (isset($parent->content->display_settings['style'])) {
                $itemStyle = $parent->content->display_settings['style'][$layout['type']];
                if ($parentName == "My Account" && $parent->content->type->name == 'Client Account'){
                    $parentName = "Account";
                }
                $navItem = $navbar->getChild($parentName);
                if (isset($navItem) && !empty($itemStyle)) {
                    /*** Item Style - Button ***/
                    if ($itemStyle['layout'] == 'button') {
                        $target = "";
                        $rel = "";
                        // if ($parentName == "My Account" || $parentName == "Account"){
                        //     if (isset($vars['loggedinuser']) && $vars['loggedinuser']->first_name){
                        //         $parentLabel = $vars['loggedinuser']->first_name.' '.$vars['loggedinuser']->last_name;
                        //     }
                        //     else{
                        //         $parentLabel = $vars['clientsdetails']['firstname'].' '.$vars['clientsdetails']['lastname'];
                        //     }
                        // }
                        $uri = AddonHelper::convertUri($uri);
                        if (isset($parent->content->display_settings['target']) && $parent->content->display_settings['target'] == "1"){
                            $target = 'target="_blank"';
                        }
                        $relParts = [];
                        if (isset($parent->content->display_settings['noopener']) && $parent->content->display_settings['noopener'] == "1"){
                            $relParts[] = 'noopener';
                        }
                        if (isset($parent->content->display_settings['noreferrer']) && $parent->content->display_settings['noreferrer'] == "1"){
                            $relParts[] = 'noreferrer';
                        }
                        if (!empty($relParts)){
                            $rel = 'rel="'.implode(' ', $relParts).'"';
                        }
                        if ($itemStyle['button-style'] == "outline"){
                            $itemStyle['button-style'] = $itemStyle['button-style'].' btn-default';
                        }
                        if ($navbarType == "secondary"){
                            $itemStyle['button-style'] = $itemStyle['button-style'].' btn-xs';
                        }

                        if (isset($parent->content->display_settings['label_text'])){
                            $customLabelText = MenuProcessor::getMenuItemCommonTranslation($parent->content->display_settings['label_text'], $language);
                        }
                        if (isset($customLabelText) && $customLabelText && $customLabelText != ''){
                            $labelType = $parent->content->display_settings['label_type'];
                            $customLabel = '<span class="label label-'.$labelType.' label-xxs label-rounded">'.$customLabelText.'</span>';
                            $template = $parentLabel . $customLabel;
                        }
                        else{
                            $template = $parentLabel;
                        }

                        if ($parent->children_count > 0) {
                            $buttonTemplate = '
                                <a class="dropdown-toggle btn btn-'.$itemStyle['button-style'].'" href="#" data-toggle="dropdown" tabindex="0">
                                    <span>'.$template.'</span>
                                    <b class="ls ls-caret" aria-hidden="true"></b>
                                </a>';
                        }
                        else{
                            $buttonTemplate = '
                            <a tabindex="0" class="btn btn-'.$itemStyle['button-style'].'" href="'.$uri.'" '.$target.'>
                                <span>'.$template.'</span> 
                            </a>';
                        }

                        $navItem->setBodyHtml($buttonTemplate);
                    }
                    /*** Item Style - Link ***/
                    if ($itemStyle['layout'] != 'button') {

                        /*** Item Badge - Cart Items ***/
                        $cartItemCountBadge = false;
                        $cartItemAttributes = false;
                        if ($parentName == "View Cart" || $parent->content->display_settings['custom-data-classes'] == 'nav-item-cart'){
                            /*$cart = new WHMCS\OrderForm();
                            $cartItemCount = $cart->getNumItemsInCart();
                            $buildInClasses .= ' nav-item-cart';
                            $activeDisplay = \RSThemes\Models\Display::where('active', true)->value('name');
                            $displayRule = Capsule::table('rsthemes_display_rules')->where('display_id', $menu->display_id)->where('main_menu_id', $menu->id)->orWhere('secondary_menu_id', $menu->id)->first();

                            if ($displayRule->slug == "website" && $activeDisplay == "CMS"){
                                $cartItemBadgeHide = 'opacity-0';
                                $cartItemAttributes = 'data-cart-items-counter data-template="'.$vars['template'].'"';

                            }
                            else if ($cartItemCount > 0){
                                $cartItemBadgeHide = false;
                            }
                            else{
                                $cartItemCount = false;
                                $cartItemBadgeHide = 'hidden';
                            }
                            $cartItemCountBadge = '<span class="nav-badge badge badge-primary-faded ' . $cartItemBadgeHide . '" '. $cartItemAttributes .'><span >' . $cartItemCount . '</span></span>';
                            $navItem->setBadge($cartItemCountBadge);*/
                            $navItem->setBadge('{$viewCartBadge}');
                            if($parent->content->display_settings['custom-data-classes'] != 'nav-item-cart'){
                                $buildInClasses .= ' nav-item-cart';
                            }
                        }

                        /*** Item Font Icon ***/
                        if (isset($parent->content->content_settings['icon']) && !empty($parent->content->content_settings['icon'])) {
                            $itemIcon = $parent->content->content_settings['icon'];
                            if (strstr($itemIcon, 'fa-')){
                                $navItem->setIcon($itemIcon);
                            }
                            else{
                                $navItem->setIcon('fa fa-test ' . $itemIcon);
                            }

                            if ($itemStyle['layout'] == 'text'){
                                $buildInClasses .= ' nav-item-text-only';
                            }
                            if ($itemStyle['layout'] == 'icon') {
                                $buildInClasses .= ' nav-item-icon-only';
                            }
                        }

                        /*** Item Image Icon ***/
                        if (isset($parent->content->content_settings['predefined_icon']) && !empty($parent->content->content_settings['predefined_icon'])) {
                            $predefinedIcon = $parent->content->content_settings['predefined_icon'];
                            if (str_contains($predefinedIcon, '.tpl')) {
                                $iconPath = __DIR__ ."/../../assets/svg-icon/{$predefinedIcon}";
                            }
                            else{
                                $iconPath = __DIR__ ."/../../assets/svg-icon/{$predefinedIcon}.tpl";
                            }
                            $iconExists = false;

                            $iconHtml = '';
                            if (file_exists($iconPath)) {
                                $iconHtml = file_get_contents($iconPath);
                                $iconExists = true;
                            }

                            if ($iconExists) {
                                $navItem->setHeadingHtml($iconHtml);
                            }
                            if ($itemStyle['layout'] == 'text'){
                                $buildInClasses .= ' nav-item-text-only';
                            }
                            if ($itemStyle['layout'] == 'icon' && $iconExists) {
                                if ($navbarType == "primary"){
                                    $buildInClasses .= ' nav-item-icon-only';
                                }
                                else{
                                    $navItem->setLabel(false);
                                }
                            }
                        }

                        if (isset($parent->content->content_settings['media']) && !empty($parent->content->content_settings['media'])) {
                            if (isset($parent->content->content_settings['alternative_text_enabled']) && $parent->content->content_settings['alternative_text_enabled'] == 1){
                                if (isset($parent->content->content_settings['alternative_text_translations'])){
                                    $altText = MenuProcessor::getMenuItemCommonTranslation($parent->content->content_settings['alternative_text_translations'], $language);
                                }
                            } else {
                                $altText = $parent->content->content_settings['media'];
                            }
                            $iconHtml = '<img class="lazyload" data-src="'.$vars['WEB_ROOT'].'/templates/'.$vars['template'].'/assets/img/page-manager/'.$parent->content->content_settings['media'].'" alt="'.$altText.'"/>';
                            $navItem->setHeadingHtml($iconHtml);
                            if ($itemStyle['layout'] == 'text'){
                                $buildInClasses .= ' nav-item-text-only';
                            }
                            if ($itemStyle['layout'] == 'icon') {
                                if ($navbarType == "primary"){
                                    $buildInClasses .= ' nav-item-icon-only';
                                }
                                else{
                                    $navItem->setLabel(false);
                                }
                            }
                        }
                    }
                }
            }
            /*** Item Children ***/
            if ($parent->children_count > 0) {
                $domainsPageCount = 0;
                foreach ($parent->children as $child) {
                    /*** Declarate Variables ***/
                    if ($parentName == "My Account" && $parent->content->type->name == 'Client Account'){
                        $parentName = "Account";
                    }
                    $navItem = $navbar->getChild($parentName);
                    $childName = '';
                    $childOrder = $child->order * 100;
                    $childClientStatus = $child->content->display_settings['client-status'];
                    $childBuildInClasses = false;
                    $customChildLabel = false;
                    $customLabelText = false;

                    /*** Set Items - Check User Status / Active State ***/
                    if (!is_null($navItem) && ($childClientStatus == $userStatus || $childClientStatus == 'All') && $child->active) {
                        $divider = false;

                        /*** Child Item Type - Divider ***/
                        if ($child->content->type->name == 'Divider') {
                            $divider = true;
                        }
                        if (!$divider) {
                            /*** Child Item Type - WHMCS Page ***/
                            if ($child->content->type->name == 'WHMCS Page') {
                                $uri = 'index.php';
                                $childName = MenuProcessor::getMenuItemName($child);
                                $childLabel = MenuProcessor::getMenuItemLabel($child, $language);
                                $childDescription = MenuProcessor::getMenuItemDescription($child, $language);
                                $childBadge = false;
                                if(isset($child->content->content_settings['pageslug'])){
                                    $childPageName = $child->content->content_settings['pageslug'];
                                    $childPage = Page::where('slug', $childPageName)->first();
                                }else {
                                    $childPageName = $child->content->content_settings['page'];
                                    $childPage = Page::where('id', $childPageName)->first();
                                }

                                $childPageEnabled = true;

                                if ($childPage) {
                                    if ($childPage->custom_page) {
                                        if(\RSThemes\Helpers\AddonHelper::isExtensionEnabled("CMS") && $multiLang){
                                            $pageUrls = $childPage->getPageUrl();
                                            if(isset($pageUrls[\RSThemes\Helpers\CMSHelper::getCurrentLangName()]))
                                                $uri = \RSThemes\Helpers\CMSHelper::getCurrentLangUrl().$pageUrls[\RSThemes\Helpers\CMSHelper::getCurrentLangName()];
                                            else
                                                $uri = \RSThemes\Helpers\CMSHelper::getCurrentLangUrl().$childPage->url;
                                        }
                                        else
                                            $uri = $childPage->url;
                                    } else {
                                        if (isset($routes[$childPage->name])) {
                                            if (isset($routes[$childPage->name]['page'])) {
                                                $uri = $routes[$childPage->name]['page'];
                                            }
                                            if (isset($routes[$childPage->name]['routePath'])) {
                                                $uri = routePath($routes[$childPage->name]['routePath']);
                                            }
                                        }
                                        $pageConfig = MenuProcessor::getWhmcsPageConfiguration($childPage->name);
                                        if (!$pageConfig['enabled']) {
                                            $childPageEnabled = false;
                                        }

                                        if (isset($childPage->name) && $childPage->name == "account-user-management"){
                                            if (\Auth::client() && \Auth::client()->authedUserIsOwner() && !\WHMCS\Config\Setting::getValue("DisableClientAreaUserMgmt")){}
                                            else {
                                                $childPageEnabled = false;
                                            }
                                        }
                                        if (isset($childPage->name) && $childPage->name == "account-paymentmethods"){
                                            if (empty($conditionalLinks["updatecc"])) {
                                                $childPageEnabled = false;
                                            }
                                        }
                                        if (isset($childPage->name) && $childPage->name == "clientareasecurity"){
                                            if (empty($conditionalLinks["sso"])) {
                                                $childPageEnabled = false;
                                            }
                                        }
                                        if (isset($childPage->name) && $childPage->name == "user-accounts"){
                                            if (!\Auth::hasMultipleClients()) {
                                                $childPageEnabled = false;
                                            }
                                        }
                                        if (isset($childPage->name) && $childPage->name == "user-security"){
                                            if (empty($conditionalLinks["security"])) {
                                                $childPageEnabled = false;
                                            }
                                        }
                                    }
                                    if($childPage->name == "clientareadomains" && $vars['clientsstats']['numactivedomains'] > 0)
                                        $childBadge = "<span class='badge badge-info badge-right'>".$vars['clientsstats']['numactivedomains']."</span>";
                                    elseif($childPage->name == "supportticketslist" && $vars['clientsstats']['numactivetickets'] > 0)
                                        $childBadge = "<span class='badge badge-info badge-right'>".$vars['clientsstats']['numactivetickets']."</span>";
                                    elseif($childPage->name == "clientareainvoices" && $vars['clientsstats']['numoverdueinvoices'] > 0)
                                        $childBadge = "<span class='badge badge-danger badge-right'>".$vars['clientsstats']['numoverdueinvoices']."</span>";
                                    elseif($childPage->name == "clientareaquotes" && $vars['clientsstats']['numacceptedquotes'] > 0)
                                        $childBadge = "<span class='badge badge-info badge-right'>".$vars['clientsstats']['numacceptedquotes']."</span>";
                                    elseif($childPage->name == "clientareaproducts" && $vars['clientsstats']['productsnumactive'] > 0) {
                                        $childBadge = "<span class='badge badge-info badge-right'>" . $vars['clientsstats']['productsnumactive'] . "</span>";
                                    }

                                    if (isset($child->content->display_settings['label_text'])){
                                        $customLabelText = MenuProcessor::getMenuItemCommonTranslation($child->content->display_settings['label_text'], $language);
                                    }

                                    if (isset($customLabelText) && $customLabelText && $customLabelText != ''){
                                        if ($parent->content->display_settings['dropdown'] == "extended"){
                                            $labelSize = 'xs';
                                        }else{
                                            $labelSize = 'xxs';
                                        }
                                        $labelType = $child->content->display_settings['label_type'];
                                        $customChildLabel = '<span class="label label-'.$labelType.' label-'.$labelSize.' label-rounded">'.$customLabelText.'</span>';
                                    }

                                    if ($parent->content->display_settings['dropdown'] == "extended"){
                                        if($childDescription){
                                            $template = '<span class="menu-item-content"><span class="menu-item-title">'. $childLabel . $customChildLabel . '</span><span class="menu-item-desc">'. $childDescription .'</span></span>';
                                        }
                                        else{
                                            $template = '<span class="menu-item-content"><span class="menu-item-title">'. $childLabel . $customChildLabel . '</span></span>';
                                        }
                                    }
                                    elseif($parent->content->display_settings['dropdown'] == "mega"){
                                        // $template = '<span class="menu-item-content"><span class="menu-item-title">'. $childLabel . $customChildLabel . '</span></span>'
                                        // $template = '<span class="menu-item-content">'. $childLabel . $customChildLabel . '</span>';
                                        if($childDescription){
                                            $template = '<span class="menu-item-content has-desc"><span class="menu-item-title">'. $childLabel . $customChildLabel . '</span><span class="menu-item-desc">'. $childDescription .'</span></span>';
                                        }
                                        else{
                                            $template = '<span class="menu-item-content"><span class="menu-item-title">'. $childLabel . $customChildLabel . '</span></span>';
                                        }
                                    }
                                    else{
                                        $template = '<span class="menu-item-content">'.$childLabel . $customChildLabel .'</span>';
                                    }

                                    if ($childPageEnabled) {
                                        $navItem->addChild($childName, [
                                            'label' => $template,
                                            'uri' => $uri,
                                            'order' => $childOrder,
                                            'badge' => $childBadge
                                        ]);
                                    }
                                }
                            }

                            /*** Child Item Type - Custom Link ***/
                            if ($child->content->type->name == 'Custom Link' || $child->content->type->name == "Homepage") {

                                $childName = MenuProcessor::getMenuItemName($child);
                                $childLabel = MenuProcessor::getMenuItemLabel($child, $language);
                                $childDescription = MenuProcessor::getMenuItemDescription($child, $language);
                                $childUri = 'index.php';
                                if (!empty($child->content->content_settings['link'])) {
                                    $childUri = $child->content->content_settings['link'];
                                }
                                if (isset($child->content->display_settings['label_text'])){
                                    $customLabelText = MenuProcessor::getMenuItemCommonTranslation($child->content->display_settings['label_text'], $language);
                                }
                                if (isset($customLabelText) && $customLabelText && $customLabelText != ''){
                                    if ($parent->content->display_settings['dropdown'] == "extended"){
                                        $labelSize = 'xs';
                                    }else{
                                        $labelSize = 'xxs';
                                    }
                                    $labelType = $child->content->display_settings['label_type'];
                                    $customChildLabel = '<span class="label label-'.$labelType .' label-'.$labelSize.' label-rounded">'.$customLabelText.'</span>';
                                }

                                if ($parent->content->display_settings['dropdown'] == "extended"){
                                    if($childDescription){
                                        $template = '<span class="menu-item-content"><span class="menu-item-title">'. $childLabel . $customChildLabel . '</span><span class="menu-item-desc">'. $childDescription .'</span></span>';
                                    }
                                    else{
                                        $template = '<span class="menu-item-content"><span class="menu-item-title">'. $childLabel . $customChildLabel . '</span></span>';
                                    }
                                }
                                elseif($parent->content->display_settings['dropdown'] == "mega"){
                                    if($childDescription){
                                        $template = '<span class="menu-item-content has-desc"><span class="menu-item-title">'. $childLabel . $customChildLabel . '</span><span class="menu-item-desc">'. $childDescription .'</span></span>';
                                    }
                                    else{
                                        $template = '<span class="menu-item-content"><span class="menu-item-title">'. $childLabel . $customChildLabel . '</span></span>';
                                    }
                                }
                                else{
                                    $template = '<span class="menu-item-content">'.$childLabel . $customChildLabel .'</span>';
                                }
                                $navItem->addChild($childName, [
                                    'label' => $template,
                                    'uri' => $childUri,
                                    'order' => $childOrder
                                ]);
                            }

                            if ($child->content->type->name == 'Header') {
                                $childName = MenuProcessor::getMenuItemName($child);
                                $childLabel = MenuProcessor::getMenuItemLabel($child, $language);
                                $childDescription = MenuProcessor::getMenuItemDescription($child, $language);
                                $navItemClasses = "nav-header";
                                if (isset($child->content->display_settings['custom-data-classes'])) {
                                    if ($child->content->display_settings['custom-data-classes'] != ""){
                                        $navItemClasses .= ' '.$child->content->display_settings['custom-data-classes'];
                                    }
                                }
                                $navItem->addChild("Header-{$child->id}", [
                                    'bodyHtml' => $childLabel,
                                    'order' => $childOrder
                                ])->setClass($navItemClasses);
                            }

                            if ($child->content->type->name == 'Header Collapse') {
                                $childName = MenuProcessor::getMenuItemName($child);
                                $childLabel = MenuProcessor::getMenuItemLabel($child, $language);
                                $childDescription = MenuProcessor::getMenuItemDescription($child, $language);

                                if (isset($child->content->display_settings['style'])) {
                                    $childItemStyle = $child->content->display_settings['style']['layout'];
                                    $iconHtml = '';
                                    if (isset($child->content->content_settings['icon']) && !empty($child->content->content_settings['icon'])) {
                                        $itemIcon = $child->content->content_settings['icon'];
                                        if (!strstr($itemIcon, 'fa-')){
                                            $itemIcon = 'fa fa-test ' . $itemIcon;
                                        }
                                        $iconHtml = '<i class="'.$itemIcon.'"></i>';
                                    }
                                    if (isset($child->content->content_settings['predefined_icon']) && !empty($child->content->content_settings['predefined_icon'])) {
                                        $predefinedIcon = $child->content->content_settings['predefined_icon'];
                                        if (str_contains($predefinedIcon, '.tpl')) {
                                            $iconPath = __DIR__ ."/../../assets/svg-icon/{$predefinedIcon}";
                                        }
                                        else{
                                            $iconPath = __DIR__ ."/../../assets/svg-icon/{$predefinedIcon}.tpl";
                                        }
                                        if (file_exists($iconPath)) {
                                            $iconHtml = file_get_contents($iconPath);
                                        }
                                    }
                                    if (isset($child->content->content_settings['media']) && !empty($child->content->content_settings['media'])) {

                                        if (isset($child->content->content_settings['alternative_text_enabled']) && $child->content->content_settings['alternative_text_enabled'] == 1){
                                            if (isset($child->content->content_settings['alternative_text_translations'])){
                                                $altText = MenuProcessor::getMenuItemCommonTranslation($child->content->content_settings['alternative_text_translations'], $language);
                                            }
                                        } else {
                                            $altText = $child->content->content_settings['media'];
                                        }

                                        $iconHtml = '<img class="lazyload hidden" data-src="'.$vars['WEB_ROOT'].'/templates/'.$vars['template'].'/assets/img/page-manager/'.$child->content->content_settings['media'].'" alt="'.$altText.'"/>';
                                    }
                                    if ($childItemStyle == 'text'){
                                        $childBuildInClasses .= 'nav-item-text-only';
                                    }
                                    if ($childItemStyle == "icon"){
                                        $childBuildInClasses .= 'nav-item-icon-only';
                                    }

                                }


                                $collapseHTML = '<span tabindex="0" class="nav-header-item collapsed" data-toggle="collapse" data-target="#items-collapse-'.$child->id.'" role="button"><span class="nav-header-text">'.$iconHtml.$childLabel.'</span><b class="ls ls-caret" aria-hidden="true"></b></span>';
                                $navItem->addChild("Header-collapse-{$child->id}", [
                                    'bodyHtml' => $collapseHTML,
                                    'order' => $childOrder
                                ])->setClass('nav-header-collapse');
                            }

                            /*** Child Item Type - Predefined List ***/
                            if ($child->content->type->name == 'Predefined List') {
                                $list = $child->content->content_settings['list'];
                                $listOffset = 0;
                                if (!empty($list)) {
                                    $pageConfig = MenuProcessor::getWhmcsPageConfiguration("predefined_list.$list");
                                    if (!$pageConfig['enabled']) {
                                        continue;
                                    }
                                    /*** Predefined List - Product Groups ***/
                                    if ($list == 'Product Groups') {
                                        /* Mark this dropdown as a real "Product Groups" list container
                                           (used in the ClientAreaPrimaryNavbar hook to assign default icons) */
                                        $GLOBALS['rsServicesParents'][$navItem->getName()] = true;
                                        if (isset($child->content->display_settings['style'])) {
                                            $childItemStyle = $child->content->display_settings['style']['layout'];
                                            if ($childItemStyle == 'text'){
                                                $childBuildInClasses .= 'nav-item-text-only';
                                            }
                                            if ($childItemStyle == "icon"){
                                                $childBuildInClasses .= 'nav-item-icon-only';
                                            }
                                        }
                                        foreach (ProductGroup::notHidden()->sorted()->get() as $group) {
                                            if ($childItemStyle == "icon"){
                                                $childLabelList = false;
                                            } else {
                                                $childLabelList = $group->name;
                                            }
                                            $order = $childOrder + $listOffset;
                                            $navItem->addChild("{$group->name}", [
                                                'label' => $childLabelList,
                                                'uri' => $group->getRoutePath(),
                                                'order' => $order,
                                            ])->setClass($childBuildInClasses);;
                                            $listOffset++;
                                        }

                                        $addonChildren = getStoreAddonChildren($order + $listOffset);

                                        if (!empty($addonChildren)) {
                                            $navItem->addChild("Divider-{$child->id}", [
                                                'bodyHtml' => '-----',
                                                'order' => $childOrder + 10000
                                            ])->setClass('nav-divider');
                                            $listOffset ++;

                                            foreach ($addonChildren as $addon) {
                                                if ($childItemStyle == "icon"){
                                                    $childLabelList = false;
                                                } else {
                                                    $childLabelList = $addon['label'];
                                                }
                                                $order = $childOrder + 10000 + $listOffset;
                                                $navItem->addChild($addon['label'], [
                                                    'label' => $childLabelList,
                                                    'uri' => routePath('store-addon', $addon['url']),
                                                    'order' => $order,
                                                ])->setClass($childBuildInClasses);;
                                                $listOffset++;
                                            }
                                        }

                                    }
                                    /*** Predefined List - Client Details ***/
                                    if ($list == 'Client Details') {

                                        if (isset($vars['loggedinuser']) && $vars['loggedinuser']->first_name){

                                            if ($client->pivot->owner){
                                                $template = '<div class="dropdown-header-desc">
                                                ' . $client->companyname .'
                                                </div>';
                                            }
                                            else{
                                                $template = '';
                                            }
                                            $detailsClientId = false;
                                            if (Settings::where('setting', 'show_client_id')->first()->value && Settings::where('setting', 'show_client_id')->first()->value == "displayed"){
                                                $clientId = $vars['loggedinuser']->id;
                                                if (!is_null($client)){
                                                    if ($vars['loggedinuser']->id == $client->id){
                                                        if (Capsule::schema()->hasTable('ResellersCenter_ResellersClients')){
                                                            $resellersCheck = Capsule::table('ResellersCenter_ResellersClients')
                                                                ->where('client_id', $client->id)
                                                                ->value('id');
                                                        }
                                                        if (isset($resellersCheck) && $resellersCheck){
                                                            $clientId = $resellersCheck;
                                                        }
                                                    }
                                                }
                                                $detailsClientId = '#'.$clientId.' ';
                                            }
                                            $template .= '                                               
                                                <div class="dropdown-header-title">
                                                ' . $detailsClientId . $vars['loggedinuser']->first_name .' ' . $vars['loggedinuser']->last_name .'
                                                </div>
                                                ';
                                            $navItem->addChild("Client Details", [
                                                'label' => $template,
                                                'uri' => 'clientarea.php?action=details',
                                                'order' => $childOrder,
                                                'target' => '_blank',
                                            ]);
                                        }

                                        else if (!is_null($client)) {
                                            $detailsClientId = false;
                                            if (Settings::where('setting', 'show_client_id')->first()->value && Settings::where('setting', 'show_client_id')->first()->value == "displayed"){
                                                $clientId = $client->id;
                                                if (Capsule::schema()->hasTable('ResellersCenter_ResellersClients')){
                                                    $resellersCheck = Capsule::table('ResellersCenter_ResellersClients')
                                                        ->where('client_id', $client->id)
                                                        ->value('id');
                                                }
                                                if (isset($resellersCheck) && $resellersCheck){
                                                    $clientId = $resellersCheck;
                                                }
                                                $detailsClientId = '#'.$clientId.' ';
                                            }
                                            $template = ' 
                                                <div class="dropdown-header-desc">
                                                    ' . $client->companyname .'
                                                </div>
                                                <div class="dropdown-header-title">
                                                    ' . $detailsClientId . $client->fullName .'
                                                </div>
                                                ';
                                            $navItem->addChild("Client Details", [
                                                'label' => $template,
                                                'uri' => 'clientarea.php?action=details',
                                                'order' => $childOrder,
                                                'target' => '_blank',
                                            ]);
                                        }
                                    }

                                    /*** Predefined List - Download Categories ***/
                                    if ($list == 'Download Categories') {
                                        if (isset($child->content->display_settings['style'])) {
                                            $childItemStyle = $child->content->display_settings['style']['layout'];
                                            if ($childItemStyle == 'text'){
                                                $childBuildInClasses .= 'nav-item-text-only';
                                            }
                                            if ($childItemStyle == "icon"){
                                                $childBuildInClasses .= 'nav-item-icon-only';
                                            }
                                        }
                                        $downloadCats = Capsule::table('tbldownloadcats')->where('hidden', '')->orWhere('hidden', 0)->get();
                                        foreach ($downloadCats as $downloadCat) {
                                            if ($childItemStyle == "icon"){
                                                $childLabelList = false;
                                            } else {
                                                $childLabelList = $downloadCat->name;
                                            }
                                            $uri = StringConverter::toUpperCaseSlug($downloadCat->name);
                                            $order = $childOrder + $listOffset;
                                            $navItem->addChild("{$downloadCat->name}", [
                                                'label' => $childLabelList,
                                                'uri' => '/index.php?rp=/download/category/'.$downloadCat->id.'/' .$uri.'.html',
                                                'order' => $order
                                            ])->setClass($childBuildInClasses);
                                            $listOffset++;
                                        }
                                    }

                                    /*** Predefined List - Knowledgebase Categories ***/
                                    if ($list == 'Knowledgebase Categories') {
                                        if (isset($child->content->display_settings['style'])) {
                                            $childItemStyle = $child->content->display_settings['style']['layout'];
                                            if ($childItemStyle == 'text'){
                                                $childBuildInClasses .= 'nav-item-text-only';
                                            }
                                            if ($childItemStyle == "icon"){
                                                $childBuildInClasses .= 'nav-item-icon-only';
                                            }
                                        }
                                        $knowledgebaseCats = Capsule::table('tblknowledgebasecats')->where('hidden', '')->orWhere('hidden', 0)->get();
                                        foreach ($knowledgebaseCats as $knowledgebaseCat) {
                                            $uri = StringConverter::toUpperCaseSlug($knowledgebaseCat->name);
                                            if ($childItemStyle == "icon"){
                                                $childLabelList = false;
                                            } else {
                                                $childLabelList = $knowledgebaseCat->name;
                                            }
                                            $order = $childOrder + $listOffset;
                                            $navItem->addChild("{$knowledgebaseCat->name}", [
                                                'label' => $childLabelList,
                                                'uri' => '/index.php?rp=/knowledgebase/'.$knowledgebaseCat->id.'/'.$uri,
                                                'order' => $order
                                            ])->setClass($childBuildInClasses);
                                            $listOffset++;
                                        }
                                    }

                                    /*** Predefined List - MarketConnect Products ***/
                                    if ($list == 'MarketConnect Products' && \WHMCS\MarketConnect\MarketConnect::hasActiveServices()) {
                                        if (isset($child->content->display_settings['style'])) {
                                            $childItemStyle = $child->content->display_settings['style']['layout'];
                                            if ($childItemStyle == 'text'){
                                                $childBuildInClasses .= 'nav-item-text-only';
                                            }
                                            if ($childItemStyle == "icon"){
                                                $childBuildInClasses .= 'nav-item-icon-only';
                                            }
                                        }
                                        $marketConnectProducts = \WHMCS\MarketConnect\MarketConnect::getMenuItems(false);
                                        foreach ($marketConnectProducts as $marketConnectProduct) {
                                            if ($childItemStyle == "icon"){
                                                $childLabelList = false;
                                            } else {
                                                $childLabelList = $marketConnectProduct['label'];
                                            }
                                            $order = $childOrder + round($marketConnectProduct['order'] / 10) - 100;
                                            $navItem->addChild($marketConnectProduct['name'], [
                                                'label' => $childLabelList,
                                                'uri' => $marketConnectProduct['uri'],
                                                'order' => $order
                                            ])->setClass($childBuildInClasses);
                                        }
                                    }

                                    /*** Predefined List - Ticket Departments ***/
                                    if ($list == 'Ticket Departments') {
                                        if (isset($child->content->display_settings['style'])) {
                                            $childItemStyle = $child->content->display_settings['style']['layout'];
                                            if ($childItemStyle == 'text'){
                                                $childBuildInClasses .= 'nav-item-text-only';
                                            }
                                            if ($childItemStyle == "icon"){
                                                $childBuildInClasses .= 'nav-item-icon-only';
                                            }
                                        }
                                        $departments = \RSThemes\Models\TicketDepartments::orderBy('order')->get();

                                        foreach ($departments as $department) {
                                            $order = $childOrder + $listOffset;
                                            if ($childItemStyle == "icon"){
                                                $childLabelList = false;
                                            } else {
                                                $childLabelList = $department->name;
                                            }
                                            if ($userStatus == 'Logged-Out' && $department->clientsonly == "on"){}
                                            else{
                                                $navItem->addChild("{$department->name}", [
                                                    'label' => $childLabelList,
                                                    'uri' => 'submitticket.php?step=2&deptid=' . $department->id,
                                                    'order' => $order,
                                                ])->setClass($childBuildInClasses);
                                                $listOffset++;
                                            }
                                        }
                                    }
                                }
                            }

                            /*** Child Item Style ***/
                            if (isset($child->content->display_settings['style'])) {
                                $childItemStyle = $child->content->display_settings['style']['layout'];
                                $childItem = $navItem->getChild($childName);

                                if (isset($childItem) && !empty($childItemStyle)) {
                                    if (isset($child->content->content_settings['icon']) && !empty($child->content->content_settings['icon'])) {
                                        $itemIcon = $child->content->content_settings['icon'];
                                        if (strstr($itemIcon, 'fa-')){
                                            $childItem->setIcon($itemIcon);
                                        }
                                        else{
                                            $childItem->setIcon('fa fa-test ' . $itemIcon);
                                        }

                                        if ($childItemStyle == 'text'){
                                            $childBuildInClasses .= 'nav-item-text-only';
                                        }
                                        if ($childItemStyle == "icon"){
                                            $childItem->setLabel(false);
                                            $childBuildInClasses .= 'nav-item-icon-only';
                                        }
                                    }
                                    if (isset($child->content->content_settings['predefined_icon']) && !empty($child->content->content_settings['predefined_icon'])) {
                                        $predefinedIcon = $child->content->content_settings['predefined_icon'];
                                        if (str_contains($predefinedIcon, '.tpl')) {
                                            $iconPath = __DIR__ ."/../../assets/svg-icon/{$predefinedIcon}";
                                        }
                                        else{
                                            $iconPath = __DIR__ ."/../../assets/svg-icon/{$predefinedIcon}.tpl";
                                        }
                                        $iconExists = false;
                                        $iconHtml = '';
                                        if (file_exists($iconPath)) {
                                            $iconHtml = str_replace('-default-not-menu-id', (string) random_int(100000, 999999999), file_get_contents($iconPath));
                                            $iconExists = true;
                                        }
                                        if ($iconExists) {
                                            $childItem->setHeadingHtml($iconHtml);
                                        }
                                        if ($childItemStyle == 'text'){
                                            $childBuildInClasses .= ' nav-item-text-only';
                                        }
                                        if ($childItemStyle == 'icon' && $iconExists) {
                                            $childBuildInClasses .= ' nav-item-icon-only';
                                        }
                                    }
                                    if (isset($child->content->content_settings['media']) && !empty($child->content->content_settings['media'])) {
                                        if (isset($child->content->content_settings['alternative_text_enabled']) && $child->content->content_settings['alternative_text_enabled'] == 1){
                                            if (isset($child->content->content_settings['alternative_text_translations'])){
                                                $altText = MenuProcessor::getMenuItemCommonTranslation($child->content->content_settings['alternative_text_translations'], $language);
                                            }
                                        } else {
                                            $altText = $child->content->content_settings['media'];
                                        }
                                        $iconHtml = '<img class="lazyload hidden" data-src="'.$vars['WEB_ROOT'].'/templates/'.$vars['template'].'/assets/img/page-manager/'.$child->content->content_settings['media'].'" alt="'.$altText.'"/>';
                                        $childItem->setHeadingHtml($iconHtml);
                                        if ($childItemStyle == 'text'){
                                            $childBuildInClasses .= ' nav-item-text-only';
                                        }
                                        if ($childItemStyle == 'icon') {
                                            $childBuildInClasses .= ' nav-item-icon-only';
                                        }
                                    }
                                    if (
                                        (
                                            !isset($child->content->content_settings['icon']) &&
                                            !isset($child->content->content_settings['predefined_icon']) &&
                                            !isset($child->content->content_settings['media'])
                                        ) || (
                                            isset($child->content->content_settings['icon']) && empty($child->content->content_settings['icon']) &&
                                            isset($child->content->content_settings['predefined_icon']) && empty($child->content->content_settings['predefined_icon']) &&
                                            isset($child->content->content_settings['media']) && empty($child->content->content_settings['media'])
                                        )
                                    ){
                                        if ($childItemStyle == 'text'){
                                            $childBuildInClasses .= 'nav-item-text-only';
                                        }
                                    }
                                }
                            }

                            /*** Child Item Custom Classes ***/
                            if (isset($child->content->display_settings['custom-data-classes'])) {
                                $childItem = $navItem->getChild($childName);
                                $navItemClasses = false;
                                if (isset($childItem)) {
                                    if ($child->content->display_settings['custom-data-classes'] != ""){
                                        $navItemClasses .= ' '.$child->content->display_settings['custom-data-classes'];
                                    }
                                    if ($childBuildInClasses != ""){
                                        $navItemClasses .= ' '.$childBuildInClasses;
                                    }
                                    if ($navItemClasses){
                                        $childItem->setClass($navItemClasses);
                                    }
                                }
                            }

                            /*** Child Item - Set Target */
                            if (isset($child->content->display_settings['target']) && $child->content->display_settings['target'] == "1") {
                                $childItem = $navItem->getChild($childName);
                                if (isset($childItem)) {
                                    $childItem->setAttribute('target', '_blank');
                                }
                            }
                            /*** Child Item - Set rel attributes */
                            if (
                                (isset($child->content->display_settings['noopener']) && $child->content->display_settings['noopener'] == "1")
                                || (isset($child->content->display_settings['noreferrer']) && $child->content->display_settings['noreferrer'] == "1")
                            ) {
                                $childItem = $navItem->getChild($childName);
                                if (isset($childItem)) {
                                    $relParts = [];
                                    if (isset($child->content->display_settings['noopener']) && $child->content->display_settings['noopener'] == "1") {
                                        $relParts[] = 'noopener';
                                    }
                                    if (isset($child->content->display_settings['noreferrer']) && $child->content->display_settings['noreferrer'] == "1") {
                                        $relParts[] = 'noreferrer';
                                    }
                                    if (!empty($relParts)) {
                                        $childItem->setAttribute('rel', implode(' ', $relParts));
                                    }
                                }
                            }

                        } else {
                            /*** Child Item - Set Divider ***/
                            $navItem->addChild("Divider-{$child->id}", [
                                'bodyHtml' => '-----',
                                'order' => $childOrder,
                            ])->setClass('nav-divider');
                        }
                    }
                }
                /* ??? //parent has two domains pages (register & transfer) */
                if ($domainsPageCount == 2) {
                    $navbar->removeChild("{$parentName}");
                }
            }

            /* Item - Set classes */
            if (isset($parent->content->display_settings['custom-data-classes'])) {
                $navItem = $navbar->getChild($parentName);

                $navItemClasses = false;

                if (isset($navItem)) {
                    if ($itemStyle['layout'] == 'button') {
                        $navItemClasses .= ' nav-item-btn';
                    }
                    if ($positionRightClass != ""){
                        $navItemClasses .= ' '.$positionRightClass;
                    }
                    if ($parent->content->display_settings['custom-data-classes'] != ""){
                        $navItemClasses .= ' '.$parent->content->display_settings['custom-data-classes'];
                    }
                    if ($buildInClasses != ""){
                        $navItemClasses .= ' '.$buildInClasses;
                    }
                    if ($navItemClasses){
                        $navItem->setClass($navItemClasses);
                    }
                }
            }
            /* Item - Set Target */
            if (isset($parent->content->display_settings['target']) && $parent->content->display_settings['target'] == "1") {
                $navItem = $navbar->getChild($parentName);
                if (isset($navItem)) {
                    $navItem->setAttribute('target', '_blank');
                }
            }
            /* Item - Set rel attributes */
            if (
                (isset($parent->content->display_settings['noopener']) && $parent->content->display_settings['noopener'] == "1")
                || (isset($parent->content->display_settings['noreferrer']) && $parent->content->display_settings['noreferrer'] == "1")
            ) {
                $navItem = $navbar->getChild($parentName);
                if (isset($navItem)) {
                    $relParts = [];
                    if (isset($parent->content->display_settings['noopener']) && $parent->content->display_settings['noopener'] == "1") {
                        $relParts[] = 'noopener';
                    }
                    if (isset($parent->content->display_settings['noreferrer']) && $parent->content->display_settings['noreferrer'] == "1") {
                        $relParts[] = 'noreferrer';
                    }
                    if (!empty($relParts)) {
                        $navItem->setAttribute('rel', implode(' ', $relParts));
                    }
                }
            }
        }
    }
    MenuItem::sort($navbar);
}


function getStoreAddonChildren($startIndex){
    $matchingAddonConfigs = \WHMCS\Config\Module\ModuleConfiguration::with("productAddon")->where("entity_type", "addon")->where("setting_name", "configoption1")->whereIn("value", ["wp-toolkit-deluxe", "WordPress Toolkit with Smart Updates"])->get()->sort(function ($a, $b) {
        if ($a->value == $b->value) {
            return 0;
        }
        return $a->value == "wp-toolkit-deluxe" ? -1 : 1;
    })->take(1);
    $menuItemIndex = $startIndex;
    $addonChildren = [];
    foreach ($matchingAddonConfigs as $addonConfig) {
        $addonSlug = \Illuminate\Support\Str::slug($addonConfig->value);
        $addonChildren[$startIndex]['label'] = \WHMCS\Cart\Controller\ProductController::ADDON_SLUGS[$addonSlug]["friendlyName"];
        $addonChildren[$startIndex]['url'] = $addonSlug;

    }
    return $addonChildren;
}

function menuCleanWhmcs($type){
    if ($type == "primary"){
        $whmcsnavbar = Menu::primaryNavbar();
    } else if ($type == "secondary"){
        $whmcsnavbar = Menu::secondaryNavbar();
    }else
        return true;

    if (!is_null($whmcsnavbar->getChildren())) {
        foreach ($whmcsnavbar->getChildren() as $navbarItem){
            $whmcsnavbar->removeChild($navbarItem->getName());
        }
    }
    return true;
}

function menuGetCache($type, $language, $login){
    if (\RSThemes\Models\Settings::where('setting', 'menu_cache_disabled')->first() && \RSThemes\Models\Settings::where('setting', 'menu_cache_disabled_menu')->first() && \RSThemes\Models\Settings::where('setting', 'menu_cache_disabled')->first()->value == "1") {
        $typeDisable = $type;
        if(in_array($type, ['footerprimary', 'footersecondary', 'footersocial'])){
            $typeDisable = "footer";
        }
        if(\RSThemes\Models\Settings::where('setting', 'menu_cache_disabled_menu')->first()->value == "all" || \RSThemes\Models\Settings::where('setting', 'menu_cache_disabled_menu')->first()->value == $typeDisable) {
            return false;
        }
    }
    $loggedInUser = Auth::user();
    if($loggedInUser)
        $login = $login."_".$loggedInUser->id;
    menuCleanWhmcs($type);
    $currency = getCurrency($_SESSION['uid']);
    $item = HtmlCache::where("name", "navbar_cache_".$type."_".$language."_".$login."_".$currency['code'])->first();
    if (!empty($item?->html)) {
        return \RSThemes\Helpers\Hooks::runHook("navbar_html_parser", $item->html);
    }
    else
        return false;
}

function menuCache($type, $language, $login, $pageWebsite = NULL, $cacheDisabled = false, $footerData = false){
    global $clientsdetails;
    $uri = \RSThemes\Helpers\GetHomeVars::getCurrentUrl();
    $loggedInUser = Auth::user();
    if($loggedInUser)
        $login = $login."_".$loggedInUser->id;
    $loggedInClientFirstName = "";
    if (isset($clientsdetails->firstname)) {
        $loggedInClientFirstName = $clientsdetails->firstname;
    }
    $conditionalLinks = \WHMCS\ClientArea::getConditionalLinks();
    global $templates_compiledir;
    $currency = getCurrency($_SESSION['uid']);
    $template = \RSThemes\Helpers\AddonHelper::getCurrentTemplate();
    $smarty = new \Smarty();
    $vars = [];
    $smarty->caching = 0;
    $smarty->compile_dir = $templates_compiledir;
    $smarty->template_dir = \RSThemes\Helpers\RSThemes::Instance()->config('templates_dir')."../";
    $smarty = \RSThemes\Helpers\RSThemes::Instance()->addSmartyVariables($smarty);
    if($type == "footerprimary" || $type == "footersecondary" || $type == "footersocial"){
        $smarty->assign("rsFooter", $footerData);
    }elseif($type == "secondary") {
        $navbar = \Menu::secondaryNavbar($loggedInClientFirstName, $conditionalLinks);
    }else {
        $navbar = \Menu::primaryNavbar($loggedInClientFirstName, $conditionalLinks);
    }
    if(!is_null($pageWebsite) && is_object($pageWebsite) && \RSThemes\Helpers\AddonHelper::isExtensionEnabled("CMS")) {
        $smarty->assign('currentPageLangUrls', $pageWebsite->getPageFullUrl());
        $smarty->assign('pageType', $pageWebsite->display_type);
    }
    $smarty->assign('RSThemes', (new Template($template))->getVariables($vars));
    $styleName = AddonHelper::getTemplate()->getActiveStyle();
    $style = (new \RSThemes\Template\Style(AddonHelper::getTemplate(), ($styleName == 'default' ? '' : $styleName)));
    $smarty->assign('iconType', $style->getIconType());
    $smarty->assign('template', $template);
    $smarty->assign('rslang', Lang::factory(AddonHelper::getTemplate()->getFullPath()));
    $smarty->assign('WHMCSCurrency', $currency);
    $smarty->assign('WEB_ROOT', \RSThemes\Service\Util::getSystemUrl());
    $smarty->assign("navbar", $navbar);
    $smarty->registerPlugin("function", "lang", ["WHMCS\\Smarty", "langFunction"]);
    $multiLang = \RSThemes\Models\Settings::getValue('cms_language_urls');
    $smarty->assign("loggedin", (int) $loggedInUser->id);
    $smarty->assign("clientsdetails", $clientsdetails);
    $smarty->assign("loggedinuser", $loggedInUser);
    $smarty->assign("navtype", $type);
    $smarty->assign("multiLangEnabled", $multiLang);
    $smarty->assign("currentUrl", $uri);
    $smarty->assign("activeDisplay", \RSThemes\Models\Display::where('active', true)->value('name'));

    if(\RSThemes\Helpers\AddonHelper::isExtensionEnabled("CMS"))
        $locales = \RSThemes\Helpers\CMSHelper::getLocales();
    else
        $locales = \Lang::getLocales();
    $customLanguageListEnabled = \RSThemes\Models\Settings::where('setting', 'custom_language_list')->first();
    if (isset($customLanguageListEnabled) && $customLanguageListEnabled){
        if ($customLanguageListEnabled->value == "enabled"){
            $customAvailableLanguages = \RSThemes\Models\Settings::where('setting', 'custom_available_languages')->first();
            if (isset($customAvailableLanguages) && $customAvailableLanguages){
                $customAvailableLanguagesValue = $customAvailableLanguages->value;
                $languageList = json_decode($customAvailableLanguagesValue);
                if (!in_array('all', $languageList)) {
                    foreach ($locales as $key => $value) {
                        if (!in_array($value["language"], $languageList)) {
                            unset($locales[$key]);
                        }
                    }
                }
            }
        }
    }
    $smarty->assign("locales", $locales);
    $currenciesarray = \WHMCS\Billing\Currency::all(["id", "code", "prefix", "suffix", "default"])->toArray();
    if (count($currenciesarray) == 1) {
        $currenciesarray = "";
    }
    $smarty->assign("currencies", $currenciesarray);
    $templatePath = AddonHelper::getTemplate()->getFullPath();
    if($type == "footerprimary" || $type == "footersecondary" || $type == "footersocial") {
        $html = $smarty->fetch($templatePath . "/includes/footer/$type.tpl");
        $disableType = "footer";
    }else {
        $html = $smarty->fetch($templatePath . "/includes/navbar.tpl");
        $disableType = $type;
    }
    if (!$cacheDisabled && (!\RSThemes\Models\Settings::where('setting', 'menu_cache_disabled')->first() ||
            \RSThemes\Models\Settings::where('setting', 'menu_cache_disabled')->first()->value != "1" ||
            (\RSThemes\Models\Settings::where('setting', 'menu_cache_disabled')->first()->value == "1" &&
                (\RSThemes\Models\Settings::where('setting', 'menu_cache_disabled_menu')->first()->value != "all" && \RSThemes\Models\Settings::where('setting', 'menu_cache_disabled_menu')->first()->value != $disableType)
            ))) {
        HtmlCache::updateOrCreate(
            ['name' => "navbar_cache_".$type."_".$language."_".$login."_".$currency['code']],
            ['html' => $html]
        );
    }
    return \RSThemes\Helpers\Hooks::runHook("navbar_html_parser", $html);
}

/*
 * ******************************************
   6. Additional Navbar Hooks
 * ******************************************
 */


add_hook('ClientAreaPrimaryNavbar', 2, function ($primaryNavbar) {
    /* Services */
    if ($primaryNavbar && !is_null($primaryNavbar->getChild('Services'))) {
        $servicesNavbar =  $primaryNavbar->getChild('Services');

        if ($servicesNavbar && !is_null($servicesNavbar->getChild('My Licenses'))) {
            $servicesNavbar->getChild('My Licenses')->setIcon('fa-ticket ls ls-chain');
        }
    }

    /* Domains */
    if ($primaryNavbar && !is_null($primaryNavbar->getChild('Domains'))) {
        $domainNavbar =  $primaryNavbar->getChild('Domains');

        if ($domainNavbar && !is_null($domainNavbar->getChild('Manage DNS'))) {
            $domainNavbar->getChild('Manage DNS')->setIcon('fa-ticket ls ls-input-code');
        }
    }

    /* Project Managenemt */
    if ($primaryNavbar && !is_null($primaryNavbar->getChild('pm-addon-overview'))) {
        $primaryNavbar->getChild('pm-addon-overview')->setIcon('fa-folder lm lm-folder');
    }

    /* Market Connect Services */
    $mcServices = [
        'symantec' => 'fa-ticket ls ls-padlock',
        'weebly' => 'fa-ticket ls ls-dashboard',
        'spamexperts' => 'fa-ticket ls ls-envelope',
        'sitelock' => 'fa-ticket ls ls-shield',
        'codeguard' => 'fa-ticket ls ls-refresh',
        'marketgoo' => 'fas fa-ticket ls ls-search',
        'sitelockvpn' => 'fa-ticket ls ls-key',
        'ox' => 'fa-ticket ls ls-envelope',
        'siteBuilder' => 'fa-ticket ls ls-sitebuilder',
        'cpanelseo' => 'fa-ticket ls ls-box',
        'nordvpn' => 'fa-ticket ls ls-shield',
        'xovinow' => 'fas fa-ticket ls ls-search',
        'threesixtymonitoring' => 'fa-ticket lm lm-bar-graph',
        'WordPress Toolkit' => 'fa-ticket ls ls-addon',
        'socialbee' => 'fa-ticket ls ls-box',
    ];

    /* Assign Icons to MC Services */
    foreach ($primaryNavbar as $navItem){
        foreach($mcServices as $service => $icon){
            if (!is_null($navItem->getChild($service))){
                $navItem->getChild($service)->setIcon($icon);
            }
        }
    }

    /* Product Groups - only real dropdowns holding a "Product Groups" list
       (flagged in generateRsMenu by item type, not by child name) */
    $servicesItem = array_keys($GLOBALS['rsServicesParents'] ?? []);

    /* Set Icons in products list */
    foreach ($servicesItem as $item){
        if (!is_null($primaryNavbar->getChild($item))){
            $item = $primaryNavbar->getChild($item);
            $children = $item->getChildren();
            foreach ($children as $child){
                if ((strstr($child->getName(), "Dedicated") || strstr($child->getName(), "VPS") || strstr($child->getName(), "Hosting")) && $child->getIcon() == "" && $child->getHeadingHtml() == ""){
                    $child->setIcon('fa-ticket ls ls-hosting');
                }
                else if(strstr($child->getName(), "SSL") && $child->getIcon() == "" && $child->getHeadingHtml() == ""){
                    $child->setIcon('fa-ticket ls ls-shield');
                }
                else if ($child->getIcon() == "" && $child->getHeadingHtml() == ""){
                    $child->setIcon('fa-ticket ls ls-box');
                }
            }
        }
    }
});

/* http://git.mglocal/whmcs-products/social_media_log_in/-/issues/145 */
add_hook('ClientAreaSecondaryNavbar', 100, function ($secondaryNavbar)
{
    $accountDropdown = $secondaryNavbar->getChild('Account');
    if (is_null($accountDropdown)) {
        return;
    }
    //SOCIAL MEDIA CONNECTIONS item name here
    $navItem = $accountDropdown->getChild('uniqueMenuItemName');
    if (is_null($navItem)) {
        return;
    }
    $navItem->setOrder('700')->setIcon('fas fa-test ls ls-smartphone');
});


/* View Invoice - navbar language fix */
add_hook('ClientAreaPrimaryNavbar', -1, function ($primaryNavbar) {
    $fileName = basename($_SERVER['SCRIPT_FILENAME'] ?? '', '.php');
    if ($fileName !== 'viewinvoice') {
        return;
    }
    $language = null;
    if (\WHMCS\Session::exists("Language")) {
        $language = \WHMCS\Session::get("Language");
    } elseif ($user = (new \WHMCS\Authentication\CurrentUser())->user()) {
        $language = $user->language;
    }
    if (!empty($_GET['view_as_client']) && intval($_GET['view_as_client']) === 1) {
        $language = $language ?? 'english';
    }
    if ($language) {
        swapLang($language);
    }
});

\RSThemes\Helpers\Hooks::addHook("navbar_html_parser", function ($html) {
    $cart = new WHMCS\OrderForm();
    $cartItemCount = $cart->getNumItemsInCart();
    if ($cartItemCount > 0){
        $cartItemBadgeHide = "";
    }
    else{
        $cartItemCount = 0;
        $cartItemBadgeHide = 'hidden';
    }
    $cartItemCountBadge = '<span class="nav-badge badge badge-primary-faded ' . $cartItemBadgeHide . '">' . $cartItemCount . '</span>';
    return str_replace('{$viewCartBadge}', $cartItemCountBadge, $html);
});