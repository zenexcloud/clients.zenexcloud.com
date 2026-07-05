{**************************** 

RSThemes - Graphics
1. Categories Sidebar
    1.1. Products
    1.2. Product Addons
    1.3. Domains
    1.4. Support Departments
2. Content Tabs
    2.1. Products
    2.2. Product Addons
    2.3. Domains
    2.4. Support Departments
3. Actions
4. Modals
5. Scripts

*****************************}


{extends file="adminarea/includes/layout.tpl"}
{block name="template-heading"}
    {include file="adminarea/includes/breadcrumb.tpl"}
{/block}
{block name="template-tabs"}
    {include file="adminarea/includes/tabs.tpl"}
{/block}
{block name="template-content"}
    {assign var="templateName" value=(isset($template)) ? $template->getMainName() : ""}
    {assign var="templateVersion" value=(isset($template)) ? $template->getRSThemesVersion() : ""}
    <div class="section">
        <div class="d-flex">
            {* 1. Categories Sidebar *}
            <div class="app-main__sidebar">
                <div class="tabs tabs--block m-w-200 is-sticky">
                    <div class="tabs__nav"
                         data-options="navStorage:localStorage; localStorageId:custom-slider-23; slideToClickedSlide: true;">
                        <ul class="nav nav--tabs custom-nav-styles">
                            <div class="nav__header p-0x text-faded p-4">
                                Categories
                            </div>
                            {* 1.1. Products *}
                            <li class="nav__item {if (!isset($smarty.get.graphicTab) && !isset($smarty.get.tab)) || (isset($smarty.get.graphicTab) && $smarty.get.graphicTab == 'products') || (isset($smarty.get.tab) && $smarty.get.tab == "tab-graphics-products")} is-active {/if}">
                                <a class="nav__link" data-toggle="lu-tab" data-change-hash="true" href="#tab-graphics-products">
                                    <span class="nav__link-text">{if isset($lang.graphics.products.title)}{$lang.graphics.products.title}{else}Products{/if}</span>
                                </a>
                            </li>
                            {* 1.2. Product Addons *}
                            <li class="nav__item {if (isset($smarty.get.graphicTab) && $smarty.get.graphicTab == 'product-addons') || (isset($smarty.get.tab) && $smarty.get.tab == "tab-graphics-product-addons")} is-active {/if}">
                                <a class="nav__link" data-toggle="lu-tab" data-change-hash="true" href="#tab-graphics-product-addons">
                                    <span class="nav__link-text">{if isset($lang.graphics.addons.title)}{$lang.graphics.addons.title}{else}Product Addons{/if}</span>
                                </a>
                            </li>
                            {* 1.3. Domains *}
                            <li class="nav__item {if (isset($smarty.get.graphicTab) && $smarty.get.graphicTab == 'domains') || (isset($smarty.get.tab) && $smarty.get.tab == "tab-graphics-domains")} is-active {/if}">
                                <a class="nav__link" data-toggle="lu-tab" data-change-hash="true" href="#tab-graphics-domains">
                                    <span class="nav__link-text">{if isset($lang.graphics.domains.title)}{$lang.graphics.domains.title}{else}Domains{/if}</span>
                                </a>
                            </li>
                            {* 1.4. Support Departments *}
                            <li class="nav__item {if (isset($smarty.get.graphicTab) && $smarty.get.graphicTab == 'departments') || (isset($smarty.get.tab) && $smarty.get.tab == "tab-graphics-departments")} is-active {/if}">
                                <a class="nav__link" data-toggle="lu-tab" data-change-hash="true" href="#tab-graphics-departments">
                                    <span class="nav__link-text">{if isset($lang.graphics.departments.title)}{$lang.graphics.departments.title}{else}Support Departments{/if}</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            {* 2. Content Tabs *}
            <form
                action="{$helper->url('Template@saveGraphics',['templateName'=>$templateName])}"
                method="POST"
                class="app-main__content" 
                id="graphicsForm"
                data-graphics-manager
                data-assets-url="{$whmcsURL}/templates/{$themeName}/assets"
            >
                <div class="tabs__body">
                    <div class="tab-content">
                        {* 2.1. Products *}        
                        <div class="tab-pane{if (!isset($smarty.get.graphicTab) && !isset($smarty.get.tab)) || (isset($smarty.get.graphicTab) && $smarty.get.graphicTab == 'products') || (isset($smarty.get.tab) && $smarty.get.tab == "tab-graphics-products")} is-active {/if}" id="tab-graphics-products" data-graphics-manager-tab>
                            <div class="top m-b-4x">
                                <div class="top__toolbar">
                                    <h3 class="section__title">{if isset($lang.graphics.products.title)}{$lang.graphics.products.title}{/if}</h3>
                                    {if isset($docs.graphics.products)}
                                        {include file="adminarea/includes/helpers/docs.tpl" link=$docs.graphics.products}
                                    {/if}
                                </div>
                                <div class="top__toolbar is-right">
                                    <div class="top__search input-group">
                                        <span class="input-group__icon lm lm-search"></span>
                                        <input class="form-control input-group__form-control" value="" placeholder="Search..." data-graphics-manager-search>
                                    </div>
                                    {* <button type="button" data-graphics-manager-disable-all class="btn btn--default btn--outline">
                                        <span class="btn__text">{$lang.graphics.general.disable_all}</span>
                                        <span class="btn__preloader preloader"></span>
                                    </button> *}
                                </div>
                            </div>
                            {if isset($productGroups) && $productGroups}
                                {include file="./includes/products.tpl"}
                                {include 
                                    file="./includes/nodata/nodata.tpl"
                                    title="We couldn’t find anything matching your search."
                                    desc="Check your spelling or try different keywords."
                                    icon="category-search.tpl"
                                    type="search"
                                }
                            {else}
                                {include 
                                    file="./includes/nodata/nodata.tpl"
                                    title="You don’t have any items for which you could configure graphics."
                                    desc="Set up your first item in WHMCS settings to get started."
                                    icon="category-none.tpl"
                                }
                            {/if}
                        </div>
                        {* 2.2. Product Addons *}    
                        <div class="tab-pane{if (isset($smarty.get.graphicTab) && $smarty.get.graphicTab == 'product-addons') || (isset($smarty.get.tab) && $smarty.get.tab == "tab-graphics-product-addons")} is-active {/if}" id="tab-graphics-product-addons" data-graphics-manager-tab>
                            <div class="top m-b-4x">
                                <div class="top__toolbar">
                                    <h3 class="section__title">{if isset($lang.graphics.addons.title)}{$lang.graphics.addons.title}{/if}</h3>
                                    {if isset($docs.graphics.addons)}
                                        {include file="adminarea/includes/helpers/docs.tpl" link=$docs.graphics.addons}
                                    {/if}
                                </div>
                                <div class="top__toolbar is-right">
                                    <div class="top__search input-group">
                                        <span class="input-group__icon lm lm-search"></span>
                                        <input class="form-control input-group__form-control" value="" placeholder="Search..." data-graphics-manager-search>
                                    </div>
                                    {* <button type="button" data-graphics-manager-disable-all class="btn btn--default btn--outline">
                                        <span class="btn__text">{$lang.graphics.general.disable_all}</span>
                                        <span class="btn__preloader preloader"></span>
                                    </button> *}
                                </div>
                            </div>
                            {include file="./includes/product_addons.tpl"}
                            {include 
                                file="./includes/nodata/nodata.tpl"
                                title="We couldn’t find anything matching your search."
                                desc="Check your spelling or try different keywords."
                                icon="category-search.tpl"
                                type="search"
                            }
                        </div>
                        {* 2.3. Domains *}    
                        <div class="tab-pane{if (isset($smarty.get.graphicTab) && $smarty.get.graphicTab == 'domains') || (isset($smarty.get.tab) && $smarty.get.tab == "tab-graphics-domains")} is-active {/if}" id="tab-graphics-domains" data-graphics-manager-tab>
                            <div class="top m-b-4x">
                                <div class="top__toolbar">
                                    <h3 class="section__title">{if isset($lang.graphics.domains.title)}{$lang.graphics.domains.title}{/if}</h3>
                                    {if isset($docs.graphics.domains)}
                                        {include file="adminarea/includes/helpers/docs.tpl" link=$docs.graphics.domains}
                                    {/if}
                                </div>
                                <div class="top__toolbar is-right">
                                    <div class="top__search input-group">
                                        <span class="input-group__icon lm lm-search"></span>
                                        <input class="form-control input-group__form-control" value="" placeholder="Search..." data-graphics-manager-search>
                                    </div>
                                    {* <button type="button" data-graphics-manager-disable-all class="btn btn--default btn--outline">
                                        <span class="btn__text">{$lang.graphics.general.disable_all}</span>
                                        <span class="btn__preloader preloader"></span>
                                    </button> *}
                                </div>
                            </div>
                            {include file="./includes/domains.tpl"}
                            {include 
                                file="./includes/nodata/nodata.tpl"
                                title="We couldn’t find anything matching your search."
                                desc="Check your spelling or try different keywords."
                                icon="category-search.tpl"
                                type="search"
                            }
                        </div>
                        {* 2.4. Support Departments *}      
                        <div class="tab-pane{if (isset($smarty.get.graphicTab) && $smarty.get.graphicTab == 'departments') || (isset($smarty.get.tab) && $smarty.get.tab == "tab-graphics-departments")} is-active {/if}" id="tab-graphics-departments" data-graphics-manager-tab>
                            <div class="top m-b-4x" data-top-search>
                                <div class="top__toolbar">
                                    <h3 class="section__title">{if isset($lang.graphics.departments.title)}{$lang.graphics.departments.title}{/if}</h3>
                                    {if isset($docs.graphics.departments)}
                                        {include file="adminarea/includes/helpers/docs.tpl" link=$docs.graphics.departments}
                                    {/if}
                                </div>
                                <div class="top__toolbar is-right">
                                    <div class="top__search input-group">
                                        <span class="input-group__icon lm lm-search"></span>
                                        <input class="form-control input-group__form-control" value="" placeholder="Search..." data-graphics-manager-search>
                                    </div>
                                    {* <button type="button" data-graphics-manager-disable-all class="btn btn--default btn--outline">
                                        <span class="btn__text">{$lang.graphics.general.disable_all}</span>
                                        <span class="btn__preloader preloader"></span>
                                    </button> *}
                                </div>
                            </div>
                            {if isset($supportDepartments) && $supportDepartments}
                                {include file="./includes/departments.tpl"}
                                {include 
                                    file="./includes/nodata/nodata.tpl"
                                    title="We couldn’t find anything matching your search."
                                    desc="Check your spelling or try different keywords."
                                    icon="category-search.tpl"
                                    type="search"
                                }
                            {else}
                                {include 
                                    file="./includes/nodata/nodata.tpl"
                                    title="You don’t have any items for which you could configure graphics."
                                    desc="Set up your first item in WHMCS settings to get started."
                                    icon="category-none.tpl"
                                }
                            {/if}
                        </div>
                    </div>    
                </div>    
            </form>
        </div>
    </div>
{/block}

{* 3. Actions *}
{block name="template-actions"}
    <div class="app-main__actions">
        <div class="container">
            <button
                class="btn btn--primary" 
                data-changes-save="#graphicsForm" data-form-validate="#graphicsForm"
                type="button"
                data-check-unsaved-changes
            >
                <span class="btn__text">Save Changes</span>
                <span class="btn__preloader preloader"></span>
            </button>
            <a 
                class="btn btn--default btn--outline" 
                href="{$helper->url('Template@graphics',['templateName'=>$templateName])}"
            >
                <span class="btn__text">Cancel</span>
                <span class="btn__preloader preloader"></span>
            </a>
        </div>
    </div>
{/block}

{* 4. Modals *}
{block name="template-modals"}
    {* 4.1. Unsaved Changes *}
    {include file="adminarea/includes/modals/unsaved-changes.tpl"}

    {* 4.2. Save Confirmation *}
    {include file="adminarea/includes/modals/save-confirmation.tpl"}

    {* 4.3. Main Graphic *}
    {include file="./includes/modals/graphic-main.tpl"}

    {* 4.4. Condensed Graphic *}
    {include file="./includes/modals/graphic-condensed.tpl"}

    {* 4.5. Remove Graphic *}
    {include file="./includes/modals/graphic-remove.tpl"}
{/block}

{* 4. Scripts *}
{block name="template-scripts"}
    <script type="text/javascript" src="{$helper->script('graphics-manager.js')}?v={$templateVersion}"></script>
{/block}