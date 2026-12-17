<?php
/**
 * EasyLife feature: Affiliate Leaderboard (read-only)
 *
 * Ranks WHMCS affiliates for the selected period:
 *   - Commission        = tblaffiliateshistory entries dated in the period
 *   - Referral revenue  = paid invoice lines (type Hosting) of referred services, by date paid
 *   - New referrals     = referred services (tblaffiliatesaccounts -> tblhosting) registered in the period
 *   - Visitors, balance, withdrawn, pending = current totals (WHMCS keeps no dated visitor log)
 * ?aff=<id> shows one affiliate: referred services, commission history and withdrawals.
 */

use WHMCS\Database\Capsule;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

function easylife_affiliates_render(array $vars, string $link): void
{
    $sorts = [
        'commission' => 'Commission',
        'revenue'    => 'Referral revenue',
        'referrals'  => 'New referrals',
        'active'     => 'Active referrals',
        'visitors'   => 'Visitors',
        'balance'    => 'Balance',
    ];
    $sort = (string) ($_GET['sort'] ?? 'commission');
    if (!isset($sorts[$sort])) {
        $sort = 'commission';
    }
    $showAll = ($_GET['show'] ?? '') === 'all';
    $affId   = (int) ($_GET['aff'] ?? 0);

    $range = el_range('all', false, true);
    [$from, $to, $key] = $range;
    if ($key === 'all') {
        // start the "all time" range at the first affiliate record (keeps the chart short)
        $first = array_filter([
            (string) Capsule::table('tblaffiliates')->where('date', '>', '1971-01-01')->min('date'),
            (string) Capsule::table('tblaffiliateshistory')->where('date', '>', '1971-01-01')->min('date'),
        ]);
        $from  = $first ? min($first) : date('Y-m-d');
        $range = [$from, $to, $key];
    }
    $rp = ['range' => $key, 'from' => $key === 'custom' ? $from : '', 'to' => $key === 'custom' ? $to : ''];

    $extra = '';
    if (!$affId) {
        $extra .= ' <span class="text-muted" style="margin-left:4px">Rank by</span> <select name="sort" class="form-control input-sm">';
        foreach ($sorts as $v => $t) {
            $extra .= '<option value="' . $v . '"' . ($sort === $v ? ' selected' : '') . '>' . $t . '</option>';
        }
        $extra .= '</select><select name="show" class="form-control input-sm">'
            . '<option value="">Affiliates with activity</option>'
            . '<option value="all"' . ($showAll ? ' selected' : '') . '>All affiliates</option></select>';
    }
    echo el_range_form('affiliates', $range, $affId ? ['aff' => $affId] : [], false, $extra, true);

    $data = easylife_affiliates_data($from, $to);

    if ($affId) {
        easylife_affiliates_detail($link, $rp, $data, $affId, $from, $to);
        return;
    }

    $rows = $data['rows'];
    if (!$showAll) {
        $rows = array_filter($rows, function ($r) {
            return $r['visitors'] > 0 || $r['refs_total'] > 0 || $r['comm_all'] > 0 || $r['balance'] > 0 || $r['withdrawn'] > 0;
        });
    }
    $metric = [
        'commission' => 'comm',
        'revenue'    => 'revenue',
        'referrals'  => 'refs_new',
        'active'     => 'refs_active',
        'visitors'   => 'visitors',
        'balance'    => 'balance',
    ][$sort];
    uasort($rows, function ($a, $b) use ($metric) {
        return [$b[$metric], $b['comm'], $b['revenue'], $b['refs_new'], $b['visitors'], $a['id']]
           <=> [$a[$metric], $a['comm'], $a['revenue'], $a['refs_new'], $a['visitors'], $b['id']];
    });

    // ------------------------------------------------------------------ KPI cards
    $all        = $data['rows'];
    $sum        = function (string $k) use ($all) {
        return array_sum(array_column($all, $k));
    };
    $withRefs   = count(array_filter($all, function ($r) {
        return $r['refs_total'] > 0;
    }));
    $earning    = count(array_filter($all, function ($r) {
        return $r['comm'] > 0;
    }));
    $visitors   = (int) $sum('visitors');
    $refsTotal  = (int) $sum('refs_total');
    $payout     = (float) Capsule::table('tblconfiguration')->where('setting', 'AffiliatePayout')->value('value');
    $dueNow     = count(array_filter($all, function ($r) use ($payout) {
        return $payout > 0 && $r['balance'] >= $payout;
    }));

    echo '<div class="el-cards">';
    echo el_card('Affiliates', (string) count($all), $withRefs . ' with referrals');
    echo el_card('Commission earned', el_money($sum('comm')), $earning . ' affiliate(s) earned in period');
    echo el_card('Referral revenue', el_money($sum('revenue')), 'paid invoices of referred services');
    echo el_card('New referrals', (string) (int) $sum('refs_new'), (int) $sum('refs_active') . ' active of ' . $refsTotal . ' referred (all time)');
    echo el_card('Visitors', number_format($visitors), $visitors ? number_format($refsTotal / $visitors * 100, 1) . '% converted (all time)' : 'all time');
    echo el_card('Unpaid balance', el_money($sum('balance')), ($sum('pending') > 0 ? el_money($sum('pending')) . ' pending &middot; ' : '')
        . ($payout > 0 ? $dueNow . ' over ' . el_money($payout) . ' payout' : ''));
    echo el_card('Withdrawn', el_money($sum('withdrawn')), 'all time');
    echo '</div>';

    // ------------------------------------------------------------------ podium (top 3 by the chosen metric)
    $top = array_slice(array_values(array_filter($rows, function ($r) use ($metric) {
        return $r[$metric] > 0;
    })), 0, 3);
    if ($top) {
        $medal = ['#f5b400', '#98a2b3', '#c47a3a'];
        echo '<div class="el-podium">';
        foreach ($top as $i => $r) {
            $main = easylife_affiliates_fmt($metric, $r[$metric]);
            echo '<a class="el-pod" href="' . el_e(el_url($link, $rp + ['aff' => $r['id']])) . '">'
                . '<div class="el-pod-rank" style="background:' . $medal[$i] . '"><i class="fas fa-' . ($i === 0 ? 'crown' : 'medal') . '"></i> #' . ($i + 1) . '</div>'
                . '<div class="el-pod-name">' . el_e($r['name']) . '</div>'
                . '<div class="el-pod-mail">' . el_e($r['email']) . '</div>'
                . '<div class="el-pod-main">' . $main . ' <small>' . el_e(strtolower($sorts[$sort])) . '</small></div>'
                . '<div class="el-pod-stats">'
                . '<span><b>' . el_money($r['comm']) . '</b> commission</span>'
                . '<span><b>' . el_money($r['revenue']) . '</b> revenue</span>'
                . '<span><b>' . $r['refs_total'] . '</b> referrals</span>'
                . '<span><b>' . number_format($r['visitors']) . '</b> visitors</span>'
                . '</div></a>';
        }
        echo '</div>';
    }

    // ------------------------------------------------------------------ commission chart
    $days    = (int) round((strtotime($to) - strtotime($from)) / 86400) + 1;
    $monthly = $days > 62;
    $fmt     = $monthly ? '%Y-%m' : '%Y-%m-%d';
    $series  = Capsule::table('tblaffiliateshistory')->whereBetween('date', [$from, $to])
        ->selectRaw("DATE_FORMAT(date, '$fmt') k, SUM(amount) s")->groupBy('k')->pluck('s', 'k')->all();
    $points  = [];
    if ($monthly) {
        for ($d = strtotime(date('Y-m-01', strtotime($from))); $d <= strtotime($to); $d = strtotime('+1 month', $d)) {
            $points[] = ['label' => date('M y', $d), 'tip' => date('F Y', $d), 'value' => (float) ($series[date('Y-m', $d)] ?? 0)];
        }
    } else {
        for ($d = strtotime($from); $d <= strtotime($to); $d = strtotime('+1 day', $d)) {
            $points[] = ['label' => date('d M', $d), 'tip' => date('D d M Y', $d), 'value' => (float) ($series[date('Y-m-d', $d)] ?? 0)];
        }
    }
    if (array_sum(array_column($points, 'value')) > 0) {
        echo el_bar_chart($points, 'Affiliate commission per ' . ($monthly ? 'month' : 'day'), 'Commission credited to affiliates, USD');
    }

    // ------------------------------------------------------------------ leaderboard table
    $th = function (string $k, string $label) use ($link, $rp, $sort, $showAll) {
        $url = el_url($link, $rp + ['sort' => $k, 'show' => $showAll ? 'all' : '']);
        return '<a href="' . el_e($url) . '" style="color:inherit;text-decoration:none' . ($sort === $k ? ';color:var(--el-blue)' : '') . '">'
            . el_e($label) . ($sort === $k ? ' <i class="fas fa-caret-down"></i>' : '') . '</a>';
    };
    echo '<div class="table-responsive"><table class="table table-striped table-condensed table-hover el-aff-table"><thead><tr>'
        . '<th style="width:44px">Rank</th><th>Affiliate</th><th>Rate</th>'
        . '<th class="text-right">' . $th('visitors', 'Visitors') . '</th>'
        . '<th class="text-right">' . $th('referrals', 'New refs') . '</th>'
        . '<th class="text-right">' . $th('active', 'Active / total') . '</th>'
        . '<th class="text-right">Conv.</th>'
        . '<th class="text-right">' . $th('revenue', 'Referral revenue') . '</th>'
        . '<th class="text-right">' . $th('commission', 'Commission') . '</th>'
        . '<th class="text-right">All-time comm.</th>'
        . '<th class="text-right">' . $th('balance', 'Balance') . '</th>'
        . '<th class="text-right">Withdrawn</th><th>Last commission</th><th></th></tr></thead><tbody>';
    if (!$rows) {
        echo '<tr><td colspan="14" class="text-center text-muted">No affiliates' . ($showAll ? '' : ' with activity') . '</td></tr>';
    }
    $n = 0;
    foreach ($rows as $r) {
        $n++;
        $rank = $n <= 3 && $r[$metric] > 0
            ? '<span class="el-rank el-rank-' . $n . '">' . $n . '</span>'
            : '<span class="el-rank">' . $n . '</span>';
        $conv = $r['visitors'] > 0 ? number_format($r['refs_total'] / $r['visitors'] * 100, 1) . '%' : '<span class="text-muted">-</span>';
        $bal  = el_money($r['balance']);
        if ($payout > 0 && $r['balance'] >= $payout) {
            $bal = el_label($bal, 'success') . ' <i class="fas fa-check-circle text-success" title="Over the ' . el_e(el_money($payout)) . ' payout threshold"></i>';
        }
        echo '<tr>'
            . '<td>' . $rank . '</td>'
            . '<td><a href="' . el_e(el_url($link, $rp + ['aff' => $r['id']])) . '"><b>' . el_e($r['name']) . '</b></a>'
            . ($r['cstatus'] && $r['cstatus'] !== 'Active' ? ' ' . el_label($r['cstatus'], 'default') : '')
            . '<br><small class="text-muted">' . el_e($r['email']) . ' &middot; since ' . el_e($r['since']) . '</small></td>'
            . '<td><small>' . $r['rate'] . '</small></td>'
            . '<td class="text-right">' . number_format($r['visitors']) . '</td>'
            . '<td class="text-right">' . ($r['refs_new'] ?: '<span class="text-muted">0</span>') . '</td>'
            . '<td class="text-right">' . $r['refs_active'] . ' / ' . $r['refs_total'] . '</td>'
            . '<td class="text-right">' . $conv . '</td>'
            . '<td class="text-right">' . el_money($r['revenue']) . '</td>'
            . '<td class="text-right"><b>' . el_money($r['comm']) . '</b></td>'
            . '<td class="text-right">' . el_money($r['comm_all']) . '</td>'
            . '<td class="text-right">' . $bal . '</td>'
            . '<td class="text-right">' . el_money($r['withdrawn']) . '</td>'
            . '<td><small>' . el_e($r['last'] ?: '-') . '</small></td>'
            . '<td style="white-space:nowrap"><a href="' . el_e(el_url($link, $rp + ['aff' => $r['id']])) . '" class="btn btn-default btn-xs">Details</a> '
            . '<a href="affiliates.php?action=edit&id=' . (int) $r['id'] . '" target="_blank" class="btn btn-default btn-xs" title="Open in WHMCS"><i class="fas fa-external-link-alt" style="margin:0"></i></a></td>'
            . '</tr>';
    }
    echo '</tbody></table></div>';
    echo '<p class="text-muted"><small>Commission = entries credited to the affiliate in the period. Referral revenue = paid invoice lines of referred services (by date paid, excl. tax). '
        . 'New refs = referred services registered in the period. Visitors, conversion, balance and withdrawn are all-time totals (WHMCS does not log visitors by date). '
        . 'Default commission: ' . el_e($data['defaultPct']) . '%' . ($payout > 0 ? ', payout threshold ' . el_money($payout) : '') . '.</small></p>';
}

/** Gather everything for the leaderboard and the detail view. */
function easylife_affiliates_data(string $from, string $to): array
{
    $f = $from . ' 00:00:00';
    $t = $to . ' 23:59:59';

    $defaultPct = rtrim(rtrim(number_format((float) Capsule::table('tblconfiguration')->where('setting', 'AffiliateEarningPercent')->value('value'), 2, '.', ''), '0'), '.');

    $affs = Capsule::table('tblaffiliates as a')
        ->leftJoin('tblclients as c', 'c.id', '=', 'a.clientid')
        ->get(['a.id', 'a.date', 'a.clientid as userid', 'a.visitors', 'a.paytype', 'a.payamount', 'a.onetime', 'a.balance', 'a.withdrawn',
               'c.firstname', 'c.lastname', 'c.companyname', 'c.email', 'c.status as cstatus']);

    // commission: in period and all time
    $commP = Capsule::table('tblaffiliateshistory')->whereBetween('date', [$from, $to])
        ->selectRaw('affiliateid, SUM(amount) s, COUNT(*) n')->groupBy('affiliateid')->get()->keyBy('affiliateid');
    $commA = Capsule::table('tblaffiliateshistory')
        ->selectRaw('affiliateid, SUM(amount) s, MAX(date) last')->groupBy('affiliateid')->get()->keyBy('affiliateid');

    // referred services
    $refs = Capsule::table('tblaffiliatesaccounts as x')
        ->leftJoin('tblhosting as h', 'h.id', '=', 'x.relid')
        ->leftJoin('tblproducts as p', 'p.id', '=', 'h.packageid')
        ->leftJoin('tblclients as c', 'c.id', '=', 'h.userid')
        ->get(['x.id as accid', 'x.affiliateid', 'x.relid', 'x.lastpaid', 'h.regdate', 'h.domainstatus', 'h.userid', 'h.domain',
               'h.billingcycle', 'h.amount', 'p.name as product', 'c.firstname', 'c.lastname', 'c.companyname']);

    // revenue of referred services in the period (paid invoices, by date paid)
    $revByRel = [];
    $relids   = $refs->pluck('relid')->filter()->unique()->values()->all();
    foreach (array_chunk($relids, 500) as $chunk) {
        $revByRel += Capsule::table('tblinvoiceitems as ii')
            ->join('tblinvoices as i', 'i.id', '=', 'ii.invoiceid')
            ->where('i.status', 'Paid')->whereBetween('i.datepaid', [$f, $t])
            ->where('ii.type', 'Hosting')->whereIn('ii.relid', $chunk)
            ->selectRaw('ii.relid, SUM(ii.amount) s')->groupBy('ii.relid')->pluck('s', 'relid')->all();
    }

    // pending (not yet cleared) commission
    $pending = Capsule::table('tblaffiliatespending as pd')
        ->join('tblaffiliatesaccounts as x', 'x.id', '=', 'pd.affaccid')
        ->selectRaw('x.affiliateid, SUM(pd.amount) s')->groupBy('x.affiliateid')->pluck('s', 'affiliateid')->all();

    $refsBy = [];
    foreach ($refs as $r) {
        $refsBy[$r->affiliateid][] = $r;
    }

    $rows = [];
    foreach ($affs as $a) {
        $list   = $refsBy[$a->id] ?? [];
        $new    = 0;
        $active = 0;
        $rev    = 0.0;
        foreach ($list as $r) {
            if ($r->regdate && $r->regdate >= $from && $r->regdate <= $to) {
                $new++;
            }
            if ($r->domainstatus === 'Active') {
                $active++;
            }
            $rev += (float) ($revByRel[$r->relid] ?? 0);
        }
        $name = trim(($a->firstname ?? '') . ' ' . ($a->lastname ?? ''));
        if (!empty($a->companyname)) {
            $name .= ' (' . $a->companyname . ')';
        }
        $rows[(int) $a->id] = [
            'id'          => (int) $a->id,
            'userid'      => (int) $a->userid,
            'name'        => $name !== '' ? $name : ('Client #' . (int) $a->userid),
            'email'       => (string) $a->email,
            'cstatus'     => (string) $a->cstatus,
            'since'       => $a->date ? date('d M Y', strtotime($a->date)) : '-',
            'rate'        => easylife_affiliates_rate($a, $defaultPct),
            'visitors'    => (int) $a->visitors,
            'refs_total'  => count($list),
            'refs_new'    => $new,
            'refs_active' => $active,
            'revenue'     => round($rev, 2),
            'comm'        => (float) ($commP[$a->id]->s ?? 0),
            'comm_n'      => (int) ($commP[$a->id]->n ?? 0),
            'comm_all'    => (float) ($commA[$a->id]->s ?? 0),
            'last'        => isset($commA[$a->id]) ? date('d M Y', strtotime($commA[$a->id]->last)) : '',
            'balance'     => (float) $a->balance,
            'withdrawn'   => (float) $a->withdrawn,
            'pending'     => (float) ($pending[$a->id] ?? 0),
        ];
    }

    return ['rows' => $rows, 'refs' => $refsBy, 'revByRel' => $revByRel, 'defaultPct' => $defaultPct];
}

/** Commission rate label for an affiliate (blank paytype = system default). */
function easylife_affiliates_rate($a, string $defaultPct): string
{
    $amt = rtrim(rtrim(number_format((float) $a->payamount, 2, '.', ''), '0'), '.');
    $pt  = strtolower((string) $a->paytype);
    if ($pt === 'percentage') {
        $txt = $amt . '%';
    } elseif ($pt === 'fixed' || $pt === 'fixedamount') {
        $txt = el_money($a->payamount) . ' fixed';
    } else {
        $txt = $defaultPct . '% <span class="text-muted">default</span>';
    }
    return $txt . ((int) $a->onetime ? ' <span class="text-muted">one-time</span>' : '');
}

function easylife_affiliates_fmt(string $metric, $v): string
{
    return in_array($metric, ['comm', 'revenue', 'balance'], true) ? el_money($v) : number_format((float) $v);
}

/** One affiliate: referred services, commission history, withdrawals. */
function easylife_affiliates_detail(string $link, array $rp, array $data, int $affId, string $from, string $to): void
{
    $r = $data['rows'][$affId] ?? null;
    echo '<p><a href="' . el_e(el_url($link, $rp)) . '" class="btn btn-default btn-sm">&laquo; Leaderboard</a> ';
    if (!$r) {
        echo '</p>' . el_alert('warning', 'Affiliate #' . $affId . ' not found.');
        return;
    }

    // rank by commission in the period (same order as the default leaderboard)
    $all = array_values($data['rows']);
    usort($all, function ($a, $b) {
        return [$b['comm'], $b['revenue'], $b['refs_new'], $b['visitors'], $a['id']] <=> [$a['comm'], $a['revenue'], $a['refs_new'], $a['visitors'], $b['id']];
    });
    $rank = array_search($affId, array_column($all, 'id'), true) + 1;

    echo '<strong style="margin-left:8px;font-size:14px">' . el_e($r['name']) . '</strong> '
        . '<span class="text-muted">' . el_e($r['email']) . ' &middot; affiliate #' . $r['id'] . ' since ' . el_e($r['since']) . ' &middot; rate ' . $r['rate'] . '</span> '
        . '<a href="clientssummary.php?userid=' . $r['userid'] . '" target="_blank" class="btn btn-default btn-xs" style="margin-left:6px">Client</a> '
        . '<a href="affiliates.php?action=edit&id=' . $r['id'] . '" target="_blank" class="btn btn-default btn-xs">Affiliate in WHMCS</a></p>';

    echo '<div class="el-cards">';
    echo el_card('Rank (commission)', $r['comm'] > 0 ? '#' . $rank : '-', 'of ' . count($all) . ' affiliates in period');
    echo el_card('Commission', el_money($r['comm']), $r['comm_n'] . ' credit(s) in period');
    echo el_card('Referral revenue', el_money($r['revenue']), 'paid in period');
    echo el_card('Referrals', $r['refs_active'] . ' / ' . $r['refs_total'], 'active / total, ' . $r['refs_new'] . ' new in period');
    echo el_card('Visitors', number_format($r['visitors']), $r['visitors'] ? number_format($r['refs_total'] / $r['visitors'] * 100, 1) . '% converted' : '');
    echo el_card('Balance', el_money($r['balance']), $r['pending'] > 0 ? el_money($r['pending']) . ' pending' : '');
    echo el_card('Withdrawn', el_money($r['withdrawn']), 'all-time commission ' . el_money($r['comm_all']));
    echo '</div>';

    // referred services
    $refs     = $data['refs'][$affId] ?? [];
    $commAcc  = Capsule::table('tblaffiliateshistory')->where('affiliateid', $affId)
        ->selectRaw('affaccid, SUM(amount) s')->groupBy('affaccid')->pluck('s', 'affaccid')->all();
    echo '<div class="panel panel-default"><div class="panel-heading"><strong>Referred services</strong> <small class="text-muted">' . count($refs) . ' total</small></div>'
        . '<div class="table-responsive"><table class="table table-striped table-condensed table-hover"><thead><tr><th>Service</th><th>Client</th><th>Product</th><th>Signed up</th><th>Status</th>'
        . '<th>Billing</th><th class="text-right">Recurring</th><th class="text-right">Revenue in period</th><th class="text-right">Commission (all time)</th><th>Last commission</th></tr></thead><tbody>';
    if (!$refs) {
        echo '<tr><td colspan="10" class="text-center text-muted">No referred services yet</td></tr>';
    }
    usort($refs, function ($a, $b) {
        return strcmp((string) $b->regdate, (string) $a->regdate);
    });
    $stCls = ['Active' => 'success', 'Suspended' => 'warning', 'Pending' => 'info', 'Terminated' => 'danger', 'Cancelled' => 'default', 'Fraud' => 'danger'];
    foreach ($refs as $s) {
        $client = $s->userid
            ? '<a href="clientssummary.php?userid=' . (int) $s->userid . '" target="_blank">' . el_e(el_client_name($s)) . '</a>'
            : '<span class="text-muted">-</span>';
        $svc = $s->userid
            ? '<a href="clientsservices.php?userid=' . (int) $s->userid . '&id=' . (int) $s->relid . '" target="_blank">#' . (int) $s->relid . '</a>'
            : '#' . (int) $s->relid . ' <span class="text-muted">(deleted)</span>';
        $lp = (string) $s->lastpaid;
        echo '<tr><td>' . $svc . ($s->domain ? '<br><small class="text-muted">' . el_e($s->domain) . '</small>' : '') . '</td>'
            . '<td>' . $client . '</td><td>' . el_e($s->product ?: '-') . '</td>'
            . '<td><small>' . el_e($s->regdate ?: '-') . '</small></td>'
            . '<td>' . ($s->domainstatus ? el_label($s->domainstatus, $stCls[$s->domainstatus] ?? 'default') : '-') . '</td>'
            . '<td><small>' . el_e($s->billingcycle ?: '-') . '</small></td>'
            . '<td class="text-right">' . ($s->amount !== null ? el_money($s->amount) : '-') . '</td>'
            . '<td class="text-right">' . el_money($data['revByRel'][$s->relid] ?? 0) . '</td>'
            . '<td class="text-right"><b>' . el_money($commAcc[$s->accid] ?? 0) . '</b></td>'
            . '<td><small>' . el_e($lp && $lp !== '0000-00-00' ? $lp : '-') . '</small></td></tr>';
    }
    echo '</tbody></table></div></div>';

    echo '<div class="row"><div class="col-md-7">';
    // commission history in the period
    $hist = Capsule::table('tblaffiliateshistory as hh')
        ->leftJoin('tblaffiliatesaccounts as x', 'x.id', '=', 'hh.affaccid')
        ->leftJoin('tblinvoices as i', 'i.id', '=', 'hh.invoice_id')
        ->where('hh.affiliateid', $affId)->whereBetween('hh.date', [$from, $to])
        ->orderByDesc('hh.date')->orderByDesc('hh.id')
        ->get(['hh.id', 'hh.date', 'hh.invoice_id', 'hh.description', 'hh.amount', 'x.relid', 'i.total as itotal', 'i.status as istatus']);
    echo '<div class="panel panel-default"><div class="panel-heading"><strong>Commission history</strong> <small class="text-muted">in period</small></div>'
        . '<div class="table-responsive"><table class="table table-striped table-condensed table-hover"><thead><tr><th>Date</th><th>Invoice</th><th>Service</th><th>Note</th><th class="text-right">Invoice total</th><th class="text-right">Commission</th></tr></thead><tbody>';
    if (!count($hist)) {
        echo '<tr><td colspan="6" class="text-center text-muted">No commission in this period</td></tr>';
    }
    $tot = 0.0;
    foreach ($hist as $h) {
        $tot += (float) $h->amount;
        echo '<tr><td><small>' . el_e($h->date) . '</small></td>'
            . '<td>' . ($h->invoice_id ? '<a href="invoices.php?action=edit&id=' . (int) $h->invoice_id . '" target="_blank">#' . (int) $h->invoice_id . '</a>' : '-') . '</td>'
            . '<td>' . ($h->relid ? '#' . (int) $h->relid : '-') . '</td>'
            . '<td><small>' . el_e($h->description ?: '') . '</small></td>'
            . '<td class="text-right">' . ($h->itotal !== null ? el_money($h->itotal) : '-') . '</td>'
            . '<td class="text-right"><b>' . el_money($h->amount) . '</b></td></tr>';
    }
    if (count($hist)) {
        echo '<tr><th colspan="5">Total</th><th class="text-right">' . el_money($tot) . '</th></tr>';
    }
    echo '</tbody></table></div></div>';
    echo '</div><div class="col-md-5">';

    // withdrawals (all time)
    $wd = Capsule::table('tblaffiliateswithdrawals')->where('affiliateid', $affId)->orderByDesc('date')->get(['date', 'amount']);
    echo '<div class="panel panel-default"><div class="panel-heading"><strong>Withdrawals</strong> <small class="text-muted">all time</small></div>'
        . '<table class="table table-striped table-condensed"><thead><tr><th>Date</th><th class="text-right">Amount</th></tr></thead><tbody>';
    if (!count($wd)) {
        echo '<tr><td colspan="2" class="text-center text-muted">No withdrawals yet</td></tr>';
    }
    foreach ($wd as $w) {
        echo '<tr><td><small>' . el_e($w->date) . '</small></td><td class="text-right">' . el_money($w->amount) . '</td></tr>';
    }
    echo '</tbody></table></div>';
    echo '</div></div>';
}
