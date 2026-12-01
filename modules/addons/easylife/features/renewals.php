<?php
/**
 * EasyLife feature: Upcoming Renewals (read-only)
 * Services, addons and domains due in the chosen period, with expected revenue and invoice state.
 */

use WHMCS\Database\Capsule;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

function easylife_renewals_render(array $vars, string $link): void
{
    $range   = el_range('30d', true);
    [$from, $to, $key] = $range;
    $overdue = !empty($_GET['overdue']);
    $kind    = in_array($_GET['kind'] ?? '', ['service', 'addon', 'domain'], true) ? $_GET['kind'] : '';
    $today   = date('Y-m-d');

    $extra = ' <label style="font-weight:normal;margin:0 6px"><input type="checkbox" name="overdue" value="1"' . ($overdue ? ' checked' : '') . '> include overdue</label>'
        . '<select name="kind" class="form-control input-sm"><option value="">Services + addons + domains</option>';
    foreach (['service' => 'Services only', 'addon' => 'Addons only', 'domain' => 'Domains only'] as $v => $t) {
        $extra .= '<option value="' . $v . '"' . ($kind === $v ? ' selected' : '') . '>' . $t . '</option>';
    }
    $extra .= '</select>';
    echo el_range_form('renewals', $range, [], true, $extra);

    $start  = $overdue ? '1970-01-02' : $from;
    $noBill = ['Free Account', 'One Time', 'Free'];
    $items  = [];

    // services
    if ($kind === '' || $kind === 'service') {
        $rows = Capsule::table('tblhosting as h')
            ->join('tblclients as c', 'c.id', '=', 'h.userid')
            ->leftJoin('tblproducts as p', 'p.id', '=', 'h.packageid')
            ->where('h.domainstatus', 'Active')->whereNotIn('h.billingcycle', $noBill)
            ->whereBetween('h.nextduedate', [$start, $to])
            ->get(['h.id', 'h.userid', 'h.domain', 'h.billingcycle', 'h.amount', 'h.nextduedate', 'p.name as product', 'c.firstname', 'c.lastname', 'c.companyname']);
        foreach ($rows as $r) {
            $items[] = ['type' => 'service', 'invtype' => 'Hosting', 'id' => $r->id, 'due' => $r->nextduedate, 'amount' => (float) $r->amount, 'cycle' => $r->billingcycle,
                'name' => ($r->product ?? 'Service') . ($r->domain ? ' - ' . $r->domain : ''), 'client' => $r,
                'url' => 'clientsservices.php?userid=' . (int) $r->userid . '&id=' . (int) $r->id];
        }
    }
    // addons
    if ($kind === '' || $kind === 'addon') {
        $rows = Capsule::table('tblhostingaddons as a')
            ->join('tblclients as c', 'c.id', '=', 'a.userid')
            ->leftJoin('tbladdons as ad', 'ad.id', '=', 'a.addonid')
            ->where('a.status', 'Active')->whereNotIn('a.billingcycle', $noBill)
            ->whereBetween('a.nextduedate', [$start, $to])
            ->get(['a.id', 'a.userid', 'a.hostingid', 'a.name', 'a.billingcycle', 'a.recurring', 'a.nextduedate', 'ad.name as addon', 'c.firstname', 'c.lastname', 'c.companyname']);
        foreach ($rows as $r) {
            $items[] = ['type' => 'addon', 'invtype' => 'Addon', 'id' => $r->id, 'due' => $r->nextduedate, 'amount' => (float) $r->recurring, 'cycle' => $r->billingcycle,
                'name' => 'Addon: ' . ($r->addon ?: $r->name), 'client' => $r,
                'url' => 'clientsservices.php?userid=' . (int) $r->userid . '&id=' . (int) $r->hostingid];
        }
    }
    // domains
    if ($kind === '' || $kind === 'domain') {
        $rows = Capsule::table('tbldomains as d')
            ->join('tblclients as c', 'c.id', '=', 'd.userid')
            ->where('d.status', 'Active')->where('d.donotrenew', 0)
            ->whereBetween('d.nextduedate', [$start, $to])
            ->get(['d.id', 'd.userid', 'd.domain', 'd.registrationperiod', 'd.recurringamount', 'd.nextduedate', 'c.firstname', 'c.lastname', 'c.companyname']);
        foreach ($rows as $r) {
            $items[] = ['type' => 'domain', 'invtype' => 'Domain', 'id' => $r->id, 'due' => $r->nextduedate, 'amount' => (float) $r->recurringamount,
                'cycle' => (int) $r->registrationperiod . ' year(s)', 'name' => 'Domain: ' . $r->domain, 'client' => $r,
                'url' => 'clientsdomains.php?userid=' . (int) $r->userid . '&domainid=' . (int) $r->id];
        }
    }

    // open (unpaid) invoices already generated for these items
    $open = [];
    $byType = [];
    foreach ($items as $it) {
        $byType[$it['invtype']][] = $it['id'];
    }
    foreach ($byType as $type => $ids) {
        foreach (array_chunk($ids, 500) as $chunk) {
            $rows = Capsule::table('tblinvoiceitems as i')->join('tblinvoices as inv', 'inv.id', '=', 'i.invoiceid')
                ->where('inv.status', 'Unpaid')->whereIn('i.relid', $chunk)
                ->whereIn('i.type', $type === 'Domain' ? ['Domain', 'DomainRegister', 'DomainTransfer'] : [$type])
                ->get(['i.relid', 'inv.id', 'inv.duedate']);
            foreach ($rows as $r) {
                $open[$type][$r->relid] = $r;
            }
        }
    }

    usort($items, function ($a, $b) {
        return [$a['due'], $a['name']] <=> [$b['due'], $b['name']];
    });

    // ---------------------------------------------------------------- summary
    $total = $overdueAmt = $invoicedAmt = 0.0;
    $nOver = $nInv = 0;
    foreach ($items as &$it) {
        $it['invoice'] = $open[$it['invtype']][$it['id']] ?? null;
        $total += $it['amount'];
        if ($it['due'] < $today) {
            $overdueAmt += $it['amount'];
            $nOver++;
        }
        if ($it['invoice']) {
            $invoicedAmt += $it['amount'];
            $nInv++;
        }
    }
    unset($it);

    echo '<div class="el-cards">';
    echo el_card('Renewals due', (string) count($items), $overdue ? 'incl. ' . $nOver . ' overdue' : '');
    echo el_card('Expected revenue', el_money($total), 'excl. tax');
    echo el_card('Invoice already sent (unpaid)', el_money($invoicedAmt), $nInv . ' item(s)');
    echo el_card('Not invoiced yet', el_money($total - $invoicedAmt), (count($items) - $nInv) . ' item(s)');
    if ($overdue) {
        echo el_card('Overdue', el_money($overdueAmt), $nOver . ' item(s)');
    }
    echo '</div>';

    // ---------------------------------------------------------------- chart: expected revenue per week (or day for <= 14 days)
    $byDay  = (strtotime($to) - strtotime($from)) / 86400 <= 14;
    $bucket = [];
    foreach ($items as $it) {
        if ($it['due'] < $from) {
            continue;   // overdue items are not in the future timeline
        }
        $k = $byDay ? $it['due'] : date('o-\WW', strtotime($it['due']));
        $bucket[$k] = ($bucket[$k] ?? 0) + $it['amount'];
    }
    $points = [];
    if ($byDay) {
        for ($d = strtotime($from); $d <= strtotime($to); $d = strtotime('+1 day', $d)) {
            $points[] = ['label' => date('d M', $d), 'tip' => date('D d M Y', $d), 'value' => (float) ($bucket[date('Y-m-d', $d)] ?? 0)];
        }
    } else {
        for ($d = strtotime('monday this week', strtotime($from)); $d <= strtotime($to); $d = strtotime('+1 week', $d)) {
            $points[] = ['label' => date('d M', $d), 'tip' => 'Week of ' . date('d M Y', $d), 'value' => (float) ($bucket[date('o-\WW', $d)] ?? 0)];
        }
    }
    echo el_bar_chart($points, 'Expected renewal revenue per ' . ($byDay ? 'day' : 'week'), 'Recurring amount of items due, USD, excl. tax');

    // ---------------------------------------------------------------- list
    $perPage = 100;
    $pages   = max(1, (int) ceil(count($items) / $perPage));
    $page    = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
    $list    = array_slice($items, ($page - 1) * $perPage, $perPage);
    $listUrl = el_url($link, ['range' => $key, 'from' => $key === 'custom' ? $from : '', 'to' => $key === 'custom' ? $to : '', 'overdue' => $overdue ? '1' : '', 'kind' => $kind]);

    echo '<div class="table-responsive"><table class="table table-striped table-condensed table-hover"><thead><tr>'
        . '<th>Due date</th><th>Days</th><th>Client</th><th>Item</th><th>Cycle</th><th class="text-right">Amount</th><th>Invoice</th></tr></thead><tbody>';
    if (!$list) {
        echo '<tr><td colspan="7" class="text-center text-muted">Nothing due in this period</td></tr>';
    }
    foreach ($list as $it) {
        $days = (int) round((strtotime($it['due']) - strtotime($today)) / 86400);
        $dayL = $days < 0 ? '<span class="text-danger">' . abs($days) . 'd overdue</span>' : ($days === 0 ? '<b>today</b>' : $days . 'd');
        $inv  = $it['invoice']
            ? '<a href="invoices.php?action=edit&id=' . (int) $it['invoice']->id . '" target="_blank">#' . (int) $it['invoice']->id . '</a> ' . el_label('Unpaid', 'warning')
            : '<span class="text-muted">not invoiced yet</span>';
        echo '<tr><td>' . el_e($it['due']) . '</td><td>' . $dayL . '</td><td>' . el_client_link($it['client']) . '</td>'
            . '<td><a href="' . el_e($it['url']) . '" target="_blank">' . el_e($it['name']) . '</a></td>'
            . '<td><small>' . el_e($it['cycle']) . '</small></td><td class="text-right">' . el_money($it['amount']) . '</td><td>' . $inv . '</td></tr>';
    }
    echo '</tbody></table></div>';
    echo el_pager($listUrl, $page, $pages);
}
