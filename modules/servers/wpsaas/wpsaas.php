<?php

/**
 * WHMCS Provisioning Module for the WP SaaS Platform.
 *
 * Thin HTTP client over services/core-api's Provisioning API (see
 * ARCHITECTURE.md's endpoint table and DECISIONS.md's "Billing and client
 * identity live in WHMCS, not this platform" entry) -- every module
 * function below just builds a signed request, calls the matching
 * endpoint, and translates the JSON response into what WHMCS expects
 * back. All the real provisioning logic lives server-side; this file
 * has none of its own.
 *
 * The API itself is billing-platform-agnostic (see AccountEntity's
 * externalServiceId/externalClientId/billingPlatform) -- this file is
 * the WHMCS-specific translation layer, the same role WHMCS's own
 * built-in cPanel module or a VirtFusion module plays against those
 * systems' generic APIs. A future non-WHMCS billing platform would get
 * its own file this size in a sibling folder, not a change to this one.
 *
 * Auth is a named Provisioning Key (Admin Portal -> Provisioning Keys),
 * not a single shared platform-wide secret -- create one there and use
 * its Key ID / Secret as this server's Username / Access Hash below.
 *
 * Install at modules/servers/wpsaas/wpsaas.php in your WHMCS root --
 * the filename and every function name below must keep the "wpsaas_"
 * prefix matching the folder name, that's a WHMCS convention, not a
 * choice made here. See ../README.md for full setup steps (server
 * config, the required product custom field, configurable options).
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

/* ------------------------------------------------------------------ */
/* Module metadata + product configuration                             */
/* ------------------------------------------------------------------ */

function wpsaas_MetaData()
{
    return array(
        'DisplayName' => 'WP SaaS Platform',
        'APIVersion' => '1.1',
        // This module never lists a directory to create on a shared
        // filesystem or asks WHMCS to manage DNS/SSL/nameservers itself
        // -- every account gets its own dedicated Vultr VM, entirely
        // managed by the platform's own Core API (see DECISIONS.md's
        // "Dedicated VM per client" entry).
        'RequiresServer' => true,
    );
}

// Deliberately empty as of 2026-07-29. Every field this module needs
// (Region, Staging Environment, Plan Tier, Daily Backups, Snapshot,
// DDoS Protection) is now a real WHMCS Configurable Option instead of a
// module ConfigOption -- found live: this function's own returned array
// only ever seeds what shows in the *admin's* Module Settings tab, not
// what the *client* sees at checkout. WHMCS apparently only ever
// materializes a module's ConfigOptions into the real, client-facing
// Configurable Option tables (tblproductconfiggroups/tblproductconfigoptions/
// tblproductconfigoptionssub) as a side effect of an admin manually
// attaching/saving the module through the Admin UI -- every product
// here was attached via direct SQL (servertype='wpsaas') instead, which
// never triggered that sync, so Region/Staging Environment silently
// never appeared on checkout at all despite being defined right here in
// this function. The fix was making them real Configurable Options too
// (Region: one Dropdown option, 33 sub-options, all $0, one shared
// group linked to every product since the region list doesn't vary by
// tier; Staging Environment: one Radio option, Yes/No, both $0, one
// shared group), the exact same way Plan Tier/DDoS Protection/Daily
// Backups/Snapshot already had to be for pricing reasons. See each
// read site in wpsaas_CreateAccount for the corresponding
// $params['configoptions'][...] key. Kept as an empty function (not
// deleted) since WHMCS's module API requires it to exist.
function wpsaas_ConfigOptions()
{
    return array();
}

/* ------------------------------------------------------------------ */
/* Internal helpers                                                    */
/* ------------------------------------------------------------------ */

// Every call is HMAC-signed the same way ProvisioningKeyGuard verifies
// it server-side: sha256_hmac(timestamp . "." . rawJsonBody, secret).
// The server computes that signature over JSON.stringify() of whatever
// it parsed the body into -- for a flat object of strings/numbers/
// booleans with no re-ordering, PHP's own compact json_encode() output
// round-trips through Express's body-parser byte-for-byte, so signing
// exactly the string we send as the body is safe. $body === null means
// no body at all (GET/DELETE) -- the guard falls back to `{}` in that
// case (`JSON.stringify(request.body ?? {})`), so that's what gets
// signed here too.
function wpsaas_apiRequest(array $params, $method, $path, $body = null)
{
    $host = trim($params['serverhostname']);
    if ($host === '') {
        throw new Exception('WP SaaS Platform: server hostname is not configured.');
    }
    $keyId = trim($params['serverusername']);
    $secret = trim($params['serveraccesshash']);
    if ($keyId === '' || $secret === '') {
        throw new Exception('WP SaaS Platform: provisioning key id / access hash are not configured on the server record.');
    }

    $url = 'https://' . $host . '/api/v1' . $path;
    $bodyJson = $body === null ? '{}' : json_encode($body);
    $timestamp = (string) time();
    $signature = hash_hmac('sha256', $timestamp . '.' . $bodyJson, $secret);

    $headers = array(
        'Content-Type: application/json',
        'x-provisioning-key-id: ' . $keyId,
        'x-provisioning-timestamp: ' . $timestamp,
        'x-provisioning-signature: ' . $signature,
    );

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $bodyJson);
    }

    $raw = curl_exec($ch);
    $curlError = curl_error($ch);
    $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    logModuleCall('wpsaas', "$method $path", $bodyJson, $raw, $curlError);

    if ($raw === false) {
        throw new Exception('WP SaaS Platform: request failed - ' . $curlError);
    }

    $decoded = json_decode($raw, true);

    if ($statusCode < 200 || $statusCode >= 300) {
        // NestJS's default validation error response is {"message": [...]}
        // -- an ARRAY of one string per failed field, not a single string.
        // Concatenating that straight into an Exception message (as this
        // used to) silently produces the literal string "Array" (PHP's
        // array-to-string conversion) with no indication of what actually
        // failed. Found live: "WP SaaS Platform: Array" on Order Accept,
        // root cause a too-short WHMCS account password failing this
        // platform's own adminPassword length requirement -- see
        // wpsaas_CreateAccount's own length check below, added at the same
        // time as this fix.
        if (is_array($decoded) && isset($decoded['message'])) {
            $message = is_array($decoded['message']) ? implode('; ', $decoded['message']) : $decoded['message'];
        } else {
            $message = 'HTTP ' . $statusCode;
        }
        throw new Exception('WP SaaS Platform: ' . $message);
    }

    return is_array($decoded) ? $decoded : array();
}

// Re-identifies the account by $params['serviceid'] -- the id WHMCS
// already tracks natively on every service -- via a live GET
// /accounts/by-external-service/:id call, rather than needing the
// platform's own account UUID handed back to WHMCS after creation and
// stored somewhere first.
//
// Replaces an earlier design (a dedicated "Platform Account ID" product
// custom field, written once by CreateAccount and read back here) that
// required a manual one-time setup step on every product using this
// module and broke live, twice in one session, in ways a customer would
// never see coming: a service created on a product where the field had
// not (yet) been added had its account provisioned successfully but then
// had no way to ever be found again -- suspend/unsuspend/terminate/
// change-package/usage/the Client Area's own "Go to Panel" link would all
// silently fail for that service forever, discoverable only by reading
// the Module Log. A real cPanel/WHM module doesn't carry this kind of
// bookkeeping either, since it re-identifies by username on every call;
// externalServiceId is the equivalent stable key here. Adding this
// module to a product is now genuinely just "add the server, assign the
// product" -- no per-product field to remember.
//
// A 404 here (never provisioned yet, or the platform account was
// separately deleted) is expected and not logged as an error --
// wpsaas_apiRequest already logs every request/response regardless of
// outcome, so the plain '' return is enough for callers to act on.
function wpsaas_getAccountId(array $params)
{
    try {
        $account = wpsaas_apiRequest($params, 'GET', '/accounts/by-external-service/' . rawurlencode((string) $params['serviceid']));
        return !empty($account['id']) ? (string) $account['id'] : '';
    } catch (Exception $e) {
        return '';
    }
}

// WHMCS product "domain" fields are free text and often a real dotted
// domain -- this platform's subdomain must be a single DNS label
// (^[a-z0-9-]{3,63}$, see CreateAccountDto), so this takes just the
// first label and strips anything else invalid rather than rejecting
// the order outright.
function wpsaas_sanitizeSubdomain($raw)
{
    $label = strtolower(trim($raw));
    $label = preg_replace('/\..*$/', '', $label); // "myclient.com" -> "myclient"
    $label = preg_replace('/[^a-z0-9-]/', '-', $label);
    $label = trim($label, '-');
    if (strlen($label) < 3) {
        $label = str_pad($label, 3, '0');
    }
    return substr($label, 0, 63);
}

function wpsaas_randomPassword()
{
    return bin2hex(random_bytes(8)) . 'Aa1!';
}

// WHMCS's "yesno" configurable option type reports back "Yes" or "" on
// some installs -- but found live: on this one, a checked "yesno" box
// submitted the raw HTML checkbox default value "on" instead ('Daily
// Backups' came back as 'on' when the client left it checked/enabled;
// 'Staging Environment', left unchecked, came back '' as expected).
// Accepting both conventions rather than assuming only one is safe --
// neither collides with an actual "no"/unchecked value.
function wpsaas_boolOpt($value)
{
    $normalized = strtolower(trim((string) $value));
    return $normalized === 'yes' || $normalized === 'on';
}

// The Region configurable option's client-facing choices are
// "sgp - Singapore, SG" style labels (so the order form is actually
// readable) -- but the Provisioning API's regionId must be the bare
// "sgp" code (that's what catalog.service.ts's Region.id values are).
// Splitting on " - " and keeping the first segment recovers the code
// regardless of how many commas/words follow in the city/country part.
// Falls back to the raw value unchanged if it doesn't contain " - " at
// all, so a plain code (e.g. if a future product's option list skips
// the friendly label) still works.
function wpsaas_regionCode($rawOption)
{
    $parts = explode(' - ', (string) $rawOption, 2);
    return trim($parts[0]);
}

// Confirmed live (2026-07-22), reproduced on three separate real orders
// with three different regions actually selected (Amsterdam, London,
// Melbourne, then a fourth confirmed via direct instrumentation): WHMCS's
// own $params['configoptionN'] value for Region does not reliably reflect
// what the client actually chose -- every account came back provisioned
// in Singapore regardless of selection. Root cause not fully isolated
// (WHMCS's own internal resolution logic for building that array is
// ionCube-encoded, not inspectable from here), but confirmed via
// error_log instrumentation that $params['configoption2'] itself already
// arrives wrong, before this module ever touches it -- ruling out every
// theory involving this file's own parsing. tblhostingconfigoptions,
// however, has been checked directly and been correct every single time
// throughout this investigation, so this reads the real chosen Region
// straight from that table instead of ever trusting configoptionN for
// it. Falls back to $params['configoptions']['Region'] (a real
// Configurable Option as of the 2026-07-29 restructure -- see the
// caller) only if the direct lookup finds nothing (e.g. a future order
// placed before its config options have been persisted yet),
// preserving the old behavior rather than hard-failing account
// creation outright.
function wpsaas_lookupRegionFromDb($serviceId)
{
    if (empty($serviceId)) {
        return null;
    }
    $value = Capsule::table('tblhostingconfigoptions')
        ->join('tblproductconfigoptions', 'tblproductconfigoptions.id', '=', 'tblhostingconfigoptions.configid')
        ->join('tblproductconfigoptionssub', 'tblproductconfigoptionssub.id', '=', 'tblhostingconfigoptions.optionid')
        ->where('tblhostingconfigoptions.relid', $serviceId)
        ->where('tblproductconfigoptions.optionname', 'Region')
        ->value('tblproductconfigoptionssub.optionname');
    return $value !== null && $value !== '' ? $value : null;
}

// Found live (2026-07-29): $params['packagename'] does not exist at all in
// this WHMCS install's module params -- confirmed by capturing the real
// array WHMCS builds for a genuine AcceptOrder(autosetup: true) call (the
// same internal path Auto Setup and a manual "Create" both go through).
// Every order silently fell back to Basic-tier resources regardless of
// which product was actually bought, with no error at all since reading a
// missing array key just evaluates to ''. $params['pid'] (the numeric
// product id) IS reliably present, so resolve the tier from tblproducts
// directly instead, the same DB-direct approach wpsaas_lookupRegionFromDb
// already uses above for the same reason (a $params value found unreliable).
function wpsaas_lookupPlanTierFromPid($pid)
{
    if (empty($pid)) {
        return '';
    }
    $name = Capsule::table('tblproducts')->where('id', $pid)->value('name');
    return is_string($name) ? $name : '';
}

/* ------------------------------------------------------------------ */
/* Standard module functions WHMCS calls directly                      */
/* ------------------------------------------------------------------ */

function wpsaas_TestConnection(array $params)
{
    try {
        wpsaas_apiRequest($params, 'GET', '/ping/provisioning');
        return array('success' => true);
    } catch (Exception $e) {
        return array('success' => false, 'error' => $e->getMessage());
    }
}

function wpsaas_CreateAccount(array $params)
{
    $body = null;
    try {
        $adminUsername = trim($params['username']) !== '' ? trim($params['username']) : 'admin';
        // Found live: WHMCS's own account/service password can be shorter
        // than this platform requires for a WordPress admin password
        // (adminPassword needs 8+ chars -- see CreateAccountDto) -- WHMCS's
        // own minimum password length is a separate, often-lower setting.
        // Blindly forwarding a too-short password used to fail Order Accept
        // outright with an opaque "WP SaaS Platform: Array" (see the fix in
        // wpsaas_apiRequest above for why it showed as literally "Array").
        // Falling back to a random one here, same as the already-empty
        // case, means a short WHMCS password no longer blocks the order --
        // the client can always set/reset the real WordPress admin password
        // afterward from the Client Portal.
        $rawPassword = trim($params['password']);
        $adminPassword = (strlen($rawPassword) >= 8) ? $rawPassword : wpsaas_randomPassword();
        $clientLabel = trim($params['clientsdetails']['firstname'] . ' ' . $params['clientsdetails']['lastname']);

        // Plan Tier: which of the three separate products (Basic/Standard/
        // Premium) was actually bought. wpsaas_lookupPlanTierFromPid's own
        // DB-direct read (see its doc comment: $params['packagename']
        // doesn't exist at all in this WHMCS install) is the only source --
        // never customer-editable, unlike the "Plan Tier" Configurable
        // Option on the checkout page, which is a locked, single-choice,
        // $0 label purely for display (see wpsaas_ConfigOptions's doc
        // comment); this never reads that.
        //
        // The platform API only ever accepts 'Basic'/'Standard'/'Premium'
        // (CreateAccountDto's @IsIn) -- any other product name (e.g. the
        // $0 "Free Test" product, added 2026-07-29 so a full checkout can
        // be exercised with zero payment friction) provisions with
        // Basic-tier resources rather than failing account creation
        // outright. Real orders should never hit this fallback; it's a
        // safety net for test/free products specifically.
        $planTier = wpsaas_lookupPlanTierFromPid($params['pid'] ?? null);
        if (!in_array($planTier, array('Basic', 'Standard', 'Premium'), true)) {
            $planTier = 'Basic';
        }

        // Basic never supports staging (matches catalog.service.ts's
        // stagingAllowed: false for Basic). Found live (2026-07-25) that
        // WHMCS's own "hidden" flag on a Configurable Option does NOT
        // reliably stop a value from being submitted, so don't trust
        // link/visibility state alone for something billing-adjacent --
        // this explicit tier check is belt and suspenders on top of
        // AccountsService.create() deriving the real capability from the
        // plan server-side regardless of what's submitted here.
        $stagingEnabled = ($planTier === 'Basic') ? false : wpsaas_boolOpt($params['configoptions']['Staging Environment'] ?? 'No');

        // Region is a real Configurable Option now, not a module
        // ConfigOption -- see the doc comment on wpsaas_ConfigOptions.
        // wpsaas_lookupRegionFromDb's own DB-direct read (its doc comment
        // explains why: WHMCS's own $params value for this was found
        // unreliable) is the primary source; $params['configoptions']['Region']
        // is the fallback if that lookup finds nothing.
        $body = array(
            'externalServiceId' => (string) $params['serviceid'],
            'externalClientId' => (string) $params['userid'],
            'billingPlatform' => 'whmcs',
            'clientLabel' => $clientLabel !== '' ? $clientLabel : null,
            'planTier' => $planTier,
            'regionId' => wpsaas_regionCode(wpsaas_lookupRegionFromDb($params['serviceid']) ?? ($params['configoptions']['Region'] ?? '')),
            // "Preferred Domain or Subdomain" is a real, client-facing WHMCS
            // Custom Field (not the built-in domain-registration field --
            // this product deliberately has showdomainoptions=0, so
            // $params['domain'] is never populated; using WHMCS's real
            // domain field would have bundled in Register/Transfer options
            // backed by a real registrar, which this product doesn't sell).
            // Falls back to $params['domain'] (kept for any product that
            // does use it) then the client's email, unchanged from before.
            'subdomain' => wpsaas_sanitizeSubdomain(
                ($params['customfields']['Preferred Domain or Subdomain'] ?? '') !== ''
                    ? $params['customfields']['Preferred Domain or Subdomain']
                    : ($params['domain'] !== '' ? $params['domain'] : $params['clientsdetails']['email'])
            ),
            'adminEmail' => $params['clientsdetails']['email'],
            'adminUsername' => $adminUsername,
            'adminPassword' => $adminPassword,
            'stagingEnabled' => $stagingEnabled,
            // Daily Backups, Snapshot, and DDoS Protection are all real,
            // per-product-priced Configurable Options now -- see the doc
            // comment on wpsaas_ConfigOptions. WHMCS's own
            // params['configoptions'] is keyed by the option's display
            // name, valued with the selected sub-option's name
            // ("Yes"/"No"); wpsaas_boolOpt already accepts "yes"
            // case-insensitively.
            'dailyBackupEnabled' => wpsaas_boolOpt($params['configoptions']['Daily Backups'] ?? 'No'),
            'ddosProtectionEnabled' => wpsaas_boolOpt($params['configoptions']['DDoS Protection'] ?? 'No'),
            // Not enforced anywhere yet -- see AccountEntity.extraSnapshotsEnabled's
            // doc comment. WHMCS charges for it and the platform stores
            // the choice; a real monthly-count allowance is a deliberate
            // follow-up, not built here.
            'extraSnapshotsEnabled' => wpsaas_boolOpt($params['configoptions']['Snapshot'] ?? 'No'),
        );

        $response = wpsaas_apiRequest($params, 'POST', '/accounts', $body);

        if (empty($response['id'])) {
            return 'WP SaaS Platform: account was created but no account id came back in the response -- check the Module Log.';
        }

        // Nothing to persist back into WHMCS -- wpsaas_getAccountId
        // re-resolves this account by $params['serviceid'] on every later
        // call instead. See its doc comment for why.
        return 'success';
    } catch (Exception $e) {
        logModuleCall('wpsaas', 'CreateAccount', $body !== null ? $body : $params, $e->getMessage(), $e->getTraceAsString());
        // Appends exactly what WHMCS sent for the 5 configurable options --
        // a validation failure on planTier (etc.) is otherwise impossible
        // to diagnose from the Order Accept screen alone without also
        // digging through the Module Log. If this is ever a wrong-index
        // mismatch (e.g. WHMCS re-numbered the options after a Module
        // Settings resync), this makes it visible on the very next failed
        // attempt instead of requiring another round trip.
        $received = 'Received: pid(Plan Tier)=' . var_export($params['pid'] ?? null, true)
            . ', configoptions[Region]=' . var_export($params['configoptions']['Region'] ?? null, true)
            . ', configoptions[Staging Environment]=' . var_export($params['configoptions']['Staging Environment'] ?? null, true)
            . ', configoptions[Daily Backups]=' . var_export($params['configoptions']['Daily Backups'] ?? null, true)
            . ', configoptions[Snapshot]=' . var_export($params['configoptions']['Snapshot'] ?? null, true)
            . ', configoptions[DDoS Protection]=' . var_export($params['configoptions']['DDoS Protection'] ?? null, true);
        return $e->getMessage() . ' -- ' . $received;
    }
}

function wpsaas_SuspendAccount(array $params)
{
    return wpsaas_withAccountId($params, function ($accountId) use ($params) {
        wpsaas_apiRequest($params, 'POST', "/accounts/$accountId/suspend");
        return 'success';
    });
}

function wpsaas_UnsuspendAccount(array $params)
{
    return wpsaas_withAccountId($params, function ($accountId) use ($params) {
        wpsaas_apiRequest($params, 'POST', "/accounts/$accountId/unsuspend");
        return 'success';
    });
}

// Lenient on a missing id, unlike every other lifecycle function --
// WHMCS calls this on cancellation/termination, and refusing to let a
// service go away just because no matching account was ever found on
// the platform (never provisioned, or already deleted separately) would
// be worse than a silent no-op here.
function wpsaas_TerminateAccount(array $params)
{
    $accountId = wpsaas_getAccountId($params);
    if ($accountId === '') {
        logModuleCall('wpsaas', 'TerminateAccount', $params['serviceid'], 'No platform account id on file for this service -- nothing to terminate remotely.', '');
        return 'success';
    }
    try {
        wpsaas_apiRequest($params, 'DELETE', "/accounts/$accountId");
        return 'success';
    } catch (Exception $e) {
        logModuleCall('wpsaas', 'TerminateAccount', $accountId, $e->getMessage(), $e->getTraceAsString());
        return $e->getMessage();
    }
}

function wpsaas_ChangePackage(array $params)
{
    return wpsaas_withAccountId($params, function ($accountId) use ($params) {
        // WHMCS's own upgrade/downgrade flow swaps which product
        // (packageid/pid) this service is on before calling this function,
        // so $params['pid'] already reflects the NEW product at this
        // point -- same source as wpsaas_CreateAccount, see
        // wpsaas_lookupPlanTierFromPid's doc comment on why this isn't
        // $params['packagename'] (doesn't exist) or a Configurable Option.
        wpsaas_apiRequest($params, 'POST', "/accounts/$accountId/change-package", array(
            'planTier' => wpsaas_lookupPlanTierFromPid($params['pid'] ?? null),
        ));
        return 'success';
    });
}

// WHMCS expects disk/bandwidth usage in MB; the platform API reports GB.
function wpsaas_UsageUpdate(array $params)
{
    return wpsaas_withAccountId($params, function ($accountId) use ($params) {
        $usage = wpsaas_apiRequest($params, 'GET', "/accounts/$accountId/usage");
        return array(
            'diskusage' => (int) round(($usage['diskUsedGb'] ?? 0) * 1024),
            'disklimit' => (int) round(($usage['diskCapGb'] ?? 0) * 1024),
            'bwusage' => (int) round(($usage['bandwidthUsedGb'] ?? 0) * 1024),
            'bwlimit' => (int) round(($usage['bandwidthCapGb'] ?? 0) * 1024),
        );
    });
}

// Renders a real overview inside the WHMCS Client Area itself (status,
// usage gauges, quick actions) -- the same job WHMCS's own bundled cPanel
// module does with its 'templatefile'/'vars' return shape, rather than
// this module's previous behavior of unconditionally redirecting into the
// Client Portal on every page view.
//
// Found live: that redirect-always approach left a client looking at a
// blank product page for an account still stuck mid-provisioning (see
// AccountsService.issueSsoToken -- it never checked account.status, so it
// happily issued a working SSO link into a Client Portal that had nothing
// real to show yet: no server, no site, just a polling "provisioning"
// screen with no context of *why*). Fetching the account's actual status
// here first means every state (provisioning, stuck, active, suspended,
// terminated) gets its own real content instead of one blind redirect
// standing in for all of them.
//
// "Go to Panel" is now a single explicit button (built from the same
// sso-token endpoint as before) rather than the whole page -- clicking it
// is the equivalent of the reference cPanel module's "Log in to cPanel"
// action, not a stand-in for the product overview itself. The real
// production/staging hostnames are shown and linked directly too (see
// GET /accounts/:id/domains below) rather than only being reachable
// through that one button.
function wpsaas_ClientArea(array $params)
{
    $accountId = wpsaas_getAccountId($params);
    if ($accountId === '') {
        return array(
            'templatefile' => 'clientarea',
            'vars' => array(
                'wpsaasError' => 'This service has not finished being set up yet. Please check back shortly or contact support.',
            ),
        );
    }

    try {
        $account = wpsaas_apiRequest($params, 'GET', "/accounts/$accountId");
    } catch (Exception $e) {
        logModuleCall('wpsaas', 'ClientArea', $accountId, $e->getMessage(), $e->getTraceAsString());
        return array(
            'templatefile' => 'clientarea',
            'vars' => array(
                'wpsaasError' => 'Unable to reach the hosting platform right now. Please try again shortly.',
            ),
        );
    }

    $vars = array(
        'status' => $account['status'],
        'subdomain' => $account['subdomain'],
        'regionId' => $account['regionId'],
        'planTier' => $account['planTier'],
        'provisioningStep' => $account['provisioningStep'],
        'provisioningPercent' => $account['provisioningPercent'],
        'provisioningError' => $account['provisioningError'],
        'serverIp' => !empty($account['server']['ip']) ? $account['server']['ip'] : null,
        'manageUrl' => null,
        'productionUrl' => null,
        'stagingUrl' => null,
        'disk' => null,
        'bandwidth' => null,
    );

    // Real hostnames to show/link directly -- GET /accounts/:id itself
    // doesn't include these (see AccountsController.domainsForAccount's
    // doc comment), so this is a second call. Best-effort: a failure
    // here shouldn't blank out the rest of an otherwise-working page,
    // it just means the site name/link doesn't render.
    //
    // whmcs-domains, not domains -- the plain path collided with the
    // Client Portal's own GET /accounts/:accountId/domains (a different
    // controller, ClientSessionGuard-protected). Every client landing on
    // the wrong controller by accident got "Missing provisioning
    // signature headers" back as a 401, which the portal's own fetch
    // helper treated as "session invalid" and used to force-logged them
    // straight back out to a token-less /sso -- looked exactly like a
    // broken SSO link from the outside, even though the login itself had
    // just succeeded. Renamed server-side to make the two paths
    // unambiguous; this is the one real caller of the WHMCS-only route.
    try {
        $domains = wpsaas_apiRequest($params, 'GET', "/accounts/$accountId/whmcs-domains");
        foreach ($domains as $domain) {
            if ($domain['kind'] === 'platform_subdomain') {
                $vars['productionUrl'] = 'https://' . $domain['hostname'];
            } elseif ($domain['kind'] === 'staging_subdomain') {
                $vars['stagingUrl'] = 'https://' . $domain['hostname'];
            }
        }
    } catch (Exception $e) {
        logModuleCall('wpsaas', 'ClientArea', $accountId, $e->getMessage(), $e->getTraceAsString());
    }

    // Only "terminated" is excluded now -- that account has nothing left to
    // manage. Provisioning used to be excluded too, on the theory that
    // there was nothing real to show yet; that's no longer true, the
    // Client Portal's own dashboard already renders a live progress view
    // for an account still provisioning (status/percent/step, same data
    // this page shows). Withholding the button meant a client had no way
    // to reach their portal until the client fully finished provisioning,
    // even though the login itself works fine well before that -- they'd
    // land on a normal dashboard that just happens to show "Preparing your
    // site..." instead of real usage numbers, exactly like this page does.
    if ($account['status'] !== 'terminated') {
        try {
            $sso = wpsaas_apiRequest($params, 'POST', "/accounts/$accountId/sso-token");
            $vars['manageUrl'] = !empty($sso['url']) ? $sso['url'] : null;
        } catch (Exception $e) {
            logModuleCall('wpsaas', 'ClientArea', $accountId, $e->getMessage(), $e->getTraceAsString());
        }
    }

    // Usage gauges only mean something for a live site -- see the known
    // gap noted in ../README.md: these numbers are still estimated
    // (percentage-of-cap placeholders in AccountsService.usage()), not
    // measured disk/bandwidth, until that's wired up to real data.
    if ($account['status'] === 'active') {
        try {
            $usage = wpsaas_apiRequest($params, 'GET', "/accounts/$accountId/usage");
            $diskCap = (float) ($usage['diskCapGb'] ?? 0);
            $bwCap = (float) ($usage['bandwidthCapGb'] ?? 0);
            $vars['disk'] = array(
                'usedGb' => $usage['diskUsedGb'] ?? 0,
                'capGb' => $diskCap,
                'percent' => $diskCap > 0 ? min(100, round((($usage['diskUsedGb'] ?? 0) / $diskCap) * 100)) : 0,
            );
            $vars['bandwidth'] = array(
                'usedGb' => $usage['bandwidthUsedGb'] ?? 0,
                'capGb' => $bwCap,
                'percent' => $bwCap > 0 ? min(100, round((($usage['bandwidthUsedGb'] ?? 0) / $bwCap) * 100)) : 0,
            );
        } catch (Exception $e) {
            logModuleCall('wpsaas', 'ClientArea', $accountId, $e->getMessage(), $e->getTraceAsString());
        }
    }

    return array(
        'templatefile' => 'clientarea',
        'vars' => $vars,
    );
}

// REMOVED (found live): a sidebar custom button
// (wpsaas_ClientAreaCustomButtonArray + a header('Location')/exit
// handler) crashed with a real HTTP 500 -- "Output has been emitted
// previously; cannot emit response"
// (Laminas\HttpHandlerRunner\Exception\EmitterException). This WHMCS
// install's request pipeline (a PSR-15 middleware stack -- see
// vendor/whmcs/whmcs-foundation, vendor/laminas/laminas-httphandlerrunner
// in the WHMCS install root) owns emitting the HTTP response itself;
// a module directly calling header()+exit from a custom-button handler
// conflicts with that and reliably crashes the request. Not documented
// clearly enough anywhere accessible to safely guess the correct
// newer-WHMCS convention for a custom button's own redirect/response,
// so removed rather than risk another live 500 while iterating on it.
//
// The equivalent action still exists and is safe: the "Go to Panel"
// link inside templates/clientarea.tpl's Quick Shortcuts box is a
// plain HTML <a href> the client clicks themselves -- ordinary page
// content, never touches PHP's header()/exit at all, so it can't hit
// this same failure mode.

/* ------------------------------------------------------------------ */

function wpsaas_withAccountId(array $params, callable $fn)
{
    $accountId = wpsaas_getAccountId($params);
    if ($accountId === '') {
        return 'WP SaaS Platform: no account found on the platform for this service -- check the Module Log from when this service was created.';
    }
    try {
        return $fn($accountId);
    } catch (Exception $e) {
        logModuleCall('wpsaas', 'withAccountId', $accountId, $e->getMessage(), $e->getTraceAsString());
        return $e->getMessage();
    }
}
