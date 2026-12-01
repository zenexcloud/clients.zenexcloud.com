<?php
/**
 * EasyLife feature: Revenue Dashboard (read-only)
 * - Money received   = payment transactions (tblaccounts) in the period
 * - By product        = paid invoices (by date paid) in the period, invoice lines excl. tax
 */

use WHMCS\Database\Capsule;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

function easylife_revenue_render(array $vars, string $link): void
{
    $range = el_range('this_month');
    [$from, $to, $key] = $range;
    echo el_range_form('revenue', $range);

    $f = $from . ' 00:00:00';
    $t = $to . ' 23:59:59';

    // keep the period in drill-down links
    $rp   = ['range' => $key, 'from' => $key === 'custom' ? $from : '', 'to' => $key === 'custom' ? $to : ''];
    $list = (string) ($_GET['list'] ?? '');
    if ($list === 'product') {
        easylife_revenue_product_list($link, $rp, $f, $t, (string) ($_GET['product'] ?? ''));
        return;
    }
    if (in_array($list, ['all', 'new', 'renew', 'refunds'], true)) {
        easylife_revenue_payment_list($link, $rp, $f, $t, $list);
        return;
    }

    // previous period of the same length, for comparison
    $days = (int) round((strtotime($to) - strtotime($from)) / 86400) + 1;
    if (in_array($key, ['this_month', 'last_month'], true)) {
        // same days of the previous month (e.g. 1-30 Nov vs 1-30 Oct)
        $pFrom = date('Y-m-01', strtotime('first day of last month', strtotime($from)));
        $pTo   = min(date('Y-m-t', strtotime($pFrom)), date('Y-m-', strtotime($pFrom)) . date('d', strtotime($to)));
    } elseif (in_array($key, ['this_year', 'last_year'], true)) {
        // same dates of the previous year
        $pFrom = date('Y-m-d', strtotime($from . ' -1 year'));
        $pTo   = date('Y-m-d', strtotime($to . ' -1 year'));
    } else {
        // previous period of the same length
        $pFrom = date('Y-m-d', strtotime($from . " -$days days"));
        $pTo   = date('Y-m-d', strtotime($from . ' -1 day'));
    }

    $sum = function (string $a, string $b): object {
        return Capsule::table('tblaccounts')->whereBetween('date', [$a, $b])
            ->selectRaw('COALESCE(SUM(amountin),0) gross, COALESCE(SUM(amountout),0) refunds, COALESCE(SUM(fees),0) fees, SUM(amountin > 0) payments')
            ->first();
    };
    $cur  = $sum($f, $t);
    $prev = $sum($pFrom . ' 00:00:00', $pTo . ' 23:59:59');

    $net     = (float) $cur->gross - (float) $cur->refunds - (float) $cur->fees;
    $prevNet = (float) $prev->gross - (float) $prev->refunds - (float) $prev->fees;

    // new vs renewal (by the invoice the payment belongs to)
    $split = Capsule::table('tblaccounts as a')
        ->leftJoin('tblorders as o', 'o.invoiceid', '=', 'a.invoiceid')
        ->whereBetween('a.date', [$f, $t])
        ->where('a.invoiceid', '>', 0)
        ->selectRaw("CASE WHEN o.id IS NULL THEN 'renew' ELSE 'new' END k, SUM(a.amountin - a.amountout) s, COUNT(DISTINCT a.invoiceid) c")
        ->groupBy('k')->get()->keyBy('k');
    $newAmt   = (float) ($split['new']->s ?? 0);
    $renewAmt = (float) ($split['renew']->s ?? 0);

    $prevLabel = 'vs ' . date('d M', strtotime($pFrom)) . '–' . date('d M', strtotime($pTo)) . ': ';

    echo '<div class="el-cards">';
    $go = function (string $l) use ($link, $rp) {
        return el_url($link, $rp + ['list' => $l]);
    };
    echo el_card('Money received', el_money($cur->gross), $prevLabel . el_change((float) $cur->gross, (float) $prev->gross), $go('all'));
    echo el_card('Stripe / gateway fees', el_money($cur->fees), number_format($cur->gross > 0 ? $cur->fees / $cur->gross * 100 : 0, 1) . '% of received', $go('all'));
    echo el_card('Refunds', el_money($cur->refunds), '', $cur->refunds > 0 ? $go('refunds') : '');
    echo el_card('Net income', el_money($net), $prevLabel . el_change($net, $prevNet));
    echo el_card('New orders', el_money($newAmt), (int) ($split['new']->c ?? 0) . ' invoice(s)', $go('new'));
    echo el_card('Renewals & other', el_money($renewAmt), (int) ($split['renew']->c ?? 0) . ' invoice(s)', $go('renew'));
    echo el_card('Payments', (string) (int) $cur->payments, $cur->payments > 0 ? 'avg ' . el_money($cur->gross / $cur->payments) : '', $go('all'));
    echo '</div>';

    // ------------------------------------------------------------------ chart
    $monthly = $days > 62;
    $fmt     = $monthly ? '%Y-%m' : '%Y-%m-%d';
    $series  = Capsule::table('tblaccounts')->whereBetween('date', [$f, $t])
        ->selectRaw("DATE_FORMAT(date, '$fmt') k, SUM(amountin - amountout) s")
        ->groupBy('k')->pluck('s', 'k')->all();

    $points = [];
    if ($monthly) {
        for ($d = strtotime(date('Y-m-01', strtotime($from))); $d <= strtotime($to); $d = strtotime('+1 month', $d)) {
            $k = date('Y-m', $d);
            $points[] = ['label' => date('M y', $d), 'tip' => date('F Y', $d), 'value' => (float) ($series[$k] ?? 0)];
        }
    } else {
        for ($d = strtotime($from); $d <= strtotime($to); $d = strtotime('+1 day', $d)) {
            $k = date('Y-m-d', $d);
            $points[] = ['label' => date('d M', $d), 'tip' => date('D d M Y', $d), 'value' => (float) ($series[$k] ?? 0)];
        }
    }
    echo el_bar_chart($points, 'Money received per ' . ($monthly ? 'month' : 'day'), 'Payments minus refunds, USD');

    // ------------------------------------------------------------------ by product (paid invoices)
    $label     = easylife_revenue_label_sql();
    $byProduct = easylife_revenue_items_query($f, $t)
        ->selectRaw("$label AS product, SUM(i.amount) total, COUNT(DISTINCT i.invoiceid) invoices")
        ->groupBy('product')->orderByDesc('total')->get();

    $prodTotal = 0.0;
    foreach ($byProduct as $r) {
        $prodTotal += (float) $r->total;
    }

    echo '<div class="row"><div class="col-md-7">';
    echo '<div class="panel panel-default"><div class="panel-heading"><strong>By product</strong> <small class="text-muted">paid invoices in period, excl. tax</small></div>';
    echo '<table class="table table-condensed table-striped" style="margin:0"><thead><tr><th>Product</th><th class="text-right">Invoices</th><th class="text-right">Amount</th><th style="width:30%">Share</th></tr></thead><tbody>';
    if (!count($byProduct)) {
        echo '<tr><td colspan="4" class="text-muted text-center">No paid invoices</td></tr>';
    }
    foreach ($byProduct as $r) {
        $share = $prodTotal > 0 ? (float) $r->total / $prodTotal * 100 : 0;
        echo '<tr><td><a href="' . el_e(el_url($link, $rp + ['list' => 'product', 'product' => $r->product])) . '">' . el_e($r->product) . '</a></td><td class="text-right">' . (int) $r->invoices . '</td><td class="text-right">' . el_money($r->total) . '</td>'
            . '<td><div style="display:flex;align-items:center;gap:6px"><div style="flex:1;background:#f0f0f0;border-radius:2px;height:8px">'
            . '<div style="width:' . round(max(0, $share), 1) . '%;background:#257de0;height:8px;border-radius:2px"></div></div>'
            . '<small style="width:42px;text-align:right">' . number_format($share, 1) . '%</small></div></td></tr>';
    }
    echo '<tr><th>Total</th><th></th><th class="text-right">' . el_money($prodTotal) . '</th><th></th></tr>';
    echo '</tbody></table></div>';
    echo '</div><div class="col-md-5">';

    // by gateway
    $gw = Capsule::table('tblaccounts')->whereBetween('date', [$f, $t])
        ->selectRaw('gateway, COUNT(*) c, SUM(amountin - amountout) s, SUM(fees) fees')
        ->groupBy('gateway')->orderByDesc('s')->get();
    echo '<div class="panel panel-default"><div class="panel-heading"><strong>By payment method</strong></div>';
    echo '<table class="table table-condensed table-striped" style="margin:0"><thead><tr><th>Gateway</th><th class="text-right">Payments</th><th class="text-right">Received</th><th class="text-right">Fees</th></tr></thead><tbody>';
    if (!count($gw)) {
        echo '<tr><td colspan="4" class="text-muted text-center">No payments</td></tr>';
    }
    foreach ($gw as $g) {
        echo '<tr><td>' . el_e($g->gateway ?: '-') . '</td><td class="text-right">' . (int) $g->c . '</td><td class="text-right">' . el_money($g->s) . '</td><td class="text-right">' . el_money($g->fees) . '</td></tr>';
    }
    echo '</tbody></table></div>';

    // top clients
    $top = Capsule::table('tblaccounts as a')->join('tblclients as c', 'c.id', '=', 'a.userid')
        ->whereBetween('a.date', [$f, $t])
        ->selectRaw('a.userid, c.firstname, c.lastname, c.companyname, SUM(a.amountin - a.amountout) s, COUNT(*) n')
        ->groupBy('a.userid', 'c.firstname', 'c.lastname', 'c.companyname')->orderByDesc('s')->limit(10)->get();
    echo '<div class="panel panel-default"><div class="panel-heading"><strong>Top 10 clients</strong></div>';
    echo '<table class="table table-condensed table-striped" style="margin:0"><thead><tr><th>Client</th><th class="text-right">Payments</th><th class="text-right">Received</th></tr></thead><tbody>';
    if (!count($top)) {
        echo '<tr><td colspan="3" class="text-muted text-center">No payments</td></tr>';
    }
    foreach ($top as $c) {
        echo '<tr><td>' . el_client_link($c) . '</td><td class="text-right">' . (int) $c->n . '</td><td class="text-right">' . el_money($c->s) . '</td></tr>';
    }
    echo '</tbody></table></div>';
    echo '</div></div>';

    // data table for the chart (accessible view)
    echo '<details style="margin-bottom:15px"><summary style="cursor:pointer" class="text-muted">Show chart data as a table</summary>'
        . '<div class="table-responsive" style="max-width:420px;margin-top:8px"><table class="table table-condensed"><thead><tr><th>' . ($monthly ? 'Month' : 'Day') . '</th><th class="text-right">Received</th></tr></thead><tbody>';
    foreach ($points as $p) {
        echo '<tr><td>' . el_e($p['tip']) . '</td><td class="text-right">' . el_money($p['value']) . '</td></tr>';
    }
    echo '</tbody></table></div></details>';
}


// ===========================================================================
// Shared query parts
// ===========================================================================

/** SQL expression naming the product of an invoice line (aliases: i, p, ha, ad). */
function easylife_revenue_label_sql(): string
{
    return "CASE
        WHEN i.type IN ('Hosting','PromoHosting') THEN COALESCE(p.name, 'Deleted service')
        WHEN i.type IN ('DomainRegister','DomainTransfer','Domain','DomainAddonDNS','DomainAddonEMF','DomainAddonIDP','PromoDomain') THEN 'Domains'
        WHEN i.type = 'Addon' THEN CONCAT('Addon: ', COALESCE(ad.name, ha.name, 'deleted'))
        WHEN i.type = 'LateFee' THEN 'Late fees'
        WHEN i.type = 'AddFunds' THEN 'Credit top-up'
        WHEN i.type = 'Upgrade' THEN 'Upgrades'
        WHEN i.type = 'Invoice' THEN 'Mass payment'
        ELSE 'Other / custom' END";
}

/** Invoice lines of invoices paid in the period, joined to product / addon names. */
function easylife_revenue_items_query(string $f, string $t)
{
    return Capsule::table('tblinvoiceitems as i')
        ->join('tblinvoices as inv', 'inv.id', '=', 'i.invoiceid')
        ->leftJoin('tblhosting as h', function ($j) {
            $j->on('h.id', '=', 'i.relid')->whereIn('i.type', ['Hosting', 'PromoHosting']);
        })
        ->leftJoin('tblproducts as p', 'p.id', '=', 'h.packageid')
        ->leftJoin('tblhostingaddons as ha', function ($j) {
            $j->on('ha.id', '=', 'i.relid')->where('i.type', '=', 'Addon');
        })
        ->leftJoin('tbladdons as ad', 'ad.id', '=', 'ha.addonid')
        ->where('inv.status', 'Paid')
        ->whereBetween('inv.datepaid', [$f, $t])
        ->where('i.type', '!=', 'Invoice');
}

function easylife_revenue_back(string $link, array $rp, string $title, string $sub): void
{
    echo '<div style="display:flex;align-items:center;gap:10px;margin:0 2px 12px">'
        . '<a href="' . el_e(el_url($link, $rp)) . '" class="btn btn-default btn-sm"><i class="fas fa-arrow-left"></i> Dashboard</a>'
        . '<strong style="font-size:14px">' . el_e($title) . '</strong><span class="text-muted" style="font-size:12.5px">' . $sub . '</span></div>';
}

// ===========================================================================
// Drill-down: payments (all / new / renew / refunds)
// ===========================================================================

function easylife_revenue_payment_list(string $link, array $rp, string $f, string $t, string $type): void
{
    $titles = ['all' => 'All payments', 'new' => 'New order payments', 'renew' => 'Renewal & other payments', 'refunds' => 'Refunds'];

    $q = Capsule::table('tblaccounts as a')
        ->leftJoin('tblorders as o', 'o.invoiceid', '=', 'a.invoiceid')
        ->leftJoin('tblinvoices as inv', 'inv.id', '=', 'a.invoiceid')
        ->leftJoin('tblclients as c', 'c.id', '=', 'a.userid')
        ->whereBetween('a.date', [$f, $t]);
    if ($type === 'new') {
        $q->where('a.invoiceid', '>', 0)->whereNotNull('o.id');
    } elseif ($type === 'renew') {
        $q->where('a.invoiceid', '>', 0)->whereNull('o.id');
    } elseif ($type === 'refunds') {
        $q->where('a.amountout', '>', 0);
    }

    $tot = (clone $q)->selectRaw('COUNT(*) n, COUNT(DISTINCT a.invoiceid) inv, COALESCE(SUM(a.amountin),0) gin, COALESCE(SUM(a.fees),0) fees, COALESCE(SUM(a.amountout),0) gout')->first();

    $perPage = 100;
    $pages   = max(1, (int) ceil($tot->n / $perPage));
    $page    = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
    $rows    = $q->orderByDesc('a.date')->offset(($page - 1) * $perPage)->limit($perPage)
        ->get(['a.id', 'a.date', 'a.invoiceid', 'a.userid', 'a.gateway', 'a.transid', 'a.amountin', 'a.fees', 'a.amountout', 'a.description',
               'o.id as orderid', 'inv.status as istatus', 'c.firstname', 'c.lastname', 'c.companyname']);

    easylife_revenue_back($link, $rp, $titles[$type], (int) $tot->n . ' payment(s) &middot; ' . (int) $tot->inv . ' invoice(s)');

    echo '<div class="el-cards">';
    echo el_card('Received', el_money($tot->gin));
    echo el_card('Fees', el_money($tot->fees));
    echo el_card('Refunds', el_money($tot->gout));
    echo el_card('Net', el_money($tot->gin - $tot->fees - $tot->gout));
    echo '</div>';

    echo '<div class="table-responsive"><table class="table table-condensed table-hover"><thead><tr>'
        . '<th>Date</th><th>Invoice</th><th>Type</th><th>Client</th><th>Gateway</th><th>Transaction ID</th>'
        . '<th class="text-right">Received</th><th class="text-right">Fee</th><th class="text-right">Refund</th></tr></thead><tbody>';
    if (!count($rows)) {
        echo '<tr><td colspan="9" class="text-center text-muted">No payments in this period</td></tr>';
    }
    foreach ($rows as $r) {
        $inv = (int) $r->invoiceid
            ? '<a href="invoices.php?action=edit&id=' . (int) $r->invoiceid . '" target="_blank">#' . (int) $r->invoiceid . '</a> '
              . el_label((string) $r->istatus, $r->istatus === 'Paid' ? 'success' : ($r->istatus === 'Unpaid' ? 'warning' : 'default'))
            : '<span class="text-muted">-</span>';
        $typeL = !(int) $r->invoiceid ? el_label('Other', 'default')
            : ($r->orderid ? '<a href="orders.php?action=view&id=' . (int) $r->orderid . '" target="_blank" style="text-decoration:none">' . el_label('New #' . (int) $r->orderid, 'primary') . '</a>' : el_label('Renewal', 'warning'));
        echo '<tr><td><small>' . el_e($r->date) . '</small></td><td>' . $inv . '</td><td>' . $typeL . '</td>'
            . '<td>' . ($r->firstname !== null ? el_client_link($r) : '<span class="text-muted">-</span>') . '</td>'
            . '<td><small>' . el_e($r->gateway) . '</small></td><td><small class="text-muted">' . el_e($r->transid) . '</small></td>'
            . '<td class="text-right">' . ((float) $r->amountin ? el_money($r->amountin) : '<span class="text-muted">-</span>') . '</td>'
            . '<td class="text-right">' . ((float) $r->fees ? el_money($r->fees) : '<span class="text-muted">-</span>') . '</td>'
            . '<td class="text-right">' . ((float) $r->amountout ? '<span class="text-danger">' . el_money($r->amountout) . '</span>' : '<span class="text-muted">-</span>') . '</td></tr>';
    }
    if (count($rows)) {
        echo '<tr><th colspan="6">Total</th><th class="text-right">' . el_money($tot->gin) . '</th><th class="text-right">' . el_money($tot->fees) . '</th><th class="text-right">' . el_money($tot->gout) . '</th></tr>';
    }
    echo '</tbody></table></div>';
    echo el_pager(el_url($link, $rp + ['list' => $type]), $page, $pages);
}

// ===========================================================================
// Drill-down: invoices of one product
// ===========================================================================

function easylife_revenue_product_list(string $link, array $rp, string $f, string $t, string $product): void
{
    $label = easylife_revenue_label_sql();
    $rows  = easylife_revenue_items_query($f, $t)
        ->leftJoin('tblclients as c', 'c.id', '=', 'inv.userid')
        ->whereRaw("($label) = ?", [$product])
        ->selectRaw('inv.id, inv.datepaid, inv.total, inv.userid, c.firstname, c.lastname, c.companyname, SUM(i.amount) amt, COUNT(*) nlines, '
            . "GROUP_CONCAT(DISTINCT SUBSTRING_INDEX(i.description, '\\n', 1) SEPARATOR ' | ') descr")
        ->groupBy('inv.id', 'inv.datepaid', 'inv.total', 'inv.userid', 'c.firstname', 'c.lastname', 'c.companyname')
        ->orderByDesc('inv.datepaid')->get();

    $sum = 0.0;
    foreach ($rows as $r) {
        $sum += (float) $r->amt;
    }
    easylife_revenue_back($link, $rp, $product, count($rows) . ' paid invoice(s) &middot; ' . el_money($sum) . ' excl. tax');

    echo '<div class="table-responsive"><table class="table table-condensed table-hover"><thead><tr>'
        . '<th>Invoice</th><th>Date paid</th><th>Client</th><th>Item</th><th class="text-right">' . el_e($product) . ' amount</th><th class="text-right">Invoice total</th></tr></thead><tbody>';
    if (!count($rows)) {
        echo '<tr><td colspan="6" class="text-center text-muted">No paid invoices for this product in the period</td></tr>';
    }
    foreach ($rows as $r) {
        echo '<tr><td><a href="invoices.php?action=edit&id=' . (int) $r->id . '" target="_blank">#' . (int) $r->id . '</a></td>'
            . '<td><small>' . el_e($r->datepaid) . '</small></td>'
            . '<td>' . ($r->firstname !== null ? el_client_link($r) : '<span class="text-muted">-</span>') . '</td>'
            . '<td><small>' . el_e(mb_strimwidth((string) $r->descr, 0, 90, '…')) . '</small></td>'
            . '<td class="text-right">' . el_money($r->amt) . '</td><td class="text-right">' . el_money($r->total) . '</td></tr>';
    }
    if (count($rows)) {
        echo '<tr><th colspan="4">Total</th><th class="text-right">' . el_money($sum) . '</th><th></th></tr>';
    }
    echo '</tbody></table></div>';
}
