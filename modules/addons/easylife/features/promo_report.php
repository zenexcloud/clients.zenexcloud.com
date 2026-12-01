<?php
/**
 * EasyLife feature: Promo Code Report (read-only)
 * Orders placed with a promo code in the period: how many, paid revenue, discount given.
 */

use WHMCS\Database\Capsule;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

function easylife_promo_report_render(array $vars, string $link): void
{
    $code  = trim((string) ($_GET['code'] ?? ''));
    $range = el_range('this_month');
    [$from, $to, $key] = $range;
    echo el_range_form('promo_report', $range, $code !== '' ? ['code' => $code] : []);

    $f = $from . ' 00:00:00';
    $t = $to . ' 23:59:59';

    // all promo orders in the period, with invoice + discount lines
    $orders = Capsule::table('tblorders as o')
        ->join('tblclients as c', 'c.id', '=', 'o.userid')
        ->leftJoin('tblinvoices as i', 'i.id', '=', 'o.invoiceid')
        ->where('o.promocode', '!=', '')
        ->whereBetween('o.date', [$f, $t])
        ->when($code !== '', function ($q) use ($code) {
            $q->where('o.promocode', $code);
        })
        ->orderByDesc('o.date')
        ->get(['o.id', 'o.ordernum', 'o.date', 'o.promocode', 'o.promovalue', 'o.amount', 'o.status as ostatus', 'o.invoiceid', 'o.userid',
               'c.firstname', 'c.lastname', 'c.companyname', 'i.status as istatus', 'i.total as itotal', 'i.subtotal as isubtotal']);

    // discount per invoice = promo lines (negative amounts)
    $invoiceIds = $orders->pluck('invoiceid')->filter()->unique()->values()->all();
    $discounts  = [];
    foreach (array_chunk($invoiceIds, 500) as $chunk) {
        $rows = Capsule::table('tblinvoiceitems')->whereIn('invoiceid', $chunk)->whereIn('type', ['PromoHosting', 'PromoDomain'])
            ->selectRaw('invoiceid, SUM(amount) s')->groupBy('invoiceid')->pluck('s', 'invoiceid')->all();
        $discounts += $rows;
    }

    $allOrders = Capsule::table('tblorders')->whereBetween('date', [$f, $t])->count();

    // ---------------------------------------------------------------- one code: list its orders
    if ($code !== '') {
        $promo = Capsule::table('tblpromotions')->where('code', $code)->first();
        echo '<p><a href="' . el_e(el_url($link, ['range' => $key, 'from' => $key === 'custom' ? $from : '', 'to' => $key === 'custom' ? $to : ''])) . '" class="btn btn-default btn-sm">&laquo; All codes</a> '
            . '<strong style="margin-left:8px">Promo code <code>' . el_e($code) . '</code></strong> ';
        if ($promo) {
            $exp = (string) $promo->expirationdate;
            echo '<span class="text-muted">' . el_e($promo->value) . ($promo->type === 'Percentage' ? '%' : ' ' . el_e($promo->type))
                . ' &middot; used ' . (int) $promo->uses . ' time(s) in total &middot; expires ' . el_e($exp && $exp !== '0000-00-00' ? $exp : 'never') . '</span>';
        } else {
            echo el_label('code no longer exists', 'default');
        }
        echo '</p>';

        echo '<div class="table-responsive"><table class="table table-striped table-condensed table-hover"><thead><tr><th>Order</th><th>Date</th><th>Client</th><th>Order status</th><th>Invoice</th><th class="text-right">Discount</th><th class="text-right">Invoice total</th></tr></thead><tbody>';
        if (!count($orders)) {
            echo '<tr><td colspan="7" class="text-center text-muted">No orders with this code in the period</td></tr>';
        }
        foreach ($orders as $o) {
            $inv = $o->invoiceid
                ? '<a href="invoices.php?action=edit&id=' . (int) $o->invoiceid . '" target="_blank">#' . (int) $o->invoiceid . '</a> '
                  . el_label((string) $o->istatus, $o->istatus === 'Paid' ? 'success' : ($o->istatus === 'Unpaid' ? 'warning' : 'default'))
                : '-';
            echo '<tr><td><a href="orders.php?action=view&id=' . (int) $o->id . '" target="_blank">#' . (int) $o->id . '</a></td>'
                . '<td><small>' . el_e($o->date) . '</small></td><td>' . el_client_link($o) . '</td><td>' . el_e($o->ostatus) . '</td><td>' . $inv . '</td>'
                . '<td class="text-right">' . el_money(abs((float) ($discounts[$o->invoiceid] ?? 0))) . '</td>'
                . '<td class="text-right">' . ($o->invoiceid ? el_money($o->itotal) : '-') . '</td></tr>';
        }
        echo '</tbody></table></div>';
        return;
    }

    // ---------------------------------------------------------------- aggregate per code
    $codes = [];
    foreach ($orders as $o) {
        $c = $o->promocode;
        if (!isset($codes[$c])) {
            $codes[$c] = ['orders' => 0, 'paid' => 0, 'revenue' => 0.0, 'discount' => 0.0, 'clients' => [], 'last' => ''];
        }
        $codes[$c]['orders']++;
        $codes[$c]['clients'][$o->userid] = true;
        $codes[$c]['last'] = max($codes[$c]['last'], (string) $o->date);
        if ($o->istatus === 'Paid') {
            $codes[$c]['paid']++;
            $codes[$c]['revenue']  += (float) $o->itotal;
            $codes[$c]['discount'] += abs((float) ($discounts[$o->invoiceid] ?? 0));
        }
    }
    uasort($codes, function ($a, $b) {
        return [$b['revenue'], $b['orders']] <=> [$a['revenue'], $a['orders']];
    });

    $totOrders = count($orders);
    $totPaid   = array_sum(array_column($codes, 'paid'));
    $totRev    = array_sum(array_column($codes, 'revenue'));
    $totDisc   = array_sum(array_column($codes, 'discount'));

    echo '<div class="el-cards">';
    echo el_card('Orders with a promo code', (string) $totOrders, 'of ' . $allOrders . ' orders (' . number_format($allOrders ? $totOrders / $allOrders * 100 : 0, 1) . '%)');
    echo el_card('Paid', (string) $totPaid, ($totOrders - $totPaid) . ' unpaid / cancelled');
    echo el_card('Revenue (paid invoices)', el_money($totRev), $totPaid ? 'avg ' . el_money($totRev / $totPaid) . ' per order' : '');
    echo el_card('Discount given', el_money($totDisc), ($totRev + $totDisc) > 0 ? number_format($totDisc / ($totRev + $totDisc) * 100, 1) . '% of list price' : '');
    echo el_card('Codes used', (string) count($codes), '');
    echo '</div>';

    // promo details (value / expiry) for the listed codes
    $promos = [];
    foreach (array_chunk(array_map('strval', array_keys($codes)), 500) as $chunk) {
        foreach (Capsule::table('tblpromotions')->whereIn('code', $chunk)->get(['code', 'type', 'value', 'expirationdate', 'uses']) as $p) {
            $promos[$p->code] = $p;
        }
    }

    echo '<div class="table-responsive"><table class="table table-striped table-condensed table-hover"><thead><tr><th>#</th><th>Promo code</th><th>Discount</th><th class="text-right">Orders</th><th class="text-right">Paid</th>'
        . '<th class="text-right">Clients</th><th class="text-right">Revenue</th><th class="text-right">Discount given</th><th>Last used</th><th>Expires</th><th></th></tr></thead><tbody>';
    if (!$codes) {
        echo '<tr><td colspan="11" class="text-center text-muted">No orders with a promo code in this period</td></tr>';
    }
    $n = 0;
    $today = date('Y-m-d');
    foreach ($codes as $c => $d) {
        $n++;
        $p    = $promos[$c] ?? null;
        $exp  = $p ? (string) $p->expirationdate : '';
        $expL = !$p ? '<span class="text-muted">deleted</span>'
            : ($exp === '' || $exp === '0000-00-00' ? 'never' : ($exp < $today ? el_label($exp, 'danger') : el_e($exp)));
        $url  = el_url($link, ['code' => $c, 'range' => $key, 'from' => $key === 'custom' ? $from : '', 'to' => $key === 'custom' ? $to : '']);
        echo '<tr><td>' . $n . '</td><td><code>' . el_e($c) . '</code></td>'
            . '<td>' . ($p ? el_e($p->value) . ($p->type === 'Percentage' ? '%' : '') : '-') . '</td>'
            . '<td class="text-right">' . $d['orders'] . '</td><td class="text-right">' . $d['paid'] . '</td><td class="text-right">' . count($d['clients']) . '</td>'
            . '<td class="text-right"><b>' . el_money($d['revenue']) . '</b></td><td class="text-right">' . el_money($d['discount']) . '</td>'
            . '<td><small>' . el_e(substr($d['last'], 0, 10)) . '</small></td><td><small>' . $expL . '</small></td>'
            . '<td><a href="' . el_e($url) . '" class="btn btn-default btn-xs">Orders</a></td></tr>';
    }
    echo '</tbody></table></div>';
    echo '<p class="text-muted"><small>Based on orders placed in the period. Revenue = total of the order\'s invoice when paid. Renewal discounts from recurring promos are not included.</small></p>';
}
