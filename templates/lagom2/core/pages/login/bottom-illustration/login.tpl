<div class="main-body main-body-has-bottom-illustration">
    <div class="container">
        {include file="$template/includes/login/login.tpl" showLanguageChooser=true showLogo=true}
    </div>
    <div class="main-body-bottom-illustration is-animated">
        <div class="d-flex justify-content-center">
        {if !isset($RSThemes['pages'][$templatefile]['config']['bottomIllustration']) || $RSThemes['pages'][$templatefile]['config']['bottomIllustration'] == "Illustration 1"}
            {if $RSThemes.styles.iconType == "modern"}
                {include file="$template/assets/svg-illustrations/login-page/bottom/modern/bottom-illustration.tpl"}
            {else}
                {include file="$template/assets/svg-illustrations/login-page/bottom/bottom-illustration.tpl"}
            {/if}

        {else}
            {if $RSThemes.styles.iconType == "modern"}
                {include file="$template/assets/svg-illustrations/login-page/bottom/modern/bottom-side-illustration.tpl"}
            {else}
                {include file="$template/assets/svg-illustrations/login-page/bottom/bottom-side-illustration.tpl"}
            {/if}
        {/if}
        </div>
    </div>
</div>
