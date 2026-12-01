<?php
/**
 * EasyLife feature: Promo Codes
 * Search promo codes (tblpromotions), then bulk update or bulk delete them.
 * Every bulk change saves a backup of the old rows first, and can be restored from the History tab.
 */

use WHMCS\Database\Capsule;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

const EL_PROMO_TYPES  = ['Percentage', 'Fixed Amount', 'Price Override', 'Free Setup'];
const EL_PROMO_CYCLES = ['One Time', 'Monthly', 'Quarterly', 'Semi-Annually', 'Annually', 'Biennially', 'Triennially'];
const EL_PROMO_FILTER_KEYS = ['codes', 'value', 'status', 'exp_from', 'exp_to', 'product', 'used'];

function easylife_promo_codes_render(array $vars, string $link): void
{
    $sub = ($_GET['sub'] ?? '') === 'history' ? 'history' : 'list';

    echo '<ul class="nav nav-pills" style="margin-bottom:12px">'
        . '<li class="' . ($sub === 'list' ? 'active' : '') . '"><a href="' . el_e($link) . '">Search &amp; Bulk Edit</a></li>'
        . '<li class="' . ($sub === 'history' ? 'active' : '') . '"><a href="' . el_e($link . '&sub=history') . '">History / Restore</a></li>'
        . '</ul>';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['el_action'] ?? '') !== '') {
        el_check_token();
        easylife_promo_handle_post();
    }

    if ($sub === 'history') {
        easylife_promo_history($link);
        return;
    }
    easylife_promo_list($link);
}

// ===========================================================================
// Search / list
// ===========================================================================

/** Read filters from an array (GET or decoded POST). */
function easylife_promo_filters(array $src): array
{
    $f = [];
    foreach (EL_PROMO_FILTER_KEYS as $k) {
        $f[$k] = trim((string) ($src[$k] ?? ''));
    }
    return $f;
}

/** Split "a, b c\nd" into a list of codes. */
function easylife_promo_code_list(string $s): array
{
    return array_values(array_filter(preg_split('/[\s,;]+/', $s) ?: [], 'strlen'));
}

/** Query builder for the given filters. */
function easylife_promo_query(array $f)
{
    $q     = Capsule::table('tblpromotions');
    $today = date('Y-m-d');
    $noExp = function ($w) {
        $w->whereNull('expirationdate')->orWhere('expirationdate', '0000-00-00');
    };

    if ($f['codes'] !== '') {
        $list = easylife_promo_code_list($f['codes']);
        if (!$list) {
            // only separators typed: ignore
        } elseif (count($list) > 1) {
            $q->whereIn('code', $list);                         // exact list
        } else {
            $q->where('code', 'like', '%' . $list[0] . '%');    // partial match
        }
    }
    if ($f['value'] !== '' && is_numeric($f['value'])) {
        $q->where('value', (float) $f['value']);
    }
    if ($f['status'] === 'active') {
        $q->where(function ($w) use ($today, $noExp) {
            $w->where($noExp)->orWhere('expirationdate', '>=', $today);
        });
    } elseif ($f['status'] === 'expired') {
        $q->whereNotNull('expirationdate')->where('expirationdate', '!=', '0000-00-00')->where('expirationdate', '<', $today);
    } elseif ($f['status'] === 'today') {
        $q->where('expirationdate', $today);
    } elseif ($f['status'] === 'noexpiry') {
        $q->where($noExp);
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['exp_from'])) {
        $q->where('expirationdate', '>=', $f['exp_from']);
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['exp_to'])) {
        $q->where('expirationdate', '<=', $f['exp_to']);
    }
    if ($f['product'] !== '') {
        $q->whereRaw('FIND_IN_SET(?, appliesto)', [$f['product']]);
    }
    if ($f['used'] === 'used') {
        $q->where('uses', '>', 0);
    } elseif ($f['used'] === 'unused') {
        $q->where('uses', 0);
    }
    return $q;
}

/** Products + addons for "applies to": token => label. */
function easylife_promo_products(): array
{
    static $list = null;
    if ($list !== null) {
        return $list;
    }
    $list = [];
    $rows = Capsule::table('tblproducts as p')
        ->leftJoin('tblproductgroups as g', 'g.id', '=', 'p.gid')
        ->orderBy('g.order')->orderBy('p.order')->orderBy('p.id')
        ->get(['p.id', 'p.name', 'g.name as gname']);
    foreach ($rows as $r) {
        $list[(string) $r->id] = $r->name . ($r->gname ? ' (' . $r->gname . ')' : '') . ' #' . $r->id;
    }
    foreach (Capsule::table('tbladdons')->orderBy('name')->get(['id', 'name']) as $a) {
        $list['A' . $a->id] = 'Addon: ' . $a->name . ' #A' . $a->id;
    }
    return $list;
}

function easylife_promo_list(string $link): void
{
    $f        = easylife_promo_filters($_GET);
    $products = easylife_promo_products();
    $today    = date('Y-m-d');

    // ---------------------------------------------------------------- filters
    echo '<div class="panel panel-default"><div class="panel-heading"><strong>Search</strong></div><div class="panel-body">';
    echo '<form method="get" action="addonmodules.php">';
    echo '<input type="hidden" name="module" value="easylife"><input type="hidden" name="feature" value="promo_codes">';
    echo '<div class="row">';
    echo '<div class="col-md-4"><label>Code(s)</label><textarea name="codes" rows="3" class="form-control input-sm" placeholder="One code = partial match&#10;Several codes (comma / space / new line) = exact list">' . el_e($f['codes']) . '</textarea></div>';
    echo '<div class="col-md-8"><div class="row">';
    echo '<div class="col-sm-3"><label>Status</label><select name="status" class="form-control input-sm">';
    foreach (['' => 'All', 'active' => 'Active', 'expired' => 'Expired', 'today' => 'Expires today', 'noexpiry' => 'No expiry'] as $v => $t) {
        echo '<option value="' . $v . '"' . ($f['status'] === $v ? ' selected' : '') . '>' . $t . '</option>';
    }
    echo '</select></div>';
    echo '<div class="col-sm-3"><label>Expiry from</label><input type="date" name="exp_from" value="' . el_e($f['exp_from']) . '" class="form-control input-sm"></div>';
    echo '<div class="col-sm-3"><label>Expiry to</label><input type="date" name="exp_to" value="' . el_e($f['exp_to']) . '" class="form-control input-sm"></div>';
    echo '<div class="col-sm-3"><label>Value</label><input type="text" name="value" value="' . el_e($f['value']) . '" class="form-control input-sm" placeholder="e.g. 15"></div>';
    echo '</div><div class="row" style="margin-top:8px">';
    echo '<div class="col-sm-6"><label>Applies to product</label><select name="product" class="form-control input-sm"><option value="">Any</option>';
    foreach ($products as $tok => $label) {
        echo '<option value="' . el_e($tok) . '"' . ($f['product'] === (string) $tok ? ' selected' : '') . '>' . el_e($label) . '</option>';
    }
    echo '</select></div>';
    echo '<div class="col-sm-3"><label>Usage</label><select name="used" class="form-control input-sm">';
    foreach (['' => 'All', 'used' => 'Used', 'unused' => 'Never used'] as $v => $t) {
        echo '<option value="' . $v . '"' . ($f['used'] === $v ? ' selected' : '') . '>' . $t . '</option>';
    }
    echo '</select></div>';
    echo '<div class="col-sm-3"><label>&nbsp;</label><div><button class="btn btn-primary btn-sm">Search</button> <a href="' . el_e($link) . '" class="btn btn-default btn-sm">Reset</a></div></div>';
    echo '</div></div></div></form></div></div>';

    // ---------------------------------------------------------------- results
    $query   = easylife_promo_query($f);
    $total   = (clone $query)->count();
    $perPage = 100;
    $pages   = max(1, (int) ceil($total / $perPage));
    $page    = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
    $rows    = (clone $query)->orderBy('id', 'desc')->offset(($page - 1) * $perPage)->limit($perPage)->get();

    $filterQs = array_filter($f, 'strlen');
    $listUrl  = el_url($link, $filterQs);

    echo '<form method="post" action="' . el_e($listUrl . '&page=' . $page) . '" id="el-promo-form">';
    echo el_token_field();
    echo '<input type="hidden" name="el_filters" value="' . el_e(json_encode($filterQs)) . '">';
    echo '<input type="hidden" name="el_action" id="el-action" value="">';

    // bulk panel
    echo '<div class="panel panel-warning"><div class="panel-heading"><strong>Bulk action</strong> '
        . '<span class="text-muted">- applies to: </span>'
        . '<label style="font-weight:normal;margin:0 8px"><input type="radio" name="scope" value="selected" checked> selected codes (<span id="el-sel-count">0</span>)</label>'
        . '<label style="font-weight:normal;margin:0"><input type="radio" name="scope" value="all"> all <b>' . $total . '</b> codes matching this search</label>'
        . '</div><div class="panel-body">';

    echo '<p class="text-muted" style="margin-top:0">Leave a field empty = no change. A backup is saved before every change (see History / Restore).</p>';
    echo '<div class="row">';
    echo '<div class="col-sm-2"><label>Value</label><input type="text" name="u_value" class="form-control input-sm" placeholder="no change"></div>';
    echo '<div class="col-sm-2"><label>Type</label><select name="u_type" class="form-control input-sm"><option value="">no change</option>';
    foreach (EL_PROMO_TYPES as $t) {
        echo '<option>' . el_e($t) . '</option>';
    }
    echo '</select></div>';
    echo '<div class="col-sm-2"><label>Start date</label><input type="date" name="u_start" class="form-control input-sm"><label style="font-weight:normal"><input type="checkbox" name="u_start_clear" value="1"> clear</label></div>';
    echo '<div class="col-sm-2"><label>Expiry date</label><input type="date" name="u_exp" class="form-control input-sm"><label style="font-weight:normal"><input type="checkbox" name="u_exp_clear" value="1"> no expiry</label></div>';
    echo '<div class="col-sm-2"><label>Max uses</label><input type="number" min="0" name="u_maxuses" class="form-control input-sm" placeholder="no change"><small class="text-muted">0 = unlimited</small></div>';
    echo '<div class="col-sm-2"><label>Recurring</label><select name="u_recurring" class="form-control input-sm"><option value="">no change</option><option value="1">Yes</option><option value="0">No</option></select>'
        . '<label style="font-weight:normal"><input type="checkbox" name="u_reset_uses" value="1"> reset uses to 0</label></div>';
    echo '</div>';

    echo '<div class="row" style="margin-top:8px">';
    echo '<div class="col-sm-6"><label>Applies to</label> <select name="u_applies_mode" class="input-sm"><option value="">no change</option><option value="add">add these</option><option value="remove">remove these</option><option value="set">replace with these</option></select>';
    echo '<select name="u_applies[]" multiple size="4" class="form-control input-sm" style="margin-top:4px">';
    foreach ($products as $tok => $label) {
        echo '<option value="' . el_e($tok) . '">' . el_e($label) . '</option>';
    }
    echo '</select><small class="text-muted">Ctrl/Cmd + click to pick several</small></div>';
    echo '<div class="col-sm-3"><label>Billing cycles</label> <select name="u_cycles_mode" class="input-sm"><option value="">no change</option><option value="set">replace with</option></select><div class="el-cycles">';
    foreach (EL_PROMO_CYCLES as $c) {
        echo '<label><input type="checkbox" name="u_cycles[]" value="' . el_e($c) . '">' . el_e($c) . '</label>';
    }
    echo '</div></div>';
    echo '<div class="col-sm-3"><label>&nbsp;</label>'
        . '<button type="button" class="btn btn-primary btn-block" onclick="elPromoSubmit(\'update\')"><i class="fas fa-edit"></i> Update</button>'
        . '<hr style="margin:10px 0">'
        . '<label style="font-weight:normal"><input type="checkbox" name="d_skip_used" value="1" checked> skip codes that were used</label>'
        . '<button type="button" class="btn btn-danger btn-block" onclick="elPromoSubmit(\'delete\')"><i class="fas fa-trash"></i> Delete</button>'
        . '</div>';
    echo '</div></div></div>';

    // table
    echo '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px"><div class="text-muted">'
        . $total . ' code(s)' . ($total ? ' - showing ' . (($page - 1) * $perPage + 1) . '-' . min($total, $page * $perPage) : '') . '</div>'
        . el_pager($listUrl, $page, $pages) . '</div>';

    echo '<div class="table-responsive"><table class="table table-striped table-condensed table-hover">';
    echo '<thead><tr><th style="width:30px"><input type="checkbox" id="el-check-all" title="Select all on this page"></th>'
        . '<th>Code</th><th>Type</th><th class="text-right">Value</th><th>Start</th><th>Expiry</th><th>Uses</th><th>Recurring</th><th>Cycles</th><th>Applies to</th><th></th></tr></thead><tbody>';

    if (!count($rows)) {
        echo '<tr><td colspan="11" class="text-center text-muted">No promo codes found</td></tr>';
    }
    foreach ($rows as $r) {
        $exp      = (string) $r->expirationdate;
        $hasExp   = $exp !== '' && $exp !== '0000-00-00';
        $expLabel = !$hasExp ? '<span class="text-muted">never</span>'
            : ($exp < $today ? el_label($exp, 'danger') : ($exp === $today ? el_label($exp . ' (today)', 'warning') : el_e($exp)));
        $start = ((string) $r->startdate === '' || (string) $r->startdate === '0000-00-00') ? '-' : el_e($r->startdate);

        $tokens  = array_values(array_filter(explode(',', (string) $r->appliesto), 'strlen'));
        $names   = array_map(function ($t) use ($products) {
            return isset($products[$t]) ? preg_replace('/ \(.*$/', '', $products[$t]) : $t;
        }, $tokens);
        $applies = $tokens ? count($tokens) . ' item(s)' : 'all';

        echo '<tr>';
        echo '<td><input type="checkbox" class="el-row" name="ids[]" value="' . (int) $r->id . '"></td>';
        echo '<td><code>' . el_e($r->code) . '</code></td>';
        echo '<td>' . el_e($r->type) . '</td>';
        echo '<td class="text-right">' . el_e($r->value) . ($r->type === 'Percentage' ? '%' : '') . '</td>';
        echo '<td><small>' . $start . '</small></td>';
        echo '<td><small>' . $expLabel . '</small></td>';
        echo '<td>' . (int) $r->uses . ((int) $r->maxuses > 0 ? ' / ' . (int) $r->maxuses : '') . '</td>';
        echo '<td>' . ($r->recurring ? 'Yes' : 'No') . '</td>';
        echo '<td><small>' . el_e(str_replace(',', ', ', (string) $r->cycles)) . '</small></td>';
        echo '<td><small title="' . el_e(implode(', ', $names)) . '" style="cursor:help;border-bottom:1px dotted #999">' . el_e($applies) . '</small></td>';
        echo '<td><a href="configpromotions.php?action=manage&id=' . (int) $r->id . '" target="_blank" class="btn btn-default btn-xs">Edit</a></td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
    echo el_pager($listUrl, $page, $pages);
    echo '</form>';

    $total = (int) $total;
    echo <<<JS
<script>
(function () {
  var form = document.getElementById('el-promo-form');
  var all  = document.getElementById('el-check-all');
  function rows() { return form.querySelectorAll('input.el-row'); }
  function count() {
    var n = 0; rows().forEach(function (c) { if (c.checked) n++; });
    document.getElementById('el-sel-count').textContent = n; return n;
  }
  all.addEventListener('change', function () { rows().forEach(function (c) { c.checked = all.checked; }); count(); });
  form.addEventListener('change', function (e) { if (e.target.classList.contains('el-row')) count(); });
  window.elPromoSubmit = function (action) {
    var scope = form.querySelector('input[name=scope]:checked').value;
    var n = scope === 'all' ? {$total} : count();
    if (!n) { alert('No promo codes selected.'); return; }
    var msg = action === 'delete'
      ? 'DELETE ' + n + ' promo code(s)?' + (form.d_skip_used.checked ? ' (used codes will be skipped)' : '') + '\\nA backup is saved, you can restore it from History.'
      : 'Update ' + n + ' promo code(s) with the values you entered?\\nA backup is saved, you can restore it from History.';
    if (!confirm(msg)) return;
    document.getElementById('el-action').value = action;
    form.submit();
  };
})();
</script>
JS;
}

// ===========================================================================
// POST actions
// ===========================================================================

function easylife_promo_handle_post(): void
{
    $action = (string) $_POST['el_action'];

    if ($action === 'restore') {
        easylife_promo_restore((int) ($_POST['log_id'] ?? 0));
        return;
    }
    if (!in_array($action, ['update', 'delete'], true)) {
        return;
    }

    // which promo ids?
    if (($_POST['scope'] ?? '') === 'all') {
        $filters = easylife_promo_filters(json_decode((string) ($_POST['el_filters'] ?? '{}'), true) ?: []);
        $ids     = easylife_promo_query($filters)->pluck('id')->all();
    } else {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])))));
    }
    if (!$ids) {
        echo el_alert('warning', 'No promo codes selected.');
        return;
    }

    if ($action === 'delete') {
        easylife_promo_delete($ids, !empty($_POST['d_skip_used']));
    } else {
        easylife_promo_update($ids);
    }
}

function easylife_promo_fetch(array $ids): array
{
    $rows = [];
    foreach (array_chunk($ids, 500) as $chunk) {
        foreach (Capsule::table('tblpromotions')->whereIn('id', $chunk)->get() as $r) {
            $rows[] = (array) $r;
        }
    }
    return $rows;
}

function easylife_promo_delete(array $ids, bool $skipUsed): void
{
    $rows    = easylife_promo_fetch($ids);
    $skipped = 0;
    if ($skipUsed) {
        $before  = count($rows);
        $rows    = array_values(array_filter($rows, function ($r) {
            return (int) $r['uses'] === 0;
        }));
        $skipped = $before - count($rows);
    }
    if (!$rows) {
        echo el_alert('warning', 'Nothing deleted' . ($skipped ? " ($skipped used code(s) skipped)" : '') . '.');
        return;
    }

    el_log_ensure_table();
    $summary = 'Promo codes: deleted ' . count($rows) . ' code(s)' . ($skipped ? ", skipped $skipped used" : '');
    Capsule::connection()->transaction(function () use ($rows, $summary) {
        el_log_add('promo_codes', 'delete', $summary, $rows);
        foreach (array_chunk(array_column($rows, 'id'), 500) as $chunk) {
            Capsule::table('tblpromotions')->whereIn('id', $chunk)->delete();
        }
    });
    echo el_alert('success', $summary . '. Backup saved - restore from History if needed.');
}

function easylife_promo_update(array $ids): void
{
    $set     = [];   // same value for every row
    $changes = [];   // human readable

    $v = trim((string) ($_POST['u_value'] ?? ''));
    if ($v !== '') {
        if (!is_numeric($v) || (float) $v < 0) {
            echo el_alert('danger', 'Value must be a positive number.');
            return;
        }
        $set['value'] = round((float) $v, 2);
        $changes[]    = 'value=' . $set['value'];
    }
    $t = (string) ($_POST['u_type'] ?? '');
    if ($t !== '' && in_array($t, EL_PROMO_TYPES, true)) {
        $set['type'] = $t;
        $changes[]   = 'type=' . $t;
    }
    foreach (['u_start' => 'startdate', 'u_exp' => 'expirationdate'] as $in => $col) {
        $d = (string) ($_POST[$in] ?? '');
        if (!empty($_POST[$in . '_clear'])) {
            $set[$col] = '0000-00-00';
            $changes[] = $col . '=none';
        } elseif ($d !== '') {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
                echo el_alert('danger', 'Invalid date: ' . $d);
                return;
            }
            $set[$col] = $d;
            $changes[] = $col . '=' . $d;
        }
    }
    $m = trim((string) ($_POST['u_maxuses'] ?? ''));
    if ($m !== '') {
        $set['maxuses'] = max(0, (int) $m);
        $changes[]      = 'maxuses=' . $set['maxuses'];
    }
    $rec = (string) ($_POST['u_recurring'] ?? '');
    if ($rec === '0' || $rec === '1') {
        $set['recurring'] = (int) $rec;
        $changes[]        = 'recurring=' . ($rec ? 'yes' : 'no');
    }
    if (!empty($_POST['u_reset_uses'])) {
        $set['uses'] = 0;
        $changes[]   = 'uses=0';
    }
    if (($_POST['u_cycles_mode'] ?? '') === 'set') {
        $cycles = array_values(array_intersect(EL_PROMO_CYCLES, (array) ($_POST['u_cycles'] ?? [])));
        $set['cycles'] = implode(',', $cycles);
        $changes[]     = 'cycles=' . ($cycles ? implode('/', $cycles) : 'none');
    }

    $appliesMode = (string) ($_POST['u_applies_mode'] ?? '');
    $valid       = easylife_promo_products();
    $applies     = array_values(array_filter((array) ($_POST['u_applies'] ?? []), function ($tok) use ($valid) {
        return isset($valid[(string) $tok]);
    }));
    if (in_array($appliesMode, ['add', 'remove'], true) && !$applies) {
        $appliesMode = '';   // nothing picked
    }
    if (in_array($appliesMode, ['add', 'remove', 'set'], true)) {
        $changes[] = 'applies ' . $appliesMode . ' [' . implode(',', $applies) . ']';
    } else {
        $appliesMode = '';
    }

    if (!$set && !$appliesMode) {
        echo el_alert('warning', 'Nothing to update: all fields were left empty.');
        return;
    }

    el_log_ensure_table();
    $rows    = easylife_promo_fetch($ids);
    $summary = 'Promo codes: updated ' . count($rows) . ' code(s): ' . implode(', ', $changes);

    Capsule::connection()->transaction(function () use ($rows, $set, $appliesMode, $applies, $summary) {
        el_log_add('promo_codes', 'update', $summary, $rows);

        if (!$appliesMode || $appliesMode === 'set') {
            $data = $set;
            if ($appliesMode === 'set') {
                $data['appliesto'] = implode(',', $applies);
            }
            foreach (array_chunk(array_column($rows, 'id'), 500) as $chunk) {
                Capsule::table('tblpromotions')->whereIn('id', $chunk)->update($data);
            }
            return;
        }

        // add / remove products: depends on each row's current list
        foreach ($rows as $r) {
            $cur = array_values(array_filter(explode(',', (string) $r['appliesto']), 'strlen'));
            if ($appliesMode === 'add') {
                foreach ($applies as $tok) {
                    if (!in_array((string) $tok, $cur, true)) {
                        $cur[] = (string) $tok;
                    }
                }
            } else {
                $cur = array_values(array_diff($cur, array_map('strval', $applies)));
            }
            Capsule::table('tblpromotions')->where('id', $r['id'])->update($set + ['appliesto' => implode(',', $cur)]);
        }
    });

    echo el_alert('success', $summary . '. Backup saved - restore from History if needed.');
}

// ===========================================================================
// History / restore
// ===========================================================================

function easylife_promo_history(string $link): void
{
    el_log_ensure_table();
    $logs = Capsule::table(EL_LOG_TABLE)->where('feature', 'promo_codes')->orderBy('id', 'desc')->limit(100)
        ->get(['id', 'action', 'admin_id', 'summary', 'affected', 'created_at', 'restored_at', 'restored_by']);

    echo '<p class="text-muted">Every bulk update / delete saves the old promo codes first. '
        . '<b>Restore</b> puts those codes back exactly as they were before that action (deleted codes are re-created).</p>';
    echo '<div class="table-responsive"><table class="table table-striped table-condensed table-hover"><thead><tr><th>#</th><th>Date</th><th>Admin</th><th>Action</th><th>Summary</th><th>Codes</th><th></th></tr></thead><tbody>';
    if (!count($logs)) {
        echo '<tr><td colspan="7" class="text-center text-muted">No bulk actions yet</td></tr>';
    }
    foreach ($logs as $l) {
        echo '<tr><td>' . (int) $l->id . '</td><td><small>' . el_e($l->created_at) . '</small></td><td>' . el_e(el_admin_name($l->admin_id)) . '</td>';
        echo '<td>' . el_label(ucfirst($l->action), $l->action === 'delete' ? 'danger' : ($l->action === 'restore' ? 'info' : 'primary')) . '</td>';
        echo '<td><small>' . el_e($l->summary) . '</small></td><td>' . (int) $l->affected . '</td><td class="text-nowrap">';
        if ($l->restored_at) {
            echo '<small class="text-muted">restored ' . el_e($l->restored_at) . ' by ' . el_e(el_admin_name($l->restored_by)) . '</small>';
        } else {
            echo '<form method="post" action="' . el_e($link . '&sub=history') . '" style="margin:0" onsubmit="return confirm(\'Restore ' . (int) $l->affected . ' promo code(s) to how they were before log #' . (int) $l->id . '?\')">'
                . el_token_field() . '<input type="hidden" name="el_action" value="restore"><input type="hidden" name="log_id" value="' . (int) $l->id . '">'
                . '<button class="btn btn-default btn-xs"><i class="fas fa-undo"></i> Restore</button></form>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table></div>';
}

function easylife_promo_restore(int $logId): void
{
    el_log_ensure_table();
    $log = Capsule::table(EL_LOG_TABLE)->where('id', $logId)->where('feature', 'promo_codes')->first();
    if (!$log || $log->restored_at) {
        echo el_alert('warning', 'This entry cannot be restored (not found or already restored).');
        return;
    }
    $old = json_decode((string) $log->data, true) ?: [];
    if (!$old) {
        echo el_alert('warning', 'No backup data in this entry.');
        return;
    }

    $columns  = Capsule::schema()->getColumnListing('tblpromotions');
    $created  = 0;
    $reverted = 0;

    Capsule::connection()->transaction(function () use ($old, $columns, $log, &$created, &$reverted) {
        // backup of the CURRENT state, so the restore itself can be undone
        $current = easylife_promo_fetch(array_column($old, 'id'));
        el_log_add('promo_codes', 'restore', 'Promo codes: restored log #' . $log->id . ' (' . count($old) . ' code(s))', $current);

        foreach ($old as $row) {
            $row = array_intersect_key($row, array_flip($columns));
            if (Capsule::table('tblpromotions')->where('id', $row['id'])->exists()) {
                Capsule::table('tblpromotions')->where('id', $row['id'])->update($row);
                $reverted++;
            } else {
                Capsule::table('tblpromotions')->insert($row);
                $created++;
            }
        }
        Capsule::table(EL_LOG_TABLE)->where('id', $log->id)->update([
            'restored_at' => date('Y-m-d H:i:s'),
            'restored_by' => (int) ($_SESSION['adminid'] ?? 0),
        ]);
    });

    echo el_alert('success', "Restored log #{$log->id}: $reverted code(s) reverted, $created code(s) re-created.");
}
