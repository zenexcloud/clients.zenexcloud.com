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
    this.load(true);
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
  poll: function () {
    var self = this;
    $.each(this.timers, function (_, t) { clearTimeout(t); }); this.timers = [];
    $.each([5000, 12000, 22000, 40000, 70000], function (_, ms) { self.timers.push(setTimeout(function () { self.load(false); }, ms)); });
  }
};
jQuery(function () { var h = jQuery('#vfz-hero'); if (h.length && h.data('sid')) vfz.init(String(h.data('sid')), String(h.data('url'))); });
