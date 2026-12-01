<?php
/**
 * EasyLife feature: Orphan Services Finder (read-only)
 * Finds services, invoices and clients that are out of sync or likely need attention.
 */

use WHMCS\Database\Capsule;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

/** All checks: key => [title, help, level, kind, query builder]. kind = service | item | client | domain */
function easylife_orphans_checks(): array
{
    $today  = date('Y-m-d');
    $noBill = ['Free Account', 'One Time', 'Free'];

    $svc = function () {
        return Capsule::table('tblhosting as h')
            ->leftJoin('tblclients as c', 'c.id', '=', 'h.userid')
            ->leftJoin('tblproducts as p', 'p.id', '=', 'h.packageid')
            ->select(['h.id', 'h.userid', 'h.domain', 'h.domainstatus', 'h.billingcycle', 'h.amount', 'h.nextduedate', 'h.regdate', 'h.orderid', 'h.server',
                      'p.name as product', 'c.firstname', 'c.lastname', 'c.companyname', 'c.status as cstatus']);
    };

    return [
        'no_order' => ['Services without an order', 'Created by an admin or imported, so they have no WHMCS order (renewals use S<service>-R<invoice> in the ERP).', 'info', 'service',
            function () use ($svc) {
                return $svc()->where('h.orderid', 0);
            }],
        'deleted_service_items' => ['Invoice lines of deleted services', 'Invoice lines that point to a service that no longer exists.', 'warning', 'item',
            function () {
                return Capsule::table('tblinvoiceitems as i')
                    ->join('tblinvoices as inv', 'inv.id', '=', 'i.invoiceid')
                    ->leftJoin('tblhosting as h', 'h.id', '=', 'i.relid')
                    ->leftJoin('tblclients as c', 'c.id', '=', 'i.userid')
                    ->where('i.type', 'Hosting')->whereNull('h.id')
                    ->select(['i.id', 'i.invoiceid', 'i.relid', 'i.userid', 'i.description', 'i.amount', 'inv.status as istatus', 'inv.date as idate',
                              'c.firstname', 'c.lastname', 'c.companyname']);
            }],
        'active_overdue' => ['Active but overdue', 'Status is Active but the next due date has passed: not suspended, maybe not paid.', 'danger', 'service',
            function () use ($svc, $today, $noBill) {
                return $svc()->where('h.domainstatus', 'Active')->whereNotIn('h.billingcycle', $noBill)
                    ->where('h.nextduedate', '<', $today)->where('h.nextduedate', '!=', '0000-00-00');
            }],
        'suspended_long' => ['Suspended, overdue 30+ days', 'Suspended services whose due date passed more than 30 days ago: candidates to terminate or follow up.', 'warning', 'service',
            function () use ($svc) {
                return $svc()->where('h.domainstatus', 'Suspended')
                    ->where('h.nextduedate', '<', date('Y-m-d', strtotime('-30 days')))->where('h.nextduedate', '!=', '0000-00-00');
            }],
        'inactive_client' => ['Live services on inactive/closed clients', 'Active or suspended services whose client is Inactive or Closed.', 'danger', 'service',
            function () use ($svc) {
                return $svc()->whereIn('h.domainstatus', ['Active', 'Suspended'])->whereIn('c.status', ['Inactive', 'Closed']);
            }],
        'zero_price' => ['Active with $0 price', 'Active, billed services with a recurring amount of 0 (not a Free Account).', 'warning', 'service',
            function () use ($svc, $noBill) {
                return $svc()->where('h.domainstatus', 'Active')->whereNotIn('h.billingcycle', $noBill)->where('h.amount', '<=', 0);
            }],
        'no_server' => ['Active without a server', 'Active services of a module product (e.g. VPS) with no server assigned.', 'warning', 'service',
            function () use ($svc) {
                return $svc()->where('h.domainstatus', 'Active')->where('h.server', 0)->where('p.servertype', '!=', '');
            }],
        'missing_product' => ['Product deleted', 'Services whose product no longer exists.', 'danger', 'service',
            function () use ($svc) {
                return $svc()->whereNull('p.id');
            }],
        'expired_domains' => ['Active domains past expiry', 'Domain status is Active but the expiry date has passed.', 'warning', 'domain',
            function () use ($today) {
                return Capsule::table('tbldomains as d')->leftJoin('tblclients as c', 'c.id', '=', 'd.userid')
                    ->where('d.status', 'Active')->where('d.expirydate', '<', $today)->where('d.expirydate', '!=', '0000-00-00')
                    ->select(['d.id', 'd.userid', 'd.domain', 'd.status', 'd.expirydate', 'd.nextduedate', 'd.recurringamount', 'd.registrar',
                              'c.firstname', 'c.lastname', 'c.companyname']);
            }],
        'empty_clients' => ['Clients with nothing', 'Clients with no service, domain, order or invoice (spam / test signups).', 'info', 'client',
            function () {
                return Capsule::table('tblclients as c')
                    ->whereNotExists(function ($q) { $q->selectRaw(1)->from('tblhosting')->whereColumn('tblhosting.userid', 'c.id'); })
                    ->whereNotExists(function ($q) { $q->selectRaw(1)->from('tbldomains')->whereColumn('tbldomains.userid', 'c.id'); })
                    ->whereNotExists(function ($q) { $q->selectRaw(1)->from('tblorders')->whereColumn('tblorders.userid', 'c.id'); })
                    ->whereNotExists(function ($q) { $q->selectRaw(1)->from('tblinvoices')->whereColumn('tblinvoices.userid', 'c.id'); })
                    ->select(['c.id', 'c.id as userid', 'c.firstname', 'c.lastname', 'c.companyname', 'c.email', 'c.status as cstatus', 'c.datecreated', 'c.credit']);
            }],
    ];
}

function easylife_orphans_render(array $vars, string $link): void
{
    $checks = easylife_orphans_checks();
    $check  = (string) ($_GET['check'] ?? '');

    // summary cards (counts)
    echo '<div class="el-cards">';
    foreach ($checks as $k => [$title, $help, $level, $kind, $qb]) {
        $n      = $qb()->count();
        $active = $k === $check ? 'border-color:#257de0;box-shadow:0 0 0 3px rgba(37,125,224,.12);' : '';
        $dot    = $n === 0 ? '#d0d5dd' : ['danger' => '#f04438', 'warning' => '#f79009', 'info' => '#2e90fa'][$level];
        echo '<a href="' . el_e($link . '&check=' . $k) . '" class="el-card" style="color:inherit;' . $active . '" title="' . el_e($help) . '">'
            . '<div class="t wrap" style="text-transform:none;letter-spacing:0;font-size:12px"><span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:' . $dot . ';margin-right:6px;vertical-align:1px"></span>' . el_e($title) . '</div>'
            . '<div class="n"' . ($n === 0 ? ' style="color:#98a2b3"' : '') . '>' . $n . '</div></a>';
    }
    echo '</div>';

    if (!isset($checks[$check])) {
        echo '<p class="text-muted">Click a card to see the list. Nothing is changed from this page.</p>';
        return;
    }

    [$title, $help, $level, $kind, $qb] = $checks[$check];
    $query   = $qb();
    $total   = (clone $query)->count();
    $perPage = 100;
    $pages   = max(1, (int) ceil($total / $perPage));
    $page    = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
    $order   = ['service' => 'h.id', 'item' => 'i.invoiceid', 'domain' => 'd.expirydate', 'client' => 'c.id'][$kind];
    $rows    = $query->orderBy($order, $kind === 'domain' ? 'asc' : 'desc')->offset(($page - 1) * $perPage)->limit($perPage)->get();
    $listUrl = $link . '&check=' . $check;

    echo '<div style="display:flex;align-items:baseline;gap:8px;margin:2px 2px 8px"><strong style="font-size:13.5px">' . el_e($title) . '</strong>'
        . el_label((string) $total, 'default') . '<span class="text-muted" style="font-size:12px">' . el_e($help) . '</span></div>';

    echo '<div class="table-responsive"><table class="table table-striped table-condensed table-hover"><thead><tr>';
    $cols = [
        'service' => ['Service', 'Client', 'Product', 'Domain / label', 'Status', 'Cycle', 'Amount', 'Next due', 'Order'],
        'item'    => ['Invoice', 'Date', 'Invoice status', 'Client', 'Deleted service #', 'Description', 'Amount'],
        'domain'  => ['Domain', 'Client', 'Status', 'Expiry', 'Next due', 'Registrar', 'Renew price'],
        'client'  => ['Client', 'Email', 'Status', 'Signed up', 'Credit'],
    ][$kind];
    foreach ($cols as $c) {
        echo '<th>' . el_e($c) . '</th>';
    }
    echo '</tr></thead><tbody>';
    if (!count($rows)) {
        echo '<tr><td colspan="' . count($cols) . '" class="text-center text-muted">Nothing found</td></tr>';
    }

    $statusType = ['Active' => 'success', 'Suspended' => 'warning', 'Pending' => 'info', 'Terminated' => 'default', 'Cancelled' => 'default',
                   'Paid' => 'success', 'Unpaid' => 'warning', 'Inactive' => 'default', 'Closed' => 'default'];
    $today = date('Y-m-d');

    foreach ($rows as $r) {
        echo '<tr>';
        if ($kind === 'service') {
            $due = (string) $r->nextduedate;
            echo '<td><a href="clientsservices.php?userid=' . (int) $r->userid . '&id=' . (int) $r->id . '" target="_blank">#' . (int) $r->id . '</a></td>'
                . '<td>' . el_client_link($r) . ($r->cstatus && $r->cstatus !== 'Active' ? ' ' . el_label($r->cstatus, 'default') : '') . '</td>'
                . '<td>' . el_e($r->product ?? 'deleted') . '</td><td><small>' . el_e($r->domain) . '</small></td>'
                . '<td>' . el_label((string) $r->domainstatus, $statusType[$r->domainstatus] ?? 'default') . '</td>'
                . '<td><small>' . el_e($r->billingcycle) . '</small></td><td class="text-right">' . el_money($r->amount) . '</td>'
                . '<td><small>' . ($due && $due !== '0000-00-00' && $due < $today ? '<span class="text-danger">' . el_e($due) . '</span>' : el_e($due)) . '</small></td>'
                . '<td>' . ((int) $r->orderid ? '<a href="orders.php?action=view&id=' . (int) $r->orderid . '" target="_blank">#' . (int) $r->orderid . '</a>' : '<span class="text-muted">none</span>') . '</td>';
        } elseif ($kind === 'item') {
            echo '<td><a href="invoices.php?action=edit&id=' . (int) $r->invoiceid . '" target="_blank">#' . (int) $r->invoiceid . '</a></td>'
                . '<td><small>' . el_e($r->idate) . '</small></td><td>' . el_label((string) $r->istatus, $statusType[$r->istatus] ?? 'default') . '</td>'
                . '<td>' . ($r->firstname !== null ? el_client_link($r) : '<span class="text-muted">deleted client</span>') . '</td>'
                . '<td>#' . (int) $r->relid . '</td><td><small>' . el_e(strtok((string) $r->description, "\n")) . '</small></td><td class="text-right">' . el_money($r->amount) . '</td>';
        } elseif ($kind === 'domain') {
            echo '<td><a href="clientsdomains.php?userid=' . (int) $r->userid . '&domainid=' . (int) $r->id . '" target="_blank">' . el_e($r->domain) . '</a></td>'
                . '<td>' . el_client_link($r) . '</td><td>' . el_label((string) $r->status, 'success') . '</td>'
                . '<td><span class="text-danger">' . el_e($r->expirydate) . '</span></td><td><small>' . el_e($r->nextduedate) . '</small></td>'
                . '<td><small>' . el_e($r->registrar) . '</small></td><td class="text-right">' . el_money($r->recurringamount) . '</td>';
        } else {
            echo '<td>' . el_client_link($r) . '</td><td><small>' . el_e($r->email) . '</small></td>'
                . '<td>' . el_label((string) $r->cstatus, $statusType[$r->cstatus] ?? 'default') . '</td><td><small>' . el_e($r->datecreated) . '</small></td>'
                . '<td class="text-right">' . el_money($r->credit) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
    echo el_pager($listUrl, $page, $pages);
}
