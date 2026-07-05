<div class="panel panel--collapse">
    <div class="collapse-toggle">
        <h6 class="top__title"> 
            {$lang.settings.section.order_process.show_included_config_costs.title}
            {if isset($tooltips.settings.order_process.show_included_config_costs.title)}
                {if isset($tooltips.settings.order_process.show_included_config_costs.url) && $tooltips.settings.order_process.show_included_config_costs.url != ""}
                    {assign var="popoverFooter" value="<a class='btn btn--secondary btn--xs' href='{$tooltips.settings.order_process.show_included_config_costs.url}' target='_blank'>Learn More</a>"}
                {else}
                    {assign var="popoverFooter" value=false}
                {/if}
                {include 
                    file="adminarea/includes/helpers/popover.tpl" 
                    popoverClasses="notification__popover"
                    popoverBody="{$tooltips.settings.order_process.show_included_config_costs.title}"
                    popoverFooter="{$popoverFooter}"
                }
            {/if}
        </h6>
        <label>
            <div class="switch">
                <input type="hidden" name="settings[show_included_config_costs]" value="hidden" />
                <input 
                    class="switch__checkbox" 
                    name="settings[show_included_config_costs]" 
                    value="true" type="checkbox" 
                    {if $settings['show_included_config_costs']=="true" } checked="checked" {/if}
                > 
                <span class="switch__container">
                    <span class="switch__handle"></span>
                </span>
            </div>
        </label>
    </div>
</div>