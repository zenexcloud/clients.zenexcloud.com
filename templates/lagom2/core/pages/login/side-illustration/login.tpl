<div class="main-body main-body-has-sidebar-illustration">
    <div class="main-body-content">
        {include file="$template/includes/login/login.tpl" showLanguageChooser=true showLogo=true}
    </div>
    <div class="main-body-sidebar-illustration is-animated main-body-sidebar-illustration-{$loginSidebarStyle}">
        <div class="d-flex justify-content-center align-items-center">
            {if $RSThemes.styles.iconType == "modern"}
                {include file="$template/assets/svg-illustrations/login-page/side/modern/side-illustration.tpl"}
                {include file="$template/assets/svg-illustrations/login-page/side/modern/bottom-side-illustration.tpl"}
            {else}
                {include file="$template/assets/svg-illustrations/login-page/side/side-illustration.tpl"}
                {include file="$template/assets/svg-illustrations/login-page/side/bottom-side-illustration.tpl"}
            {/if}
        </div>
    </div>
</div>
