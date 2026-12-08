function vfServerData(e,r){$("#vf-server-info-error").hide(),$.ajax({type:"GET",dataType:"json",url:r+"modules/servers/VirtFusionDirect/client.php?serviceID="+e+"&action=serverData"}).done(function(e){e.success?($("#vf-data-server-name").text(e.data.name),$("#vf-data-server-hostname").text(e.data.hostname),$("#vf-data-server-memory").text(e.data.memory),$("#vf-data-server-traffic").text(e.data.traffic),$("#vf-data-server-storage").text(e.data.storage),$("#vf-data-server-cpu").text(e.data.cpu),$("#vf-data-server-ipv4").text(e.data.primaryNetwork.ipv4),$("#vf-data-server-ipv6").text(e.data.primaryNetwork.ipv6),$("#vf-server-info").show()):($("#vf-server-info-error").show(),$("#vf-server-info").hide())}).fail(function(e){}).always(function(e){$("#vf-server-info-loader-container").hide()})}function vfServerDataAdmin(e,r){$("#vf-loader").show(),$("#vf-server-info").hide(),$("#vf-server-info-error").hide(),$.ajax({type:"GET",dataType:"json",url:r+"modules/servers/VirtFusionDirect/admin.php?serviceID="+e+"&action=serverData"}).done(function(e){e.success?($("#vf-data-server-name").text(e.data.name),$("#vf-data-server-hostname").text(e.data.hostname),$("#vf-data-server-memory").text(e.data.memory),$("#vf-data-server-traffic").text(e.data.traffic),$("#vf-data-server-storage").text(e.data.storage),$("#vf-data-server-cpu").text(e.data.cpu),$("#vf-data-server-ipv4").text(e.data.primaryNetwork.ipv4),$("#vf-data-server-ipv6").text(e.data.primaryNetwork.ipv6),$("#vf-server-info").show()):($("#vf-server-info-error").show(),$("#vf-server-info-error-message").text(e.errors),$("#vf-server-info").hide())}).fail(function(e){}).always(function(e){$("#vf-loader").hide()})}function vfUserPasswordReset(e,r){$("#vf-password-reset-button-spinner").show(),$("#vf-password-reset-error").hide(),$("#vf-password-reset-success").hide(),$.ajax({type:"GET",dataType:"json",url:r+"modules/servers/VirtFusionDirect/client.php?serviceID="+e+"&action=resetPassword"}).done(function(e){e.success?($("#vf-password-reset-success").show(),$("#vf-data-user-email").text(e.data.email),$("#vf-data-user-password").text(e.data.password),console.log(e.data.email)):$("#vf-password-reset-error").show()}).fail(function(e){}).always(function(e){$("#vf-password-reset-button-spinner").hide()})}function vfLoginAsServerOwner(e,r,t=!0){vfLoginError(!1),$("#vf-login-button").prop("disabled",!0),$("#vf-login-button-spinner").show(),$.ajax({type:"GET",dataType:"json",url:r+"modules/servers/VirtFusionDirect/client.php?serviceID="+e+"&action=loginAsServerOwner"}).done(function(e){e.success?e.token_url&&(t?window.open(e.token_url):window.location.href=e.token_url):vfLoginError(!0)}).fail(function(e){vfLoginError(!0)}).always(function(e){$("#vf-login-button-spinner").hide(),$("#vf-login-button").prop("disabled",!1)})}function vfLoginError(e,r="Oops! Something went wrong. Try again later."){e?($("#vf-login-error").text(r),$("#vf-login-error").show()):$("#vf-login-error").hide()}function impersonateServerOwner(e,r){$.ajax({type:"GET",dataType:"json",url:r+"modules/servers/VirtFusionDirect/admin.php?serviceID="+e+"&action=impersonateServerOwner"}).done(function(e){e.success&&e.user&&window.open(e.url+"/_imp/in/"+e.user.id+"/-")}).fail(function(e){}).always(function(e){})}
/* ZenexCloud: server root password (reset + show saved) */
function vfRootPwEndpoint(a,u,i,act){return u+"modules/servers/VirtFusionDirect/"+(a==="admin"?"admin.php":"client.php")+"?serviceID="+encodeURIComponent(i)+"&action="+act}
function vfRootPwError(m){m?$("#vf-rootpw-error").text(m).show():$("#vf-rootpw-error").hide()}
function vfRootPwBusy(b){$(".vf-rootpw-btn").prop("disabled",b);b?$("#vf-rootpw-spinner").show():$("#vf-rootpw-spinner").hide()}
function vfRootPwRender(d,n){$("#vf-rootpw-user").text(d.user||"root");$("#vf-rootpw-password").text(d.password||"");$("#vf-rootpw-setat").text(d.set_at||"-");n?$("#vf-rootpw-newnote").show():$("#vf-rootpw-newnote").hide();$("#vf-rootpw-result").show()}
function vfRootPwHide(){$("#vf-rootpw-password").text("");$("#vf-rootpw-result").hide()}
function vfRootPwCopy(){var t=$("#vf-rootpw-password").text();if(!t)return;if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(t)}else{var e=document.createElement("textarea");e.value=t;document.body.appendChild(e);e.select();try{document.execCommand("copy")}catch(x){}document.body.removeChild(e)}$("#vf-rootpw-copied").show().delay(1200).fadeOut()}
function vfRootPwCall(i,u,a,act,data,n){vfRootPwError(!1);vfRootPwBusy(!0);$.ajax({type:"POST",dataType:"json",cache:!1,url:vfRootPwEndpoint(a,u,i,act),data:data||{},headers:{"X-Requested-With":"XMLHttpRequest"}}).done(function(r){r&&r.success?vfRootPwRender(r.data,n):vfRootPwError(r&&r.errors?r.errors:"Something went wrong. Try again later.")}).fail(function(){vfRootPwError("Something went wrong. Try again later.")}).always(function(){vfRootPwBusy(!1)})}
function vfRootPwShow(i,u,a){vfRootPwCall(i,u,a,"showServerPassword",{},!1)}
function vfRootPwReset(i,u,a){var usr=$("#vf-rootpw-userselect").val()||"root";if(!confirm("Reset the "+usr+" password of this server?\n\nA new password will be generated and the current one will stop working."))return;vfRootPwCall(i,u,a,"resetServerPassword",{user:usr},!0)}
/* ===== ZenexCloud premium VPS panel (vfz) ===== */
var vfz = {
  sid: null, url: null, timers: [], state: null,
  ic: {
    boot: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 4.5v15l12-7.5z"/></svg>',
    restart: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8 8 0 1 0-2.3 5.7"/><path d="M20 4v7h-7"/></svg>',
    shutdown: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v8"/><path d="M6.3 6.8a8 8 0 1 0 11.4 0"/></svg>',
    poweroff: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 4 14h7l-1 8 9-12h-7z"/></svg>',
    copy: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>'
  },
  actions: {
    boot:     { title: 'Boot server?',       text: 'Your server will be started.', btn: 'Boot', color: '#16a34a', done: 'Boot request sent. Your server is starting.' },
    restart:  { title: 'Restart server?',    text: 'Your server will be gracefully rebooted. Running services will be briefly unavailable.', btn: 'Restart', color: '#2563eb', done: 'Restart request sent. Your server is rebooting.' },
    shutdown: { title: 'Shut down server?',  text: 'A graceful ACPI shutdown signal will be sent. The OS will stop all services and power off.', btn: 'Shut Down', color: '#d97706', done: 'Shutdown request sent. Your server is stopping.' },
    poweroff: { title: 'Force power off?',   text: 'This immediately cuts power to your server, like pulling the plug. Unsaved data may be lost. Use Shutdown when possible.', btn: 'Power Off', color: '#dc2626', done: 'Power off request sent.' }
  },

  init: function (sid, url) {
    this.sid = sid; this.url = url;
    var self = this;
    $(document).on('click', '.vfz-power', function () { if (!$(this).prop('disabled')) self.confirm($(this).data('action')); });
    $(document).on('click', '.vfz-copy', function (e) { e.preventDefault(); self.copy($(this).attr('data-copy'), this); });
    $(document).on('click', '#vfz-vnc-btn', function () { if (!$(this).prop('disabled')) self.vnc(); });
    $(document).on('change', '#vfz-ri-select', function () { self.riToggle(); });
    $(document).on('click', '#vfz-ri-btn', function () { if (!$(this).prop('disabled')) self.riConfirm(); });
    this.load(true);
    this.riLoad();
    // Coming back from the Reinstall page after the install finished: show the new password.
    try { if (sessionStorage.getItem('vfz_built_' + sid)) { sessionStorage.removeItem('vfz_built_' + sid); setTimeout(function () { self.showNewPw(); }, 400); } } catch (e) {}
  },
  buildStart: function () {
    var self = this;
    if (vfzBuild.active || !$('#vfz-hero').length) return;
    var box = $('<div></div>');
    $('#vfz-hero .vfz-hero-meta').after(box);
    if (typeof vfRootPwHide === 'function') vfRootPwHide();
    $('.vf-rootpw-btn').prop('disabled', true);
    vfzBuild.start({ sid: this.sid, url: this.url, box: box, onDone: function () {
      $('.vf-rootpw-btn').prop('disabled', false);
      self.load(false);
      self.showNewPw();
      setTimeout(function () { vfzBuild.sub('Your server is ready. The new root password is shown below.'); }, 2500);
      setTimeout(function () { box.slideUp(300, function () { box.remove(); }); }, 8000);
    } });
  },
  showNewPw: function () {
    var self = this, card = $('#vf-rootpw-result').closest('.vfz-card');
    $('#vf-rootpw-newnote').text('Installation complete. This is the root password of your new operating system.');
    if (card.length) $('html,body').animate({ scrollTop: Math.max(0, card.offset().top - 90) }, 350);
    vfRootPwCall(this.sid, this.url, 'client', 'showServerPassword', {}, true);
  },
  ep: function (act) { return this.url + 'modules/servers/VirtFusionDirect/client.php?serviceID=' + encodeURIComponent(this.sid) + '&action=' + act; },

  load: function (first) {
    var self = this;
    $.ajax({ type: 'GET', dataType: 'json', cache: false, url: this.ep('serverData') + '&live=1' })
      .done(function (r) { if (r && r.success) { $('#vfz-error').hide(); self.render(r.data); } else if (first) { self.fail(); } })
      .fail(function () { if (first) self.fail(); });
  },
  fail: function () {
    $('#vfz-error').css('display', 'flex');
    $('#vfz-name').text('Server'); $('#vfz-os').text('-');
    this.setStatus('unknown', 'Unavailable');
    $('.vfz-power,#vfz-vnc-btn').prop('disabled', false);
    $('.vfz-sk').parent().not('.vfz-hero-title,.vfz-hero-os').text('-');
  },

  fmtBytes: function (b) {
    if (b === null || b === undefined || isNaN(b)) return '-';
    var u = ['B', 'KB', 'MB', 'GB', 'TB'], i = 0; b = Number(b);
    while (b >= 1024 && i < u.length - 1) { b /= 1024; i++; }
    return (b >= 100 || i === 0 ? Math.round(b) : b.toFixed(1)) + ' ' + u[i];
  },
  fmtMb: function (mb) { return mb >= 1024 ? (+(mb / 1024).toFixed(1)) + ' GB' : mb + ' MB'; },
  bar: function (key, pct) {
    var el = $('#vfz-' + key + '-bar');
    if (pct === null || pct === undefined || isNaN(pct)) { el.css('width', '0'); return; }
    pct = Math.max(0, Math.min(100, pct));
    el.toggleClass('vfz-hi', pct >= 85);
    setTimeout(function () { el.css('width', (pct < 1 && pct > 0 ? 1 : pct) + '%'); }, 60);
  },
  val: function (key, main, unit) { var v = $('#vfz-' + key + '-val').empty().text(main); if (unit) v.append($('<small>').text(unit)); },

  setStatus: function (kind, label) {
    $('#vfz-status').attr('class', 'vfz-status vfz-st-' + kind);
    $('#vfz-status-text').text(label);
  },

  render: function (d) {
    var self = this, live = d.live || {}, sp = d.specs || {}, st = d.status || {};
    var name = (d.hostname && d.hostname !== '-') ? d.hostname : (d.name && d.name !== '-' ? d.name : 'Server');
    $('#vfz-name').text(name);
    $('#vfz-os').text(d.os && d.os !== '-' ? d.os : 'Operating system unknown');
    $('#vfz-hostname').text(d.hostname || '-');

    // status
    var s = (st.state || '').toLowerCase();
    if (st.suspended) { this.state = 'suspended'; this.setStatus('offline', 'Suspended'); }
    else if (st.running === true || s === 'running') { this.state = 'running'; this.setStatus(st.taskActive ? 'busy' : 'online', st.taskActive ? 'Online · Task running' : 'Online'); }
    else if (st.running === false || s === 'shutoff' || s === 'stopped' || s === 'shut off') { this.state = 'stopped'; this.setStatus(st.taskActive ? 'busy' : 'offline', st.taskActive ? 'Offline · Task running' : 'Offline'); }
    else if (s) { this.state = s; this.setStatus('busy', s); }
    else { this.state = null; this.setStatus('unknown', 'Unknown'); }

    // power buttons
    var run = this.state === 'running', stop = this.state === 'stopped', susp = this.state === 'suspended';
    $('.vfz-power').prop('disabled', false);
    if (susp) { $('.vfz-power').prop('disabled', true); }
    else if (run) { $('.vfz-power[data-action=boot]').prop('disabled', true); }
    else if (stop) { $('.vfz-power[data-action=restart],.vfz-power[data-action=shutdown],.vfz-power[data-action=poweroff]').prop('disabled', true); }
    $('#vfz-vnc-btn').prop('disabled', susp || stop).attr('title', stop ? 'Boot the server to use the console' : (susp ? 'Server is suspended' : 'Open a browser-based VNC console'));

    // OS install in progress (after an order or a reinstall): live progress, no manual reload.
    var bs = (st.build || '').toLowerCase();
    if (bs === 'queued' || bs === 'building') this.buildStart();
    if (window.vfzBuild && vfzBuild.active) { this.setStatus('busy', 'Installing OS'); $('.vfz-power,#vfz-vnc-btn').prop('disabled', true); }

    // network
    var v4 = (d.primaryNetwork && d.primaryNetwork.ipv4Unformatted) || [], v6 = (d.primaryNetwork && d.primaryNetwork.ipv6Unformatted) || [];
    var first = v4.length && v4[0] !== '-' ? v4[0] : '-';
    $('#vfz-ip').text(first); $('#vfz-ip-copy').attr('data-copy', first).toggle(first !== '-');
    this.ipList('#vfz-ipv4-list', v4); this.ipList('#vfz-ipv6-list', v6);

    // CPU
    this.val('cpu', String(sp.cpuCores || '-'), sp.cpuCores ? (sp.cpuCores > 1 ? 'vCores' : 'vCore') : '');
    if (live.cpuPct !== null && live.cpuPct !== undefined && run) { this.bar('cpu', live.cpuPct); $('#vfz-cpu-sub').text('Current usage ' + live.cpuPct + '%'); }
    else { this.bar('cpu', null); $('#vfz-cpu-sub').text(run ? 'Usage not available' : 'Server is not running'); }

    // RAM
    var memTxt = sp.memoryMb ? this.fmtMb(sp.memoryMb).split(' ') : ['-', ''];
    this.val('ram', memTxt[0], memTxt[1]);
    if (live.memUsedPct !== null && live.memUsedPct !== undefined && run) { this.bar('ram', live.memUsedPct); $('#vfz-ram-sub').text(this.fmtMb(live.memUsedMb) + ' used · ' + Math.round(live.memUsedPct) + '%'); }
    else { this.bar('ram', null); $('#vfz-ram-sub').text(run ? 'Install qemu-guest-agent for live usage' : 'Server is not running'); }

    // Disk
    this.val('disk', String(sp.storageGb || '-'), sp.storageGb ? 'GB' : '');
    if (live.diskTotalBytes && run) { var dp = live.diskUsedBytes / live.diskTotalBytes * 100; this.bar('disk', dp); $('#vfz-disk-sub').text(this.fmtBytes(live.diskUsedBytes) + ' used · ' + Math.round(dp) + '%'); }
    else { this.bar('disk', null); $('#vfz-disk-sub').text(run ? 'Install qemu-guest-agent for live usage' : 'Usage shown while running'); }

    // Bandwidth
    var lim = sp.trafficGb || 0;
    this.val('bw', lim > 0 ? String(lim) : '∞', lim > 0 ? 'GB' : 'Unmetered');
    if (live.trafficBytes !== null && live.trafficBytes !== undefined) {
      var used = live.trafficBytes;
      if (lim > 0) { var bp = used / (lim * 1073741824) * 100; this.bar('bw', bp); $('#vfz-bw-sub').text(this.fmtBytes(used) + ' used this period · ' + (bp < 1 ? '<1' : Math.round(bp)) + '%'); }
      else { this.bar('bw', 0); $('#vfz-bw-sub').text(this.fmtBytes(used) + ' used this period'); }
    } else { this.bar('bw', null); $('#vfz-bw-sub').text('Usage not available'); }
  },

  ipList: function (sel, arr) {
    var box = $(sel).empty(), self = this;
    if (!arr || !arr.length || (arr.length === 1 && arr[0] === '-')) { box.append($('<span class="vfz-tile-sub">').text('Not assigned')); return; }
    $.each(arr, function (_, ip) {
      var a = $('<a href="#" class="vfz-copy" title="Copy">').attr('data-copy', ip).html(self.ic.copy);
      box.append($('<span class="vfz-ip">').append($('<span>').text(ip)).append(a));
    });
  },

  copy: function (t, el) {
    if (!t || t === '-') return;
    var ok = function () { var $e = $(el); $e.css('color', '#16a34a'); setTimeout(function () { $e.css('color', ''); }, 900); };
    if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(t).then(ok); }
    else { var x = document.createElement('textarea'); x.value = t; document.body.appendChild(x); x.select(); try { document.execCommand('copy'); ok(); } catch (e) {} document.body.removeChild(x); }
  },

  modal: function () {
    if ($('#vfz-modal').length) return $('#vfz-modal');
    var m = $('<div id="vfz-modal" class="vfz vfz-modal" role="dialog" aria-modal="true">' +
      '<div class="vfz-modal-box"><div class="vfz-modal-ic"></div><h4></h4><p></p>' +
      '<div class="vfz-modal-actions"><button type="button" class="vfz-btn vfz-btn-ghost vfz-m-cancel">Cancel</button>' +
      '<button type="button" class="vfz-btn vfz-btn-primary vfz-m-ok"></button></div></div></div>');
    $('body').append(m);
    m.on('click', function (e) { if (e.target === this) m.removeClass('vfz-open'); });
    m.find('.vfz-m-cancel').on('click', function () { m.removeClass('vfz-open'); });
    $(document).on('keydown', function (e) { if (e.key === 'Escape') m.removeClass('vfz-open'); });
    return m;
  },
  confirm: function (action) {
    var a = this.actions[action], self = this; if (!a) return;
    var m = this.modal();
    m.find('.vfz-modal-ic').css('background', a.color).html(this.ic[action]);
    m.find('h4').text(a.title); m.find('p').text(a.text);
    m.find('.vfz-m-ok').text(a.btn).css({ background: a.color, boxShadow: 'none' }).off('click').on('click', function () { m.removeClass('vfz-open'); self.power(action); });
    m.addClass('vfz-open'); m.find('.vfz-m-ok').trigger('focus');
  },

  power: function (action) {
    var self = this, a = this.actions[action];
    $('#vfz-power-alert').hide();
    $('.vfz-power').prop('disabled', true);
    this.setStatus('busy', 'Sending request');
    $.ajax({ type: 'POST', dataType: 'json', cache: false, url: this.ep('powerAction'), data: { powerAction: action }, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .done(function (r) {
        if (r && r.success) {
          $('#vfz-power-alert').removeClass('vfz-alert-danger').text(a.done + ' Status will update automatically.').show();
          self.setStatus('busy', 'Working');
          self.poll();
        } else {
          $('#vfz-power-alert').addClass('vfz-alert-danger').text((r && r.errors) || 'Something went wrong. Please try again.').show();
          self.load(false);
        }
      })
      .fail(function () { $('#vfz-power-alert').addClass('vfz-alert-danger').text('Something went wrong. Please try again.').show(); self.load(false); });
  },
  vnc: function () {
    var name = 'vfzvnc_' + String(this.sid).replace(/\W/g, '');
    var w = window.open('', name, 'width=1100,height=760,menubar=no,toolbar=no,location=no,status=no,resizable=yes,scrollbars=no');
    if (w) { try { w.document.title = 'VNC Console'; w.document.body.style.cssText = 'margin:0;background:#03131c;color:#a3b9c7;font-family:system-ui,sans-serif;display:flex;align-items:center;justify-content:center;height:100vh'; w.document.body.textContent = 'Opening console...'; } catch (e) {} }
    var f = $('<form method="POST" style="display:none"></form>').attr('action', this.ep('vncViewer')).attr('target', w ? name : '_blank');
    $('body').append(f); f[0].submit(); f.remove();
    var b = $('#vfz-vnc-btn').prop('disabled', true); setTimeout(function () { b.prop('disabled', false); }, 5000);
  },
  /* ZenexCloud: Reinstall OS */
  riIcon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/></svg>',
  riPost: function (act, data) {
    return $.ajax({ type: 'POST', dataType: 'json', cache: false, url: this.ep(act), data: data || {}, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
  },
  riLoad: function () {
    var self = this, sel = $('#vfz-ri-select');
    if (!sel.length) return;
    var none = function (msg) { sel.empty().append($('<option value="">').text(msg)).prop('disabled', true); self.riToggle(); };
    this.riPost('osTemplates').done(function (r) {
      if (!(r && r.success && r.data && r.data.templates && r.data.templates.length)) { none((r && r.errors) || 'Operating systems unavailable'); return; }
      sel.empty().append($('<option value="">').text('Select an operating system'));
      var groups = {}, order = [], cur = r.data.current;
      $.each(r.data.templates, function (_, t) {
        var f = t.family || 'Other';
        if (!groups[f]) { groups[f] = $('<optgroup>').attr('label', f); order.push(f); }
        groups[f].append($('<option>').val(t.id).attr('data-label', t.label).text(t.label + (cur === t.id ? '  (current)' : '')));
      });
      $.each(order, function (_, f) { sel.append(groups[f]); });
      sel.prop('disabled', false); self.riToggle();
    }).fail(function () { none('Operating systems unavailable'); });
  },
  riFocus: function () {
    var card = $('#vfz-ri-card');
    if (!card.length) return;
    var info = $('a[menuitemname="Information"]');
    if (info.length && !info.hasClass('active')) info.trigger('click');
    $('html,body').animate({ scrollTop: Math.max(0, card.offset().top - 90) }, 350, function () {
      card.removeClass('vfz-flash'); void card[0].offsetWidth; card.addClass('vfz-flash');
      var sel = $('#vfz-ri-select'); if (!sel.prop('disabled')) sel.trigger('focus');
    });
  },
  riToggle: function () { $('#vfz-ri-btn').prop('disabled', !$('#vfz-ri-select').val()); },
  riModal: function () {
    if ($('#vfz-ri-modal').length) return $('#vfz-ri-modal');
    var m = $('<div id="vfz-ri-modal" class="vfz vfz-modal" role="dialog" aria-modal="true">' +
      '<div class="vfz-modal-box"><div class="vfz-modal-ic" style="background:#dc2626">' + this.riIcon + '</div>' +
      '<h4>Reinstall operating system?</h4><p class="vfz-ri-msg"></p>' +
      '<label class="vfz-ri-label" for="vfz-ri-input">Type <b>REINSTALL</b> to confirm</label>' +
      '<input type="text" id="vfz-ri-input" class="vfz-ri-input" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="REINSTALL">' +
      '<div class="vfz-modal-actions"><button type="button" class="vfz-btn vfz-btn-ghost vfz-ri-cancel">Cancel</button>' +
      '<button type="button" class="vfz-btn vfz-btn-danger vfz-ri-ok" disabled>Reinstall</button></div></div></div>');
    $('body').append(m);
    var close = function () { m.removeClass('vfz-open'); };
    m.on('click', function (e) { if (e.target === this) close(); });
    m.find('.vfz-ri-cancel').on('click', close);
    $(document).on('keydown', function (e) { if (e.key === 'Escape') close(); });
    m.find('.vfz-ri-input').on('input', function () { m.find('.vfz-ri-ok').prop('disabled', $.trim($(this).val()).toUpperCase() !== 'REINSTALL'); })
      .on('keydown', function (e) { if (e.key === 'Enter' && !m.find('.vfz-ri-ok').prop('disabled')) m.find('.vfz-ri-ok').trigger('click'); });
    return m;
  },
  riConfirm: function () {
    var self = this, opt = $('#vfz-ri-select option:selected'), id = opt.val();
    if (!id) return;
    var label = opt.attr('data-label') || opt.text(), m = this.riModal();
    m.find('.vfz-ri-msg').text('Your server will be wiped and ' + label + ' will be installed. All files, databases and settings on the server will be permanently deleted. This cannot be undone.');
    m.find('.vfz-ri-input').val(''); m.find('.vfz-ri-ok').prop('disabled', true).off('click').on('click', function () { m.removeClass('vfz-open'); self.reinstall(id, label); });
    m.addClass('vfz-open'); setTimeout(function () { m.find('.vfz-ri-input').trigger('focus'); }, 50);
  },
  reinstall: function (id, label) {
    var self = this, al = $('#vfz-ri-alert');
    al.hide(); $('#vfz-ri-btn,#vfz-ri-select').prop('disabled', true); $('#vfz-ri-spinner').show();
    this.riPost('reinstallOs', { templateId: id, confirm: 'REINSTALL' })
      .done(function (r) {
        if (r && r.success) {
          al.removeClass('vfz-alert-danger').text('Reinstall started: ' + label + '. This usually takes 1-5 minutes. When it finishes, click Show in the Root Password card to get the new password.').show();
          if (typeof vfRootPwHide === 'function') vfRootPwHide();
          self.setStatus('busy', 'Installing OS');
          $('.vfz-power,#vfz-vnc-btn').prop('disabled', true);
          self.poll();
          setTimeout(function () { self.riLoad(); }, 120000);
        } else {
          al.addClass('vfz-alert-danger').text((r && r.errors) || 'Something went wrong. Please try again.').show();
          $('#vfz-ri-select').prop('disabled', false); self.riToggle();
        }
      })
      .fail(function () { al.addClass('vfz-alert-danger').text('Something went wrong. Please try again.').show(); $('#vfz-ri-select').prop('disabled', false); self.riToggle(); })
      .always(function () { $('#vfz-ri-spinner').hide(); });
  },
  poll: function () {
    var self = this;
    $.each(this.timers, function (_, t) { clearTimeout(t); }); this.timers = [];
    $.each([5000, 12000, 22000, 40000, 70000], function (_, ms) { self.timers.push(setTimeout(function () { self.load(false); }, ms)); });
  }
};
jQuery(function () { var h = jQuery('#vfz-hero'); if (h.length && h.data('sid')) vfz.init(String(h.data('sid')), String(h.data('url'))); });

/* ===== ZenexCloud: Reinstall OS page ===== */
var vfzRip = {
  sid: null, url: null, picked: null, busy: false,
  init: function (el) {
    var self = this;
    this.sid = String(el.data('sid')); this.url = String(el.data('url')); this.overview = String(el.data('overview') || '');
    $(document).on('click', '.vfz-rip-tile', function (e) { if ($(e.target).is('select,option')) return; self.pick($(this)); });
    $(document).on('change', '.vfz-rip-ver', function () { self.pick($(this).closest('.vfz-rip-tile')); });
    $(document).on('keydown', '.vfz-rip-tile', function (e) { if ((e.key === 'Enter' || e.key === ' ') && !$(e.target).is('select')) { e.preventDefault(); self.pick($(this)); } });
    $(document).on('click', '#vfz-rip-btn', function () { if (!$(this).prop('disabled')) self.confirm(); });
    $(document).on('input', '#vfz-rip-q', function () { self.filter($(this).val()); });
    // Opened while an install is already running: follow it live instead of a static warning.
    if (String(el.data('building')) === '1') {
      this.busy = true; $('#vfz-rip-grid').addClass('vfz-rip-busy'); $('.vfz-rip-ver').prop('disabled', true);
      var anchor = $('#vfz-rip-buildalert'), box = $('<div></div>');
      if (anchor.length) { anchor.after(box); anchor.hide(); } else { box.insertAfter('#vfz-rip-alert'); }
      this.track(box, null, null);
    }
  },
  track: function (box, label, elapsed) {
    var self = this;
    vfzBuild.start({ sid: this.sid, url: this.url, box: box, label: label, elapsed: elapsed, onDone: function () {
      try { sessionStorage.setItem('vfz_built_' + self.sid, '1'); } catch (e) {}
      $('#vfz-rip-done h3').text('Installation complete');
      vfzBuild.sub('Opening your server overview with the new root password...');
      if (self.overview) setTimeout(function () { window.location.href = self.overview; }, 1800);
    } });
  },
  ep: function (act) { return this.url + 'modules/servers/VirtFusionDirect/client.php?serviceID=' + encodeURIComponent(this.sid) + '&action=' + act; },
  current: function (tile) {
    var sel = tile.find('select.vfz-rip-ver');
    if (sel.length) { var o = sel.find('option:selected'); return { id: o.val(), label: o.attr('data-label') }; }
    var one = tile.find('.vfz-rip-ver-one'); return { id: String(one.attr('data-id')), label: one.attr('data-label') };
  },
  pick: function (tile) {
    if (this.busy || !tile.length) return;
    $('.vfz-rip-tile').removeClass('vfz-rip-on').attr('aria-checked', 'false');
    tile.addClass('vfz-rip-on').attr('aria-checked', 'true');
    var c = this.current(tile);
    this.picked = { id: c.id, label: c.label, icon: tile.attr('data-icon') };
    $('#vfz-rip-sel-label').text(c.label); $('#vfz-rip-sel-img').attr('src', this.picked.icon);
    $('#vfz-rip-bar').addClass('vfz-rip-bar-on');
    var b = $('#vfz-rip-btn'); if (!b.attr('data-locked')) b.prop('disabled', false);
  },
  filter: function (q) {
    var self = this, words = $.trim(String(q || '').toLowerCase()).split(/\s+/).filter(Boolean), any = false;
    var match = function (hay) { return words.every(function (w) { return hay.indexOf(w) !== -1; }); };
    $('.vfz-rip-tile').each(function () {
      var t = $(this), ok = !words.length || match(t.attr('data-search') || '');
      t.toggle(ok); if (ok) any = true;
      if (ok && words.length) {
        var sel = t.find('select.vfz-rip-ver'), hit = null;
        sel.find('option').each(function () { if (!hit && match($(this).attr('data-search') || '')) hit = this; });
        if (hit && sel.val() !== hit.value) { sel.val(hit.value); if (t.hasClass('vfz-rip-on')) self.pick(t); }
      }
    });
    $('#vfz-rip-empty').toggle(!any);
  },
  confirm: function () {
    var self = this; if (!this.picked) return;
    var m = vfz.riModal();
    m.find('.vfz-ri-msg').text('Your server will be wiped and ' + this.picked.label + ' will be installed. All files, databases and settings on the server will be permanently deleted. This cannot be undone.');
    m.find('.vfz-ri-input').val(''); m.find('.vfz-ri-ok').prop('disabled', true).off('click').on('click', function () { m.removeClass('vfz-open'); self.go(); });
    m.addClass('vfz-open'); setTimeout(function () { m.find('.vfz-ri-input').trigger('focus'); }, 50);
  },
  go: function () {
    var self = this, al = $('#vfz-rip-alert'), p = this.picked;
    al.hide(); this.busy = true; $('#vfz-rip-btn').prop('disabled', true); $('.vfz-rip-ver').prop('disabled', true); $('#vfz-rip-grid').addClass('vfz-rip-busy'); $('#vfz-rip-spinner').show();
    $.ajax({ type: 'POST', dataType: 'json', cache: false, url: this.ep('reinstallOs'), data: { templateId: p.id, confirm: 'REINSTALL' }, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .done(function (r) {
        if (r && r.success) {
          $('.vfz-rip-toolbar,#vfz-rip-grid,#vfz-rip-bar,.vfz-rip-warn,#vfz-rip-cool,#vfz-rip-empty').hide();
          $('#vfz-rip-done-text').text(p.label + ' is being installed on your server.');
          $('#vfz-rip-heroos').empty().append(document.createTextNode('Installing ')).append($('<b>').text(p.label)).append(document.createTextNode('...'));
          $('#vfz-rip-done').show(); $('html,body').animate({ scrollTop: Math.max(0, $('#vfz-rip-done').offset().top - 100) }, 300);
          $('#vfz-rip-done .vfz-rip-steps').hide();
          self.track($('<div></div>').insertBefore('#vfz-rip-done > .vfz-btn'), p.label, 0);
        } else {
          al.addClass('vfz-alert-danger').text((r && r.errors) || 'Something went wrong. Please try again.').show();
          self.unlock();
          $('html,body').animate({ scrollTop: Math.max(0, al.offset().top - 100) }, 300);
        }
      })
      .fail(function () { al.addClass('vfz-alert-danger').text('Something went wrong. Please try again.').show(); self.unlock(); })
      .always(function () { $('#vfz-rip-spinner').hide(); });
  },
  unlock: function () { this.busy = false; $('.vfz-rip-ver').prop('disabled', false); $('#vfz-rip-grid').removeClass('vfz-rip-busy'); $('#vfz-rip-btn').prop('disabled', !this.picked || !!$('#vfz-rip-btn').attr('data-locked')); }
};
jQuery(function () { var el = jQuery('#vfz-rip'); if (el.length && el.data('sid') && jQuery('#vfz-rip-grid').length) vfzRip.init(el); });

/* ===== ZenexCloud: live OS install progress (overview + reinstall page) ===== */
var vfzBuild = {
  active: false, o: null, t0: 0, est: 60, tickT: null, pollT: null, phase: null, synced: false, steps: ['queued', 'building', 'complete'],
  okIc: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>',
  badIc: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8v5M12 16.5h.01"/><circle cx="12" cy="12" r="9"/></svg>',
  start: function (o) {
    if (this.active) return;
    var self = this;
    this.active = true; this.o = o; this.phase = null;
    this.synced = o.elapsed !== undefined && o.elapsed !== null;
    this.t0 = Date.now() - (this.synced ? o.elapsed * 1000 : 0);
    o.box.addClass('vfz-build').attr({ role: 'status', 'aria-live': 'polite' }).html(
      '<div class="vfz-build-head"><span class="vfz-build-ic"><span class="vfz-build-spin"></span></span>' +
      '<div class="vfz-build-txt"><b class="vfz-build-title"></b><small class="vfz-build-sub"></small></div>' +
      '<span class="vfz-build-time">0:00</span></div>' +
      '<div class="vfz-build-bar"><span></span></div>' +
      '<div class="vfz-build-steps"><span data-s="queued">Preparing</span><span data-s="building">Installing OS</span><span data-s="complete">Ready</span></div>');
    this.title(o.label ? 'Installing ' + o.label + '...' : 'Installing operating system...');
    this.sub('About 1 minute. This page updates by itself, no need to reload.');
    this.step('queued');
    this.tickT = setInterval(function () { self.tick(); }, 1000); this.tick();
    this.poll(1500);
  },
  title: function (t) { this.o.box.find('.vfz-build-title').text(t); },
  sub: function (t) { if (this.o) this.o.box.find('.vfz-build-sub').text(t); },
  step: function (s) {
    var i = this.steps.indexOf(s);
    this.o.box.find('.vfz-build-steps span').each(function (k) { $(this).toggleClass('vfz-done', k < i || (s === 'complete' && k === i)).toggleClass('vfz-cur', k === i && s !== 'complete'); });
  },
  secs: function () { return Math.max(0, Math.round((Date.now() - this.t0) / 1000)); },
  tick: function () {
    var s = this.secs();
    this.o.box.find('.vfz-build-time').text(Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2));
    if (this.phase === 'complete' || this.phase === 'failed') return;
    var pct = s < this.est ? 3 + s / this.est * 82 : 85 + Math.min(10, (s - this.est) / 30);
    this.o.box.find('.vfz-build-bar span').css('width', pct.toFixed(1) + '%');
    if (s > 600) this.sub('This is taking longer than usual. It should finish soon; contact support if it is not done within 15 minutes.');
    else if (s > this.est + 5 && this.phase === 'building') this.sub('Almost done: finishing setup and booting your server...');
  },
  poll: function (ms) { var self = this; clearTimeout(this.pollT); this.pollT = setTimeout(function () { self.check(); }, ms); },
  check: function () {
    var self = this, o = this.o;
    $.ajax({ type: 'GET', dataType: 'json', cache: false, url: o.url + 'modules/servers/VirtFusionDirect/client.php?serviceID=' + encodeURIComponent(o.sid) + '&action=buildStatus' })
      .done(function (r) {
        if (!(r && r.success && r.data)) { self.poll(5000); return; }
        var d = r.data;
        if (!self.synced && d.elapsed !== null && d.elapsed !== undefined) { self.t0 = Date.now() - d.elapsed * 1000; self.synced = true; }
        if (d.label && !o.label && d.phase === 'installing') { o.label = d.label; self.title('Installing ' + d.label + '...'); }
        if (d.phase === 'complete') { self.finish(); return; }
        if (d.phase === 'failed') { self.fail(); return; }
        if (d.phase === 'installing') { self.phase = d.state === 'queued' ? 'queued' : 'building'; self.step(self.phase); }
        else if (d.phase === 'waiting') { self.phase = 'queued'; self.step('queued'); self.sub('Your installation is queued and will start within a few minutes.'); }
        else if (d.phase === 'idle' && self.secs() > 90) { self.fail(); return; }
        self.poll(self.secs() > 300 ? 10000 : 4000);
      })
      .fail(function () { self.poll(6000); });
  },
  stop: function () { clearInterval(this.tickT); clearTimeout(this.pollT); this.active = false; },
  finish: function () {
    this.phase = 'complete'; this.stop(); this.step('complete');
    this.o.box.addClass('vfz-build-ok').find('.vfz-build-ic').html(this.okIc);
    this.o.box.find('.vfz-build-bar span').css('width', '100%');
    this.title('Installation complete' + (this.o.label ? ': ' + this.o.label : ''));
    this.sub('Your server is ready. Loading your new root password...');
    if (typeof this.o.onDone === 'function') this.o.onDone();
  },
  fail: function () {
    this.phase = 'failed'; this.stop();
    this.o.box.addClass('vfz-build-bad').find('.vfz-build-ic').html(this.badIc);
    this.title('The installation did not finish');
    this.sub('Our team has been notified. Please contact support and we will sort it out quickly.');
  }
};