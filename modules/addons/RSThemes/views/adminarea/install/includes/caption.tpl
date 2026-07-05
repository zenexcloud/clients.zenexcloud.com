<span 
    class="section__caption p-xlg"
    data-lagom-install-caption
    data-caption-default="Lagom Products Installer"
    data-caption-bundle="Lagom Bundle Installation"
    data-caption-single="Lagom Client Theme Installation"
>
    {if isset($licenseValidation) && $licenseValidation && $installAgreement}
        {if isset($isBundleLicense) && $isBundleLicense}
            Lagom Bundle Installation
        {else}
            Lagom Client Theme Installation
        {/if}
    {else}
        Lagom Products Installer
    {/if}
</span>