<?php
/**
 * Zeni chat for the WHMCS client area (like tawk.to "secure mode").
 *
 * Upload to: <whmcs>/includes/hooks/zeni_chat.php   (PHP 7.4+, no dependencies)
 *
 * Injects the Zeni widget into every client-area page and, when a client is
 * logged in, passes a signed identity so Zeni treats the chat as already
 * verified (no email/OTP step).
 *
 * Signature v2 (sent when the WHMCS user id is known):
 *   sig = hex( HMAC-SHA256( secret, "v2|{clientId}|{userId}|{email}|{ts}" ) ), ts = unix seconds; identity carries v=2 and userId.
 * Signature v1 (legacy, no user id; still accepted by Zeni, which then treats the user as unknown = non-owner):
 *   sig = hex( HMAC-SHA256( secret, "{clientId}|{email}|{ts}" ) ).
 * The secret is never sent to the browser.
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

// ---- Configuration (edit here, or define the same constants in configuration.php) ----
if (!defined('ZENI_WIDGET_URL')) define('ZENI_WIDGET_URL', 'https://zeni.zenexcloud.com/widget/zeni.js'); // full URL of zeni.js
if (!defined('ZENI_API_URL')) define('ZENI_API_URL', 'https://zeni.zenexcloud.com'); // Zeni API origin (no trailing slash)
if (!defined('ZENI_SITE_ID')) define('ZENI_SITE_ID', 'zenexcloud');
if (!defined('ZENI_WHMCS_SHARED_SECRET')) define('ZENI_WHMCS_SHARED_SECRET', '97d81c645e07706f4b5f95bbc50f8509b99e2d0ef99bf28ce515306d0d7ac14e');                      // same value as ZENI_WHMCS_SHARED_SECRET in the Zeni .env
if (!defined('ZENI_ACCENT')) define('ZENI_ACCENT', '#006B96');
// Hide the widget on these WHMCS pages (the "filename" template var, e.g. 'cart', 'viewinvoice'). Example: ['viewinvoice', 'dl']
// SAFE TEST MODE (default): ONLY the logged-in WHMCS client ids in ZENI_TEST_CLIENT_IDS see the chat; every other visitor sees nothing.
// Go-live: define('ZENI_TEST_MODE', false) to show the chat to everyone.
if (!defined('ZENI_TEST_MODE')) define('ZENI_TEST_MODE', false); // LIVE: everyone sees Zeni
if (!defined('ZENI_TEST_CLIENT_IDS')) define('ZENI_TEST_CLIENT_IDS', json_encode([])); // e.g. json_encode([123])
if (!defined('ZENI_HIDE_ON_PAGES')) define('ZENI_HIDE_ON_PAGES', json_encode(['viewinvoice', 'dl']));
// Replace tawk.to: wherever Zeni is shown, the tawk.to widget is hidden (best effort, client side), so only one chat bubble appears.
// In test mode that is only for the test clients; after go-live (test mode off) tawk.to can be deactivated in Addon Modules.
if (!defined('ZENI_HIDE_TAWK')) define('ZENI_HIDE_TAWK', true);

if (!function_exists('zeni_chat_json')) {
    function zeni_chat_json($value): string
    {
        $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        $out = json_encode($value, $flags);
        return $out === false ? 'null' : $out;
    }

    function zeni_chat_signature(string $secret, $clientId, string $email, int $ts): string
    {
        return hash_hmac('sha256', $clientId . '|' . $email . '|' . $ts, $secret);
    }

    function zeni_chat_signature_v2(string $secret, $clientId, $userId, string $email, int $ts): string
    {
        return hash_hmac('sha256', 'v2|' . $clientId . '|' . $userId . '|' . $email . '|' . $ts, $secret);
    }

    /** WHMCS 8 user (login) id of the person logged in, or 0 when it cannot be determined. [to confirm on the live WHMCS] */
    function zeni_chat_user_id(): int
    {
        try {
            if (class_exists('\\WHMCS\\Authentication\\CurrentUser')) {
                $cu = new \WHMCS\Authentication\CurrentUser();
                $user = $cu->user();
                if ($user && isset($user->id)) {
                    return (int) $user->id;
                }
            }
        } catch (\Throwable $e) {
            // fall through: v1 identity
        }
        return 0;
    }

    /** Build the identity array for the logged-in client, or null. */
    function zeni_chat_identity(array $vars): ?array
    {
        $secret = (string) ZENI_WHMCS_SHARED_SECRET;
        if ($secret === '' || empty($vars['loggedin'])) {
            return null;
        }
        $d = isset($vars['clientsdetails']) && is_array($vars['clientsdetails']) ? $vars['clientsdetails'] : [];
        $clientId = (int) ($d['userid'] ?? $d['id'] ?? 0);
        if ($clientId <= 0 && class_exists('\WHMCS\Session')) {
            $clientId = (int) \WHMCS\Session::get('uid');
        }
        $email = trim((string) ($d['email'] ?? ''));
        if ($clientId <= 0 || $email === '') {
            return null;
        }
        $name = trim(((string) ($d['firstname'] ?? '')) . ' ' . ((string) ($d['lastname'] ?? '')));
        $ts = time();
        $userId = zeni_chat_user_id();
        if ($userId > 0) {
            return [
                'v' => 2,
                'clientId' => $clientId,
                'userId' => $userId,
                'email' => $email,
                'name' => $name,
                'ts' => $ts,
                'sig' => zeni_chat_signature_v2($secret, $clientId, $userId, $email, $ts),
            ];
        }
        return [
            'clientId' => $clientId,
            'email' => $email,
            'name' => $name,
            'ts' => $ts,
            'sig' => zeni_chat_signature($secret, $clientId, $email, $ts),
        ];
    }
}

add_hook('ClientAreaFooterOutput', 1, function (array $vars) {
  // Never let the chat break a WHMCS page: any error -> output nothing.
  try {
    if (ZENI_TEST_MODE) {
        $ids = json_decode((string) ZENI_TEST_CLIENT_IDS, true);
        $d = isset($vars['clientsdetails']) && is_array($vars['clientsdetails']) ? $vars['clientsdetails'] : [];
        $uid = (int) ($d['userid'] ?? $d['id'] ?? 0);
        if (empty($vars['loggedin']) || !is_array($ids) || $uid <= 0 || !in_array($uid, array_map('intval', $ids), true)) {
            return '';
        }
    }
    $hidden = json_decode((string) ZENI_HIDE_ON_PAGES, true);
    $page = (string) ($vars['filename'] ?? '');
    if (is_array($hidden) && $page !== '' && in_array($page, $hidden, true)) {
        return '';
    }
    if (ZENI_WIDGET_URL === '' || ZENI_API_URL === '') {
        return '';
    }

    $identity = zeni_chat_identity($vars);
    $settings = $identity ? '<script>window.ZeniSettings = ' . zeni_chat_json(['identity' => $identity]) . ';</script>' . "\n" : '';
    // Hide tawk.to where Zeni shows: works whether tawk.to loads before or after this footer script.
    $hideTawk = ZENI_HIDE_TAWK
        ? '<style>iframe[src*="tawk.to"],div[id^="tawk"],.tawk-min-container{display:none!important}</style>'
          . '<script>(function(){var T=window.Tawk_API=window.Tawk_API||{};var h=function(){try{if(T.hideWidget)T.hideWidget();}catch(e){}};'
          . 'var prev=T.onLoad;T.onLoad=function(){h();if(typeof prev==="function")prev();};h();var n=0,t=setInterval(function(){h();if(++n>20)clearInterval(t);},500);})();</script>' . "\n"
        : '';

    $attr = function (string $v): string {
        return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    };

    return $hideTawk . $settings
        . '<script id="zeni-widget" src="' . $attr((string) ZENI_WIDGET_URL) . '"'
        . ' data-api="' . $attr(rtrim((string) ZENI_API_URL, '/')) . '"'
        . ' data-site="' . $attr((string) ZENI_SITE_ID) . '"'
        . ' data-accent="' . $attr((string) ZENI_ACCENT) . '" async></script>';
  } catch (\Throwable $e) {
    return '';
  }
});
