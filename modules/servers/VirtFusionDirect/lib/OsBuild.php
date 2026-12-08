<?php

namespace WHMCS\Module\Server\VirtFusionDirect;

use WHMCS\Database\Capsule as DB;

/**
 * ZenexCloud: automatic OS installation for new VirtFusion servers.
 *
 * - Each active VirtFusionDirect product gets a required "Operating System" dropdown
 *   custom field, filled from VirtFusion's template list for the product's package
 *   (Windows templates excluded). syncProductFields() keeps it in sync (daily cron).
 * - After createAccount() creates the server, buildAfterCreate() resolves the chosen
 *   label to a template ID and calls POST /servers/{id}/build.
 * - Failed builds go to mod_virtfusion_build_queue and are retried by AfterCronJob.
 *   Before every retry the server is re-read: if it already has an OS, nothing is
 *   sent (a build on an installed server would wipe it).
 */
class OsBuild extends Module
{
    const FIELD_NAME = 'Operating System';
    const FIELD_DESC = 'Selected OS will be installed automatically after your order is activated.';
    const QUEUE_TABLE = 'mod_virtfusion_build_queue';
    const MAX_ATTEMPTS = 6;
    const SEND_EMAIL = true;  // VirtFusion "server built" email with login details

    public function __construct()
    {
        parent::__construct();
        self::queueSchema();
    }

    public static function queueSchema()
    {
        try {
            if (!DB::schema()->hasTable(self::QUEUE_TABLE)) {
                DB::schema()->create(self::QUEUE_TABLE, function ($table) {
                    $table->increments('id');
                    $table->unsignedBigInteger('service_id')->index();
                    $table->unsignedBigInteger('server_id');
                    $table->unsignedInteger('os_id');
                    $table->string('hostname', 253)->nullable();
                    $table->string('status', 16)->default('pending'); // pending|done|failed|skipped
                    $table->unsignedInteger('attempts')->default(0);
                    $table->text('last_error')->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Exception $e) {
            Log::insert(__FUNCTION__, [], $e->getMessage());
        }
    }

    /* ------------------------------------------------------------------ templates */

    public static function templateLabel(array $t)
    {
        $label = trim(preg_replace('/\s+/', ' ', ($t['name'] ?? '') . ' ' . ($t['version'] ?? '') . ' ' . ($t['variant'] ?? '')));
        // Commas separate WHMCS dropdown options, pipes mean value|label: strip both.
        return trim(str_replace([',', '|'], [' ', '/'], $label));
    }

    public static function isWindows(array $t)
    {
        return strtolower((string)($t['type'] ?? '')) === 'windows'
            || stripos((string)($t['name'] ?? ''), 'windows') !== false;
    }

    /**
     * Templates (non-Windows) available for a package: [['id'=>int,'label'=>string], ...]
     * in VirtFusion group order, versions newest first inside each OS. False on API error.
     */
    public function fetchTemplates(array $cp, $packageId)
    {
        $packageId = (int)$packageId;
        if ($packageId <= 0) {
            return false;
        }

        $request = $this->initCurl($cp['token']);
        $request->addOption(CURLOPT_TIMEOUT, 25);
        $raw = $request->get($cp['url'] . '/media/templates/fromServerPackageSpec/' . $packageId);
        $code = (int)$request->getRequestInfo('http_code');
        $data = json_decode($raw, true);

        if ($code !== 200 || !isset($data['data']) || !is_array($data['data'])) {
            Log::insert(__FUNCTION__, ['packageId' => $packageId, 'http_code' => $code], $raw);
            return false;
        }

        $out = [];
        foreach ($data['data'] as $group) {
            $items = [];
            foreach (($group['templates'] ?? []) as $t) {
                if (empty($t['id']) || self::isWindows($t)) {
                    continue;
                }
                $items[] = $t;
            }
            // Keep OS families in VirtFusion order; inside a family newest version first.
            $familyOrder = [];
            foreach ($items as $t) {
                $familyOrder[$t['name']] = $familyOrder[$t['name']] ?? count($familyOrder);
            }
            usort($items, function ($a, $b) use ($familyOrder) {
                $f = $familyOrder[$a['name']] <=> $familyOrder[$b['name']];
                if ($f !== 0) {
                    return $f;
                }
                $v = strnatcasecmp((string)$b['version'], (string)$a['version']);
                return $v !== 0 ? $v : ((int)$a['id'] <=> (int)$b['id']);
            });
            foreach ($items as $t) {
                $out[] = [
                    'id' => (int)$t['id'],
                    'label' => self::templateLabel($t),
                    'family' => (string)$t['name'],
                    'version' => (string)($t['version'] ?? ''),
                    'variant' => (string)($t['variant'] ?? ''),
                    'icon' => (string)($t['icon'] ?? ''),
                    'eol' => !empty($t['eol']),
                ];
            }
        }

        // Make labels unique (e.g. two "Debian 12 (Bookworm) Minimal" templates).
        $count = array_count_values(array_map('strtolower', array_column($out, 'label')));
        foreach ($out as &$o) {
            if ($count[strtolower($o['label'])] > 1) {
                $o['label'] .= ' #' . $o['id'];
            }
        }
        unset($o);

        return $out;
    }

    /** Control-panel credentials for a product: its server group's first VF server, else any. */
    public function getCpForProduct($product)
    {
        $serverId = 0;
        if (!empty($product->servergroup)) {
            $serverId = (int)DB::table('tblservergroupsrel as r')
                ->join('tblservers as s', 's.id', '=', 'r.serverid')
                ->where('r.groupid', $product->servergroup)
                ->where('s.type', 'VirtFusionDirect')
                ->where('s.disabled', 0)
                ->orderBy('s.id')
                ->value('s.id');
        }
        return $this->getCP($serverId, $serverId ? false : true);
    }

    /**
     * Create/update the "Operating System" dropdown on every active VirtFusionDirect product.
     * Returns a per-product report array.
     */
    public function syncProductFields($productIds = null)
    {
        $report = [];
        $q = DB::table('tblproducts')->where('servertype', 'VirtFusionDirect')->where('retired', 0);
        if ($productIds) {
            $q->whereIn('id', (array)$productIds);
        }

        foreach ($q->get() as $product) {
            try {
                $cp = $this->getCpForProduct($product);
                $templates = $cp ? $this->fetchTemplates($cp, $product->configoption2) : false;
                if (!$templates) {
                    $report[$product->id] = 'skipped: no templates (package ' . $product->configoption2 . ')';
                    continue;
                }

                $options = implode(',', array_column($templates, 'label'));
                $this->ensureIcons($cp, $templates);
                $this->writeOrderFormCache($product->id, $templates);
                $field = DB::table('tblcustomfields')
                    ->where('type', 'product')->where('relid', $product->id)
                    ->where('fieldname', self::FIELD_NAME)->first();

                if (!$field) {
                    DB::table('tblcustomfields')->insert([
                        'type' => 'product',
                        'relid' => $product->id,
                        'fieldname' => self::FIELD_NAME,
                        'fieldtype' => 'dropdown',
                        'description' => self::FIELD_DESC,
                        'fieldoptions' => $options,
                        'regexpr' => '',
                        'adminonly' => '',
                        'required' => 'on',
                        'showorder' => 'on',
                        'showinvoice' => 'on',
                        'sortorder' => 0,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                    $report[$product->id] = 'created (' . count($templates) . ' OS)';
                } elseif ($field->fieldoptions !== $options) {
                    DB::table('tblcustomfields')->where('id', $field->id)->update([
                        'fieldoptions' => $options,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                    $report[$product->id] = 'updated (' . count($templates) . ' OS)';
                } else {
                    $report[$product->id] = 'unchanged (' . count($templates) . ' OS)';
                }
            } catch (\Throwable $e) {
                $report[$product->id] = 'error: ' . $e->getMessage();
                Log::insert(__FUNCTION__, ['pid' => $product->id], $e->getMessage());
            }
        }

        return $report;
    }

    /** Map the customer's dropdown value to a VirtFusion template ID (0 = not found). */
    public function resolveTemplateId(array $cp, $packageId, $selected)
    {
        $selected = trim((string)$selected);
        if ($selected === '') {
            return 0;
        }

        $templates = $this->fetchTemplates($cp, $packageId) ?: [];

        foreach ($templates as $t) {
            if (strcasecmp($t['label'], $selected) === 0) {
                return $t['id'];
            }
        }
        // "... #12" suffix or a bare numeric ID (admin-entered).
        if (preg_match('/#(\d+)\s*$/', $selected, $m) || preg_match('/^(\d+)$/', $selected, $m)) {
            foreach ($templates as $t) {
                if ($t['id'] === (int)$m[1]) {
                    return $t['id'];
                }
            }
        }
        return 0;
    }

    const HOSTNAME_SUFFIX = 'zenexcloud.com';

    /**
     * VirtFusion's build API rejects a hostname without a dot (HTTP 422 with an empty
     * errors array), so always return an FQDN: "miller" -> "miller.zenexcloud.com",
     * invalid/empty -> "vps<serviceid>.zenexcloud.com".
     */
    public static function cleanHostname($raw, $serviceId)
    {
        $h = strtolower(trim((string)$raw, " \t\n\r\0\x0B."));
        $ok = $h !== '' && strlen($h) <= 200;
        if ($ok) {
            foreach (explode('.', $h) as $label) {
                if (!preg_match('/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$/', $label)) {
                    $ok = false;
                    break;
                }
            }
        }
        if (!$ok) {
            $h = 'vps' . (int)$serviceId;
        }
        if (strpos($h, '.') === false) {
            $h .= '.' . self::HOSTNAME_SUFFIX;
        }
        return $h;
    }

    /**
     * Server name + hostname from the client's first name (Sheraz's request):
     * name = first name as entered (e.g. "Sheraz"), hostname = "sheraz.zenexcloud.com".
     * VirtFusion's build API needs a dot in the hostname, the name may be plain.
     * Non-latin/empty names fall back to vps<serviceid>.
     * Returns ['name' => ..., 'hostname' => ...].
     */
    public static function clientServerNames($userId, $serviceId, $firstName = null)
    {
        if ($firstName === null) {
            $firstName = (string)DB::table('tblclients')->where('id', (int)$userId)->value('firstname');
        }
        $name = trim(preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode((string)$firstName, ENT_QUOTES, 'UTF-8'))));
        if (function_exists('mb_substr')) {
            $name = mb_substr($name, 0, 60, 'UTF-8');
        }

        $ascii = $name;
        if (function_exists('iconv')) {
            $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
            if ($t !== false) {
                $ascii = $t;
            }
        }
        $slug = trim(preg_replace('/-+/', '-', preg_replace('/[^a-z0-9]+/', '-', strtolower($ascii))), '-');
        $slug = trim(substr($slug, 0, 63), '-');
        if ($slug === '') {
            $slug = 'vps' . (int)$serviceId;
        }
        $hostname = $slug . '.' . self::HOSTNAME_SUFFIX;

        return ['name' => ($name !== '' ? $name : $slug), 'hostname' => $hostname];
    }

    /**
     * Live OS-install progress for the client area (overview + reinstall page poll this).
     * phase: installing (VirtFusion state queued/building) | complete | waiting (our retry queue
     * has it, VirtFusion not building yet) | failed | idle | unknown.
     * elapsed = seconds since the install was started (order build / reinstall), null if unknown.
     */
    public function clientBuildStatus($serviceId)
    {
        $svc = Database::getWhmcsService($serviceId);
        $sys = Database::getSystemService($serviceId);
        if (!$svc || !$sys || !$sys->server_id) {
            return ['phase' => 'unknown'];
        }
        $cp = $this->getCP((int)$svc->server);
        $server = $cp ? $this->getServer($cp, $sys->server_id) : false;
        if (!$server) {
            return ['phase' => 'unknown'];
        }

        $state = strtolower((string)($server['state'] ?? ''));
        $job = DB::table(self::QUEUE_TABLE)->where('service_id', $serviceId)->orderBy('id', 'desc')->first();
        $elapsed = null;
        if ($job && $job->updated_at) {
            $e = time() - strtotime($job->updated_at);
            if ($e >= 0 && $e < 3600) {
                $elapsed = $e;
            }
        }

        if (in_array($state, ['queued', 'building'], true)) {
            $phase = 'installing';
        } elseif ($state === 'complete' && self::hasOs($server)) {
            $phase = 'complete';
        } elseif ($job && $job->status === 'pending') {
            $phase = 'waiting';
        } elseif ($job && $job->status === 'failed' && !self::hasOs($server)) {
            $phase = 'failed';
        } else {
            $phase = 'idle';
        }

        return [
            'phase' => $phase,
            'state' => $state,
            'label' => (string)($server['os']['templateName'] ?? ''),
            'elapsed' => $elapsed,
        ];
    }

    /* ---------------------------------------------------------------------- build */

    /** Current VirtFusion server data (array) or false. */
    public function getServer(array $cp, $serverId)
    {
        $request = $this->initCurl($cp['token']);
        $request->addOption(CURLOPT_TIMEOUT, 25);
        $raw = $request->get($cp['url'] . '/servers/' . (int)$serverId);
        if ((int)$request->getRequestInfo('http_code') !== 200) {
            return false;
        }
        $d = json_decode($raw, true);
        return $d['data'] ?? false;
    }

    public static function hasOs($server)
    {
        return !empty($server['os']['templateId']) || !empty($server['built']);
    }

    /**
     * POST /servers/{id}/build. Retries briefly on 409/423/5xx (server still being set up).
     * Returns ['ok'=>bool,'http'=>int,'error'=>string].
     */
    public function sendBuild(array $cp, $serverId, $osId, $hostname, $tries = 3, $name = null)
    {
        $name = trim((string)$name);
        $body = json_encode([
            'operatingSystemId' => (int)$osId,
            'name' => $name !== '' ? $name : $hostname,
            'hostname' => $hostname,
            'email' => self::SEND_EMAIL,
        ]);

        $code = 0;
        $raw = '';
        for ($i = 1; $i <= $tries; $i++) {
            $request = $this->initCurl($cp['token']);
            $request->addOption(CURLOPT_TIMEOUT, 30);
            $request->addOption(CURLOPT_POSTFIELDS, $body);
            $raw = $request->post($cp['url'] . '/servers/' . (int)$serverId . '/build');
            $code = (int)$request->getRequestInfo('http_code');
            Log::insert('osBuild', ['serverId' => $serverId, 'operatingSystemId' => $osId, 'name' => $name, 'hostname' => $hostname, 'try' => $i, 'http_code' => $code], $raw);

            if ($code >= 200 && $code < 300) {
                return ['ok' => true, 'http' => $code, 'error' => ''];
            }
            if (!in_array($code, [0, 409, 423, 429, 500, 502, 503, 504], true) || $i === $tries) {
                break;
            }
            sleep(3 * $i);
        }

        $d = json_decode($raw, true);
        $msg = $d['errors'][0] ?? ($d['msg'] ?? ($d['message'] ?? substr((string)$raw, 0, 300)));
        return ['ok' => false, 'http' => $code, 'error' => 'HTTP ' . $code . ': ' . (is_string($msg) ? $msg : json_encode($msg))];
    }

    /** After a successful build: reflect hostname/user in WHMCS. */
    protected function onBuilt($serviceId, $userId, $osId, $label, $hostname)
    {
        DB::table('tblhosting')->where('id', $serviceId)->update(['domain' => $hostname, 'username' => 'root']);
        logActivity("VirtFusion: OS install started for Service ID: {$serviceId} - {$label} (template {$osId}), hostname {$hostname}", $userId);
    }

    /**
     * Called from createAccount() after the server was created. Never fails provisioning:
     * problems are queued/logged and the admin is notified.
     */
    public function buildAfterCreate(array $params, array $cp, $vfServerId)
    {
        $serviceId = (int)$params['serviceid'];
        $userId = (int)$params['userid'];
        $selected = $params['customfields'][self::FIELD_NAME] ?? '';
        $names = self::clientServerNames($userId, $serviceId, $params['clientsdetails']['firstname'] ?? null);
        $hostname = $names['hostname'];

        try {
            if (trim((string)$selected) === '') {
                logActivity("VirtFusion: no Operating System selected for Service ID: {$serviceId} - OS not installed automatically", $userId);
                return false;
            }

            $packageId = $params['configoption2'];
            $osId = $this->resolveTemplateId($cp, $packageId, $selected);
            if (!$osId) {
                $this->notifyAdmin($serviceId, "Selected OS '{$selected}' not found in VirtFusion package {$packageId}.");
                logActivity("VirtFusion: OS '{$selected}' not found for Service ID: {$serviceId} - install it manually", $userId);
                return false;
            }

            $res = $this->sendBuild($cp, $vfServerId, $osId, $hostname, 3, $names['name']);
            if ($res['ok']) {
                $this->onBuilt($serviceId, $userId, $osId, $selected, $hostname);
                $this->queueUpsert($serviceId, $vfServerId, $osId, $hostname, 'done', 1, null);
                return true;
            }

            $this->queueUpsert($serviceId, $vfServerId, $osId, $hostname, 'pending', 1, $res['error']);
            logActivity("VirtFusion: OS install for Service ID: {$serviceId} queued for retry ({$res['error']})", $userId);
            return false;
        } catch (\Throwable $e) {
            Log::insert(__FUNCTION__, ['serviceid' => $serviceId], $e->getMessage());
            logActivity("VirtFusion: OS install error for Service ID: {$serviceId} - " . $e->getMessage(), $userId);
            return false;
        }
    }

    protected function queueUpsert($serviceId, $serverId, $osId, $hostname, $status, $attempts, $error)
    {
        $row = DB::table(self::QUEUE_TABLE)->where('service_id', $serviceId)->where('server_id', $serverId)->first();
        $data = [
            'os_id' => $osId,
            'hostname' => $hostname,
            'status' => $status,
            'attempts' => $attempts,
            'last_error' => $error,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($row) {
            DB::table(self::QUEUE_TABLE)->where('id', $row->id)->update($data);
        } else {
            DB::table(self::QUEUE_TABLE)->insert($data + [
                'service_id' => $serviceId,
                'server_id' => $serverId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    /** Retry pending builds (AfterCronJob). */
    public function processQueue()
    {
        $done = [];
        foreach (DB::table(self::QUEUE_TABLE)->where('status', 'pending')->orderBy('id')->limit(10)->get() as $job) {
            $svc = Database::getWhmcsService((int)$job->service_id);
            $sys = Database::getSystemService((int)$job->service_id);

            if (!$svc || !$sys || (int)$sys->server_id !== (int)$job->server_id || $svc->domainstatus !== 'Active') {
                DB::table(self::QUEUE_TABLE)->where('id', $job->id)->update(['status' => 'skipped', 'last_error' => 'service no longer active/linked', 'updated_at' => date('Y-m-d H:i:s')]);
                continue;
            }

            $cp = $this->getCP((int)$svc->server);
            $server = $cp ? $this->getServer($cp, $job->server_id) : false;

            if ($server && self::hasOs($server)) {
                DB::table(self::QUEUE_TABLE)->where('id', $job->id)->update(['status' => 'done', 'last_error' => 'already built', 'updated_at' => date('Y-m-d H:i:s')]);
                continue;
            }

            $attempts = (int)$job->attempts + 1;
            $jobName = self::clientServerNames((int)$svc->userid, (int)$job->service_id)['name'];
            $res = $server ? $this->sendBuild($cp, $job->server_id, $job->os_id, $job->hostname, 1, $jobName) : ['ok' => false, 'error' => 'server not readable from VirtFusion'];

            if ($res['ok']) {
                $this->onBuilt((int)$job->service_id, (int)$svc->userid, (int)$job->os_id, 'template ' . $job->os_id, $job->hostname);
                DB::table(self::QUEUE_TABLE)->where('id', $job->id)->update(['status' => 'done', 'attempts' => $attempts, 'last_error' => null, 'updated_at' => date('Y-m-d H:i:s')]);
            } elseif ($attempts >= self::MAX_ATTEMPTS) {
                DB::table(self::QUEUE_TABLE)->where('id', $job->id)->update(['status' => 'failed', 'attempts' => $attempts, 'last_error' => $res['error'], 'updated_at' => date('Y-m-d H:i:s')]);
                $this->notifyAdmin((int)$job->service_id, 'Automatic OS install failed after ' . $attempts . ' attempts: ' . $res['error']);
                logActivity("VirtFusion: OS install FAILED for Service ID: {$job->service_id} - {$res['error']}", (int)$svc->userid);
            } else {
                DB::table(self::QUEUE_TABLE)->where('id', $job->id)->update(['attempts' => $attempts, 'last_error' => $res['error'], 'updated_at' => date('Y-m-d H:i:s')]);
            }
            $done[] = $job->service_id;
        }
        return $done;
    }

    /**
     * Admin button: install the OS chosen at order. Refuses when the server already has
     * an OS, so it can never wipe a running VPS.
     */
    public function adminBuildFromOrder(array $params)
    {
        $serviceId = (int)$params['serviceid'];
        $sys = Database::getSystemService($serviceId);
        if (!$sys || !$sys->server_id) {
            return 'No VirtFusion server linked to this service.';
        }

        $cp = $this->getCP((int)$params['serverid']);
        if (!$cp) {
            return 'No control server found.';
        }

        $server = $this->getServer($cp, $sys->server_id);
        if (!$server) {
            return 'Could not read the server from VirtFusion.';
        }
        if (self::hasOs($server)) {
            return 'Server already has an OS installed (' . ($server['os']['templateName'] ?? 'built') . '). Use VirtFusion to reinstall.';
        }

        $selected = $params['customfields'][self::FIELD_NAME] ?? '';
        $osId = $this->resolveTemplateId($cp, $params['configoption2'], $selected);
        if (!$osId) {
            return "Selected OS '{$selected}' not found for package {$params['configoption2']}. Set the Operating System field first.";
        }

        $names = self::clientServerNames((int)$params['userid'], $serviceId, $params['clientsdetails']['firstname'] ?? null);
        $hostname = $names['hostname'];
        $res = $this->sendBuild($cp, $sys->server_id, $osId, $hostname, 3, $names['name']);
        if (!$res['ok']) {
            return 'Build failed: ' . $res['error'];
        }

        $this->onBuilt($serviceId, (int)$params['userid'], $osId, $selected, $hostname);
        $this->queueUpsert($serviceId, $sys->server_id, $osId, $hostname, 'done', 1, null);
        return 'success';
    }

    /* ------------------------------------------------------------ client reinstall */

    const REINSTALL_COOLDOWN = 600; // seconds between two reinstall/build requests per service

    /** Context for a client-owned service: [svc, sys, cp, product] or an error string. */
    protected function clientContext($serviceId)
    {
        $svc = Database::getWhmcsService((int)$serviceId);
        $sys = Database::getSystemService((int)$serviceId);
        if (!$svc || !$sys || !$sys->server_id) {
            return 'Server not found for this service.';
        }
        $cp = $this->getCP((int)$svc->server);
        if (!$cp) {
            return 'Control server unavailable.';
        }
        $product = DB::table('tblproducts')->where('id', $svc->packageid)->first();
        if (!$product || $product->servertype !== 'VirtFusionDirect') {
            return 'Reinstall is not available for this product.';
        }
        return [$svc, $sys, $cp, $product];
    }

    /** OS list for the client reinstall dropdown: ['templates'=>[...], 'current'=>int|null] or error string. */
    public function clientTemplates($serviceId)
    {
        $ctx = $this->clientContext($serviceId);
        if (is_string($ctx)) {
            return $ctx;
        }
        list(, $sys, $cp, $product) = $ctx;

        $templates = $this->fetchTemplates($cp, $product->configoption2);
        if (!$templates) {
            return 'Operating system list is unavailable right now.';
        }
        $server = $this->getServer($cp, $sys->server_id);

        return [
            'templates' => $templates,
            'current' => isset($server['os']['templateId']) ? (int)$server['os']['templateId'] : null,
        ];
    }

    /**
     * Client "Reinstall OS": wipes the server and installs $templateId (must be an allowed,
     * non-Windows template of the product's package). Returns ['ok'=>bool,'error'|'label'].
     */
    public function clientReinstall($serviceId, $templateId)
    {
        $serviceId = (int)$serviceId;
        $templateId = (int)$templateId;

        $ctx = $this->clientContext($serviceId);
        if (is_string($ctx)) {
            return ['ok' => false, 'error' => $ctx];
        }
        list($svc, $sys, $cp, $product) = $ctx;

        $templates = $this->fetchTemplates($cp, $product->configoption2) ?: [];
        $label = null;
        foreach ($templates as $t) {
            if ($t['id'] === $templateId) {
                $label = $t['label'];
                break;
            }
        }
        if ($label === null) {
            return ['ok' => false, 'error' => 'This operating system is not available for your plan.'];
        }

        $last = DB::table(self::QUEUE_TABLE)->where('service_id', $serviceId)->max('updated_at');
        if ($last && (time() - strtotime($last)) < self::REINSTALL_COOLDOWN) {
            $wait = (int)ceil((self::REINSTALL_COOLDOWN - (time() - strtotime($last))) / 60);
            return ['ok' => false, 'error' => 'An installation was started recently. Please wait about ' . $wait . ' minute(s) before reinstalling again.'];
        }

        $server = $this->getServer($cp, $sys->server_id);
        if (!$server) {
            return ['ok' => false, 'error' => 'Unable to reach your server right now. Please try again later.'];
        }
        if (!empty($server['suspended'])) {
            return ['ok' => false, 'error' => 'Your server is suspended.'];
        }
        if (in_array(strtolower((string)($server['state'] ?? '')), ['building', 'queued'], true)) {
            return ['ok' => false, 'error' => 'An installation is already in progress.'];
        }

        $hostname = self::cleanHostname(($server['hostname'] ?? '') ?: $svc->domain, $serviceId);
        $res = $this->sendBuild($cp, $sys->server_id, $templateId, $hostname, 2, (string)($server['name'] ?? ''));
        if (!$res['ok']) {
            return ['ok' => false, 'error' => 'Reinstall could not be started. Please try again shortly or contact support.', 'debug' => $res['error']];
        }

        // The old root password no longer applies; drop the WHMCS copy so it is never shown.
        DB::table(Database::SYSTEM_TABLE)->where('service_id', $serviceId)->update([
            'root_password' => null, 'root_password_user' => null, 'root_password_set_at' => null,
        ]);
        DB::table('tblhosting')->where('id', $serviceId)->update(['password' => '', 'username' => 'root']);

        $this->queueUpsert($serviceId, $sys->server_id, $templateId, $hostname, 'done', 1, null);

        return ['ok' => true, 'label' => $label];
    }

    /* ------------------------------------------------------- reinstall page (client) */

    const ICON_DIR = '/modules/servers/VirtFusionDirect/templates/img/os/';
    const ICON_FALLBACK = 'linux_logo.png';
    const FAMILY_ORDER = ['ubuntu_logo.png', 'debian_logo.png', 'almalinux_logo.png', 'rocky_linux_logo.png',
        'centos_logo.png', 'oracle_linux_logo.png', 'cloudlinux_logo.png', 'rhel_logo.png', 'fedora_logo.png',
        'opensuse_logo.png', 'archlinux_logo.png', 'alpine_logo.png', 'freebsd_logo.png'];

    public static function validIcon($icon)
    {
        return is_string($icon) && preg_match('/^[a-z0-9_\-]{1,60}\.png$/', $icon);
    }

    /** Copy missing template logos from the VirtFusion panel into the module (public) dir. */
    public function ensureIcons(array $cp, array $templates)
    {
        $dir = ROOTDIR . self::ICON_DIR;
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $want = array_unique(array_merge([self::ICON_FALLBACK], array_column($templates, 'icon')));
        foreach ($want as $icon) {
            if (!self::validIcon($icon) || is_file($dir . $icon)) {
                continue;
            }
            $ch = curl_init($cp['base_url'] . '/img/logo/' . $icon);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_FOLLOWLOCATION => false]);
            $png = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            // Only keep real PNGs (signature check) under 512 KB.
            if ($code === 200 && is_string($png) && strlen($png) < 524288 && substr($png, 0, 8) === "\x89PNG\r\n\x1a\n") {
                @file_put_contents($dir . $icon, $png);
            }
        }
    }

    public static function iconUrl($systemUrl, $icon)
    {
        $file = (self::validIcon($icon) && is_file(ROOTDIR . self::ICON_DIR . $icon)) ? $icon : self::ICON_FALLBACK;
        return rtrim($systemUrl, '/') . self::ICON_DIR . $file;
    }

    /**
     * Templates grouped for the reinstall page: families sharing a logo are merged
     * (CentOS + CentOS Stream, AlmaLinux + Kitten). Items show version, variant below.
     */
    public static function groupTemplates(array $templates, $currentId, $systemUrl)
    {
        $groups = [];
        foreach ($templates as $t) {
            $key = self::validIcon($t['icon']) ? $t['icon'] : ('fam:' . strtolower($t['family']));
            if (!isset($groups[$key])) {
                $groups[$key] = ['key' => $key, 'title' => $t['family'], 'icon' => self::iconUrl($systemUrl, $t['icon']), 'items' => [], 'families' => []];
            }
            $groups[$key]['families'][$t['family']] = true;
            if (strlen($t['family']) < strlen($groups[$key]['title'])) {
                $groups[$key]['title'] = $t['family'];
            }
            $groups[$key]['items'][] = $t;
        }

        foreach ($groups as &$g) {
            $title = $g['title'];
            foreach ($g['items'] as &$it) {
                $extra = trim(substr($it['family'], 0, strlen($title)) === $title ? substr($it['family'], strlen($title)) : $it['family']);
                $it['name'] = trim($extra . ' ' . $it['version']);
                $it['sub'] = $it['variant'];
                // Short text for the tile dropdown: drop codenames like "(Noble Numbat)".
                $it['short'] = trim(preg_replace('/\s*\([^)]*\)\s*/', ' ', $it['name'])) . ($it['sub'] !== '' ? ' · ' . $it['sub'] : '');
                $it['current'] = ($currentId !== null && (int)$currentId === (int)$it['id']);
            }
            unset($it);
            usort($g['items'], function ($a, $b) {
                // Newest version first; main family before spin-offs (Kitten/Stream); Minimal/Latest before Desktop.
                $na = preg_match('/\d+(\.\d+)?/', $a['version'], $ma) ? (float)$ma[0] : 0;
                $nb = preg_match('/\d+(\.\d+)?/', $b['version'], $mb) ? (float)$mb[0] : 0;
                if ($na != $nb) {
                    return $nb <=> $na;
                }
                $xa = $a['name'] !== $a['version'];
                $xb = $b['name'] !== $b['version'];
                if ($xa !== $xb) {
                    return $xa <=> $xb;
                }
                $rank = function ($v) {
                    $v = strtolower($v);
                    if ($v === '' || $v === 'minimal' || $v === 'latest') {
                        return 0;
                    }
                    return strpos($v, 'desktop') !== false ? 2 : 1;
                };
                $r = $rank($a['sub']) <=> $rank($b['sub']);
                return $r !== 0 ? $r : strnatcasecmp($a['sub'], $b['sub']);
            });
            $g['count'] = count($g['items']);
            $g['hasCurrent'] = (bool)array_filter($g['items'], function ($i) { return $i['current']; });
            unset($g['families']);
        }
        unset($g);

        $order = array_flip(self::FAMILY_ORDER);
        uasort($groups, function ($a, $b) use ($order) {
            $oa = $order[$a['key']] ?? 999;
            $ob = $order[$b['key']] ?? 999;
            return $oa !== $ob ? $oa <=> $ob : strcasecmp($a['title'], $b['title']);
        });

        return array_values($groups);
    }

    /** All data the reinstall page needs, or ['error' => msg]. */
    public function clientPageData($serviceId)
    {
        $ctx = $this->clientContext($serviceId);
        if (is_string($ctx)) {
            return ['error' => $ctx];
        }
        list($svc, $sys, $cp, $product) = $ctx;

        $templates = $this->fetchTemplates($cp, $product->configoption2);
        if (!$templates) {
            return ['error' => 'The operating system list is unavailable right now. Please try again later.'];
        }
        $this->ensureIcons($cp, $templates);

        $server = $this->getServer($cp, $sys->server_id);
        $currentId = isset($server['os']['templateId']) ? (int)$server['os']['templateId'] : null;
        $currentLabel = (string)($server['os']['templateName'] ?? '');
        $systemUrl = Database::getSystemUrl();

        $currentIcon = null;
        foreach ($templates as $t) {
            if ($t['id'] === $currentId) {
                $currentLabel = $t['label'];
                $currentIcon = self::iconUrl($systemUrl, $t['icon']);
            }
        }

        $last = DB::table(self::QUEUE_TABLE)->where('service_id', (int)$serviceId)->max('updated_at');
        $cooldown = $last ? max(0, self::REINSTALL_COOLDOWN - (time() - strtotime($last))) : 0;

        return [
            'error' => '',
            'groups' => self::groupTemplates($templates, $currentId, $systemUrl),
            'total' => count($templates),
            'currentLabel' => $currentLabel ?: 'No operating system installed',
            'currentIcon' => $currentIcon ?: self::iconUrl($systemUrl, ''),
            'hostname' => (string)(($server['hostname'] ?? '') ?: $svc->domain),
            'ip' => (string)$svc->dedicatedip,
            'state' => (string)($server['state'] ?? ''),
            'suspended' => !empty($server['suspended']),
            'cooldownMin' => (int)ceil($cooldown / 60),
        ];
    }

    /* -------------------------------------------------------- order form (cart) */

    const CACHE_TABLE = 'mod_virtfusion_os_cache';
    const CACHE_TTL = 21600; // 6 h; DailyCronJob refreshes too

    public static function cacheSchema()
    {
        try {
            if (!DB::schema()->hasTable(self::CACHE_TABLE)) {
                DB::schema()->create(self::CACHE_TABLE, function ($table) {
                    $table->unsignedInteger('product_id')->primary();
                    $table->longText('data');
                    $table->timestamp('updated_at')->nullable();
                });
            }
        } catch (\Exception $e) {
            Log::insert(__FUNCTION__, [], $e->getMessage());
        }
    }

    /** Compact grouped OS data for the order-form tiles: [{t,i,c,items:[{l,s,e}]}]. */
    public static function compactGroups(array $groups)
    {
        $out = [];
        foreach ($groups as $g) {
            $items = [];
            foreach ($g['items'] as $it) {
                $items[] = ['l' => $it['label'], 's' => $it['short'], 'e' => $it['eol'] ? 1 : 0];
            }
            $out[] = ['t' => $g['title'], 'i' => $g['icon'], 'c' => $g['count'], 'items' => $items];
        }
        return $out;
    }

    public function writeOrderFormCache($productId, array $templates)
    {
        self::cacheSchema();
        $data = self::compactGroups(self::groupTemplates($templates, null, Database::getSystemUrl()));
        DB::table(self::CACHE_TABLE)->updateOrInsert(
            ['product_id' => (int)$productId],
            ['data' => json_encode($data), 'updated_at' => date('Y-m-d H:i:s')]
        );
        return $data;
    }

    /** Cached tile data for a product (refreshed from VirtFusion when stale/missing). */
    public function orderFormData($productId)
    {
        self::cacheSchema();
        $row = DB::table(self::CACHE_TABLE)->where('product_id', (int)$productId)->first();
        if ($row && $row->updated_at && (time() - strtotime($row->updated_at)) < self::CACHE_TTL) {
            return json_decode($row->data, true) ?: [];
        }
        try {
            $product = DB::table('tblproducts')->where('id', (int)$productId)->where('servertype', 'VirtFusionDirect')->first();
            $cp = $product ? $this->getCpForProduct($product) : false;
            $templates = $cp ? $this->fetchTemplates($cp, $product->configoption2) : false;
            if ($templates) {
                $this->ensureIcons($cp, $templates);
                return $this->writeOrderFormCache($productId, $templates);
            }
        } catch (\Throwable $e) {
            Log::insert(__FUNCTION__, ['pid' => $productId], $e->getMessage());
        }
        return $row ? (json_decode($row->data, true) ?: []) : [];
    }

    protected function notifyAdmin($serviceId, $message)
    {
        try {
            localAPI('SendAdminEmail', [
                'type' => 'system',
                'customsubject' => "VirtFusion OS install problem - Service #{$serviceId}",
                'custommessage' => '<p>Service ID: ' . (int)$serviceId . '</p><p>' . htmlspecialchars($message) . '</p><p>Fix the OS from the service page (Install OS from Order button) or in VirtFusion.</p>',
            ]);
        } catch (\Throwable $e) {
            Log::insert(__FUNCTION__, ['serviceid' => $serviceId], $e->getMessage());
        }
    }
}
