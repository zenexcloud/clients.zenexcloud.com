{if $errorMessage}
    <div class="alert alert-warning" role="alert">
        {$errorMessage|escape}
    </div>
{/if}
{if $successMessage}
    <div class="alert alert-success" role="alert">
        {$successMessage|escape}
    </div>
{/if}
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default card mb-3">
            <div class="panel-heading card-header">
                <strong>Managed Backup Service</strong>
                <span class="label label-{if $serviceStatus == 'active'}success{elseif $serviceStatus == 'suspended'}warning{else}default{/if} badge float-right" style="margin-left: 5px; color: #fff !important;">
                    {$serviceStatus|ucfirst|escape}
                </span>
            </div>
            <div class="panel-body card-body">
                <div class="row text-center">
                    <div class="col-sm-4">
                        <div class="text-muted">Storage used</div>
                        <strong>{$storageUsed|escape} / {$storageQuota|escape}</strong>
                        <div class="progress mt-2" style="height:8px">
                            <div class="progress-bar{if $storageUsedPercent >= 90} bg-danger{elseif $storageUsedPercent >= 75} bg-warning{/if}"
                                 role="progressbar" style="width:{$storageUsedPercent|escape:'html'}%"
                                 aria-valuenow="{$storageUsedPercent|escape:'html'}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="text-muted">Devices</div>
                        <strong>{$deviceCount|escape} / {$deviceLimit|escape}</strong>
                    </div>
                    <div class="col-sm-4">
                        <div class="text-muted">Retention</div>
                        <strong>{$retentionDays|escape} days</strong>
                    </div>
                </div>
                <hr>
                <dl class="row mb-0">
                    <dt class="col-sm-4">Last snapshot</dt>
                    <dd class="col-sm-8">{$lastSnapshot|escape}</dd>
                    <dt class="col-sm-4">Dashboard</dt>
                    <dd class="col-sm-8">
                        {if $dashboardUrl}
                            <a href="{$dashboardUrl|escape:'html'}" target="_blank" rel="noopener noreferrer">
                                {$dashboardUrl|escape}
                            </a>
                        {else}
                            Not available
                        {/if}
                    </dd>
                    <dt class="col-sm-4">Email</dt>
                    <dd class="col-sm-8"><code>{$customerEmail|default:'Not available'|escape}</code></dd>
                    <dt class="col-sm-4">Password</dt>
                    <dd class="col-sm-8">
                        {if $servicePassword}
                            <code id="kopia-service-password">••••••••••••</code>
                            <button type="button" class="btn btn-default btn-sm ml-2" id="kopia-show-password">Show</button>
                        {else}
                            Not available
                        {/if}
                    </dd>
                </dl>
            </div>
        </div>
    </div>

</div>

<div class="panel panel-default card mt-3">
    <div class="panel-heading card-header"><strong>Backup snapshots</strong></div>
    <div class="table-responsive">
        <table class="table table-striped mb-0">
            <thead>
                <tr>
                    <th>Created</th>
                    <th>Source</th>
                    <th>Size</th>
                    <th>Status</th>
                    {if $restoreEnabled}<th>Restore</th>{/if}
                </tr>
            </thead>
            <tbody>
                {if $snapshots|@count > 0}
                    {foreach $snapshots as $snapshot}
                        <tr>
                            <td>{$snapshot.createdAt|escape}</td>
                            <td><code>{$snapshot.source|escape}</code></td>
                            <td>{$snapshot.size|escape}</td>
                            <td>{$snapshot.status|ucfirst|escape}</td>
                            {if $restoreEnabled}
                                <td style="min-width:260px">
                                    <form method="post" action="">
                                        <input type="hidden" name="token" value="{$token|escape:'html'}">
                                        <input type="hidden" name="kopia_action" value="restore">
                                        <input type="hidden" name="snapshot_id" value="{$snapshot.id|escape:'html'}">
                                        <div class="input-group input-group-sm">
                                            <input class="form-control" type="text" name="target_path" maxlength="1024"
                                                   pattern="(?!/)(?!.*(^|/)\.\.(/|$))[A-Za-z0-9._/-]+"
                                                   title="Use a relative path without .., for example restores/backup-20260720"
                                                   placeholder="Relative target, e.g. restores/backup-20260720">
                                            <span class="input-group-btn input-group-append">
                                                <button class="btn btn-warning" type="submit"
                                                        onclick="return confirm('Start restore for this snapshot?');">Restore</button>
                                            </span>
                                        </div>
                                    </form>
                                </td>
                            {/if}
                        </tr>
                    {/foreach}
                {else}
                    <tr><td colspan="{if $restoreEnabled}5{else}4{/if}" class="text-center text-muted">No snapshots found.</td></tr>
                {/if}
            </tbody>
        </table>
    </div>
</div>

{if $restoreJobs|@count > 0}
    <div class="panel panel-default card mt-3">
        <div class="panel-heading card-header"><strong>Recent restores</strong></div>
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead><tr><th>Requested</th><th>Snapshot</th><th>Target</th><th>Status</th><th>Message</th></tr></thead>
                <tbody>
                    {foreach $restoreJobs as $restore}
                        <tr>
                            <td>{$restore.createdAt|escape}</td>
                            <td><code>{$restore.snapshotId|escape}</code></td>
                            <td><code>{$restore.targetPath|escape}</code></td>
                            <td>{$restore.status|ucfirst|escape}</td>
                            <td>{$restore.message|escape}</td>
                        </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
    </div>
{/if}

{if $servicePassword}
    <script>
    (function () {
        var button = document.getElementById('kopia-show-password');
        var field = document.getElementById('kopia-service-password');
        if (!button || !field) return;
        var password = {$servicePasswordJson nofilter};
        var visible = false;
        button.addEventListener('click', function () {
            visible = !visible;
            field.textContent = visible ? password : '••••••••••••';
            button.textContent = visible ? 'Hide' : 'Show';
        });
    }());
    </script>
{/if}
