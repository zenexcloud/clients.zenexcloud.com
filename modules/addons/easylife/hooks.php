<?php
/**
 * EasyLife client-area hooks.
 *
 * Affiliate leaderboard on affiliates.php (logged-in clients only):
 * top 10 affiliates by commission, "This month" and "All time" tabs.
 * Names are masked (first name + last initial); no emails or client ids are shown.
 */

use WHMCS\Database\Capsule;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

add_hook('ClientAreaFooterOutput', 1, function (array $vars) {
    $page = (string) ($vars['templatefile'] ?? '');
    if (!in_array($page, ['affiliates', 'affiliatessignup'], true)) {
        return '';
    }
    $uid = (int) ($_SESSION['uid'] ?? 0);
    if ($uid <= 0) {
        return '';     // only logged-in clients see the leaderboard
    }
    if (Capsule::table('tblconfiguration')->where('setting', 'AffiliateEnabled')->value('value') !== 'on') {
        return '';
    }
    try {
        return easylife_client_aff_leaderboard($uid);
    } catch (\Throwable $e) {
        logActivity('EasyLife affiliate leaderboard error: ' . $e->getMessage());
        return '';
    }
});

/** Ranked rows for a period ($from = null means all time). */
function easylife_client_aff_rank(?string $from): array
{
    $comm = Capsule::table('tblaffiliateshistory')
        ->when($from !== null, function ($q) use ($from) {
            $q->where('date', '>=', $from);
        })
        ->selectRaw('affiliateid, SUM(amount) s')->groupBy('affiliateid')->pluck('s', 'affiliateid')->all();

    $refs = Capsule::table('tblaffiliatesaccounts as x')
        ->join('tblhosting as h', 'h.id', '=', 'x.relid')
        ->when($from !== null, function ($q) use ($from) {
            $q->where('h.regdate', '>=', $from);
        })
        ->selectRaw('x.affiliateid, COUNT(*) n')->groupBy('x.affiliateid')->pluck('n', 'affiliateid')->all();

    $ids = array_unique(array_merge(array_keys($comm), array_keys($refs)));
    if (!$ids) {
        return [];
    }
    $affs = Capsule::table('tblaffiliates as a')
        ->join('tblclients as c', 'c.id', '=', 'a.clientid')
        ->whereIn('a.id', $ids)
        ->get(['a.id', 'a.clientid', 'c.firstname', 'c.lastname']);

    $rows = [];
    foreach ($affs as $a) {
        $c = round((float) ($comm[$a->id] ?? 0), 2);
        $n = (int) ($refs[$a->id] ?? 0);
        if ($c <= 0 && $n <= 0) {
            continue;
        }
        $rows[] = ['aff' => (int) $a->id, 'uid' => (int) $a->clientid, 'name' => easylife_client_aff_mask($a->firstname, $a->lastname), 'comm' => $c, 'refs' => $n];
    }
    usort($rows, function ($x, $y) {
        return [$y['comm'], $y['refs'], $x['aff']] <=> [$x['comm'], $x['refs'], $y['aff']];
    });
    foreach ($rows as $i => &$r) {
        $r['rank'] = $i + 1;
    }
    return $rows;
}

/** "Saiful Islam Suny" + "Suny" -> "Saiful S." (privacy: no full names, emails or ids). */
function easylife_client_aff_mask(?string $first, ?string $last): string
{
    $first = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $first)));
    $parts = $first !== '' ? explode(' ', $first) : [];
    // skip prefixes like "Md." / "Md" / "Mr." so the shown name is the real first name
    while (count($parts) > 1 && preg_match('/^(md|mr|mrs|ms|mst|dr|sk|engr)\.?$/i', $parts[0])) {
        array_shift($parts);
    }
    $name = $parts[0] ?? '';
    if (function_exists('mb_strlen') && mb_strlen($name) > 18) {
        $name = mb_substr($name, 0, 18);
    }
    $last = trim(strip_tags((string) $last));
    $ini  = preg_match('/^\p{L}/u', $last) ? mb_strtoupper(mb_substr($last, 0, 1)) . '.' : '';
    if ($name === '') {
        return 'Affiliate';
    }
    return mb_convert_case($name, MB_CASE_TITLE) . ($ini !== '' ? ' ' . $ini : '');
}

function easylife_client_aff_leaderboard(int $uid): string
{
    $e = function ($v) {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    };
    $money = function ($v) {
        return '$' . number_format((float) $v, 2);
    };
    $periods = [
        'month' => ['This month', easylife_client_aff_rank(date('Y-m-01'))],
        'all'   => ['All time', easylife_client_aff_rank(null)],
    ];
    $meIsAff = (bool) Capsule::table('tblaffiliates')->where('clientid', $uid)->value('id');

    $tabs  = '';
    $lists = '';
    foreach ($periods as $key => [$label, $rows]) {
        $on    = $key === 'all';
        $tabs .= '<button type="button" class="zx-lb-tab' . ($on ? ' is-on' : '') . '" data-zx-lb="' . $key . '">' . $e($label) . '</button>';

        $mine = null;
        foreach ($rows as $r) {
            if ($r['uid'] === $uid) {
                $mine = $r;
                break;
            }
        }
        $body = '';
        if (!$rows) {
            $body = '<div class="zx-lb-empty">No commissions yet ' . ($key === 'month' ? 'this month' : '') . ' &mdash; be the first on the board!</div>';
        } else {
            foreach (array_slice($rows, 0, 10) as $r) {
                $body .= easylife_client_aff_row($r, $uid, $e, $money);
            }
            if ($mine && $mine['rank'] > 10) {
                $body .= '<div class="zx-lb-gap">&middot;&middot;&middot;</div>' . easylife_client_aff_row($mine, $uid, $e, $money);
            }
        }
        $note = $mine
            ? 'Your rank: <b>#' . $mine['rank'] . '</b> of ' . count($rows)
            : ($meIsAff ? 'You are not on the board yet &mdash; share your referral link to join.' : 'Activate your affiliate account to join the board.');
        $lists .= '<div class="zx-lb-list" data-zx-lb-list="' . $key . '"' . ($on ? '' : ' hidden') . '>'
            . '<div class="zx-lb-row zx-lb-head"><span>Rank</span><span>Affiliate</span><span class="r">Referrals</span><span class="r">Earned</span></div>'
            . $body . '<div class="zx-lb-note">' . $note . '</div></div>';
    }

    $css = <<<'CSS'
.zx-aff-lb .section-header{gap:12px;flex-wrap:wrap}
.zx-aff-lb .section-title{display:flex;align-items:center}
.zx-aff-lb .zx-lb-ico{color:#f5b400;margin-right:8px;flex:none}
.zx-lb-crown{color:#f5b400;margin-left:6px;vertical-align:-2px}
.zx-lb-tabs{display:inline-flex;padding:3px;border-radius:999px;background:var(--gray-faded,#f2f4f7);border:1px solid var(--ui-block-divider-color,#eaecf0)}
.lagom-dark-mode .zx-lb-tabs{background:var(--zx-surface-2,#062638)}
.zx-lb-tab{border:0;background:transparent;color:var(--text-lighter-color,#667085);font-size:13px;font-weight:600;padding:5px 14px;border-radius:999px;cursor:pointer;line-height:1.4}
.zx-lb-tab.is-on{background:var(--brand-primary,#007aa9);color:#fff}
.zx-lb-card{background:var(--ui-block-bg,#fff);border:1px solid var(--ui-block-divider-color,#eaecf0);border-radius:var(--border-radius-lg,8px);overflow:hidden}
.zx-lb-row{display:grid;grid-template-columns:64px minmax(0,1fr) 90px 110px;align-items:center;gap:8px;padding:11px 18px;border-top:1px solid var(--ui-block-divider-color,#eaecf0);color:var(--text-body-color,#344054)}
.zx-lb-row .r{text-align:right;font-variant-numeric:tabular-nums}
.zx-lb-head{border-top:0;font-size:11.5px;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--text-lighter-color,#667085);padding-top:10px;padding-bottom:10px}
.zx-lb-name{font-weight:600;color:var(--text-heading-color,#101828);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.zx-lb-earn{font-weight:700;color:var(--text-heading-color,#101828)}
.zx-lb-rank{display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:50%;font-weight:700;font-size:13px;background:var(--gray-faded,#f2f4f7);color:var(--text-lighter-color,#667085)}
.lagom-dark-mode .zx-lb-rank{background:var(--zx-surface-2,#062638)}
.zx-lb-row.is-1 .zx-lb-rank{background:linear-gradient(135deg,#ffd84d,#f5a300);color:#5a3a00}
.zx-lb-row.is-2 .zx-lb-rank{background:linear-gradient(135deg,#e4e7ec,#a9b1bd);color:#2b3340}
.zx-lb-row.is-3 .zx-lb-rank{background:linear-gradient(135deg,#f1b27d,#c47a3a);color:#4a2508}
.zx-lb-row.is-me{background:rgba(0,157,217,.10);box-shadow:inset 3px 0 0 var(--brand-primary,#007aa9)}
.zx-lb-you{display:inline-block;margin-left:8px;font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;padding:1px 7px;border-radius:999px;background:var(--brand-primary,#007aa9);color:#fff;vertical-align:1px}
.zx-lb-gap{text-align:center;color:var(--text-lighter-color,#98a2b3);border-top:1px solid var(--ui-block-divider-color,#eaecf0);padding:2px 0;letter-spacing:4px}
.zx-lb-empty{padding:26px 18px;text-align:center;color:var(--text-lighter-color,#667085);border-top:1px solid var(--ui-block-divider-color,#eaecf0)}
.zx-lb-note{padding:10px 18px;font-size:12.5px;color:var(--text-lighter-color,#667085);border-top:1px solid var(--ui-block-divider-color,#eaecf0)}
.zx-lb-note b{color:var(--text-heading-color,#101828)}
@media (max-width:575px){.zx-lb-row{grid-template-columns:44px minmax(0,1fr) 62px 84px;padding:10px 12px;font-size:13px}}
CSS;

    $js = <<<'JS'
(function(){
  var lb=document.getElementById('zxAffLb'); if(!lb) return;
  var ref=document.getElementById('referralLink'), anchor=ref&&ref.closest('.section');
  if(anchor){ anchor.parentNode.insertBefore(lb, anchor.nextSibling); }
  else {
    var host=document.querySelector('.main-body > .container')||document.querySelector('.main-content')||document.querySelector('#main-body .container');
    if(host){ host.appendChild(lb); } else { return; }
  }
  lb.style.display='';
  lb.querySelectorAll('[data-zx-lb]').forEach(function(b){
    b.addEventListener('click',function(){
      var k=b.getAttribute('data-zx-lb');
      lb.querySelectorAll('[data-zx-lb]').forEach(function(x){x.classList.toggle('is-on',x===b);});
      lb.querySelectorAll('[data-zx-lb-list]').forEach(function(l){l.hidden=l.getAttribute('data-zx-lb-list')!==k;});
    });
  });
})();
JS;

    return '<style>' . $css . '</style>'
        . '<div class="section zx-aff-lb" id="zxAffLb" style="display:none">'
        . '<div class="section-header d-flex space-between align-center m-b-2x">'
        . '<h5 class="section-title m-b-0"><svg class="zx-lb-ico" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>Top 10 Affiliates</h5>'
        . '<div class="zx-lb-tabs" role="tablist">' . $tabs . '</div></div>'
        . '<div class="section-body"><div class="zx-lb-card">' . $lists . '</div></div></div>'
        . '<script>' . $js . '</script>';
}

function easylife_client_aff_row(array $r, int $uid, callable $e, callable $money): string
{
    $me  = $r['uid'] === $uid;
    $cls = 'zx-lb-row' . ($r['rank'] <= 3 ? ' is-' . $r['rank'] : '') . ($me ? ' is-me' : '');
    return '<div class="' . $cls . '">'
        . '<span><span class="zx-lb-rank">' . $r['rank'] . '</span></span>'
        . '<span class="zx-lb-name">' . $e($r['name']) . ($r['rank'] === 1 ? '<svg class="zx-lb-crown" viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-label="Top affiliate"><path d="M2.5 7.5l4.8 3.6L12 4l4.7 7.1 4.8-3.6-2 11H4.5z"/></svg>' : '') . ($me ? '<span class="zx-lb-you">You</span>' : '') . '</span>'
        . '<span class="r">' . (int) $r['refs'] . '</span>'
        . '<span class="r zx-lb-earn">' . $money($r['comm']) . '</span>'
        . '</div>';
}
