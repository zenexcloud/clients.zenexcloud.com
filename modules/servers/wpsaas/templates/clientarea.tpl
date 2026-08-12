<!-- WP SaaS Platform -- Client Area overview (see wpsaas_ClientArea in ../wpsaas.php).
     Deliberately no raw provisioningError text is ever printed here -- those
     messages are meant for platform admins (Admin Portal's Accounts page
     already surfaces them) and can contain internal detail (API names,
     account-balance specifics) that shouldn't reach a paying client. Any
     stuck/failed state below just gets a generic "we're on it" message. -->
<div class="wpsaas-overview">
    <style>
        .wpsaas-overview { max-width: 720px; }
        .wpsaas-overview .wpsaas-box {
            border: 1px solid #e3e6ea;
            border-radius: 6px;
            padding: 16px 20px;
            margin-bottom: 16px;
            background: #fff;
        }
        .wpsaas-overview .wpsaas-notice {
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 16px;
            font-size: 13px;
        }
        .wpsaas-overview .wpsaas-notice-info { background: #eef5ff; color: #1a4d8f; border: 1px solid #cfe2ff; }
        .wpsaas-overview .wpsaas-notice-warn { background: #fff8e6; color: #8a6400; border: 1px solid #ffe8a3; }
        .wpsaas-overview .wpsaas-notice-danger { background: #fdecea; color: #a33; border: 1px solid #f7c8c4; }
        .wpsaas-overview h4 { margin: 0 0 12px; font-size: 14px; text-transform: uppercase; letter-spacing: .03em; color: #6b7280; }
        .wpsaas-overview .wpsaas-meta { display: flex; flex-wrap: wrap; gap: 24px; margin-bottom: 4px; font-size: 13px; }
        .wpsaas-overview .wpsaas-meta div span { display: block; color: #8a94a6; font-size: 11px; text-transform: uppercase; }
        .wpsaas-overview .wpsaas-gauge { margin-bottom: 14px; }
        .wpsaas-overview .wpsaas-gauge-label { display: flex; justify-content: space-between; font-size: 12px; color: #4b5563; margin-bottom: 4px; }
        .wpsaas-overview .wpsaas-gauge-track { background: #eef0f3; border-radius: 999px; height: 8px; overflow: hidden; }
        .wpsaas-overview .wpsaas-gauge-fill { background: #4c8bf5; height: 100%; }
        .wpsaas-overview .wpsaas-gauge-fill.wpsaas-gauge-hot { background: #e0623d; }
        .wpsaas-overview .wpsaas-btn {
            display: inline-block; padding: 9px 18px; border-radius: 5px;
            background: #2f6fed; color: #fff !important; text-decoration: none;
            font-size: 13px; font-weight: 600;
        }
        .wpsaas-overview .wpsaas-btn:hover { background: #2559c9; }
        .wpsaas-overview .wpsaas-shortcuts { font-size: 13px; color: #6b7280; margin-top: 10px; }
    </style>

    {if $wpsaasError}
        <div class="wpsaas-notice wpsaas-notice-warn">{$wpsaasError}</div>

    {elseif $status eq 'provisioning'}
        <div class="wpsaas-box">
            <h4>Setting up your site</h4>
            <div class="wpsaas-notice wpsaas-notice-info">
                {if $provisioningError}
                    We're finishing setup on your new site -- this is taking a little longer than usual. Our team has been notified and is on it; no action is needed from you.
                {else}
                    {if $provisioningStep}{$provisioningStep}...{else}Preparing your site...{/if}
                    This usually takes a few minutes.
                {/if}
            </div>
            <div class="wpsaas-gauge">
                <div class="wpsaas-gauge-track">
                    <div class="wpsaas-gauge-fill" style="width: {if $provisioningPercent}{$provisioningPercent}{else}5{/if}%;"></div>
                </div>
            </div>
        </div>

        {if $manageUrl}
            <div class="wpsaas-box">
                <h4>Quick Shortcuts</h4>
                <a class="wpsaas-btn" href="{$manageUrl}" target="_blank" rel="noopener">Go to Panel</a>
                <div class="wpsaas-shortcuts">
                    Watch setup progress live, and everything else will unlock here as soon as your site is ready.
                </div>
            </div>
        {/if}

    {elseif $status eq 'terminated'}
        <div class="wpsaas-box">
            <div class="wpsaas-notice wpsaas-notice-warn">This service has been terminated.</div>
        </div>

    {else}
        <div class="wpsaas-box">
            <h4>Overview</h4>
            {if $status eq 'suspended'}
                <div class="wpsaas-notice wpsaas-notice-danger">This service is currently suspended.</div>
            {/if}
            <div class="wpsaas-meta">
                <div><span>Plan</span>{$planTier}</div>
                <div><span>Region</span>{$regionId}</div>
                <div>
                    <span>Site</span>
                    {if $productionUrl}<a href="{$productionUrl}" target="_blank" rel="noopener">{$productionUrl}</a>{else}{$subdomain}{/if}
                </div>
                {if $stagingUrl}
                    <div><span>Staging</span><a href="{$stagingUrl}" target="_blank" rel="noopener">{$stagingUrl}</a></div>
                {/if}
            </div>
        </div>

        {if $disk || $bandwidth}
            <div class="wpsaas-box">
                <h4>Usage</h4>
                {if $disk}
                    <div class="wpsaas-gauge">
                        <div class="wpsaas-gauge-label">
                            <span>Disk</span>
                            <span>{$disk.usedGb} GB / {$disk.capGb} GB</span>
                        </div>
                        <div class="wpsaas-gauge-track">
                            <div class="wpsaas-gauge-fill{if $disk.percent >= 90} wpsaas-gauge-hot{/if}" style="width: {$disk.percent}%;"></div>
                        </div>
                    </div>
                {/if}
                {if $bandwidth}
                    <div class="wpsaas-gauge">
                        <div class="wpsaas-gauge-label">
                            <span>Bandwidth (this month)</span>
                            <span>{$bandwidth.usedGb} GB / {$bandwidth.capGb} GB</span>
                        </div>
                        <div class="wpsaas-gauge-track">
                            <div class="wpsaas-gauge-fill{if $bandwidth.percent >= 90} wpsaas-gauge-hot{/if}" style="width: {$bandwidth.percent}%;"></div>
                        </div>
                    </div>
                {/if}
            </div>
        {/if}

        {if $manageUrl}
            <div class="wpsaas-box">
                <h4>Quick Shortcuts</h4>
                <a class="wpsaas-btn" href="{$manageUrl}" target="_blank" rel="noopener">Go to Panel</a>
                <div class="wpsaas-shortcuts">
                    Log in to WordPress, open phpMyAdmin, manage backups and domains, and view live logs -- all from your site's management panel.
                </div>
            </div>
        {/if}
    {/if}
</div>
