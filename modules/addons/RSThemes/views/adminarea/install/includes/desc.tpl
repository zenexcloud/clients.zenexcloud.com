<p 
    class="section__desc"
    data-lagom-install-desc
    data-desc-default="Thank you for choosing Lagom products! We’re glad to have you with us. To begin the installation process, please click the button below. This will guide you through the next steps and help you set everything up quickly and smoothly."
    data-desc-license-activated="Your license key has been successfully verified and includes access to the Lagom Client Theme. You can now start the installation. <b>The process may take a few minutes, depending on your server’s performance.</b>"
    data-desc-bundle-license-activated="Click the button to install the following products. The process may take a few minutes, depending on your server’s performance. <b>Please note that the products will be automatically activated once the installation is complete.</b>"
    data-desc-progress="Below, you can monitor the progress. You’ll be informed as soon as it’s finished, so you can start using your product and take full advantage of its features."
    data-desc-progress-bundle="You can monitor the installation below and see the status of each product. They will be installed sequentially, and you’ll be notified when the process is complete."
    data-desc-incompatible-software="We have detected software that may be incompatible with the Lagom Client Theme. While this won’t prevent installation, it could impact the performance or functionality of your product. We recommend checking compatibility and updating the software where possible."
    data-desc-progress-long="The installation process is taking longer than expected. This may be due to system performance or network issues. Please be patient as we complete the installation. If the issue persists, please contact our support team for assistance."
    data-desc-error="The installation could not be completed due to the following errors. Resolve the issues listed below and try again. If you continue to experience problems, our support team is available to help."
    data-desc-success="The product has been installed. You can now click the button to access the RS Themes addon panel to manage it, or view our documentation for detailed guides and support resources."
    data-desc-success-bundle="All products included in the bundle are installed and activated. You can now click the button to access the RS Themes addon panel to manage your products, or view our documentation for detailed guides and support resources."
    data-desc-licensekey="To continue with the installation, please enter the license key associated with your product. <b>You can find this key in the RS Studio Client Portal or in the confirmation email</b> sent to you after completing your purchase. <a href='#' target='_blank'>Learn More<i class='ls ls-new-window'></i></a>"
    data-desc-licensekey-not-eligible="The license key <b class='font-weight-bolder' data-desc-licensekey-not-eligible-key></b> entered during installation is not valid for use with version <b class='font-weight-bolder' data-desc-licensekey-not-eligible-version></b>. This typically means that the license has not been renewed and no longer includes access to the latest updates.<br/><br/>To continue installation, please enter a different license key with active support and update access.  Alternatively, log in to <a class='font-weight-bolder' href='https://rsstudio.net/my-account/' target='_blank'>your account</a> to check your subscription status and renew your product if necessary. Please verify the <b class='font-weight-bolder'>last paid invoice date</b> and compare it with our <a class='font-weight-bolder' href='https://lagom.rsstudio.net/docs/changelog/' target='_blank'>changelog</a> to check which versions are available to your license."
>
    {if $installAgreement}
        {if isset($licenseValidation) && $licenseValidation}
            {if isset($isBundleLicense) && $isBundleLicense}
                Click the button to install the following products. The process may take a few minutes, depending on your server’s performance. <b>Please note that the products will be automatically activated once the installation is complete.</b>
            {else}
                Your license key has been successfully verified and includes access to the Lagom Client Theme. You can now start the installation. <b>The process may take a few minutes, depending on your server’s performance.</b>
            {/if}
        {else}
            Thank you for choosing Lagom products! We’re glad to have you with us. To begin the installation process, please click the button below. This will guide you through the next steps and help you set everything up quickly and smoothly.
        {/if}
    {else}
        Thank you for choosing Lagom products! To continue with the installation, please review the following agreements:
    {/if}
</p>