<?php
/**
 * ZenexCloud - Third-Party Software & Trademark Notice (Lagom2 client area page).
 */
use WHMCS\ClientArea;

define('CLIENTAREA', true);
require __DIR__ . '/init.php';

$ca = new ClientArea();
$ca->setPageTitle('Third-Party Software & Trademark Notice');
$ca->addToBreadCrumb('index.php', Lang::trans('globalsystemname'));
$ca->addToBreadCrumb('third-party-notice.php', 'Third-Party Software & Trademark Notice');
$ca->initPage();
$ca->assign('tpnUpdated', '14 December 2026');
$ca->setTemplate('third-party-notice');
$ca->output();
