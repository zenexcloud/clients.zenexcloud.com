<div id="rs-module">
    <div class="app-main app-main--installation">
        {include file="./../install/includes/app-bg.tpl"}
        <div class="app-main__body">    
            <div class="container">
                <div class="section">
                    <div class="section__header">
                        <a href="https://lagom.rsstudio.net" target="_blank">
                            {include file="./../install/includes/app-logo.tpl"}
                        </a>
                    </div>
                    <div class="section__body" data-lagom-install-container>
                        {* Caption *}
                        {include file="./includes/caption.tpl"}

                        {* Title *}
                        {include file="./includes/title.tpl"}
                        
                        {* Description *}
                        {include file="./includes/desc.tpl"}
                        
                        {* Section Agreement *}
                        {if !$installAgreement}
                            {include file="./../install/includes/section-agreement.tpl"}
                        {/if}

                        {* Section License Key *}
                        {include file="./../install/includes/section-licensekey.tpl"}

                        {* Section Alert *}
                        {include file="./includes/section-alert.tpl"}
                        
                        {* Section Steps *}
                        {if isset($bundles) && $bundles}
                            {include file="./includes/section-steps.tpl"}
                        {/if}

                        {* Section Progress *}
                        {include file="./includes/section-progress.tpl"}

                        {* Section Actions *}
                        {include file="./includes/section-actions.tpl"}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript" src="{$helper->script('vendor.js')}?v={$template->getRSThemesVersion()}"></script>
<script type="text/javascript" src="{$helper->script('core.js')}?v={$template->getRSThemesVersion()}"></script>
<script type="text/javascript" src="{$helper->script('rsthemes.js')}?v={$template->getRSThemesVersion()}"></script>
<script type="text/javascript" src="{$helper->script('installation.js')}?v={$template->getRSThemesVersion()}"></script>