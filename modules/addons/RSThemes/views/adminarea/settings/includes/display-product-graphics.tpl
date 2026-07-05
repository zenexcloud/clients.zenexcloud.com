<div class="panel panel--collapse">
    <div class="collapse-toggle">
        <h6 class="top__title">
            {$lang.settings.section.general.display_product_graphics.title}
            {if isset($tooltips.settings.general.display_product_graphics.title)}
                {if isset($tooltips.settings.general.display_product_graphics.url) && $tooltips.settings.general.display_product_graphics.url != ""}
                    {assign var="popoverFooter" value="<a class='btn btn--secondary btn--xs' href='{$tooltips.settings.general.display_product_graphics.url}' target='_blank'>Learn More</a>"}
                {else}
                    {assign var="popoverFooter" value=false}
                {/if}
                {include 
                    file="adminarea/includes/helpers/popover.tpl" 
                    popoverClasses="notification__popover"
                    popoverBody="{$tooltips.settings.general.display_product_graphics.title}"
                    popoverFooter="{$popoverFooter}"
                }
            {/if}
        </h6>
        <label>
            <div class="switch">
                <input type="hidden" name="settings[display_product_graphics]" value="disabled"/>
                <input class="switch__checkbox"
                        name="settings[display_product_graphics]" value="enabled"
                        type="checkbox" {if isset($settings['display_product_graphics']) && $settings['display_product_graphics'] != "disabled" } checked="checked" {/if}>
                <span class="switch__container">
                    <span class="switch__handle"></span>
                </span>
            </div>
        </label>
    </div> 
</div>