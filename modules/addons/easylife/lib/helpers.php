<?php
/**
 * Small helpers shared by all EasyLife features.
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

/** HTML-escape. */
function el_e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

/** Build a URL: el_url('addonmodules.php?module=easylife', ['a' => 1]). Empty values are dropped. */
function el_url(string $base, array $params = []): string
{
    $params = array_filter($params, function ($v) {
        return $v !== null && $v !== '';
    });
    return $params ? $base . '&' . http_build_query($params) : $base;
}

/** Bootstrap alert box. */
function el_alert(string $type, string $msg): string
{
    return '<div class="alert alert-' . el_e($type) . '">' . el_e($msg) . '</div>';
}

/** Bootstrap label. */
function el_label(string $text, string $type = 'default'): string
{
    return '<span class="label label-' . el_e($type) . '">' . el_e($text) . '</span>';
}

/** Hidden CSRF token input for POST forms (validated with el_check_token()). */
function el_token_field(): string
{
    return generate_token('form');
}

/** Validate the CSRF token of a POST request (WHMCS stops the request if invalid). */
function el_check_token(): void
{
    check_token('WHMCS.admin.default');
}

/** Pretty-print a JSON string (clean decimals). Non-JSON is returned as is. */
function el_pretty_json(?string $json): string
{
    if ($json === null || $json === '') {
        return '';
    }
    $data = json_decode($json, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return $json;
    }
    $old = ini_get('serialize_precision');
    ini_set('serialize_precision', '-1');
    $out = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    ini_set('serialize_precision', $old);
    return $out;
}

/** Simple pager. */
function el_pager(string $baseUrl, int $page, int $pages): string
{
    if ($pages <= 1) {
        return '';
    }
    $html = '<ul class="pagination" style="margin:0">';
    $from = max(1, $page - 3);
    $to   = min($pages, $page + 3);
    if ($page > 1) {
        $html .= '<li><a href="' . el_e($baseUrl . '&page=' . ($page - 1)) . '">&laquo;</a></li>';
    }
    for ($i = $from; $i <= $to; $i++) {
        $html .= '<li class="' . ($i === $page ? 'active' : '') . '"><a href="' . el_e($baseUrl . '&page=' . $i) . '">' . $i . '</a></li>';
    }
    if ($page < $pages) {
        $html .= '<li><a href="' . el_e($baseUrl . '&page=' . ($page + 1)) . '">&raquo;</a></li>';
    }
    return $html . '</ul>';
}

// ---------------------------------------------------------------------------
// Change log with backup (used for Restore of bulk actions)
// ---------------------------------------------------------------------------

const EL_LOG_TABLE = 'mod_easylife_log';

function el_log_ensure_table(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $schema = \WHMCS\Database\Capsule::schema();
    if (!$schema->hasTable(EL_LOG_TABLE)) {
        $schema->create(EL_LOG_TABLE, function ($t) {
            $t->increments('id');
            $t->string('feature', 50)->index();
            $t->string('action', 50);
            $t->integer('admin_id')->nullable();
            $t->text('summary')->nullable();
            $t->integer('affected')->default(0);
            $t->longText('data')->nullable();          // JSON backup of rows BEFORE the change
            $t->dateTime('created_at')->nullable();
            $t->dateTime('restored_at')->nullable();
            $t->integer('restored_by')->nullable();
        });
    }
    $done = true;
}

/** Save a log entry with a backup of the rows before the change. Returns the log id. */
function el_log_add(string $feature, string $action, string $summary, array $backupRows): int
{
    el_log_ensure_table();
    $id = \WHMCS\Database\Capsule::table(EL_LOG_TABLE)->insertGetId([
        'feature'    => $feature,
        'action'     => $action,
        'admin_id'   => (int) ($_SESSION['adminid'] ?? 0),
        'summary'    => $summary,
        'affected'   => count($backupRows),
        'data'       => json_encode(array_values($backupRows), JSON_UNESCAPED_UNICODE),
        'created_at' => date('Y-m-d H:i:s'),
    ]);
    logActivity('EasyLife: ' . $summary . " (log #$id)");
    return (int) $id;
}

/** Admin username by id (cached). */
function el_admin_name(?int $id): string
{
    static $cache = [];
    if (!$id) {
        return '-';
    }
    if (!isset($cache[$id])) {
        $cache[$id] = (string) \WHMCS\Database\Capsule::table('tbladmins')->where('id', $id)->value('username') ?: ('#' . $id);
    }
    return $cache[$id];
}

// ---------------------------------------------------------------------------
// Reports: money, dates, links, chart
// ---------------------------------------------------------------------------

function el_money($v): string
{
    $v = (float) $v;
    return ($v < 0 ? '-$' : '$') . number_format(abs($v), 2);
}

/** Percent change vs previous value, as a coloured label. */
function el_change(float $now, float $prev): string
{
    if ($prev == 0.0) {
        return $now > 0 ? '<span class="text-muted">new</span>' : '';
    }
    $pct = ($now - $prev) / abs($prev) * 100;
    $cls = $pct >= 0 ? 'text-success' : 'text-danger';
    return '<span class="' . $cls . '">' . ($pct >= 0 ? '&#9650; ' : '&#9660; ') . number_format(abs($pct), 1) . '%</span>';
}

/**
 * Date range from GET: ?range=this_month|last_month|7d|30d|90d|this_year|last_year|custom&from=&to=
 * Returns [from Y-m-d, to Y-m-d, key].
 */
function el_range(string $default = 'this_month', bool $future = false, bool $allowAll = false): array
{
    $key   = (string) ($_GET['range'] ?? $default);
    $today = date('Y-m-d');
    $map   = $future ? [
        '7d'  => [$today, date('Y-m-d', strtotime('+7 days'))],
        '30d' => [$today, date('Y-m-d', strtotime('+30 days'))],
        '60d' => [$today, date('Y-m-d', strtotime('+60 days'))],
        '90d' => [$today, date('Y-m-d', strtotime('+90 days'))],
        'next_month' => [date('Y-m-01', strtotime('first day of next month')), date('Y-m-t', strtotime('first day of next month'))],
    ] : [
        'today'      => [$today, $today],
        '7d'         => [date('Y-m-d', strtotime('-6 days')), $today],
        '30d'        => [date('Y-m-d', strtotime('-29 days')), $today],
        '90d'        => [date('Y-m-d', strtotime('-89 days')), $today],
        'this_month' => [date('Y-m-01'), $today],
        'last_month' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('first day of last month'))],
        'this_year'  => [date('Y-01-01'), $today],
        'last_year'  => [date('Y-01-01', strtotime('-1 year')), date('Y-12-31', strtotime('-1 year'))],
    ];
    if ($allowAll && !$future) {
        // 'all' = everything up to today; the feature may narrow the start date to its first record
        $map['all'] = ['2000-01-01', $today];
    }
    if ($key === 'custom') {
        $from = (string) ($_GET['from'] ?? '');
        $to   = (string) ($_GET['to'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            return $from <= $to ? [$from, $to, 'custom'] : [$to, $from, 'custom'];
        }
        $key = $default;
    }
    if (!isset($map[$key])) {
        $key = $default;
    }
    return [$map[$key][0], $map[$key][1], $key];
}

/** Range picker form (one row, above the report). $hidden = extra GET params to keep. */
function el_range_form(string $feature, array $range, array $hidden = [], bool $future = false, string $extraHtml = '', bool $allowAll = false): string
{
    [$from, $to, $key] = $range;
    $opts = $future
        ? ['7d' => 'Next 7 days', '30d' => 'Next 30 days', '60d' => 'Next 60 days', '90d' => 'Next 90 days', 'next_month' => 'Next month', 'custom' => 'Custom']
        : ['today' => 'Today', '7d' => 'Last 7 days', '30d' => 'Last 30 days', 'this_month' => 'This month', 'last_month' => 'Last month',
           '90d' => 'Last 90 days', 'this_year' => 'This year', 'last_year' => 'Last year', 'custom' => 'Custom'];
    if ($allowAll && !$future) {
        $opts = ['all' => 'All time'] + $opts;
    }
    $h = '<form method="get" action="addonmodules.php" class="el-filter" style="margin-bottom:15px">'
        . '<input type="hidden" name="module" value="easylife"><input type="hidden" name="feature" value="' . el_e($feature) . '">';
    foreach ($hidden as $k => $v) {
        $h .= '<input type="hidden" name="' . el_e($k) . '" value="' . el_e($v) . '">';
    }
    $h .= '<select name="range" class="form-control input-sm" onchange="this.form.querySelector(\'.el-custom\').style.display = this.value === \'custom\' ? \'inline\' : \'none\'">';
    foreach ($opts as $v => $t) {
        $h .= '<option value="' . $v . '"' . ($key === $v ? ' selected' : '') . '>' . $t . '</option>';
    }
    $h .= '</select><span class="el-custom" style="display:' . ($key === 'custom' ? 'inline' : 'none') . '">'
        . '<input type="date" name="from" value="' . el_e($from) . '" class="form-control input-sm"> to '
        . '<input type="date" name="to" value="' . el_e($to) . '" class="form-control input-sm"></span>'
        . $extraHtml
        . ' <button class="btn btn-primary btn-sm">Apply</button>'
        . ' <span class="text-muted" style="margin-left:8px">' . el_e(date('d M Y', strtotime($from))) . ' &ndash; ' . el_e(date('d M Y', strtotime($to))) . '</span>'
        . '</form>';
    return $h;
}

function el_client_name($r): string
{
    $name = trim(($r->firstname ?? '') . ' ' . ($r->lastname ?? ''));
    if (!empty($r->companyname)) {
        $name .= ' (' . $r->companyname . ')';
    }
    return $name !== '' ? $name : ('#' . ($r->userid ?? ''));
}

function el_client_link($r): string
{
    return '<a href="clientssummary.php?userid=' . (int) $r->userid . '" target="_blank">' . el_e(el_client_name($r)) . '</a>';
}

/** Stat card. */
function el_card(string $title, string $value, string $sub = '', string $href = ''): string
{
    $inner = '<div class="t">' . el_e($title) . ($href !== '' ? '<i class="fas fa-arrow-right el-go"></i>' : '') . '</div><div class="n">' . $value . '</div>'
        . ($sub !== '' ? '<div class="d">' . $sub . '</div>' : '');
    return $href !== ''
        ? '<a class="el-card el-card-link" href="' . el_e($href) . '">' . $inner . '</a>'
        : '<div class="el-card">' . $inner . '</div>';
}

/**
 * Single-series bar chart (inline SVG) with hover tooltip.
 * $points = [['label' => '01 Nov', 'tip' => 'Sat 01 Nov 2026', 'value' => 123.4], ...]
 */
function el_bar_chart(array $points, string $title, string $subtitle = ''): string
{
    static $n = 0;
    $n++;
    $id    = 'elchart' . $n;
    $W     = 1300;
    $H     = 230;
    $padL  = 56;
    $padR  = 10;
    $padT  = 12;
    $padB  = 28;
    $plotW = $W - $padL - $padR;
    $plotH = $H - $padT - $padB;

    $max = 0.0;
    foreach ($points as $p) {
        $max = max($max, (float) $p['value']);
    }
    // nice y max + 4 ticks
    $step = $max > 0 ? pow(10, floor(log10($max / 4))) : 1;
    foreach ([1, 2, 2.5, 5, 10] as $m) {
        if ($max / ($step * $m) <= 4) {
            $step *= $m;
            break;
        }
    }
    $yMax = max($step * 4, $step * ceil($max / $step));

    $count = max(1, count($points));
    $slot  = $plotW / $count;
    $gap   = 2;
    $barW  = max(1, min(28, $slot - $gap));
    $every = (int) ceil($count / 12);   // max ~12 x labels

    $svg = '<svg viewBox="0 0 ' . $W . ' ' . $H . '" width="100%" role="img" aria-label="' . el_e($title) . '" style="display:block;font-family:inherit">';
    for ($v = 0; $v <= $yMax + 0.0001; $v += $step) {
        $y = $padT + $plotH - ($v / $yMax) * $plotH;
        $svg .= '<line x1="' . $padL . '" x2="' . ($W - $padR) . '" y1="' . round($y, 1) . '" y2="' . round($y, 1) . '" stroke="#e6e6e6" stroke-width="1"/>';
        $svg .= '<text x="' . ($padL - 6) . '" y="' . round($y + 4, 1) . '" text-anchor="end" font-size="12" fill="#666666">$' . number_format($v, $v < 10 && $step < 1 ? 1 : 0) . '</text>';
    }
    $i = 0;
    foreach ($points as $p) {
        $v  = max(0.0, (float) $p['value']);
        $h  = $yMax > 0 ? ($v / $yMax) * $plotH : 0;
        $x  = $padL + $i * $slot + ($slot - $barW) / 2;
        $y  = $padT + $plotH - $h;
        $r  = min(4, $barW / 2, $h);
        $tip = el_e(($p['tip'] ?? $p['label']) . ': ' . el_money($p['value']));
        if ($h > 0) {
            // rounded top, square bottom (anchored to the baseline)
            $d = sprintf('M%.1f,%.1f V%.1f Q%.1f,%.1f %.1f,%.1f H%.1f Q%.1f,%.1f %.1f,%.1f V%.1f Z',
                $x, $padT + $plotH, $y + $r, $x, $y, $x + $r, $y, $x + $barW - $r, $x + $barW, $y, $x + $barW, $y + $r, $padT + $plotH);
            $svg .= '<path d="' . $d . '" fill="#257de0" class="el-bar"/>';
        }
        // bigger invisible hit target for the tooltip
        $svg .= '<rect x="' . round($padL + $i * $slot, 1) . '" y="' . $padT . '" width="' . round($slot, 1) . '" height="' . $plotH . '" fill="transparent" data-tip="' . $tip . '"/>';
        if ($i % $every === 0) {
            $svg .= '<text x="' . round($x + $barW / 2, 1) . '" y="' . ($H - 8) . '" text-anchor="middle" font-size="12" fill="#666666">' . el_e($p['label']) . '</text>';
        }
        $i++;
    }
    $svg .= '<line x1="' . $padL . '" x2="' . ($W - $padR) . '" y1="' . ($padT + $plotH) . '" y2="' . ($padT + $plotH) . '" stroke="#bdbdbd" stroke-width="1"/>';
    $svg .= '</svg>';

    return '<div class="panel panel-default"><div class="panel-body" style="position:relative" id="' . $id . '">'
        . '<div style="font-weight:600;color:#191919">' . el_e($title) . '</div>'
        . ($subtitle !== '' ? '<div style="color:#666666;font-size:12px;margin-bottom:6px">' . el_e($subtitle) . '</div>' : '')
        . ($points ? $svg : '<p class="text-muted">No data for this period.</p>')
        . '<div class="el-tip" style="display:none;position:absolute;pointer-events:none;background:#191919;color:#efefef;font-size:12px;padding:4px 8px;border-radius:4px;white-space:nowrap;z-index:5"></div>'
        . '</div></div>'
        . '<script>(function(){var box=document.getElementById("' . $id . '"),tip=box.querySelector(".el-tip");'
        . 'box.querySelectorAll("rect[data-tip]").forEach(function(r){'
        . 'r.addEventListener("mousemove",function(e){var b=box.getBoundingClientRect();tip.textContent=r.getAttribute("data-tip");tip.style.display="block";'
        . 'var x=e.clientX-b.left+12;if(x+tip.offsetWidth>b.width)x=e.clientX-b.left-tip.offsetWidth-12;tip.style.left=x+"px";tip.style.top=(e.clientY-b.top-30)+"px";});'
        . 'r.addEventListener("mouseleave",function(){tip.style.display="none";});});})();</script>';
}

/**
 * Admin invoice view-mode URL (relative to the admin dir), e.g.
 * index.php?rp=/360degree/billing/invoice/2534
 */
function el_invoice_url(int $id): string
{
    $admin = class_exists('App') ? trim((string) App::get_admin_folder_name(), '/') : 'admin';
    return 'index.php?rp=/' . rawurlencode($admin) . '/billing/invoice/' . $id;
}
