<div class="panel panel--collapse">
    <div class="collapse-toggle">
        <h6 class="top__title">
            {$lang.settings.section.layout.hide_breadcrumbs.title}
            {if isset($tooltips.settings.layout.hide_breadcrumbs.title)}
                {if isset($tooltips.settings.layout.hide_breadcrumbs.url) && $tooltips.settings.layout.hide_breadcrumbs.url != ""}
                    {assign var="popoverFooter" value="<a class='btn btn--secondary btn--xs' href='{$tooltips.settings.layout.hide_breadcrumbs.url}' target='_blank'>Learn More</a>"}
                {else}
                    {assign var="popoverFooter" value=false}
                {/if}
                {include 
                    file="adminarea/includes/helpers/popover.tpl" 
                    popoverClasses="notification__popover"
                    popoverBody="{$tooltips.settings.layout.hide_breadcrumbs.title}"
                    popoverFooter="{$popoverFooter}"
                }
            {/if}
        </h6>
        <label>
            <div class="switch">
                <input type="hidden" name="settings[hide_breadcrumbs]" value="disabled"/>
                <input class="switch__checkbox"
                        name="settings[hide_breadcrumbs]" value="enabled"
                        type="checkbox" {if isset($settings['hide_breadcrumbs']) && $settings['hide_breadcrumbs'] == "enabled"} checked="checked" {/if}>
                <span class="switch__container">
                    <span class="switch__handle"></span>
                </span>
            </div>
        </label>
    </div> 
</div>