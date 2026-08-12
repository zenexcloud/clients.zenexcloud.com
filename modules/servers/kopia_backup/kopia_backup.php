<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly.');
}

/**
 * WHMCS provisioning module for a Kopia backup management API.
 *
 * Server configuration mapping:
 * - Hostname: API hostname, or a complete URL including an optional base path
 * - Secure: use HTTPS when Hostname does not contain a scheme
 * - Port: optional API port
 * - Access Hash: bearer API token (recommended)
 * - Username/Password: HTTP Basic fallback when Access Hash is empty
 */

function kopia_backup_MetaData()
{
    return [
        'DisplayName' => 'Managed Backup Service',
        'APIVersion' => '1.1',
        'RequiresServer' => true,
        'DefaultNonSSLPort' => '80',
        'DefaultSSLPort' => '443',
    ];
}

function kopia_backup_ConfigOptions()
{
    return [
        'Storage Quota GB' => [
            'Type' => 'text',
            'Size' => '10',
            'Default' => '100',
            'Description' => 'Maximum repository storage in GB',
        ],
        'Retention Days' => [
            'Type' => 'text',
            'Size' => '10',
            'Default' => '7',
            'Description' => 'Number of days snapshots are retained',
        ],
        'Maximum Devices' => [
            'Type' => 'text',
            'Size' => '10',
            'Default' => '1',
            'Description' => 'Maximum devices allowed for this service',
        ],
        'Customer Restore' => [
            'Type' => 'yesno',
            'Default' => 'on',
            'Description' => 'Allow customers to restore snapshots from the client area',
        ],
        'Delete Data on Termination' => [
            'Type' => 'yesno',
            'Default' => '',
            'Description' => 'Permanently delete the MinIO bucket and repository on termination',
        ],
    ];
}

function kopia_backup_TestConnection(array $params)
{
    try {
        $result = kopia_backup_api_request('GET', '/v1/health', null, $params);

        if (!kopia_backup_result_succeeded($result)) {
            return [
                'success' => false,
                'error' => kopia_backup_error_message($result, 'Health check failed'),
            ];
        }

        // The health route may be public. Verify an authenticated, read-only
        // endpoint as well so an invalid Access Hash cannot pass this test.
        $authResult = kopia_backup_api_request('GET', '/v1/usage', null, $params);
        if (!kopia_backup_result_succeeded($authResult)) {
            return [
                'success' => false,
                'error' => kopia_backup_error_message($authResult, 'API authentication failed'),
            ];
        }

        return ['success' => true];
    } catch (Throwable $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function kopia_backup_CreateAccount(array $params)
{
    try {
        $payload = kopia_backup_plan_payload($params) + [
            'service_id' => (int) $params['serviceid'],
            'client_id' => (int) ($params['clientsdetails']['userid'] ?? 0),
            'email' => (string) ($params['clientsdetails']['email'] ?? ''),
            'first_name' => (string) ($params['clientsdetails']['firstname'] ?? ''),
            'last_name' => (string) ($params['clientsdetails']['lastname'] ?? ''),
            'company_name' => (string) ($params['clientsdetails']['companyname'] ?? ''),
            'provisioning' => [
                'create_minio_bucket' => true,
                'create_kopia_repository' => true,
                'isolation' => 'bucket',
            ],
        ];

        $result = kopia_backup_api_request('POST', '/v1/customers', $payload, $params);

        if (!kopia_backup_result_succeeded($result)) {
            return kopia_backup_error_message($result, 'Provisioning failed');
        }

        // The API can return generated credentials at data.credentials (preferred)
        // or data.username/data.password. WHMCS encrypts the password at rest.
        $data = kopia_backup_result_data($result);
        $credentials = isset($data['credentials']) && is_array($data['credentials'])
            ? $data['credentials']
            : $data;
        kopia_backup_save_credentials($params, $credentials);

        return 'success';
    } catch (Throwable $e) {
        kopia_backup_log_exception('CreateAccount', $params, $e);
        return $e->getMessage();
    }
}

function kopia_backup_SuspendAccount(array $params)
{
    return kopia_backup_service_action($params, 'suspend');
}

function kopia_backup_UnsuspendAccount(array $params)
{
    return kopia_backup_service_action($params, 'unsuspend');
}

function kopia_backup_TerminateAccount(array $params)
{
    return kopia_backup_service_action($params, 'terminate', [
        'delete_data' => kopia_backup_option_enabled($params['configoption5'] ?? ''),
    ]);
}

function kopia_backup_ChangePackage(array $params)
{
    try {
        $result = kopia_backup_api_request(
            'PATCH',
            kopia_backup_customer_path($params),
            kopia_backup_plan_payload($params),
            $params
        );

        return kopia_backup_result_succeeded($result)
            ? 'success'
            : kopia_backup_error_message($result, 'Package update failed');
    } catch (Throwable $e) {
        kopia_backup_log_exception('ChangePackage', $params, $e);
        return $e->getMessage();
    }
}

function kopia_backup_ChangePassword(array $params)
{
    try {
        $password = (string) ($params['password'] ?? '');
        if ($password === '') {
            return 'WHMCS did not provide a new service password';
        }

        $result = kopia_backup_api_request(
            'POST',
            kopia_backup_customer_path($params) . '/actions/change-password',
            ['password' => $password],
            $params
        );

        return kopia_backup_result_succeeded($result)
            ? 'success'
            : kopia_backup_error_message($result, 'Password change failed');
    } catch (Throwable $e) {
        kopia_backup_log_exception('ChangePassword', $params, $e);
        return $e->getMessage();
    }
}

function kopia_backup_AdminServicesTabFields(array $params)
{
    try {
        $result = kopia_backup_api_request('GET', kopia_backup_customer_path($params), null, $params);
        if (!kopia_backup_result_succeeded($result)) {
            return ['Kopia API' => kopia_backup_error_message($result, 'Unable to read service')];
        }

        $data = kopia_backup_result_data($result);
        $usage = isset($data['usage']) && is_array($data['usage']) ? $data['usage'] : [];

        return [
            'Remote Status' => kopia_backup_display_value($data['status'] ?? 'unknown'),
            'Dashboard' => kopia_backup_display_value(kopia_backup_dashboard_url($params)),
            'Storage Used' => kopia_backup_format_bytes($usage['bytes_used'] ?? $data['bytes_used'] ?? null),
            'Storage Quota' => kopia_backup_format_bytes($usage['quota_bytes'] ?? $data['quota_bytes'] ?? null),
            'Last Snapshot' => kopia_backup_display_value(kopia_backup_format_datetime(
                $usage['last_snapshot_at'] ?? $data['last_snapshot_at'] ?? 'Never'
            )),
            'Active Devices' => kopia_backup_display_value($usage['device_count'] ?? $data['device_count'] ?? 0),
            'Snapshot Count' => kopia_backup_display_value($usage['snapshot_count'] ?? $data['snapshot_count'] ?? 0),
        ];
    } catch (Throwable $e) {
        return ['Kopia API' => $e->getMessage()];
    }
}

function kopia_backup_ClientArea(array $params)
{
    $vars = [
        'apiAvailable' => false,
        'errorMessage' => '',
        'serviceStatus' => strtolower((string) ($params['domainstatus'] ?? $params['status'] ?? 'unknown')),
        'dashboardUrl' => kopia_backup_dashboard_url($params),
        'storageUsed' => '—',
        'storageUsedPercent' => 0,
        'storageQuota' => max(0, (int) ($params['configoption1'] ?? 0)) . ' GB',
        'retentionDays' => max(0, (int) ($params['configoption2'] ?? 0)),
        'deviceCount' => 0,
        'deviceLimit' => max(0, (int) ($params['configoption3'] ?? 0)),
        'lastSnapshot' => 'Never',
        'customerEmail' => (string) ($params['clientsdetails']['email'] ?? ''),
        'servicePassword' => (string) ($params['password'] ?? ''),
        'servicePasswordJson' => json_encode(
            (string) ($params['password'] ?? ''),
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        ),
        'snapshots' => [],
        'restoreJobs' => [],
        'restoreEnabled' => kopia_backup_option_enabled($params['configoption4'] ?? 'on'),
        'successMessage' => '',
    ];

    try {
        kopia_backup_handle_client_action($params, $vars);
    } catch (Throwable $e) {
        $vars['errorMessage'] = $e->getMessage();
        kopia_backup_log_exception('ClientAction', $params, $e);
    }

    try {
        $result = kopia_backup_api_request('GET', kopia_backup_customer_path($params), null, $params);
        if (!kopia_backup_result_succeeded($result)) {
            $vars['errorMessage'] = kopia_backup_error_message($result, 'Unable to load backup service');
        } else {
            $data = kopia_backup_result_data($result);
            $usage = isset($data['usage']) && is_array($data['usage']) ? $data['usage'] : [];
            $vars['apiAvailable'] = true;
            $vars['serviceStatus'] = strtolower((string) ($data['status'] ?? $vars['serviceStatus']));
            $bytesUsed = $usage['bytes_used'] ?? $data['bytes_used'] ?? null;
            $quotaBytes = $usage['quota_bytes'] ?? $data['quota_bytes'] ?? ((int) ($params['configoption1'] ?? 0) * 1073741824);
            $vars['storageUsed'] = kopia_backup_format_bytes($bytesUsed);
            $vars['storageUsedPercent'] = kopia_backup_usage_percent($bytesUsed, $quotaBytes);
            $vars['lastSnapshot'] = kopia_backup_format_datetime(
                $usage['last_snapshot_at'] ?? $data['last_snapshot_at'] ?? 'Never'
            );
            $vars['deviceCount'] = max(0, (int) ($usage['device_count'] ?? $data['device_count'] ?? 0));

            $snapshotResult = kopia_backup_api_request(
                'GET',
                kopia_backup_customer_path($params) . '/snapshots?limit=25',
                null,
                $params
            );
            if (kopia_backup_result_succeeded($snapshotResult)) {
                $snapshotData = kopia_backup_result_data($snapshotResult);
                $vars['snapshots'] = kopia_backup_normalize_snapshots($snapshotData['snapshots'] ?? $snapshotData);
            }

            $restoreResult = kopia_backup_api_request(
                'GET',
                kopia_backup_customer_path($params) . '/restores?limit=10',
                null,
                $params
            );
            if (kopia_backup_result_succeeded($restoreResult)) {
                $restoreData = kopia_backup_result_data($restoreResult);
                $vars['restoreJobs'] = kopia_backup_normalize_restores($restoreData['restores'] ?? $restoreData);
            }
        }
    } catch (Throwable $e) {
        $vars['errorMessage'] = $e->getMessage();
        kopia_backup_log_exception('ClientArea', $params, $e);
    }

    return [
        'tabOverviewReplacementTemplate' => 'templates/clientarea.tpl',
        'templateVariables' => $vars,
    ];
}

function kopia_backup_AdminCustomButtonArray()
{
    return [
        'Sync Backup Usage' => 'SyncUsage',
    ];
}

function kopia_backup_SyncUsage(array $params)
{
    try {
        $result = kopia_backup_api_request('GET', kopia_backup_customer_path($params), null, $params);
        if (!kopia_backup_result_succeeded($result)) {
            return kopia_backup_error_message($result, 'Usage sync failed');
        }

        kopia_backup_update_whmcs_usage($params, kopia_backup_result_data($result));
        return 'success';
    } catch (Throwable $e) {
        kopia_backup_log_exception('SyncUsage', $params, $e);
        return $e->getMessage();
    }
}

/**
 * Daily, server-level import for WHMCS disk overage/usage billing.
 */
function kopia_backup_UsageUpdate(array $params)
{
    try {
        $result = kopia_backup_api_request('GET', '/v1/usage', null, $params);
        if (!kopia_backup_result_succeeded($result)) {
            throw new RuntimeException(kopia_backup_error_message($result, 'Usage import failed'));
        }

        $data = kopia_backup_result_data($result);
        $accounts = isset($data['accounts']) && is_array($data['accounts']) ? $data['accounts'] : $data;
        foreach ($accounts as $account) {
            if (!is_array($account) || (int) ($account['service_id'] ?? 0) < 1) {
                continue;
            }
            $accountParams = $params;
            $accountParams['serviceid'] = (int) $account['service_id'];
            kopia_backup_update_whmcs_usage($accountParams, $account);
        }
    } catch (Throwable $e) {
        kopia_backup_log_exception('UsageUpdate', $params, $e);
    }
}

function kopia_backup_service_action(array $params, $action, array $payload = [])
{
    try {
        $result = kopia_backup_api_request(
            'POST',
            kopia_backup_customer_path($params) . '/actions/' . rawurlencode($action),
            $payload,
            $params
        );

        return kopia_backup_result_succeeded($result)
            ? 'success'
            : kopia_backup_error_message($result, ucfirst($action) . ' failed');
    } catch (Throwable $e) {
        kopia_backup_log_exception(ucfirst($action) . 'Account', $params, $e);
        return $e->getMessage();
    }
}

function kopia_backup_handle_client_action(array $params, array &$vars)
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        return;
    }

    $action = (string) ($_POST['kopia_action'] ?? '');
    if ($action !== 'restore') {
        return;
    }

    if (!function_exists('check_token')) {
        throw new RuntimeException('WHMCS CSRF validation is unavailable');
    }
    check_token('WHMCS.default');

    $status = strtolower((string) ($params['domainstatus'] ?? $params['status'] ?? ''));
    if ($status !== 'active') {
        throw new RuntimeException('This action is only available for active services');
    }

    if (!kopia_backup_option_enabled($params['configoption4'] ?? 'on')) {
        throw new RuntimeException('Customer restores are disabled for this product');
    }

    $snapshotId = trim((string) ($_POST['snapshot_id'] ?? ''));
    $targetPath = trim((string) ($_POST['target_path'] ?? ''));
    if ($snapshotId === '' || strlen($snapshotId) > 512 || preg_match('/[\x00-\x1F\x7F]/', $snapshotId)) {
        throw new InvalidArgumentException('Invalid snapshot ID');
    }
    if (
        strlen($targetPath) > 1024
        || ($targetPath !== '' && !preg_match('~^(?!/)(?!.*(?:^|/)\.\.(?:/|$))[A-Za-z0-9._/-]+$~', $targetPath))
    ) {
        throw new InvalidArgumentException(
            'Restore target must be a relative path such as restores/backup-20260720; absolute paths and .. are not allowed.'
        );
    }

    $payload = [
        'snapshot_id' => $snapshotId,
        'request_id' => kopia_backup_request_id(),
    ];
    if ($targetPath !== '') {
        $payload['target_path'] = $targetPath;
    }

    $result = kopia_backup_api_request(
        'POST',
        kopia_backup_customer_path($params) . '/restores',
        $payload,
        $params
    );
    if (!kopia_backup_result_succeeded($result)) {
        throw new RuntimeException(kopia_backup_error_message($result, 'Restore request failed'));
    }
    $vars['successMessage'] = 'Restore request submitted successfully.';
}

function kopia_backup_update_whmcs_usage(array $params, array $data)
{
    if (!class_exists('WHMCS\\Database\\Capsule')) {
        throw new RuntimeException('WHMCS database layer is unavailable');
    }

    $serviceId = (int) ($params['serviceid'] ?? $data['service_id'] ?? 0);
    if ($serviceId < 1) {
        throw new InvalidArgumentException('Usage record has no valid WHMCS service ID');
    }

    $usage = isset($data['usage']) && is_array($data['usage']) ? $data['usage'] : $data;
    $bytesUsed = max(0, (float) ($usage['bytes_used'] ?? 0));
    $quotaBytes = max(0, (float) ($usage['quota_bytes'] ?? $data['quota_bytes'] ?? 0));
    if ($quotaBytes <= 0 && (int) ($params['configoption1'] ?? 0) > 0) {
        $quotaBytes = (int) $params['configoption1'] * 1073741824;
    }

    // WHMCS disk usage/limit columns use MB. Its native overage billing can
    // invoice values above disklimit when overage billing is enabled.
    $query = \WHMCS\Database\Capsule::table('tblhosting')->where('id', $serviceId);
    $serverId = (int) ($params['serverid'] ?? 0);
    if ($serverId > 0) {
        $query->where('server', $serverId);
    }
    $query->update([
        'diskusage' => round($bytesUsed / 1048576, 2),
        'disklimit' => round($quotaBytes / 1048576, 2),
        'lastupdate' => date('Y-m-d H:i:s'),
    ]);
}

function kopia_backup_normalize_snapshots($snapshots)
{
    if (!is_array($snapshots)) {
        return [];
    }

    $normalized = [];
    foreach ($snapshots as $snapshot) {
        if (!is_array($snapshot)) {
            continue;
        }
        $id = (string) ($snapshot['id'] ?? $snapshot['snapshot_id'] ?? '');
        if ($id === '') {
            continue;
        }
        $normalized[] = [
            'id' => $id,
            'source' => (string) ($snapshot['source'] ?? $snapshot['path'] ?? '—'),
            'createdAt' => (string) ($snapshot['created_at'] ?? $snapshot['start_time'] ?? '—'),
            'size' => kopia_backup_format_bytes($snapshot['bytes'] ?? $snapshot['size_bytes'] ?? null),
            'status' => (string) ($snapshot['status'] ?? 'complete'),
        ];
    }
    return $normalized;
}

function kopia_backup_normalize_restores($restores)
{
    if (!is_array($restores)) {
        return [];
    }

    $normalized = [];
    foreach ($restores as $restore) {
        if (!is_array($restore)) {
            continue;
        }
        $normalized[] = [
            'id' => (string) ($restore['id'] ?? $restore['restore_id'] ?? '—'),
            'snapshotId' => (string) ($restore['snapshot_id'] ?? '—'),
            'targetPath' => (string) ($restore['target_path'] ?? 'Original location'),
            'status' => (string) ($restore['status'] ?? 'queued'),
            'createdAt' => (string) ($restore['created_at'] ?? '—'),
            'message' => (string) ($restore['message'] ?? ''),
        ];
    }
    return $normalized;
}

function kopia_backup_option_enabled($value)
{
    return in_array(strtolower(trim((string) $value)), ['1', 'on', 'yes', 'true', 'enabled'], true);
}

function kopia_backup_usage_percent($used, $quota)
{
    if (!is_numeric($used) || !is_numeric($quota) || (float) $quota <= 0) {
        return 0;
    }
    return min(100, max(0, round(((float) $used / (float) $quota) * 100, 1)));
}

function kopia_backup_request_id()
{
    try {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);
    } catch (Throwable $e) {
        $hex = substr(sha1(uniqid('kopia-', true)), 0, 32);
        $hex[12] = '4';
        $hex[16] = dechex((hexdec($hex[16]) & 0x3) | 0x8);
    }

    return substr($hex, 0, 8) . '-'
        . substr($hex, 8, 4) . '-'
        . substr($hex, 12, 4) . '-'
        . substr($hex, 16, 4) . '-'
        . substr($hex, 20, 12);
}

function kopia_backup_api_request($method, $path, $payload, array $params)
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('The PHP cURL extension is required');
    }

    $url = kopia_backup_api_base_url($params) . '/' . ltrim($path, '/');
    $headers = [
        'Accept: application/json',
        'Content-Type: application/json',
        'X-WHMCS-Service-ID: ' . (int) ($params['serviceid'] ?? 0),
        'User-Agent: WHMCS-Kopia-Module/1.0',
    ];

    $token = preg_replace('/\s+/', '', (string) ($params['serveraccesshash'] ?? ''));
    if ($token !== '') {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    $curl = curl_init($url);
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper((string) $method),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];

    if ($token === '' && (string) ($params['serverusername'] ?? '') !== '') {
        $options[CURLOPT_HTTPAUTH] = CURLAUTH_BASIC;
        $options[CURLOPT_USERPWD] = (string) $params['serverusername'] . ':' . (string) ($params['serverpassword'] ?? '');
    }

    if ($payload !== null) {
        $encoded = json_encode($payload, JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            throw new RuntimeException('Could not encode API request: ' . json_last_error_msg());
        }
        $options[CURLOPT_POSTFIELDS] = $encoded;
    }

    curl_setopt_array($curl, $options);
    $responseBody = curl_exec($curl);
    $curlError = curl_error($curl);
    $statusCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($responseBody === false) {
        kopia_backup_module_log($method . ' ' . $path, $payload, null, $curlError, $params);
        throw new RuntimeException('Kopia API connection failed: ' . $curlError);
    }

    $decoded = json_decode((string) $responseBody, true);
    if (!is_array($decoded)) {
        $decoded = [
            'success' => false,
            'message' => $statusCode >= 200 && $statusCode < 300
                ? 'Kopia API returned an invalid JSON response'
                : 'Kopia API returned HTTP ' . $statusCode,
        ];
    }
    $decoded['_http_status'] = $statusCode;

    kopia_backup_module_log($method . ' ' . $path, $payload, $decoded, null, $params);
    return $decoded;
}

function kopia_backup_api_base_url(array $params)
{
    $hostname = trim((string) ($params['serverhostname'] ?? ''));
    if ($hostname === '') {
        throw new InvalidArgumentException('Kopia API server hostname is not configured');
    }

    if (!preg_match('#^https?://#i', $hostname)) {
        $secure = !empty($params['serversecure']) && $params['serversecure'] !== 'off';
        $hostname = ($secure ? 'https://' : 'http://') . $hostname;
    }

    $parts = parse_url($hostname);
    if (!is_array($parts) || empty($parts['host'])) {
        throw new InvalidArgumentException('Kopia API server hostname is invalid');
    }

    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    if (!in_array($scheme, ['http', 'https'], true)) {
        throw new InvalidArgumentException('Kopia API URL must use HTTP or HTTPS');
    }

    $port = isset($parts['port']) ? (int) $parts['port'] : (int) ($params['serverport'] ?? 0);
    $base = $scheme . '://' . $parts['host'];
    if ($port > 0 && !(($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80))) {
        $base .= ':' . $port;
    }
    $configuredPath = isset($parts['path']) ? rtrim($parts['path'], '/') : '';
    // WHMCS validates the Server Hostname field as a hostname and rejects
    // values containing `/api`. The ZenexCloud Laravel management API uses
    // that standard prefix, so add it internally when no path was supplied.
    $base .= $configuredPath !== '' ? $configuredPath : '/api';

    return rtrim($base, '/');
}

function kopia_backup_customer_path(array $params)
{
    $serviceId = (int) ($params['serviceid'] ?? 0);
    if ($serviceId < 1) {
        throw new InvalidArgumentException('Invalid WHMCS service ID');
    }
    return '/v1/customers/' . $serviceId;
}

function kopia_backup_plan_payload(array $params)
{
    return [
        'quota_gb' => max(1, (int) ($params['configoption1'] ?? 100)),
        'retention_days' => max(1, (int) ($params['configoption2'] ?? 7)),
        'device_limit' => max(1, (int) ($params['configoption3'] ?? 1)),
    ];
}

function kopia_backup_result_succeeded(array $result)
{
    $status = (int) ($result['_http_status'] ?? 0);
    if (array_key_exists('success', $result)) {
        return $result['success'] === true && $status >= 200 && $status < 300;
    }
    return $status >= 200 && $status < 300;
}

function kopia_backup_result_data(array $result)
{
    return isset($result['data']) && is_array($result['data']) ? $result['data'] : $result;
}

function kopia_backup_error_message(array $result, $fallback)
{
    $message = $result['message'] ?? $result['error'] ?? null;
    if (is_array($message)) {
        $message = $message['message'] ?? json_encode($message);
    }
    if (is_string($message) && trim($message) !== '') {
        return $message;
    }

    $status = (int) ($result['_http_status'] ?? 0);
    return $status > 0 ? $fallback . ' (HTTP ' . $status . ')' : $fallback;
}

function kopia_backup_save_credentials(array $params, array $credentials)
{
    $username = (string) ($credentials['username'] ?? '');
    $password = (string) ($credentials['password'] ?? '');
    if ($username === '' && $password === '') {
        return;
    }

    if (!function_exists('localAPI')) {
        kopia_backup_module_log('SaveCredentials', ['serviceid' => $params['serviceid'] ?? null], null, 'localAPI is unavailable', $params);
        return;
    }

    $request = ['serviceid' => (int) $params['serviceid']];
    if ($username !== '') {
        $request['serviceusername'] = $username;
    }
    if ($password !== '') {
        $request['servicepassword'] = $password;
    }

    $result = localAPI('UpdateClientProduct', $request);
    if (($result['result'] ?? '') !== 'success') {
        kopia_backup_module_log('SaveCredentials', $request, $result, $result['message'] ?? 'Credential save failed', $params);
    }
}

function kopia_backup_format_bytes($bytes)
{
    if (!is_numeric($bytes) || (float) $bytes < 0) {
        return '—';
    }

    $value = (float) $bytes;
    $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
    $index = 0;
    while ($value >= 1024 && $index < count($units) - 1) {
        $value /= 1024;
        $index++;
    }
    return number_format($value, $index === 0 ? 0 : 2) . ' ' . $units[$index];
}

function kopia_backup_dashboard_url(array $params)
{
    $hostname = trim((string) ($params['serverhostname'] ?? ''));
    if ($hostname === '') {
        return '';
    }

    if (!preg_match('#^https?://#i', $hostname)) {
        $secure = !empty($params['serversecure']) && $params['serversecure'] !== 'off';
        $hostname = ($secure ? 'https://' : 'http://') . $hostname;
    }

    $parts = parse_url($hostname);
    if (!is_array($parts) || empty($parts['host'])) {
        return '';
    }

    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    if (!in_array($scheme, ['http', 'https'], true)) {
        return '';
    }

    $port = isset($parts['port']) ? (int) $parts['port'] : (int) ($params['serverport'] ?? 0);
    $url = $scheme . '://' . $parts['host'];
    if ($port > 0 && !(($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80))) {
        $url .= ':' . $port;
    }

    return $url;
}

function kopia_backup_format_datetime($value)
{
    if (!is_scalar($value)) {
        return '—';
    }

    $value = trim((string) $value);
    if ($value === '' || strcasecmp($value, 'Never') === 0) {
        return 'Never';
    }

    try {
        $date = new DateTimeImmutable($value);
        $date = $date->setTimezone(new DateTimeZone(date_default_timezone_get()));
        return $date->format('j F Y g:i a');
    } catch (Throwable $e) {
        return $value;
    }
}

function kopia_backup_display_value($value)
{
    if (is_bool($value)) {
        return $value ? 'Yes' : 'No';
    }
    if (is_scalar($value)) {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
    return '—';
}

function kopia_backup_module_log($action, $request, $response, $error, array $params)
{
    if (!function_exists('logModuleCall')) {
        return;
    }

    $replace = array_values(array_filter([
        (string) ($params['serverpassword'] ?? ''),
        (string) ($params['serveraccesshash'] ?? ''),
        (string) ($params['password'] ?? ''),
        is_array($request) ? (string) ($request['password'] ?? '') : '',
    ], static function ($value) {
        return $value !== '';
    }));
    $replace = array_values(array_unique(array_merge(
        $replace,
        kopia_backup_sensitive_values($request),
        kopia_backup_sensitive_values($response)
    )));

    logModuleCall('kopia_backup', $action, $request, $response, $error, $replace);
}

function kopia_backup_sensitive_values($value)
{
    if (!is_array($value)) {
        return [];
    }

    $values = [];
    foreach ($value as $key => $item) {
        if (is_array($item)) {
            $values = array_merge($values, kopia_backup_sensitive_values($item));
            continue;
        }

        if (
            is_string($item)
            && $item !== ''
            && in_array(strtolower((string) $key), ['password', 'servicepassword', 'token', 'access_token', 'secret'], true)
        ) {
            $values[] = $item;
        }
    }
    return $values;
}

function kopia_backup_log_exception($action, array $params, Throwable $e)
{
    kopia_backup_module_log($action, ['serviceid' => $params['serviceid'] ?? null], null, $e->getMessage(), $params);
}
