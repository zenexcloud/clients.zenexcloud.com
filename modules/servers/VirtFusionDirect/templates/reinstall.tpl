<link href="{$systemURL}modules/servers/VirtFusionDirect/templates/css/module.css?v=zc19" rel="stylesheet"><script src="{$systemURL}modules/servers/VirtFusionDirect/templates/js/module.js?v=zc19"></script>
<div class="vfz vfz-rip" id="vfz-rip" data-sid="{$serviceid}" data-url="{$systemURL}" data-overview="{$overviewUrl|escape:'html'}" data-building="{if $ri.state eq 'building' || $ri.state eq 'queued'}1{/if}">
{if $serviceStatus neq 'Active'}
<div class="vfz-card vfz-card-notice"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/></svg><div><h3>Reinstall unavailable</h3><p>The operating system can only be reinstalled while the service is active. Current status: <b>{$serviceStatus|escape:'html'}</b></p></div></div>
{elseif $ri.error}
<div class="vfz-card vfz-card-notice"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/></svg><div><h3>Reinstall unavailable</h3><p>{$ri.error|escape:'html'}</p><p class="vfz-rip-back-p"><a href="{$overviewUrl|escape:'html'}" class="vfz-btn vfz-btn-ghost">Back to server overview</a></p></div></div>
{else}
<div class="vfz-hero vfz-rip-hero"><div class="vfz-hero-row"><div class="vfz-hero-id"><span class="vfz-rip-cur-logo"><img src="{$ri.currentIcon|escape:'html'}" alt=""></span><div class="vfz-hero-text"><div class="vfz-hero-title">Reinstall Operating System</div><div class="vfz-hero-os" id="vfz-rip-heroos">Currently running <b>{$ri.currentLabel|escape:'html'}</b></div></div></div><a href="{$overviewUrl|escape:'html'}" class="vfz-rip-backlink"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>Back to overview</a></div>
<div class="vfz-hero-meta"><div class="vfz-meta"><span>Hostname</span><b>{if $ri.hostname}{$ri.hostname|escape:'html'}{else}Not set{/if}</b></div><div class="vfz-meta"><span>Primary IPv4</span><b><span>{if $ri.ip}{$ri.ip|escape:'html'}{else}-{/if}</span></b></div><div class="vfz-meta"><span>Available OS</span><b>{$ri.total} templates</b></div></div></div>

<div class="vfz-rip-warn"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/></svg><div><b>All data on this server will be permanently erased.</b> Files, databases, users and settings are removed and cannot be recovered. Take a backup first. Your IP address and hostname stay the same.</div></div>
{if $ri.suspended}<div class="vfz-alert vfz-alert-danger vfz-show">Your server is suspended. Reinstall is not available.</div>{/if}
{if $ri.state eq 'building' || $ri.state eq 'queued'}<div class="vfz-alert vfz-alert-danger vfz-show" id="vfz-rip-buildalert">An installation is already in progress. Please wait for it to finish.</div>{/if}
{if $ri.cooldownMin gt 0}<div class="vfz-alert vfz-alert-danger vfz-show" id="vfz-rip-cool">An installation was started recently. You can reinstall again in about {$ri.cooldownMin} minute(s).</div>{/if}
<div class="vfz-alert" id="vfz-rip-alert"></div>

<div class="vfz-rip-toolbar"><h3>Choose an operating system</h3><div class="vfz-rip-search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input type="text" id="vfz-rip-q" placeholder="Search e.g. Ubuntu 24.04" autocomplete="off"></div></div>

<div class="vfz-rip-grid" id="vfz-rip-grid">
{foreach $ri.groups as $g}
<div class="vfz-rip-tile{if $g.hasCurrent} vfz-rip-has-current{/if}" role="radio" aria-checked="false" tabindex="0" data-icon="{$g.icon|escape:'html'}" data-search="{$g.title|lower|escape:'html'}{foreach $g.items as $it} {$it.name|lower|escape:'html'} {$it.sub|lower|escape:'html'}{/foreach}">
  <span class="vfz-rip-check"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>
  {if $g.hasCurrent}<span class="vfz-rip-badge vfz-rip-badge-cur vfz-rip-tbadge">Current</span>{/if}
  <span class="vfz-rip-tlogo"><img src="{$g.icon|escape:'html'}" alt="" loading="lazy"></span>
  <b class="vfz-rip-tname">{$g.title|escape:'html'}</b>
  <small class="vfz-rip-tcount">{$g.count} version{if $g.count gt 1}s{/if}</small>
  {if $g.count gt 1}
  <select class="vfz-rip-ver" aria-label="{$g.title|escape:'html'} version">
  {foreach $g.items as $it}<option value="{$it.id}" title="{$it.label|escape:'html'}" data-label="{$it.label|escape:'html'}" data-search="{$g.title|lower|escape:'html'} {$it.name|lower|escape:'html'} {$it.sub|lower|escape:'html'}"{if $it.current} selected{/if}>{$it.short|escape:'html'}{if $it.current} (current){/if}{if $it.eol} (EOL){/if}</option>{/foreach}
  </select>
  {else}
  {foreach $g.items as $it}<div class="vfz-rip-ver vfz-rip-ver-one" data-id="{$it.id}" data-label="{$it.label|escape:'html'}">{$it.short|escape:'html'}{if $it.eol} (EOL){/if}</div>{/foreach}
  {/if}
</div>
{/foreach}
</div>
<div class="vfz-rip-empty" id="vfz-rip-empty">No operating system matches your search.</div>

<div class="vfz-rip-bar" id="vfz-rip-bar"><div class="vfz-rip-sel"><span class="vfz-rip-sel-logo"><img id="vfz-rip-sel-img" src="{$ri.currentIcon|escape:'html'}" alt=""></span><div><small>Selected</small><b id="vfz-rip-sel-label">Nothing selected yet</b></div></div><span id="vfz-rip-spinner" class="vfz-spin"></span><button type="button" id="vfz-rip-btn" class="vfz-btn vfz-btn-danger" disabled{if $ri.suspended || $ri.state eq 'building' || $ri.state eq 'queued'} data-locked="1"{/if}><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8 8 0 1 0-2.3 5.7"/><path d="M20 4v7h-7"/></svg>Reinstall OS</button></div>

<div class="vfz-card vfz-rip-done" id="vfz-rip-done"><div class="vfz-rip-done-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></div><h3>Reinstall started</h3><p id="vfz-rip-done-text"></p><div class="vfz-rip-steps"><div><span>1</span><p>The server is wiped and the new OS is installed (1-5 minutes).</p></div><div><span>2</span><p>The server boots automatically when installation finishes.</p></div><div><span>3</span><p>Open the server overview and click <b>Show</b> in the Root Password card to get the new password.</p></div></div><a href="{$overviewUrl|escape:'html'}" class="vfz-btn vfz-btn-primary">Go to server overview</a></div>
{/if}
</div>
