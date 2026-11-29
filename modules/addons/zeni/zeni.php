<?php
/**
 * Zeni Live Chat: WHMCS admin addon module (like the tawk.to module).
 *
 * Upload to: <whmcs>/modules/addons/zeni/zeni.php   (PHP 7.4+, no dependencies, no database tables)
 *
 * Shows the Zeni Admin dashboard inside the WHMCS admin area (Addons > Zeni Live Chat).
 * No API secrets live here: agents sign in to Zeni Admin with their own Zeni account.
 * Zeni Admin must allow this WHMCS origin to frame it (ZENI_ADMIN_FRAME_ANCESTORS on the Zeni server).
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

if (!function_exists('zeni_config')) {
    function zeni_config(): array
    {
        return [
            'name' => 'Zeni Live Chat',
            'description' => 'Answer Zeni support chats from inside the WHMCS admin area.',
            'version' => '1.1.0',
            'author' => 'ZenexCloud',
            'language' => 'english',
            'fields' => [
                'admin_url' => [
                    'FriendlyName' => 'Zeni Admin URL',
                    'Type' => 'text',
                    'Size' => '60',
                    'Default' => '',
                    'Description' => 'e.g. https://zeni-admin.example.com (https only)',
                ],
                'sso_secret' => [
                    'FriendlyName' => 'Single sign-on secret',
                    'Type' => 'password',
                    'Size' => '60',
                    'Default' => '',
                    'Description' => 'Same value as ZENI_WHMCS_ADMIN_SSO_SECRET on the Zeni server. With it, staff who are logged in to WHMCS open Zeni without signing in again. Leave empty to keep the Zeni password login. (Or define ZENI_ADMIN_SSO_SECRET in configuration.php.)',
                ],
            ],
        ];
    }

    function zeni_activate(): array
    {
        return ['status' => 'success', 'description' => 'Zeni Live Chat activated. Set the Zeni Admin URL, then open it from Addons.'];
    }

    function zeni_deactivate(): array
    {
        return ['status' => 'success', 'description' => 'Zeni Live Chat deactivated.'];
    }

    function zeni_escape($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Returns a normalised https URL or '' when the value is not a valid https URL. */
    function zeni_clean_url($value): string
    {
        $url = trim((string) $value);
        if ($url === '' || !preg_match('#^https://[A-Za-z0-9.-]+(:\d{1,5})?(/[^\s"\'<>]*)?$#', $url)) {
            return '';
        }
        return $url;
    }


    /** Base64url without padding (matches Buffer.from(...,'base64url') on the Zeni server). */
    function zeni_b64url(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    /** Signed token for the logged-in WHMCS admin, or '' (no secret, no admin session, or any error: Zeni then shows its normal login). */
    function zeni_sso_token($vars): string
    {
        try {
            $secret = defined('ZENI_ADMIN_SSO_SECRET') ? (string) ZENI_ADMIN_SSO_SECRET : '';
            if ($secret === '' && is_array($vars)) {
                $secret = (string) ($vars['sso_secret'] ?? '');
            }
            $adminId = (int) ($_SESSION['adminid'] ?? 0);
            if ($secret === '' || $adminId < 1 || !class_exists('\\WHMCS\\Database\\Capsule')) {
                return '';
            }
            $a = \WHMCS\Database\Capsule::table('tbladmins')->where('id', $adminId)->first();
            if (!$a || !empty($a->disabled) || trim((string) $a->email) === '') {
                return '';
            }
            $role = \WHMCS\Database\Capsule::table('tbladminroles')->where('id', (int) $a->roleid)->first();
            $body = zeni_b64url(json_encode([
                'a' => $adminId,
                'e' => trim((string) $a->email),
                'n' => trim($a->firstname . ' ' . $a->lastname),
                'r' => (int) $a->roleid,
                'rn' => $role ? (string) $role->name : '',
                'ts' => time(),
                'x' => bin2hex(random_bytes(16)),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
            return $body . '.' . hash_hmac('sha256', 'zeni-admin-sso-v1|' . $body, $secret);
        } catch (\Throwable $e) {
            return '';
        }
    }

    /** Zeni URL with a fresh single-use sign-in token in the fragment (never sent to any server or log). */
    function zeni_sso_url(string $url, $vars): string
    {
        $t = zeni_sso_token($vars);
        return $t === '' ? $url : rtrim($url, '/') . '/#sso=' . $t;
    }

    function zeni_output($vars): void
    {
        try {
            $url = zeni_clean_url(is_array($vars) ? ($vars['admin_url'] ?? '') : '');
            if ($url === '') {
                echo '<div class="alert alert-warning">Set a valid <strong>Zeni Admin URL</strong> (https only) under '
                    . 'Configuration &gt; System Settings &gt; Addon Modules &gt; Zeni Live Chat &gt; Configure.</div>';
                return;
            }
            if (!empty($_GET['newtab'])) {
                // Opened in a new tab: hand over with a fresh token (a token on the page itself could be older than its 60 seconds).
                echo '<p>Opening Zeni…</p><script>window.location.replace(' . json_encode(zeni_sso_url($url, $vars), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) . ');</script>';
                return;
            }
            $safe = zeni_escape(zeni_sso_url($url, $vars));
            echo '<div style="margin-bottom:8px">'
                . '<a class="btn btn-primary" href="addonmodules.php?module=zeni&amp;newtab=1" target="_blank" rel="noopener noreferrer">Open in new tab</a> '
                . '<span class="text-muted" style="margin-left:8px">If the chat panel below stays blank, your browser or the Zeni server is blocking the frame. Use the button to open Zeni in its own tab.</span>'
                . '</div>'
                . '<iframe src="' . $safe . '" title="Zeni Live Chat" '
                . 'style="width:100%;height:calc(100vh - 230px);min-height:520px;border:1px solid #ddd;border-radius:4px" '
                . 'referrerpolicy="same-origin" allow="clipboard-write"></iframe>';
        } catch (\Throwable $e) {
            echo '<div class="alert alert-danger">Zeni Live Chat could not be displayed.</div>';
        }
    }
}
