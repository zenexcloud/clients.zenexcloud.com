<div class="media__no-data media__no-data--full msg {if $type == "search"}is-hidden{/if}" {if $type == "search"}data-graphics-manager-search-no-data{/if}>
    <div class="msg__icon i-c-6x">
        {include file="./../../../../../assets/svg-icons/$icon"}
    </div>
    <div class="msg__body">
        <span class="msg__title">{$title}</span>
        <span class="msg__description">{$desc}</span>
        {if $type == "search"}
            <div class="msg__actions">
                <button 
                    type="button" 
                    data-graphics-manager-search-reset
                    class="btn btn--sm btn--default btn--outline"
                >
                    Reset Filter
                </button>
            </div>
        {/if}
    </div>
</div>