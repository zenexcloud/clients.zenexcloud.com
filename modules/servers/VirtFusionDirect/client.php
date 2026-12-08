<?php

require dirname(__DIR__, 3) . '/init.php';

use WHMCS\Module\Server\VirtFusionDirect\Database;
use WHMCS\Module\Server\VirtFusionDirect\Module;
use WHMCS\Module\Server\VirtFusionDirect\OsBuild;
use WHMCS\Module\Server\VirtFusionDirect\ServerResource;

$vf = new Module();

$vf->isAuthenticated();

switch ($vf->validateAction(true)) {

    /**
     *
     * Reset Password.
     *
     */
    case 'resetPassword':

        if ($vf->validateServiceID(true)) {

            $client = $vf->validateUserOwnsService((int)$_GET['serviceID']);

            if (!$client) {
                $vf->output(['success' => false, 'errors' => 'service <> owner mismatch'], true, true, 200);
            }

            $data = $vf->resetUserPassword((int)$_GET['serviceID'], $client);

            if ($data) {
                $vf->output(['success' => true, 'data' => $data->data], true, true, 200);
            }

            $vf->output(['success' => false, 'errors' => 'error'], true, true, 200);

        }
        break;

    /**
     *
     * Get server information.
     *
     */
    case 'serverData':

        if ($vf->validateServiceID(true)) {

            if (!$vf->validateUserOwnsService((int)$_GET['serviceID'])) {
                $vf->output(['success' => false, 'errors' => 'service <> owner mismatch'], true, true, 200);
            }

            $data = $vf->fetchServerData((int)$_GET['serviceID'], !empty($_GET['live']));

            if ($data) {

                (new Module())->updateWhmcsServiceParamsOnServerObject((int)$_GET['serviceID'], $data);

                $vf->output(['success' => true, 'data' => (new ServerResource())->process($data)], true, true, 200);

            }

            $vf->output(['success' => false, 'errors' => 'error'], true, true, 200);

        }
        break;

    /**
     *
     * Login as server owner.
     *
     */
    case 'loginAsServerOwner':

        if ($vf->validateServiceID(true)) {
            /**
             * A client can't log in as any user. Ownership should be validated.
             */

            if (!$vf->validateUserOwnsService((int)$_GET['serviceID'])) {
                $vf->output(['success' => false, 'errors' => 'service <> owner mismatch'], true, true, 200);
            }

            $token = $vf->fetchLoginTokens((int)$_GET['serviceID']);

            if ($token) {

                /**
                 * A valid token/url was received.
                 */
                $vf->output(['success' => true, 'token_url' => $token], true, true, 200);
            }

            /**
             * Failed to get the token from the control panel or the service ID doesn't exist.
             */
            $vf->output(['success' => false, 'errors' => 'token request error'], true, true, 200);

        }
        break;

    /**
     *
     * ZenexCloud: VNC console popup (VirtFusion noVNC bundle, token rotated on every open).
     *
     */
    case 'vncViewer':

        $vf->requireSameOriginFormPost();

        $vncPage = function ($title, $msg, $code = 200) {
            http_response_code($code);
            header('Content-Type: text/html; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, private');
            echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' . htmlspecialchars($title) . '</title></head>'
                . '<body style="margin:0;background:#03131c;color:#a3b9c7;font-family:system-ui,sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;text-align:center">'
                . '<div><div style="font-size:18px;font-weight:700;color:#eaf6fb;margin-bottom:8px">VNC Console</div>' . htmlspecialchars($msg) . '</div></body></html>';
            exit;
        };

        if (!isset($_GET['serviceID'])) {
            $vncPage('VNC Console', 'No service specified.', 400);
        }

        $serviceID = (int)$_GET['serviceID'];
        $clientID = $vf->validateUserOwnsService($serviceID);

        if (!$clientID) {
            $vncPage('VNC Console', 'Access denied.', 403);
        }

        $whmcsService = Database::getWhmcsService($serviceID);

        if (!$whmcsService || $whmcsService->domainstatus !== 'Active') {
            $vncPage('VNC Console', 'The console is only available for active services.', 403);
        }

        $rlKey = 'vfz_vnc_' . $serviceID;
        if (!empty($_SESSION[$rlKey]) && (time() - (int)$_SESSION[$rlKey]) < 5) {
            $vncPage('VNC Console', 'Please wait a few seconds and try again.', 429);
        }
        $_SESSION[$rlKey] = time();

        $vnc = $vf->getVncConsole($serviceID);

        if (!$vnc) {
            $vncPage('VNC Console', 'Unable to open the console right now. Make sure the server is running and try again.', 502);
        }

        logActivity('VirtFusion: client opened VNC console - Service ID: ' . $serviceID, $clientID);

        $esc = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
        $serverName = (string)($whmcsService->domain ?: ('Service #' . $serviceID));
        $nonce = base64_encode(random_bytes(16));
        $base = $vnc['baseUrl'];

        header('Content-Type: text/html; charset=utf-8');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('Pragma: no-cache');
        header("Content-Security-Policy: default-src 'none'; script-src 'nonce-" . $nonce . "' " . $base . "; connect-src wss://" . $vnc['host'] . " " . $base . "; img-src 'self' data: blob: " . $base . "; style-src 'self' 'unsafe-inline' " . $base . "; font-src data: " . $base . "; worker-src blob:; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");

        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>VNC - ' . $esc($serverName) . '</title>'
            . '<style>html,body{margin:0;padding:0;height:100%;background:#000;color:#a3b9c7;font-family:system-ui,sans-serif}'
            . '#vfz-vnc-wait{position:fixed;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;background:#03131c;z-index:0}'
            . '#vfz-vnc-wait b{color:#eaf6fb;font-size:16px}'
            . '.sp{width:34px;height:34px;border-radius:50%;border:3px solid rgba(255,255,255,.12);border-top-color:#009dd9;animation:s .8s linear infinite}'
            . '@keyframes s{to{transform:rotate(360deg)}}#noVNC_container{position:fixed;inset:0;z-index:1}</style></head><body>'
            . '<input type="hidden" id="con" value="wss://' . $esc($vnc['host'] . $vnc['wssPath']) . '">'
            . '<input type="hidden" id="pass" value="' . $esc($vnc['password']) . '">'
            . '<input type="hidden" id="server-name" value="' . $esc($serverName) . '">'
            . '<div id="vfz-vnc-wait"><div class="sp"></div><b>Connecting to ' . $esc($serverName) . '</b><span>Starting secure console session...</span></div>'
            . '<div id="noVNC_container"></div>'
            . '<script nonce="' . $esc($nonce) . '">setTimeout(function(){var s=document.createElement("script");s.src=' . json_encode($base . '/vnc/vnc.js', JSON_UNESCAPED_SLASHES) . ';document.body.appendChild(s);},2500);</script>'
            . '</body></html>';
        exit;

    /**
     *
     * ZenexCloud: power actions (boot / shutdown / restart / poweroff).
     *
     */
    case 'powerAction':

        $vf->requireSameOriginPost();

        if ($vf->validateServiceID(true)) {

            $serviceID = (int)$_GET['serviceID'];
            $clientID = $vf->validateUserOwnsService($serviceID);

            if (!$clientID) {
                $vf->output(['success' => false, 'errors' => 'service <> owner mismatch'], true, true, 200);
            }

            $whmcsService = Database::getWhmcsService($serviceID);

            if (!$whmcsService || $whmcsService->domainstatus !== 'Active') {
                $vf->output(['success' => false, 'errors' => 'Service is not active.'], true, true, 200);
            }

            $powerAction = isset($_POST['powerAction']) ? (string)$_POST['powerAction'] : '';

            if (!in_array($powerAction, Module::POWER_ACTIONS, true)) {
                $vf->output(['success' => false, 'errors' => 'Invalid power action.'], true, true, 200);
            }

            // Simple per-service rate limit (10 s) to stop accidental double clicks / abuse.
            $rlKey = 'vfz_power_' . $serviceID;
            if (!empty($_SESSION[$rlKey]) && (time() - (int)$_SESSION[$rlKey]) < 10) {
                $vf->output(['success' => false, 'errors' => 'Please wait a few seconds before sending another power action.'], true, true, 200);
            }
            $_SESSION[$rlKey] = time();

            if ($vf->serverPowerAction($serviceID, $powerAction)) {
                logActivity('VirtFusion: client power action "' . $powerAction . '" - Service ID: ' . $serviceID, $clientID);
                $vf->output(['success' => true, 'data' => ['action' => $powerAction]], true, true, 200);
            }

            $vf->output(['success' => false, 'errors' => 'Power action failed. The server may be busy, please try again shortly.'], true, true, 200);
        }
        break;

    /**
     *
     * ZenexCloud: reset server root/Administrator password (shown + stored encrypted).
     *
     */
    case 'resetServerPassword':
    case 'showServerPassword':

        $vf->requireSameOriginPost();

        if ($vf->validateServiceID(true)) {

            $serviceID = (int)$_GET['serviceID'];
            $clientID = $vf->validateUserOwnsService($serviceID);

            if (!$clientID) {
                $vf->output(['success' => false, 'errors' => 'service <> owner mismatch'], true, true, 200);
            }

            $whmcsService = Database::getWhmcsService($serviceID);

            if (!$whmcsService || $whmcsService->domainstatus !== 'Active') {
                $vf->output(['success' => false, 'errors' => 'Service is not active.'], true, true, 200);
            }

            if ($_GET['action'] === 'resetServerPassword') {

                $user = isset($_POST['user']) ? (string)$_POST['user'] : 'root';
                $data = $vf->resetServerPassword($serviceID, $user);

                if ($data) {
                    logActivity('VirtFusion: client reset server ' . $data['user'] . ' password - Service ID: ' . $serviceID, $clientID);
                    $vf->output(['success' => true, 'data' => $data], true, true, 200);
                }

                $vf->output(['success' => false, 'errors' => 'Password reset failed. Please try again later or contact support.'], true, true, 200);
            }

            if ($_GET['action'] === 'showServerPassword') {
                $rlKey = 'vfz_pwshow_' . $serviceID;
                if (!empty($_SESSION[$rlKey]) && (time() - (int)$_SESSION[$rlKey]) < 3) {
                    $vf->output(['success' => false, 'errors' => 'Please wait a moment and try again.'], true, true, 200);
                }
                $_SESSION[$rlKey] = time();
            }

            $data = $vf->getServerPasswordForDisplay($serviceID);

            if (!$data) {
                $vf->output(['success' => false, 'errors' => 'Password is not available. Use "Reset Password" to generate a new one.'], true, true, 200);
            }

            logActivity('VirtFusion: client viewed server password (source: ' . $data['source'] . ') - Service ID: ' . $serviceID, $clientID);
            $vf->output(['success' => true, 'data' => $data], true, true, 200);
        }
        break;

    /**
     *
     * ZenexCloud: Reinstall OS (template list + reinstall request).
     *
     */
    case 'osTemplates':
    case 'reinstallOs':

        $vf->requireSameOriginPost();

        if ($vf->validateServiceID(true)) {

            $serviceID = (int)$_GET['serviceID'];
            $clientID = $vf->validateUserOwnsService($serviceID);

            if (!$clientID) {
                $vf->output(['success' => false, 'errors' => 'service <> owner mismatch'], true, true, 200);
            }

            $whmcsService = Database::getWhmcsService($serviceID);

            if (!$whmcsService || $whmcsService->domainstatus !== 'Active') {
                $vf->output(['success' => false, 'errors' => 'Service is not active.'], true, true, 200);
            }

            $osb = new OsBuild();

            if ($_GET['action'] === 'osTemplates') {
                $data = $osb->clientTemplates($serviceID);
                if (is_string($data)) {
                    $vf->output(['success' => false, 'errors' => $data], true, true, 200);
                }
                $vf->output(['success' => true, 'data' => $data], true, true, 200);
            }

            // reinstallOs
            $rlKey = 'vfz_reinstall_' . $serviceID;
            if (!empty($_SESSION[$rlKey]) && (time() - (int)$_SESSION[$rlKey]) < 10) {
                $vf->output(['success' => false, 'errors' => 'Please wait a few seconds and try again.'], true, true, 200);
            }
            $_SESSION[$rlKey] = time();

            if (($_POST['confirm'] ?? '') !== 'REINSTALL') {
                $vf->output(['success' => false, 'errors' => 'Please type REINSTALL to confirm.'], true, true, 200);
            }

            $templateId = isset($_POST['templateId']) ? (int)$_POST['templateId'] : 0;
            $res = $osb->clientReinstall($serviceID, $templateId);

            if (!empty($res['ok'])) {
                logActivity('VirtFusion: client started OS reinstall (' . $res['label'] . ', template ' . $templateId . ') - Service ID: ' . $serviceID, $clientID);
                $vf->output(['success' => true, 'data' => ['label' => $res['label']]], true, true, 200);
            }

            logActivity('VirtFusion: client OS reinstall refused/failed - Service ID: ' . $serviceID . ' - ' . ($res['debug'] ?? $res['error'] ?? 'unknown'), $clientID);
            $vf->output(['success' => false, 'errors' => $res['error'] ?? 'Reinstall failed.'], true, true, 200);
        }
        break;

    /**
     *
     * ZenexCloud: live OS install progress (read-only, polled by the client area).
     *
     */
    case 'buildStatus':

        if ($vf->validateServiceID(true)) {

            $serviceID = (int)$_GET['serviceID'];

            if (!$vf->validateUserOwnsService($serviceID)) {
                $vf->output(['success' => false, 'errors' => 'service <> owner mismatch'], true, true, 200);
            }

            $whmcsService = Database::getWhmcsService($serviceID);

            if (!$whmcsService || $whmcsService->domainstatus !== 'Active') {
                $vf->output(['success' => false, 'errors' => 'Service is not active.'], true, true, 200);
            }

            $rlKey = 'vfz_bstat_' . $serviceID;
            if (!empty($_SESSION[$rlKey]) && (microtime(true) - (float)$_SESSION[$rlKey]) < 2) {
                $vf->output(['success' => false, 'errors' => 'rate'], true, true, 200);
            }
            $_SESSION[$rlKey] = microtime(true);

            $vf->output(['success' => true, 'data' => (new OsBuild())->clientBuildStatus($serviceID)], true, true, 200);
        }
        break;

    default:
        /**
         *
         * No valid action was specified.
         *
         */
        $vf->output(['success' => false, 'errors' => 'invalid action'], true, true, 200);
}


