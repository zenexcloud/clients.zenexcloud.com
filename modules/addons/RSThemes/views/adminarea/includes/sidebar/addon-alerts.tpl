{foreach from=$alerts item=alert}
    <div class="list-group__item" {$alert.attributes}>
        <div class="list-group__item-title p-d">
            <i class="ls {$alert.icon}"></i>
            {$alert.title}
        </div>
        <div class="list-group__item-desc p-sm">
            {$alert.desc}
        </div>
        <div class="list-group__item-action">
            {foreach from=$alert.actions item=action}
                <a class="btn {$action.class} btn--notification" href="{$action.url}" {if $action.target}target="{$action.target}"{/if}>{$action.label}</a>
            {/foreach}
        </div>
    </div>
{/foreach}