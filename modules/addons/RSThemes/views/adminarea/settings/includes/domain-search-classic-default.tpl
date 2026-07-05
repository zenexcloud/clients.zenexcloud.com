<div class="panel panel--collapse">
    <div class="collapse-toggle">
        <h6 class="top__title">
            {$lang.settings.section.general.domain_search_classic_default.title}
            {if isset($tooltips.settings.general.domain_search_classic_default.title)}
                {if isset($tooltips.settings.general.domain_search_classic_default.url) && $tooltips.settings.general.domain_search_classic_default.url != ""}
                    {assign var="popoverFooter" value="<a class='btn btn--secondary btn--xs' href='{$tooltips.settings.general.domain_search_classic_default.url}' target='_blank'>Learn More</a>"}
                {else}
                    {assign var="popoverFooter" value=false}
                {/if}
                {include 
                    file="adminarea/includes/helpers/popover.tpl" 
                    popoverClasses="notification__popover"
                    popoverBody="{$tooltips.settings.general.domain_search_classic_default.title}"
                    popoverFooter="{$popoverFooter}"
                }
            {/if}
        </h6>
        <label>
            <div class="switch">
                <input type="hidden" name="settings[domain_search_default_classic]" value="disabled"/>
                <input class="switch__checkbox"
                        name="settings[domain_search_default_classic]" value="enabled"
                        type="checkbox" {if isset($settings['domain_search_default_classic']) && $settings['domain_search_default_classic'] != "disabled" } checked="checked" {/if}>
                <span class="switch__container">
                    <span class="switch__handle"></span>
                </span>
            </div>
        </label>
    </div> 
</div>
