<h1 
    class="section__title"
    data-lagom-install-title
    data-title-default="{if isset($isBundleLicense) && $isBundleLicense}Ready to Update Your Products!{else}Ready to Update!{/if}"
    data-title-progress="Updating Client Theme"
    data-title-progress-bundle="Updating Bundle Products"
    data-title-incompatible-software="Incompatible Software Detected"
    data-title-error="Installation Process Interrupted!"
    data-title-success="Update Completed!"
    data-title-licensekey-not-eligible="Your License Is Not Eligible for Version&nbsp;<span data-title-licensekey-not-eligible-version></span>"
    data-title-licensekey="Change Your Product License Key"
>
    {if $installAgreement}
        {if isset($isBundleLicense) && $isBundleLicense}
            Ready to Update Your Products!
        {else}
            Ready to Update!
        {/if}
    {else}
        Welcome to the Lagom WHMCS Products Updater
    {/if}
</h1>