{if file_exists("templates/$template/overwrites/header.tpl")}
    {include file="{$template}/overwrites/header.tpl"}
{else}
    <!DOCTYPE html>
    <html {if (isset($display_mode_switcher) && is_array($display_mode_switcher) && $display_mode_switcher['dark'] == "true") || (isset($RSThemes.addonSettings.display_mode_switcher) && $RSThemes.addonSettings.display_mode_switcher == "1" && isset($RSThemes.addonSettings.display_mode_type) && $RSThemes.addonSettings.display_mode_type == "force")}class="lagom-dark-mode"{/if} lang="{$activeLocale.languageCode}" {if ($language == 'arabic' || $language == 'hebrew' || $language == 'farsi') && file_exists("templates/{$template}/assets/css/theme-rtl.css")}dir="rtl"{/if}>
    <head>
        <meta charset="{$charset}" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        {include file="$template/includes/common/seo.tpl"}
        {include file="$template/includes/head.tpl"}
        {$headoutput}

        {if $RSThemes.addonSettings.show_schema == 'on'}
            {capture name="orgLogo"}{$systemurl}assets/img/logo.png{/capture}
            {literal}
                <script type="application/ld+json">
                    {
                    "@context": "https://schema.org",
                    "@type": "Organization",
                    {/literal}
                    "name": {$companyname|json_encode},
                    "url": {$systemurl|json_encode},
                    "logo": {$smarty.capture.orgLogo|json_encode}
                    {literal}
                    }
                </script>
            {/literal}
        {/if}

        {if isset($activeDisplay) && $activeDisplay == 'CMS' && $pageType == "website"}
            <link rel="preload" href="{$WEB_ROOT}/assets/fonts/css/fontawesome.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
            <link rel="preload" href="{$WEB_ROOT}/assets/fonts/css/fontawesome-solid.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
            <link rel="preload" href="{$WEB_ROOT}/assets/fonts/css/fontawesome-regular.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
            <link rel="preload" href="{$WEB_ROOT}/assets/fonts/css/fontawesome-light.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
            <link rel="preload" href="{$WEB_ROOT}/assets/fonts/css/fontawesome-brands.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
            <link rel="preload" href="{$WEB_ROOT}/assets/fonts/css/fontawesome-duotone.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
        {else}
            <link href="{$WEB_ROOT}/assets/fonts/css/fontawesome.min.css" rel="stylesheet">
            <link href="{$WEB_ROOT}/assets/fonts/css/fontawesome-solid.min.css" rel="stylesheet">
            <link href="{$WEB_ROOT}/assets/fonts/css/fontawesome-regular.min.css" rel="stylesheet">
            <link href="{$WEB_ROOT}/assets/fonts/css/fontawesome-light.min.css" rel="stylesheet">
            <link href="{$WEB_ROOT}/assets/fonts/css/fontawesome-brands.min.css" rel="stylesheet">
            <link href="{$WEB_ROOT}/assets/fonts/css/fontawesome-duotone.min.css" rel="stylesheet">
        {/if}
    </head>
    <body class="lagom{if $bodyClasses} {$bodyClasses}{if $bodyClasses|strstr:'page-login' && isset($RSThemes.pages[$templatefile].name) && $RSThemes.pages[$templatefile].name != 'sidebar' && $RSThemes.pages[$templatefile].name != 'side-illustration'} page-login-{$loginBgStyle}{/if}{/if}{if !$loggedin} lagom-not-portal{/if}{if isset($RSThemes.layouts.vars.bodyClass)} {$RSThemes.layouts.vars.bodyClass}{/if}{if isset($RSThemes.styles.vars.bodyClass)} {$RSThemes.styles.vars.bodyClass}{/if}{if $inShoppingCart} page-order{/if}{if isset($templatefile) && !$templatefile|strstr:"/"} page-{$templatefile}{/if}{if $pageModuleName} page-{$pageModuleName}{/if}{if $module} page-{$module|lower|replace:" ":""}{/if}{if isset($mgCaResult['vars']['mainName'])} page-{$mgCaResult['vars']['mainName']|lower|replace:" ":""}{/if}{if $loggedin} page-user-logged{/if}{if (isset($RSThemes['pages'][$templatefile]['config']['isFullPage']) && $RSThemes['pages'][$templatefile]['config']['isFullPage'] == "1") || (isset($RSThemes['pages'][$templatefile]['optionvars']['isFullPage']) && $RSThemes['pages'][$templatefile]['optionvars']['isFullPage'] == "true") || (isset($templatefile) && $templatefile=="oauth/layout")} page-type-full{/if}{if $pageType == "website" && $activeDisplay == "CMS"} page-lagom-cms{/if}{if isset($RSThemes.addonSettings.mobile_menu_style) && $RSThemes.addonSettings.mobile_menu_style == 'dropdown'} nav-mobile-dropdown{/if}{if isset($RSThemes.addonSettings.capitalize_section_titles) &&  $RSThemes.addonSettings.capitalize_section_titles == "disabled" && ($isSite || isset($custompage))} inherit-section-titles{/if}{if isset($RSThemes.addonSettings.hide_discounts) &&  $RSThemes.addonSettings.hide_discounts == "true"} hide-discounts{/if}{if isset($RSThemes.pageSettings.body_class)} {$RSThemes.pageSettings.body_class}{/if}{if isset($RSThemes.pageSettings.promo.promotionTheme)} page-promotion-{$RSThemes.pageSettings.promo.promotionTheme}{/if}{if isset($RSThemes.pageSettings.blog_article) && $RSThemes.pageSettings.blog_article} lagom-blog-article-page{/if}" {if isset($lagomClientAlerts) && $lagomClientAlerts->header} data-floating-notification="true" {/if} data-phone-cc-input="{$phoneNumberInputStyle}">

    {if isset($lagomClientAlerts) && $lagomClientAlerts->header} 
        {$lagomClientAlerts->header}
    {/if}

    {if $captcha}{$captcha->getMarkup()|replace:'href=':'target="_blank" href='}{/if}
    {$headeroutput}

    {if isset($RSThemes.layouts)}
        {include file=$RSThemes['layouts']['mediumPath']}
    {else}
        {include file="templates/{$template}/core/layouts/main-menu/default/default.tpl"}
    {/if}
{/if}