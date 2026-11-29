<?php
/**
 * WHMCS-UI-1. NOT DEPLOYED.
 * The client-home "Register a New Domain" panel body arrives with one <div>
 * (the .input-group) never closed. The browser then nests the following dashboard
 * cards inside this panel, which breaks the card grid.
 * Adds the missing </div> only while exactly that fault is present.
 */
if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

if (!function_exists('zx_close_domain_panel_div')) {
    function zx_close_domain_panel_div($body)
    {
        $missing = preg_match_all('/<div\b/i', $body) - preg_match_all('/<\/div\s*>/i', $body);
        $pos = strripos($body, '</form>');
        if ($missing !== 1 || $pos === false) {
            return $body;
        }
        return substr($body, 0, $pos) . '</div>' . substr($body, $pos);
    }
}

add_hook('ClientAreaHomepagePanels', 999, function ($panels) {
    $panel = $panels->getChild('Register a New Domain');
    if (is_null($panel)) {
        return;
    }
    $body = (string) $panel->getBodyHtml();
    $fixed = zx_close_domain_panel_div($body);
    if ($fixed !== $body) {
        $panel->setBodyHtml($fixed);
    }
});
