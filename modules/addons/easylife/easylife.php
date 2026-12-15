<?php
/**
 * EasyLife - admin productivity tools for WHMCS.
 *
 * Each feature lives in features/<key>.php and is registered in easylife_features().
 * A feature file defines:  function easylife_<key>_render(array $vars, string $link): void
 * and is shown as its own tab at: addonmodules.php?module=easylife&feature=<key>
 *
 * To add a feature (e.g. promo code bulk update):
 *   1. create features/promo_bulk.php with easylife_promo_bulk_render()
 *   2. add 'promo_bulk' => 'Promo Code Bulk Update' to easylife_features()
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/lib/helpers.php';

function easylife_config()
{
    return [
        'name'        => 'EasyLife',
        'description' => 'Admin tools: Revenue dashboard, Upcoming renewals, ERP sales sync, Promo codes bulk edit & report, Affiliate leaderboard, Orphan finder.',
        'version'     => '1.3.0',
        'author'      => 'ZenexCloud',
        'fields'      => [],
    ];
}

function easylife_activate()
{
    return ['status' => 'success', 'description' => 'EasyLife activated.'];
}

function easylife_deactivate()
{
    // Never drop data here: features read tables owned by other parts of WHMCS (e.g. the ERP sync hook).
    return ['status' => 'success', 'description' => 'EasyLife deactivated. No data was removed.'];
}

/** Registered features: key => [tab title, Font Awesome icon, short description] (order = tab order). */
function easylife_features(): array
{
    return [
        'revenue'      => ['Revenue', 'fa-chart-line', 'Money received, fees, products and top clients'],
        'renewals'     => ['Renewals', 'fa-calendar-alt', 'Services, addons and domains coming up for renewal'],
        'erp_sync'     => ['ERP Sync', 'fa-exchange-alt', 'Paid invoices sent to the Betopia ERP'],
        'promo_codes'  => ['Promo Codes', 'fa-tags', 'Search, bulk update, bulk delete and restore promo codes'],
        'promo_report' => ['Promo Report', 'fa-percentage', 'Orders, revenue and discount per promo code'],
        'affiliates'   => ['Affiliate Leaderboard', 'fa-trophy', 'Top affiliates by commission, referral revenue, referrals and visitors'],
        'orphans'      => ['Orphan Finder', 'fa-search', 'Services, invoices and clients that need attention'],
    ];
}

function easylife_output($vars)
{
    $features = easylife_features();
    $key      = (string) ($_GET['feature'] ?? '');
    if (!isset($features[$key])) {
        $key = array_key_first($features);
    }

    $base = $vars['modulelink'];             // addonmodules.php?module=easylife
    $link = $base . '&feature=' . $key;      // this feature's base URL
    [$title, $icon, $desc] = $features[$key];

    // hide WHMCS's own page title ("EasyLife" h1) above the module - only on this page
    echo '<style>#contentarea:has(.easylife) > div > h1:first-child{display:none}' . easylife_css() . '</style>';
    echo '<script>(function(){var h=document.querySelector("#contentarea > div > h1");if(h&&h.textContent.trim()==="EasyLife"){h.style.display="none";}})();</script>';
    echo '<div class="easylife">';

    // header + navigation
    echo '<div class="el-head"><div class="el-brand"><span class="el-logo"><i class="fas fa-bolt"></i></span>'
        . '<span class="el-name">EasyLife</span><span class="el-ver">v' . el_e(easylife_config()['version']) . '</span></div>'
        . '<nav class="el-nav">';
    foreach ($features as $k => [$t, $i]) {
        echo '<a href="' . el_e($base . '&feature=' . $k) . '" class="' . ($k === $key ? 'on' : '') . '"><i class="fas ' . el_e($i) . '"></i>' . el_e($t) . '</a>';
    }
    echo '</nav></div>';
    echo '<div class="el-title"><h2>' . el_e($title) . '</h2><span>' . el_e($desc) . '</span></div>';

    $file = __DIR__ . '/features/' . $key . '.php';
    $fn   = 'easylife_' . $key . '_render';
    if (is_file($file)) {
        require_once $file;
    }
    if (function_exists($fn)) {
        try {
            $fn($vars, $link);
        } catch (\Throwable $e) {
            echo el_alert('danger', 'Error: ' . $e->getMessage());
        }
    } else {
        echo el_alert('warning', 'Feature not found: ' . $key);
    }
    echo '</div>';
}

function easylife_css(): string
{
    return <<<'CSS'
.easylife{--el-text:#101828;--el-muted:#667085;--el-faint:#98a2b3;--el-line:#eaecf0;--el-bg:#f9fafb;--el-blue:#257de0;--el-blue-soft:#eff6ff;
  color:var(--el-text);font-size:13px;line-height:1.45;font-variant-numeric:tabular-nums;-webkit-font-smoothing:antialiased}
.easylife *{box-sizing:border-box}
.easylife a{color:var(--el-blue)}
.easylife code{background:var(--el-bg);color:#344054;border:1px solid var(--el-line);border-radius:4px;padding:1px 5px;font-size:12px}

/* header */
.easylife .el-head{display:flex;align-items:center;gap:16px;flex-wrap:wrap;background:#fff;border:1px solid var(--el-line);border-radius:10px;padding:6px 8px 6px 12px;margin-bottom:14px;box-shadow:0 1px 2px rgba(16,24,40,.04)}
.easylife .el-brand{display:flex;align-items:center;gap:8px;padding-right:14px;border-right:1px solid var(--el-line)}
.easylife .el-logo{width:26px;height:26px;border-radius:7px;background:linear-gradient(135deg,#257de0,#1757ac);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:12px}
.easylife .el-name{font-weight:700;font-size:14px;letter-spacing:-.01em}
.easylife .el-ver{font-size:10.5px;color:var(--el-faint);border:1px solid var(--el-line);border-radius:10px;padding:0 6px}
.easylife .el-nav{display:flex;gap:2px;flex-wrap:wrap}
.easylife .el-nav a{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:7px;color:#475467;font-weight:500;text-decoration:none;font-size:12.5px;transition:background .12s}
.easylife .el-nav a i{font-size:11.5px;color:var(--el-faint)}
.easylife .el-nav a:hover{background:var(--el-bg);color:var(--el-text)}
.easylife .el-nav a.on{background:var(--el-blue-soft);color:var(--el-blue)}
.easylife .el-nav a.on i{color:var(--el-blue)}
.easylife .el-title{display:flex;align-items:baseline;gap:10px;margin:0 2px 12px}
.easylife .el-title h2{font-size:17px;font-weight:650;margin:0;letter-spacing:-.01em}
.easylife .el-title span{color:var(--el-muted);font-size:12.5px}

/* KPI cards */
.easylife .el-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:14px}
.easylife .el-card{display:block;background:#fff;border:1px solid var(--el-line);border-radius:10px;padding:10px 12px;box-shadow:0 1px 2px rgba(16,24,40,.04);min-width:0}
.easylife a.el-card{color:inherit;text-decoration:none}
.easylife a.el-card:hover{border-color:#b2ccff;text-decoration:none;box-shadow:0 0 0 3px rgba(37,125,224,.08)}
.easylife a.el-card .el-go{float:right;font-size:10px;color:#d0d5dd;margin-top:2px;transition:color .12s,transform .12s}
.easylife a.el-card:hover .el-go{color:var(--el-blue);transform:translateX(2px)}
.easylife a.el-card:hover .n{color:var(--el-blue)}
.easylife .el-card .t.wrap{white-space:normal;line-height:1.35;min-height:32px}
.easylife .el-card .t{color:var(--el-muted);font-size:11px;font-weight:500;text-transform:uppercase;letter-spacing:.04em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.easylife .el-card .n{font-size:19px;font-weight:650;line-height:1.3;margin-top:2px;letter-spacing:-.01em;white-space:nowrap}
.easylife .el-card .d{color:var(--el-faint);font-size:11.5px;margin-top:1px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.easylife .el-card .d .text-success{color:#067647}.easylife .el-card .d .text-danger{color:#b42318}

/* panels = cards */
.easylife .panel{border:1px solid var(--el-line);border-radius:10px;box-shadow:0 1px 2px rgba(16,24,40,.04);margin-bottom:14px;overflow:hidden;background:#fff}
.easylife .panel>.panel-heading{background:#fff;border-bottom:1px solid var(--el-line);padding:9px 12px;font-size:13px;color:var(--el-text)}
.easylife .panel>.panel-heading strong{font-weight:600}
.easylife .panel>.panel-heading small,.easylife .panel>.panel-heading .text-muted{color:var(--el-faint);font-weight:400}
.easylife .panel-warning>.panel-heading{background:#fffcf5;border-bottom-color:#fef0c7}
.easylife .panel>.panel-body{padding:12px}
.easylife .panel>.table,.easylife .panel>.table-responsive{margin:0}

/* tables */
.easylife .table-responsive{background:#fff;border:1px solid var(--el-line);border-radius:10px;box-shadow:0 1px 2px rgba(16,24,40,.04);margin-bottom:12px}
.easylife .panel .table-responsive{border:0;border-radius:0;box-shadow:none}
.easylife .table{margin-bottom:0;font-size:12.5px;background:#fff}
.easylife .table>thead>tr>th{background:var(--el-bg);color:var(--el-muted);font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid var(--el-line)!important;border-top:0!important;padding:7px 10px;white-space:nowrap}
.easylife .table>tbody>tr>td,.easylife .table>tbody>tr>th{padding:6px 10px;border-top:1px solid #f2f4f7;vertical-align:middle}
.easylife .table>tbody>tr:first-child>td{border-top:0}
.easylife .table-striped>tbody>tr:nth-of-type(odd){background:transparent}
.easylife .table-hover>tbody>tr:hover{background:#f9fafb}
.easylife .table small{font-size:11.5px;color:#475467}
.easylife .table .text-muted{color:var(--el-faint)}
.easylife .table>tbody>tr>th{font-weight:600}
.easylife table.table:not(.el-wide){width:100%}

/* badges */
.easylife .label{text-transform:none;display:inline-block;font-size:11px;font-weight:500;padding:1px 7px;border-radius:999px;line-height:1.6;letter-spacing:0;vertical-align:middle}
.easylife .label-success{background:#ecfdf3;color:#067647;box-shadow:inset 0 0 0 1px #abefc6}
.easylife .label-warning{background:#fffaeb;color:#b54708;box-shadow:inset 0 0 0 1px #fedf89}
.easylife .label-danger{background:#fef3f2;color:#b42318;box-shadow:inset 0 0 0 1px #fecdca}
.easylife .label-info{background:#eff8ff;color:#175cd3;box-shadow:inset 0 0 0 1px #b2ddff}
.easylife .label-primary{background:#eef4ff;color:#3538cd;box-shadow:inset 0 0 0 1px #c7d7fe}
.easylife .label-default{background:#f2f4f7;color:#344054;box-shadow:inset 0 0 0 1px #e4e7ec}

/* forms & toolbar */
.easylife .el-filter{display:flex;flex-wrap:wrap;align-items:center;gap:6px;background:#fff;border:1px solid var(--el-line);border-radius:10px;padding:8px 10px;margin-bottom:14px!important;box-shadow:0 1px 2px rgba(16,24,40,.04)}
.easylife .el-filter .form-control{margin:0;width:auto!important;display:inline-block;min-width:0}
.easylife .el-filter .el-custom{display:inline-flex;align-items:center;gap:6px}
.easylife .form-control,.easylife select.input-sm,.easylife .input-sm{height:30px;padding:4px 9px;font-size:12.5px;border:1px solid #d0d5dd;border-radius:7px;box-shadow:0 1px 2px rgba(16,24,40,.05);background-color:#fff;color:var(--el-text)}
.easylife textarea.form-control{height:auto}
.easylife select[multiple].form-control{height:auto}
.easylife .form-control:focus{border-color:#84b9f3;box-shadow:0 0 0 3px rgba(37,125,224,.12);outline:0}
.easylife label{font-size:12px;font-weight:500;color:#344054;margin-bottom:3px}
.easylife .row{margin-left:-6px;margin-right:-6px}
.easylife .row>[class*=col-]{padding-left:6px;padding-right:6px}

/* buttons */
.easylife .btn{border-radius:7px;font-weight:500;font-size:12.5px;padding:5px 11px;box-shadow:0 1px 2px rgba(16,24,40,.05);transition:background .12s,border-color .12s}
.easylife .btn-sm{padding:5px 11px;font-size:12.5px;height:30px}
.easylife .btn-xs{padding:2px 8px;font-size:11.5px;border-radius:6px}
.easylife .btn-default{background:#fff;border:1px solid #d0d5dd;color:#344054}
.easylife .btn-default:hover{background:var(--el-bg);border-color:#d0d5dd}
.easylife .btn-primary{background:var(--el-blue);border:1px solid var(--el-blue);color:#fff}
.easylife .btn-primary:hover{background:#1f6bc4;border-color:#1f6bc4}
.easylife .btn-warning{background:#fff;border:1px solid #fedf89;color:#b54708}
.easylife .btn-warning:hover{background:#fffaeb}
.easylife .btn-danger{background:#fff;border:1px solid #fecdca;color:#b42318}
.easylife .btn-danger:hover{background:#fef3f2}
.easylife .btn i{margin-right:4px;font-size:11px}
.easylife .btn-block{display:block;width:100%}

/* sub navigation (segmented) */
.easylife .nav-pills{display:inline-flex;background:#f2f4f7;border-radius:8px;padding:3px;margin-bottom:12px!important}
.easylife .nav-pills>li>a{padding:4px 12px;border-radius:6px;font-size:12.5px;font-weight:500;color:#475467}
.easylife .nav-pills>li.active>a,.easylife .nav-pills>li.active>a:hover{background:#fff;color:var(--el-text);box-shadow:0 1px 2px rgba(16,24,40,.1)}

/* alerts */
.easylife .alert{border-radius:8px;padding:8px 12px;font-size:12.5px;margin-bottom:12px;border:1px solid}
.easylife .alert-success{background:#f6fef9;border-color:#abefc6;color:#067647}
.easylife .alert-warning{background:#fffcf5;border-color:#fedf89;color:#b54708}
.easylife .alert-danger{background:#fffbfa;border-color:#fecdca;color:#b42318}
.easylife .alert-info{background:#f5faff;border-color:#b2ddff;color:#175cd3}

/* pagination */
.easylife .pagination{margin:0}
.easylife .pagination>li>a{padding:3px 9px;font-size:12px;color:#344054;border-color:var(--el-line)}
.easylife .pagination>li.active>a{background:var(--el-blue);border-color:var(--el-blue);color:#fff}

/* promo bulk: compact cycle checkboxes */
.easylife .el-cycles{display:flex;flex-wrap:wrap;gap:2px 12px;margin-top:6px}
.easylife .el-cycles label{font-weight:400;margin:0;white-space:nowrap}
.easylife .el-cycles input{margin:0 4px 0 0;vertical-align:-2px}

/* affiliate leaderboard */
.easylife .el-podium{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:10px;margin-bottom:14px}
.easylife a.el-pod{display:block;position:relative;background:#fff;border:1px solid var(--el-line);border-radius:10px;padding:12px 14px;box-shadow:0 1px 2px rgba(16,24,40,.04);color:inherit;text-decoration:none;min-width:0}
.easylife a.el-pod:hover{border-color:#b2ccff;box-shadow:0 0 0 3px rgba(37,125,224,.08);text-decoration:none}
.easylife .el-pod-rank{position:absolute;top:12px;right:12px;color:#fff;font-size:11px;font-weight:700;border-radius:999px;padding:2px 9px}
.easylife .el-pod-rank i{font-size:10px;margin-right:2px}
.easylife .el-pod-name{font-weight:650;font-size:14px;padding-right:70px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.easylife .el-pod-mail{color:var(--el-faint);font-size:11.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.easylife .el-pod-main{font-size:21px;font-weight:700;letter-spacing:-.01em;margin:6px 0 4px}
.easylife .el-pod-main small{font-size:11.5px;font-weight:500;color:var(--el-muted)}
.easylife .el-pod-stats{display:flex;flex-wrap:wrap;gap:2px 12px;color:var(--el-muted);font-size:11.5px}
.easylife .el-pod-stats b{color:var(--el-text);font-weight:600}
.easylife .el-rank{display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:#f2f4f7;color:#475467;font-weight:600;font-size:11.5px}
.easylife .el-rank-1{background:#fef3c7;color:#92400e;box-shadow:inset 0 0 0 1px #f5b400}
.easylife .el-rank-2{background:#f2f4f7;color:#344054;box-shadow:inset 0 0 0 1px #98a2b3}
.easylife .el-rank-3{background:#fdf0e6;color:#8a4b1c;box-shadow:inset 0 0 0 1px #c47a3a}
.easylife .el-aff-table td{white-space:nowrap}

/* misc */
.easylife pre.el-json{max-height:460px;overflow:auto;background:#0f172a;color:#e2e8f0;border:0;border-radius:8px;font-size:11.5px;padding:10px 12px}
.easylife h4{font-size:14px;font-weight:600}
.easylife hr{border-top-color:var(--el-line)}
.easylife .text-muted{color:var(--el-muted)}
.easylife details summary{font-size:12px}
CSS;
}
