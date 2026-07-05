<span 
    class="section__caption p-xlg"
    data-lagom-install-caption
    data-caption-default="Lagom Products Updater"
    data-caption-bundle="Lagom Bundle Update"
    data-caption-single="Lagom Client Theme Update"
>
    {if $installAgreement}
        {if isset($isBundleLicense) && $isBundleLicense}
            Lagom Bundle Update
        {else}
            Lagom Client Theme Update
        {/if}
    {else}
        Lagom Products Updater
    {/if}
</span>