<?php

namespace WHMCS\Module\Server\VirtFusionDirect;


class Module
{
    public function __construct()
    {
        error_reporting(0);
        Database::schema();
    }

    /**
     * @param bool $exitOnError
     * @return mixed
     */
    public function validateAction($exitOnError = true)
    {
        if (!isset($_GET['action'])) {
            $this->output(['errors' => 'no action specified'], true, $exitOnError, 200);
        }
        return $_GET['action'];
    }

    /**
     * @param bool $exitOnError
     * @return mixed
     */
    public function validateServiceID($exitOnError = true)
    {
        if (!isset($_GET['serviceID'])) {
            $this->output(['errors' => 'no serviceID specified'], true, $exitOnError, 200);
        }
        return $_GET['serviceID'];
    }

    /**
     * @param $serviceID
     * @param bool $exitOnError
     * @return bool
     */
    public function validateUserOwnsService($serviceID, $exitOnError = true)
    {
        $currentUser = new \WHMCS\Authentication\CurrentUser;
        $client = $currentUser->client();

        if (!$client) {
            return false;
        }

        if (Database::userWhmcsService($serviceID, $client->id)) {
            return $client->id;
        }

        return false;
    }

    /**
     * @param $serviceID
     * @return false|string
     */
    public function fetchLoginTokens($serviceID)
    {
        $service = Database::getSystemService($serviceID);

        if ($service) {
            $whmcsService = Database::getWhmcsService($serviceID);

            $cp = $this->getCP($whmcsService->server);
            $request = $this->initCurl($cp['token']);
            $data = $request->post($cp['url'] . '/users/' . $whmcsService->userid . '/serverAuthenticationTokens/' . $service->server_id);

            Log::insert(__FUNCTION__, $request->getRequestInfo(), $data);

            if ($request->getRequestInfo('http_code') == '200') {
                $data = json_decode($data);
                return $cp['base_url'] . $data->data->authentication->endpoint_complete;
            }
        }
        return false;
    }

    public function updateWhmcsServiceParamsOnServerObject($serviceId, $data)
    {
        $output = [];

        $serverResource = (new ServerResource())->process($data);

        $dedicatedIpv4 = null;

        if (count($serverResource['primaryNetwork']['ipv4Unformatted'])) {
            $dedicatedIpv4 = $serverResource['primaryNetwork']['ipv4Unformatted'][0];
        }

        if ($serverResource['hostname'] == '-') {
            if ($serverResource['name'] == '-') {
                $name = '';
            } else {
                $name = $serverResource['name'];
            }
        } else {
            $name = $serverResource['hostname'];
        }

        $output['tblhosting'] = ["dedicatedip" => $dedicatedIpv4, "domain" => $name];

        Database::updateWhmcsServiceParams($serviceId, $output);
    }

    public function updateWhmcsServiceParamsOnDestroy($serviceId)
    {
        $output['tblhosting'] = ["dedicatedip" => null];

        Database::updateWhmcsServiceParams($serviceId, $output);
    }

    public function fetchServerData($serviceID, $live = false)
    {
        $service = Database::getSystemService($serviceID);

        if ($service) {
            $whmcsService = Database::getWhmcsService($serviceID);
            $cp = $this->getCP($whmcsService->server);
            $request = $this->initCurl($cp['token']);
            $data = $request->get($cp['url'] . '/servers/' . $service->server_id . ($live ? '?remoteState=true' : ''));

            Log::insert(__FUNCTION__, $request->getRequestInfo(), $data);

            if ($request->getRequestInfo('http_code') == '200') {
                return json_decode($data);
            }
        }
        return false;
    }

    public function resetUserPassword($serviceID, $clientID)
    {
        $service = Database::getSystemService($serviceID);

        if ($service) {
            $whmcsService = Database::getWhmcsService($serviceID);
            $cp = $this->getCP($whmcsService->server);
            $request = $this->initCurl($cp['token']);
            $data = $request->post($cp['url'] . '/users/' . $clientID . '/byExtRelation/resetPassword');

            Log::insert(__FUNCTION__, $request->getRequestInfo(), $data);

            if ($request->getRequestInfo('http_code') == '201') {
                return json_decode($data);
            }
        }
        return false;
    }

    /**
     * ZenexCloud: allowed guest accounts for VirtFusion POST /servers/{id}/resetPassword.
     */
    const SERVER_PASSWORD_USERS = ['root', 'Administrator'];

    /**
     * ZenexCloud: reset the server (guest OS) password via the VirtFusion API,
     * store it encrypted and return ['user','password','queueId','set_at'] or false.
     *
     * VirtFusion cannot return an existing password via the API; it only returns the
     * new expectedPassword after a reset. The change is applied by a queued task via
     * the QEMU guest agent inside the VM.
     */
    public function resetServerPassword($serviceID, $user = 'root')
    {
        if (!in_array($user, self::SERVER_PASSWORD_USERS, true)) {
            $user = 'root';
        }

        $service = Database::getSystemService($serviceID);

        if (!$service || !$service->server_id) {
            return false;
        }

        $whmcsService = Database::getWhmcsService($serviceID);
        $cp = $this->getCP($whmcsService->server);

        if (!$cp) {
            return false;
        }

        $request = $this->initCurl($cp['token']);
        $request->addOption(CURLOPT_POSTFIELDS, json_encode(['user' => $user, 'sendMail' => false]));
        $raw = $request->post($cp['url'] . '/servers/' . (int)$service->server_id . '/resetPassword');
        $httpCode = (int)$request->getRequestInfo('http_code');

        $data = json_decode($raw, true);
        $password = $data['data']['expectedPassword'] ?? null;

        // Never write the password to the module log.
        $logData = $data;
        if (isset($logData['data']['expectedPassword'])) {
            $logData['data']['expectedPassword'] = '***REDACTED***';
        }
        Log::insert(__FUNCTION__, ['serviceID' => $serviceID, 'serverID' => $service->server_id, 'user' => $user, 'http_code' => $httpCode], $logData ?: 'non-JSON response');

        if (($httpCode !== 200 && $httpCode !== 201) || !is_string($password) || $password === '') {
            return false;
        }

        Database::saveServerPassword((int)$serviceID, $user, $password);

        return [
            'user' => $user,
            'password' => $password,
            'queueId' => $data['data']['queueId'] ?? null,
            'source' => 'reset',
            'set_at' => 'Reset just now (' . date('Y-m-d H:i') . ')',
        ];
    }

    /**
     * ZenexCloud: allowed VirtFusion power actions (POST /servers/{id}/power/{action}).
     */
    const POWER_ACTIONS = ['boot', 'shutdown', 'restart', 'poweroff'];

    /**
     * ZenexCloud: queue a power action for the service's server. Returns decoded response or false.
     */
    public function serverPowerAction($serviceID, $action)
    {
        if (!in_array($action, self::POWER_ACTIONS, true)) {
            return false;
        }

        $service = Database::getSystemService($serviceID);

        if (!$service || !$service->server_id) {
            return false;
        }

        $whmcsService = Database::getWhmcsService($serviceID);
        $cp = $this->getCP($whmcsService->server);

        if (!$cp) {
            return false;
        }

        $request = $this->initCurl($cp['token']);
        $request->addOption(CURLOPT_POSTFIELDS, '{}');
        $raw = $request->post($cp['url'] . '/servers/' . (int)$service->server_id . '/power/' . $action);
        $httpCode = (int)$request->getRequestInfo('http_code');

        Log::insert(__FUNCTION__, ['serviceID' => $serviceID, 'serverID' => $service->server_id, 'action' => $action, 'http_code' => $httpCode], $raw);

        if ($httpCode >= 200 && $httpCode < 300) {
            return json_decode($raw, true) ?: ['data' => []];
        }

        return false;
    }

    /**
     * ZenexCloud: read VirtFusion's "last known" server password through the restricted
     * SSH helper on the panel (vf-pass-show). Returns ['user','password','source','set_at']
     * or false. Panels without a config entry return false (caller falls back to WHMCS copy).
     */
    public function getExistingServerPassword($serviceID)
    {
        $cfgFile = '/home/zenexcloud/.vfpass/config.php';

        try {
            $service = Database::getSystemService($serviceID);
            $whmcsService = Database::getWhmcsService($serviceID);

            if (!$service || !$service->server_id || !$whmcsService || !is_readable($cfgFile)) {
                return false;
            }

            $cfg = require $cfgFile;
            $panel = $cfg['panels'][(int)$whmcsService->server] ?? null;

            if (!$panel || !is_readable($cfg['key'])) {
                return false;
            }

            $ssh = new \phpseclib\Net\SSH2($panel['host'], (int)($panel['port'] ?? 22), (int)($cfg['timeout'] ?? 15));
            $ssh->setPreferredAlgorithms(['hostkey' => ['rsa-sha2-512', 'rsa-sha2-256', 'ssh-rsa']]);
            $hostKey = $ssh->getServerPublicHostKey();
            // Compare only the key blob ("<alg> <base64>"): rsa-sha2-* and ssh-rsa share the same blob.
            $hostBlob = $hostKey ? (string)(explode(' ', trim($hostKey))[1] ?? '') : '';

            if ($hostBlob === '' || !hash_equals(trim($panel['hostkey']), $hostBlob)) {
                Log::insert(__FUNCTION__, ['serviceID' => $serviceID, 'panel' => $panel['host']], 'HOST KEY MISMATCH or connect failed - refusing');
                return false;
            }

            $key = new \phpseclib\Crypt\RSA();
            if (!$key->loadKey(file_get_contents($cfg['key'])) || !$ssh->login($cfg['user'] ?? 'root', $key)) {
                Log::insert(__FUNCTION__, ['serviceID' => $serviceID, 'panel' => $panel['host']], 'SSH login failed');
                return false;
            }

            $ssh->setTimeout((int)($cfg['timeout'] ?? 15));
            $out = trim((string)$ssh->exec((string)(int)$service->server_id));
            $ssh->disconnect();

            if (strpos($out, 'OK ') !== 0 || strlen($out) < 4) {
                Log::insert(__FUNCTION__, ['serviceID' => $serviceID, 'panel' => $panel['host']], 'helper: ' . substr($out, 0, 40));
                return false;
            }

            $password = substr($out, 3);

            // Username: Administrator for Windows templates, otherwise root.
            $user = 'root';
            $obj = json_decode((string)$service->server_object, true);
            $osName = (string)($obj['data']['os']['templateName'] ?? ($obj['data']['qemuAgent']['os']['name'] ?? ''));
            $stored = Database::getServerPassword((int)$serviceID);
            if ($stored && !empty($stored['user'])) {
                $user = $stored['user'];
            } elseif (stripos($osName, 'windows') !== false) {
                $user = 'Administrator';
            }

            return [
                'user' => $user,
                'password' => $password,
                'source' => 'virtfusion',
                'set_at' => 'VirtFusion (last known password)',
            ];
        } catch (\Throwable $e) {
            Log::insert(__FUNCTION__, ['serviceID' => $serviceID], 'exception: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * ZenexCloud: existing password from VirtFusion, falling back to the copy saved in WHMCS.
     */
    public function getServerPasswordForDisplay($serviceID)
    {
        $live = $this->getExistingServerPassword($serviceID);
        if ($live) {
            return $live;
        }

        $stored = Database::getServerPassword((int)$serviceID);
        if ($stored) {
            $stored['source'] = 'whmcs';
            $stored['set_at'] = 'Saved in WHMCS' . ($stored['set_at'] ? ' on ' . $stored['set_at'] : '');
            return $stored;
        }

        return false;
    }

    /**
     * ZenexCloud: get fresh VNC console details. Enabling VNC rotates the wss token/password;
     * falls back to a plain GET. Returns ['baseUrl','host','wssPath','password'] or false.
     */
    public function getVncConsole($serviceID)
    {
        $service = Database::getSystemService($serviceID);

        if (!$service || !$service->server_id) {
            return false;
        }

        $whmcsService = Database::getWhmcsService($serviceID);
        $cp = $this->getCP($whmcsService->server);

        if (!$cp) {
            return false;
        }

        $url = $cp['url'] . '/servers/' . (int)$service->server_id . '/vnc';

        // Docs use {"action":"enable"}; newer releases use {"vnc":true}. Unknown keys are ignored.
        $request = $this->initCurl($cp['token']);
        $request->addOption(CURLOPT_POSTFIELDS, json_encode(['action' => 'enable', 'vnc' => true]));
        $raw = $request->post($url);
        $code = (int)$request->getRequestInfo('http_code');
        $data = json_decode($raw, true);
        Log::insert(__FUNCTION__, ['serviceID' => $serviceID, 'step' => 'enable', 'http_code' => $code], 'vnc response redacted');

        if (!($code >= 200 && $code < 300) || empty($data['data']['vnc']['wss']['url'])) {
            $request = $this->initCurl($cp['token']);
            $raw = $request->get($url);
            $code = (int)$request->getRequestInfo('http_code');
            $data = json_decode($raw, true);
            Log::insert(__FUNCTION__, ['serviceID' => $serviceID, 'step' => 'get', 'http_code' => $code], 'vnc response redacted');
        }

        $vnc = $data['data']['vnc'] ?? null;

        if (!($code >= 200 && $code < 300) || empty($vnc['wss']['url'])) {
            return false;
        }

        $wssPath = (string)$vnc['wss']['url'];
        if ($wssPath === '' || $wssPath[0] !== '/') {
            return false;
        }

        return [
            'baseUrl' => $cp['base_url'],
            'host' => preg_replace('~^https?://~', '', rtrim($cp['base_url'], '/')),
            'wssPath' => $wssPath,
            'password' => (string)($vnc['password'] ?? ''),
        ];
    }

    /**
     * ZenexCloud: guard for a top-level form POST (e.g. the VNC popup): POST + same-host
     * Origin, or same-host Referer when Origin is absent.
     */
    public function requireSameOriginFormPost()
    {
        $host = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
        $ok = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';

        if ($ok) {
            $src = !empty($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : ($_SERVER['HTTP_REFERER'] ?? '');
            $srcHost = $src ? parse_url($src, PHP_URL_HOST) : null;
            $ok = $srcHost && strcasecmp($srcHost, $host) === 0;
        }

        if (!$ok) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            exit('Forbidden');
        }
    }

    /**
     * ZenexCloud: CSRF guard for state-changing / secret-revealing AJAX calls.
     * Requires POST + X-Requested-With (cannot be set cross-site without CORS) and,
     * when the browser sends an Origin header, a same-host Origin.
     */
    public function requireSameOriginPost()
    {
        $ok = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

        if ($ok && !empty($_SERVER['HTTP_ORIGIN'])) {
            $originHost = parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST);
            $host = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
            $ok = $originHost && strcasecmp($originHost, $host) === 0;
        }

        if (!$ok) {
            $this->output(['success' => false, 'errors' => 'invalid request'], true, true, 403);
        }

        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
    }

    /**
     * @param $data
     * @param bool $json
     * @param bool $exit
     * @param int $rspCode
     */
    public function output($data, $json = true, $exit = true, $rspCode = 200)
    {
        http_response_code($rspCode);

        if ($json) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($data);
        } else {
            echo $data;
        }

        if ($exit) {
            exit();
        }
    }

    /**
     * @param $server
     * @return array|false
     */
    public function getCP($server, $any = false)
    {
        $cp = Database::getWhmcsServer($server, $any);

        if ($cp) {
            return [
                'url' => 'https://' . $cp->hostname . '/api/v1',
                'base_url' => 'https://' . $cp->hostname,
                'token' => decrypt($cp->password)];
        }
        return false;
    }

    /**
     * @return bool|void
     */
    public function adminOnly()
    {
        if ((new \WHMCS\Authentication\CurrentUser)->isAuthenticatedAdmin()) {
            return true;
        }

        $this->output(['errors' => 'unauthenticated'], true, true, 200);
    }

    /**
     * @return bool|void
     */
    public function isAuthenticated()
    {
        if ((new \WHMCS\Authentication\CurrentUser)->isAuthenticatedUser()) {
            return true;
        }

        $this->output(['errors' => 'unauthenticated'], true, true, 200);
    }

    /**
     * @param $token
     * @return \WHMCS\Module\Server\VirtFusionDirect\Curl
     */
    public function initCurl($token)
    {
        $curl = new Curl();

        $curl->addOption(CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'Content-type: application/json; charset=utf-8',
            'authorization: Bearer ' . $token
        ]);

        return $curl;
    }
}