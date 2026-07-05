<div class="tab-container">
    <p class="tab-desc p-sm mb-0">{$rslang->trans('support.additional_tab.desc')}</p>
    <div class="tab-details mb-0">
        {foreach item=information from=$customfields}
            {if $information.rawvalue != ""}
                <div class="information">
                    <p class="p-xs mb-0 information-title">{$information.name}</p>
                    <p class="p-xs mb-0 information-value">
                        <i class="{if $information.type == "link"}ls ls-chain{elseif $information.type == "text"}ls ls-dns{elseif $information.type == "textarea"}ls ls-document{elseif $information.type == "tickbox"}ls ls-check{elseif $information.type == "dropdown"}lm lm-extend{else}ls ls-denial{/if}"></i>
                        {if $information.type == "textarea"}
                            {$information.value|nl2br}
                        {else}
                            {$information.value}
                        {/if}
                    </p>
                </div>
            {/if}
        {/foreach}
    </div>
</div>