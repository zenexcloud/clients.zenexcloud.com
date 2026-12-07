<?php

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Module\Server\VirtFusionDirect\OsBuild;

/**
 * ZenexCloud: retry queued automatic OS installs (every cron run).
 */
add_hook('AfterCronJob', 1, function ($vars) {
    try {
        if (!class_exists(OsBuild::class)) {
            require_once __DIR__ . '/lib/OsBuild.php';
        }
        (new OsBuild())->processQueue();
    } catch (\Throwable $e) {
        logActivity('VirtFusion OS build queue error: ' . $e->getMessage());
    }
});

/**
 * ZenexCloud: "Reinstall OS" item under Overview > Information in the service sidebar
 * (active VirtFusionDirect services only). JS in module.js scrolls to the card.
 */
add_hook('ClientAreaPrimarySidebar', 1, function ($sidebar) {
    try {
        $overview = $sidebar->getChild('Service Details Overview');
        if (!$overview) {
            return;
        }
        $service = \Menu::context('service');
        if (!$service || $service->status !== 'Active') {
            return;
        }
        $module = \WHMCS\Database\Capsule::table('tblproducts')->where('id', $service->packageid)->value('servertype');
        if ($module !== 'VirtFusionDirect') {
            return;
        }
        $info = $overview->getChild('Information');
        $onPage = (($_GET['modop'] ?? '') === 'custom' && ($_GET['a'] ?? '') === 'reinstallOsPage');
        $base = rtrim((string)\WHMCS\Config\Setting::getValue('SystemURL'), '/') . '/';
        $pageUri = $base . 'clientarea.php?action=productdetails&id=' . (int)$service->id . '&modop=custom&a=reinstallOsPage';
        $item = $overview->addChild('Reinstall OS', [
            'label' => 'Reinstall OS',
            'uri' => $pageUri,
            'order' => $info ? ((int)$info->getOrder() + 1) : 20,
            'icon' => 'fa-sync-alt ls ls-refresh',
        ]);
        $item->setUri($pageUri);
        if ($onPage) {
            $item->setCurrent(true);
            if ($info) {
                // On the custom page "Information" must be a normal link back to the overview, not a tab toggle.
                $info->setCurrent(false);
                $info->setUri($base . 'clientarea.php?action=productdetails&id=' . (int)$service->id);
                $info->setAttribute('dataToggleTab', false);
            }
        }
    } catch (\Throwable $e) {
        // never break the client area
    }
});

/**
 * ZenexCloud: order form - show the "Operating System" field as logo tiles (same style as the
 * client-area Reinstall OS page). The real <select> stays in the form (hidden) and is kept in sync;
 * it also defaults to its first option (Ubuntu 24.04) so browsers can't restore an old pick.
 */
add_hook('ClientAreaFooterOutput', 1, function ($vars) {
    try {
        if (($vars['filename'] ?? '') !== 'cart') {
            return '';
        }
        $fields = \WHMCS\Database\Capsule::table('tblcustomfields')
            ->where('type', 'product')->where('fieldname', 'Operating System')->get(['id', 'relid']);
        if (!count($fields)) {
            return '';
        }

        $pid = 0;
        $i = isset($_GET['i']) ? (int)$_GET['i'] : null;
        if ($i !== null && isset($_SESSION['cart']['products'][$i]['pid'])) {
            $pid = (int)$_SESSION['cart']['products'][$i]['pid'];
        }

        if (!class_exists(OsBuild::class)) {
            require_once __DIR__ . '/lib/OsBuild.php';
        }
        $osb = null;
        $map = [];
        foreach ($fields as $f) {
            if ($pid && (int)$f->relid !== $pid) {
                continue;
            }
            $osb = $osb ?: new OsBuild();
            $data = $osb->orderFormData((int)$f->relid);
            if ($data) {
                $map[(int)$f->id] = $data;
            }
        }
        if (!$map) {
            return '';
        }

        $base = rtrim((string)\WHMCS\Config\Setting::getValue('SystemURL'), '/') . '/modules/servers/VirtFusionDirect/templates/';
        $json = json_encode($map, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);
        return '<link href="' . htmlspecialchars($base) . 'css/module.css?v=zc15" rel="stylesheet">'
            . '<script>window.vfzOsOrder=' . $json . ';</script>'
            . '<script src="' . htmlspecialchars($base) . 'js/orderform.js?v=zc15"></script>';
    } catch (\Throwable $e) {
        return '';
    }
});

/**
 * ZenexCloud: keep the "Operating System" order dropdown in sync with VirtFusion templates.
 */
add_hook('DailyCronJob', 1, function ($vars) {
    try {
        if (!class_exists(OsBuild::class)) {
            require_once __DIR__ . '/lib/OsBuild.php';
        }
        (new OsBuild())->syncProductFields();
    } catch (\Throwable $e) {
        logActivity('VirtFusion OS list sync error: ' . $e->getMessage());
    }
});
