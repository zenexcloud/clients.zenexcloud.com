/* ZenexCloud: order form "Operating System" tiles (VirtFusionDirect). */
(function () {
  'use strict';
  var data = window.vfzOsOrder || {};
  var CHECK = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>';

  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined) e.textContent = text; return e; }

  function build(fieldId, groups) {
    var sel = document.getElementById('customfield' + fieldId);
    if (!sel || sel.tagName !== 'SELECT' || sel.getAttribute('data-vfz-tiles')) return;
    sel.setAttribute('data-vfz-tiles', '1');
    sel.setAttribute('autocomplete', 'off');

    // Default to the first option unless the server pre-selected one (editing a cart item).
    var preset = false;
    for (var k = 0; k < sel.options.length; k++) { if (sel.options[k].defaultSelected) { preset = true; break; } }
    if (!preset) sel.selectedIndex = 0;

    var valid = {};
    for (var v = 0; v < sel.options.length; v++) valid[sel.options[v].value] = true;

    var wrap = el('div', 'vfz vfz-oform');
    var grid = el('div', 'vfz-rip-grid');
    grid.setAttribute('role', 'radiogroup');
    grid.setAttribute('aria-label', 'Operating System');
    var tiles = [];

    groups.forEach(function (g) {
      var items = (g.items || []).filter(function (it) { return valid[it.l]; });
      if (!items.length) return;
      var t = el('div', 'vfz-rip-tile');
      t.setAttribute('role', 'radio'); t.setAttribute('tabindex', '0'); t.setAttribute('aria-checked', 'false');
      var chk = el('span', 'vfz-rip-check'); chk.innerHTML = CHECK; t.appendChild(chk);
      var logo = el('span', 'vfz-rip-tlogo'); var img = el('img'); img.src = g.i; img.alt = ''; img.loading = 'lazy'; logo.appendChild(img); t.appendChild(logo);
      t.appendChild(el('b', 'vfz-rip-tname', g.t));
      t.appendChild(el('small', 'vfz-rip-tcount', items.length + (items.length > 1 ? ' versions' : ' version')));
      var ctl;
      if (items.length > 1) {
        ctl = el('select', 'vfz-rip-ver');
        ctl.setAttribute('aria-label', g.t + ' version');
        items.forEach(function (it) { var o = el('option', '', it.s + (it.e ? ' (EOL)' : '')); o.value = it.l; o.title = it.l; ctl.appendChild(o); });
        ctl.addEventListener('change', function () { pick(t); });
        ctl.addEventListener('click', function (e) { e.stopPropagation(); if (!t.classList.contains('vfz-rip-on')) pick(t); });
      } else {
        ctl = el('div', 'vfz-rip-ver vfz-rip-ver-one', items[0].s + (items[0].e ? ' (EOL)' : ''));
        ctl.setAttribute('data-value', items[0].l);
      }
      t.appendChild(ctl);
      t._ctl = ctl;
      t._labels = items.map(function (it) { return it.l; });
      t.addEventListener('click', function (e) { if (e.target.tagName === 'SELECT' || e.target.tagName === 'OPTION') return; pick(t); });
      t.addEventListener('keydown', function (e) { if ((e.key === 'Enter' || e.key === ' ') && e.target === t) { e.preventDefault(); pick(t); } });
      tiles.push(t); grid.appendChild(t);
    });
    if (!tiles.length) { fallback(); return; }

    wrap.appendChild(grid);

    function value(t) { return t._ctl.tagName === 'SELECT' ? t._ctl.value : t._ctl.getAttribute('data-value'); }
    function pick(t) {
      tiles.forEach(function (x) { x.classList.remove('vfz-rip-on'); x.setAttribute('aria-checked', 'false'); });
      t.classList.add('vfz-rip-on'); t.setAttribute('aria-checked', 'true');
      sel.value = value(t);
      try { sel.dispatchEvent(new Event('change', { bubbles: true })); } catch (e) {}
    }

    // Place it as its own section ("Choose Operating System") right after the billing cycle section.
    var fg = sel.closest('.form-group') || sel.parentNode;
    var section = el('div', 'section vfz-oform-section');
    var head = el('div', 'section-header'); head.appendChild(el('h2', 'section-title', 'Choose Operating System'));
    section.appendChild(head);
    var desc = fg.querySelector('.help-block');
    if (desc) section.appendChild(el('p', 'vfz-oform-desc', desc.textContent));
    section.appendChild(wrap);

    var bc = document.querySelector('input[name="billingcycle"]');
    var anchor = bc ? bc.closest('.section') : null;
    var addl = sel.closest('.section');
    if (anchor && anchor !== addl && anchor.parentNode) anchor.parentNode.insertBefore(section, anchor.nextSibling);
    else if (addl && addl.parentNode) addl.parentNode.insertBefore(section, addl);
    else fg.parentNode.insertBefore(section, fg);

    // Hide the original field; hide "Additional Information" if nothing else visible is left in it.
    var col = fg.parentNode && /\bcol-/.test(fg.parentNode.className) ? fg.parentNode : fg;
    col.style.display = 'none';
    if (addl && addl !== anchor) {
      var left = Array.prototype.some.call(addl.querySelectorAll('input:not([type=hidden]),select,textarea'), function (f) { return f !== sel && f.offsetParent !== null; });
      if (!left) addl.style.display = 'none';
    }

    // Initial selection = current select value.
    var cur = sel.value, start = tiles[0];
    tiles.forEach(function (t) { if (t._labels.indexOf(cur) !== -1) { start = t; if (t._ctl.tagName === 'SELECT') t._ctl.value = cur; } });
    pick(start);
  }

  // Show the original field again if tiles could not be built (it is pre-hidden by head CSS).
  function fallback() { document.documentElement.classList.add('vfz-os-fallback'); }
  function run() { Object.keys(data).forEach(function (id) { try { build(id, data[id]); } catch (e) { fallback(); } }); }
  // This script sits after the form in the footer, so the fields already exist: build right away
  // instead of waiting for DOMContentLoaded (which waits for Stripe/vendor scripts below us).
  run();
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run);
  window.addEventListener('pageshow', function () {
    Object.keys(data).forEach(function (id) {
      var s = document.getElementById('customfield' + id), on = document.querySelector('.vfz-oform .vfz-rip-on');
      if (s && on) { var c = on._ctl; s.value = c.tagName === 'SELECT' ? c.value : c.getAttribute('data-value'); }
    });
  });
})();
