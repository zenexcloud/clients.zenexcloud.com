<h1 
    class="section__title"
    data-lagom-install-title
    data-title-default="Welcome to the Lagom WHMCS Products Installer"
    data-title-license-activated="License Verified Successfully!"
    data-title-progress="Installing Client Theme"
    data-title-progress-bundle="Installing Bundle Products"
    data-title-incompatible-software="Incompatible Software Detected!"
    data-title-error="Installation Process Interrupted!"
    data-title-success="Installation Completed!"
    data-title-licensekey="Enter Your Product License Key"
    data-title-licensekey-not-eligible="Your License Is Not Eligible for Version&nbsp;<span data-title-licensekey-not-eligible-version></span>"
>
    {if isset($licenseValidation) && $licenseValidation && $installAgreement}
        License Verified Successfully!
    {else}
        Welcome to the Lagom WHMCS Products Installer
    {/if}
</h1>