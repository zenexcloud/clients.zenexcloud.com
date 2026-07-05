<div class="domain-search-tabs {if $tabsType == 'bottom'}domain-search-tabs-bottom mb-0{/if}">
    {if $tabHeading !== false}
        <h3 class="mb-0 h4">{$rslang->trans('domains.ai_search.title')}</h3>
    {/if}
    <div class="btn-tab-group {if $RSThemes.addonSettings.domain_search_default_classic  == 'enabled'}flex-row-reverse{/if}">
        <button type="button" data-domain-search-ai-button class="btn btn-sm {if !isset($smarty.get.query) && ($RSThemes.addonSettings.domain_search_default_classic  != 'enabled' || isset($smarty.get.message))}active{/if}" aria-expanded="false">
            <i class="m-0">{include file="$template/assets/img/aisearch-icon.svg"}</i> <span>{$rslang->trans('domains.ai_search.ai-tab-title')}</span>
        </button>
        <button type="button" data-domain-search-standard-button class="btn btn-sm {if isset($smarty.get.query) || ($RSThemes.addonSettings.domain_search_default_classic  == 'enabled' && !isset($smarty.get.message))}active{/if}" aria-expanded="false">
            <i class="ls ls-search m-0"></i> <span>{$rslang->trans('domains.ai_search.classic-tab-title')}</span>
        </button>
    </div>
</div>
