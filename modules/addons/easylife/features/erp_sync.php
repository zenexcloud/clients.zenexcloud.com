<?php
/**
 * EasyLife feature: ERP Sales Sync
 * Shows table mod_erp_sales_sync (written by includes/hooks/invoice_paid.php),
 * with filters, row details and a Resend action for failed rows.
 */

use WHMCS\Database\Capsule;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

function easylife_erp_sync_render(array $vars, string $link): void
{
    $table = 'mod_erp_sales_sync';

    if (!Capsule::schema()->hasTable($table)) {
        echo el_alert('info', 'No ERP sync data yet. The table is created by the ERP hook on the first paid invoice.');
        return;
    }

    $statusTypes = [
        'sent'    => 'success',
        'exists'  => 'info',
        'skipped' => 'default',
        'failed'  => 'danger',
    ];

    // -------------------------------------------------------------- actions
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['el_action'] ?? '') !== '') {
        el_check_token();
        easylife_erp_sync_handle_post($table);
        // fall through: show the list with the result message
    }

    if (($_GET['view'] ?? '') !== '') {
        easylife_erp_sync_view($table, (int) $_GET['view'], $link, $statusTypes);
        return;
    }

    // -------------------------------------------------------------- summary
    $today  = date('Y-m-d');
    $totals = Capsule::table($table)->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status')->all();
    $todays = Capsule::table($table)->where('created_at', '>=', $today . ' 00:00:00')
        ->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status')->all();

    echo '<div class="el-cards">';
    foreach ($statusTypes as $st => $type) {
        $dot = ['success' => '#12b76a', 'info' => '#2e90fa', 'default' => '#98a2b3', 'danger' => '#f04438'][$type];
        echo el_card(ucfirst($st), '<span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:' . $dot . ';margin-right:8px;vertical-align:3px"></span>' . (int) ($totals[$st] ?? 0),
            'today: ' . (int) ($todays[$st] ?? 0));
    }
    echo '</div>';

    // -------------------------------------------------------------- filters
    $fStatus = (string) ($_GET['status'] ?? '');
    $fType   = (string) ($_GET['type'] ?? '');
    $fQ      = trim((string) ($_GET['q'] ?? ''));

    echo '<form method="get" action="addonmodules.php" class="el-filter" style="margin-bottom:12px">';
    echo '<input type="hidden" name="module" value="easylife"><input type="hidden" name="feature" value="erp_sync">';
    echo '<select name="status" class="form-control input-sm"><option value="">All status</option>';
    foreach (array_keys($statusTypes) as $st) {
        echo '<option value="' . $st . '"' . ($fStatus === $st ? ' selected' : '') . '>' . ucfirst($st) . '</option>';
    }
    echo '</select>';
    echo '<select name="type" class="form-control input-sm"><option value="">New + Renew</option>';
    foreach (['new' => 'New', 'renew' => 'Renew'] as $v => $t) {
        echo '<option value="' . $v . '"' . ($fType === $v ? ' selected' : '') . '>' . $t . '</option>';
    }
    echo '</select>';
    echo '<input type="text" name="q" value="' . el_e($fQ) . '" class="form-control input-sm" placeholder="Invoice # / customer / campaign id" style="width:260px">';
    echo '<button class="btn btn-primary btn-sm">Filter</button> ';
    echo '<a href="' . el_e($link) . '" class="btn btn-default btn-sm">Reset</a>';
    echo '</form>';

    // -------------------------------------------------------------- list
    $query = Capsule::table($table);
    if (isset($statusTypes[$fStatus])) {
        $query->where('status', $fStatus);
    }
    if (in_array($fType, ['new', 'renew'], true)) {
        $query->where('sale_type', $fType);
    }
    if ($fQ !== '') {
        $query->where(function ($w) use ($fQ) {
            if (ctype_digit($fQ)) {
                $w->orWhere('invoice_id', (int) $fQ);
            }
            $w->orWhere('payload', 'like', '%' . $fQ . '%');   // customer name, campaign id, product
        });
    }

    $perPage = 50;
    $total   = (clone $query)->count();
    $pages   = max(1, (int) ceil($total / $perPage));
    $page    = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
    $rows    = $query->orderBy('id', 'desc')->offset(($page - 1) * $perPage)->limit($perPage)->get();

    $listUrl = el_url($link, ['status' => $fStatus, 'type' => $fType, 'q' => $fQ]);

    $failedCount = (int) ($totals['failed'] ?? 0);
    echo '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">';
    echo '<div class="text-muted">' . $total . ' record(s)</div>';
    if ($failedCount > 0) {
        echo '<form method="post" action="' . el_e($listUrl) . '" style="margin:0" onsubmit="return confirm(\'Resend all ' . $failedCount . ' failed invoice(s) to the ERP?\')">'
            . el_token_field() . '<input type="hidden" name="el_action" value="resend_all_failed">'
            . '<button class="btn btn-warning btn-sm"><i class="fas fa-redo"></i> Resend all failed (' . $failedCount . ')</button></form>';
    }
    echo '</div>';

    echo '<div class="table-responsive"><table class="table table-striped table-condensed table-hover">';
    echo '<thead><tr><th>Invoice</th><th>Type</th><th>Customer</th><th>Campaign ID</th><th class="text-right">Amount</th>'
        . '<th class="text-right">Fee</th><th>Status</th><th>HTTP</th><th>Attempts</th><th>ERP response</th><th>Updated</th><th></th></tr></thead><tbody>';

    if (!count($rows)) {
        echo '<tr><td colspan="12" class="text-center text-muted">No records found</td></tr>';
    }

    foreach ($rows as $r) {
        $p    = json_decode((string) $r->payload, true) ?: [];
        $resp = (string) ($r->response ?: $r->error);
        $respShort = mb_strlen($resp) > 70 ? mb_substr($resp, 0, 70) . '…' : $resp;

        echo '<tr>';
        echo '<td><a href="invoices.php?action=edit&id=' . (int) $r->invoice_id . '" target="_blank">#' . (int) $r->invoice_id . '</a></td>';
        echo '<td>' . el_label(ucfirst((string) $r->sale_type), $r->sale_type === 'new' ? 'primary' : 'warning') . '</td>';
        echo '<td>' . el_e($p['customer_name'] ?? '') . '</td>';
        echo '<td><code>' . el_e($p['campaign_order_id'] ?? '') . '</code></td>';
        echo '<td class="text-right">' . number_format((float) ($p['total_amount'] ?? 0), 2) . '</td>';
        echo '<td class="text-right">' . number_format((float) ($p['stripe_fee'] ?? 0), 2) . '</td>';
        echo '<td>' . el_label(ucfirst((string) $r->status), $statusTypes[$r->status] ?? 'default') . '</td>';
        echo '<td>' . el_e($r->http_code) . '</td>';
        echo '<td>' . (int) $r->attempts . '</td>';
        echo '<td><small class="text-muted" title="' . el_e($resp) . '">' . el_e($respShort) . '</small></td>';
        echo '<td><small>' . el_e($r->updated_at) . '</small></td>';
        echo '<td class="text-nowrap"><a href="' . el_e(el_url($link, ['view' => $r->id])) . '" class="btn btn-default btn-xs">View</a> ';
        if ($r->status === 'failed') {
            echo '<form method="post" action="' . el_e($listUrl . '&page=' . $page) . '" style="display:inline" onsubmit="return confirm(\'Resend invoice #' . (int) $r->invoice_id . ' to the ERP?\')">'
                . el_token_field() . '<input type="hidden" name="el_action" value="resend"><input type="hidden" name="id" value="' . (int) $r->id . '">'
                . '<button class="btn btn-warning btn-xs">Resend</button></form>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table></div>';

    echo el_pager($listUrl, $page, $pages);
}

/** Detail page for one row. */
function easylife_erp_sync_view(string $table, int $id, string $link, array $statusTypes): void
{
    $r = Capsule::table($table)->where('id', $id)->first();
    echo '<p><a href="' . el_e($link) . '" class="btn btn-default btn-sm">&laquo; Back to list</a></p>';
    if (!$r) {
        echo el_alert('warning', 'Record not found.');
        return;
    }

    echo '<div class="table-responsive" style="max-width:700px"><table class="table table-condensed">';
    $info = [
        'Invoice'    => '<a href="invoices.php?action=edit&id=' . (int) $r->invoice_id . '" target="_blank">#' . (int) $r->invoice_id . '</a>',
        'Sale type'  => el_e(ucfirst((string) $r->sale_type)),
        'Status'     => el_label(ucfirst((string) $r->status), $statusTypes[$r->status] ?? 'default'),
        'HTTP code'  => el_e($r->http_code),
        'Attempts'   => (int) $r->attempts,
        'Error'      => el_e($r->error),
        'Created'    => el_e($r->created_at),
        'Updated'    => el_e($r->updated_at),
    ];
    foreach ($info as $k => $v) {
        echo '<tr><th style="width:150px">' . $k . '</th><td>' . $v . '</td></tr>';
    }
    echo '</table></div>';

    if ($r->status === 'failed') {
        echo '<form method="post" action="' . el_e($link) . '" onsubmit="return confirm(\'Resend invoice #' . (int) $r->invoice_id . ' to the ERP?\')">'
            . el_token_field() . '<input type="hidden" name="el_action" value="resend"><input type="hidden" name="id" value="' . (int) $r->id . '">'
            . '<button class="btn btn-warning btn-sm">Resend to ERP</button></form><br>';
    }

    echo '<div class="row"><div class="col-md-6"><h4>Payload sent</h4><pre class="el-json">' . el_e(el_pretty_json($r->payload)) . '</pre></div>';
    echo '<div class="col-md-6"><h4>ERP response</h4><pre class="el-json">' . el_e(el_pretty_json($r->response)) . '</pre></div></div>';
}

/** POST actions: resend one failed row, or all failed rows. */
function easylife_erp_sync_handle_post(string $table): void
{
    if (!function_exists('zxErpSyncInvoice')) {
        echo el_alert('danger', 'ERP hook (includes/hooks/invoice_paid.php) is not loaded, cannot resend.');
        return;
    }

    $action = (string) $_POST['el_action'];

    if ($action === 'resend') {
        $ids = Capsule::table($table)->where('id', (int) ($_POST['id'] ?? 0))->where('status', 'failed')->pluck('invoice_id')->all();
    } elseif ($action === 'resend_all_failed') {
        $ids = Capsule::table($table)->where('status', 'failed')->orderBy('id')->limit(50)->pluck('invoice_id')->all();
    } else {
        return;
    }

    if (!$ids) {
        echo el_alert('warning', 'Nothing to resend (only failed records can be resent).');
        return;
    }

    $ok = [];
    $bad = [];
    foreach ($ids as $invoiceId) {
        zxErpSyncInvoice((int) $invoiceId);
        $row = Capsule::table($table)->where('invoice_id', $invoiceId)->first();
        if ($row && in_array($row->status, ['sent', 'exists', 'skipped'], true)) {
            $ok[] = '#' . $invoiceId . ' (' . $row->status . ')';
        } else {
            $bad[] = '#' . $invoiceId . ' (HTTP ' . ($row->http_code ?? '?') . ')';
        }
    }

    if ($ok) {
        echo el_alert('success', 'Resent: ' . implode(', ', $ok));
    }
    if ($bad) {
        echo el_alert('danger', 'Still failing: ' . implode(', ', $bad) . ' - click View for the ERP response.');
    }
}
