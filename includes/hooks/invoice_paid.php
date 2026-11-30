<?php
/**
 * ERP sync: when an invoice is paid (new order OR renewal; $0 invoices are skipped),
 * post a sales entry to the Betopia ERP.
 *
 * - Every send is logged in table `mod_erp_sales_sync` (one row per invoice).
 * - An invoice that was sent successfully (or that the ERP already has: HTTP 409) is never sent again.
 * - Failed sends are retried on each WHMCS cron run (every 5 min), up to ERP_SYNC_MAX_ATTEMPTS.
 * - Any error here is caught, so it can never break the payment itself.
 */

use WHMCS\Database\Capsule;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

const ERP_SYNC_URL          = 'https://erp.betopiagroup.com/api/campaign/sale';
const ERP_SYNC_API_KEY      = '30a0cc83238bd959885e67d045931c5d6a122765d38abbe34d5978710f43fca3';
const ERP_SYNC_TABLE        = 'mod_erp_sales_sync';
const ERP_SYNC_MAX_ATTEMPTS = 5;

// ---------------------------------------------------------------------------
// Hooks
// ---------------------------------------------------------------------------

add_hook('InvoicePaid', 1, function ($vars) {
    try {
        zxErpSyncInvoice((int) $vars['invoiceid']);
    } catch (\Throwable $e) {
        logActivity('ERP sync: invoice #' . (int) $vars['invoiceid'] . ' error: ' . $e->getMessage());
    }
});

// Retry failed sends on every cron run
add_hook('AfterCronJob', 1, function ($vars) {
    try {
        zxErpEnsureTable();
        $failed = Capsule::table(ERP_SYNC_TABLE)
            ->where('status', 'failed')
            ->where('attempts', '<', ERP_SYNC_MAX_ATTEMPTS)
            ->orderBy('id')
            ->limit(20)
            ->pluck('invoice_id');

        foreach ($failed as $invoiceId) {
            zxErpSyncInvoice((int) $invoiceId);
        }
    } catch (\Throwable $e) {
        logActivity('ERP sync retry error: ' . $e->getMessage());
    }
});

// ---------------------------------------------------------------------------
// Sync one invoice
// ---------------------------------------------------------------------------

function zxErpSyncInvoice(int $invoiceId): void
{
    zxErpEnsureTable();

    $row = Capsule::table(ERP_SYNC_TABLE)->where('invoice_id', $invoiceId)->first();
    if ($row && in_array($row->status, ['sent', 'exists', 'skipped'], true)) {
        return; // already in ERP, never send twice
    }

    $built = zxErpBuildPayload($invoiceId);
    if (!$built) {
        return;
    }
    if ($built['sale_type'] === 'other') {
        return; // add-funds / mass-pay invoice: not a sale
    }

    $payload = $built['payload'];
    $now     = date('Y-m-d H:i:s');

    // $0 invoices are not sent to the ERP; just record them as skipped
    if ((float) $payload['total_amount'] <= 0) {
        $skip = [
            'sale_type'  => $built['sale_type'],
            'status'     => 'skipped',
            'http_code'  => null,
            'payload'    => zxErpJson($payload),
            'response'   => null,
            'error'      => '$0 invoice - not sent to ERP',
            'updated_at' => $now,
        ];
        if ($row) {
            Capsule::table(ERP_SYNC_TABLE)->where('id', $row->id)->update($skip);
        } else {
            Capsule::table(ERP_SYNC_TABLE)->insert($skip + ['invoice_id' => $invoiceId, 'attempts' => 0, 'created_at' => $now]);
        }
        return;
    }

    $result  = zxErpSend($payload);

    $data = [
        'sale_type'  => $built['sale_type'],
        // 409 = ERP already has this campaign_order_id -> treat as done, no retry
        'status'     => $result['ok'] ? 'sent' : ($result['http_code'] === 409 ? 'exists' : 'failed'),
        'http_code'  => $result['http_code'],
        'payload'    => zxErpJson($payload),
        'response'   => mb_substr((string) $result['response'], 0, 5000),
        'error'      => $result['error'] ?: null,
        'updated_at' => $now,
    ];

    if ($row) {
        Capsule::table(ERP_SYNC_TABLE)->where('id', $row->id)
            ->update($data + ['attempts' => $row->attempts + 1]);
    } else {
        Capsule::table(ERP_SYNC_TABLE)->insert($data + [
            'invoice_id' => $invoiceId,
            'attempts'   => 1,
            'created_at' => $now,
        ]);
    }

    // Also visible in Utilities > Logs > Module Log (when module logging is on)
    logModuleCall('erp_sync', 'campaign/sale (' . $built['sale_type'] . ')', $payload,
        $result['response'] ?: $result['error'], null, [ERP_SYNC_API_KEY]);

    if (!$result['ok'] && $result['http_code'] !== 409) {
        logActivity("ERP sync: invoice #$invoiceId failed (HTTP {$result['http_code']}) "
            . ($result['error'] ?: mb_substr((string) $result['response'], 0, 200)));
    }
}

function zxErpSend(array $payload): array
{
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => ERP_SYNC_URL,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Accept: application/json',
            'x-api-key: ' . ERP_SYNC_API_KEY,
        ],
        CURLOPT_POSTFIELDS     => zxErpJson($payload),
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 15,   // keep the customer's payment page fast; cron retries
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $response = curl_exec($ch);
    $error    = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'ok'        => $response !== false && $httpCode >= 200 && $httpCode < 300,
        'http_code' => $httpCode,
        'response'  => $response === false ? '' : $response,
        'error'     => $error,
    ];
}

// json_encode with clean decimals (494.15, not 494.14999999999998)
function zxErpJson(array $data): string
{
    $old = ini_get('serialize_precision');
    ini_set('serialize_precision', '-1');
    $json = json_encode($data, JSON_UNESCAPED_UNICODE);
    ini_set('serialize_precision', $old);
    return $json;
}

function zxErpEnsureTable(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $schema = Capsule::schema();
    if (!$schema->hasTable(ERP_SYNC_TABLE)) {
        $schema->create(ERP_SYNC_TABLE, function ($t) {
            $t->increments('id');
            $t->integer('invoice_id')->unique();
            $t->string('sale_type', 10);
            $t->string('status', 10)->index();      // sent | exists | failed | skipped
            $t->integer('attempts')->default(0);
            $t->integer('http_code')->nullable();
            $t->text('payload')->nullable();
            $t->text('response')->nullable();
            $t->text('error')->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
        });
    }
    $done = true;
}

// ---------------------------------------------------------------------------
// Build the ERP payload (same logic as r&d.php)
// ---------------------------------------------------------------------------

function zxErpBuildPayload(int $invoiceID): ?array
{
    $invoice = Capsule::table('tblinvoices')->where('id', $invoiceID)->first();
    if (!$invoice) {
        return null;
    }

    $client = Capsule::table('tblclients')->where('id', $invoice->userid)->first();
    $order  = Capsule::table('tblorders')->where('invoiceid', $invoice->id)->first();
    $items  = Capsule::table('tblinvoiceitems')->where('invoiceid', $invoice->id)->orderBy('id')->get();

    // All payment transactions (an invoice can be paid in several parts)
    $fees = 0.0;
    foreach (Capsule::table('tblaccounts')->where('invoiceid', $invoice->id)->get(['fees']) as $p) {
        $fees += (float) $p->fees;
    }

    $domainTypes = ['DomainRegister', 'DomainTransfer', 'Domain', 'DomainAddonDNS', 'DomainAddonEMF', 'DomainAddonIDP', 'PromoDomain'];
    $skipTypes   = ['AddFunds', 'Invoice'];
    $taxRate     = (float) $invoice->taxrate + (float) $invoice->taxrate2;

    $serviceItems    = 0;
    $originalOrderId = null;
    $serviceId       = null;   // WHMCS service id, used when there is no original order
    $lines           = [];

    foreach ($items as $it) {
        $amount = (float) $it->amount;
        $ref    = null;

        if (in_array($it->type, ['Hosting', 'Addon', 'Upgrade'], true) || in_array($it->type, $domainTypes, true)) {
            $serviceItems++;
            if (!$serviceId && $it->relid) {
                $serviceId = (int) $it->relid;
            }
        }

        // Original WHMCS order of the service being renewed
        if (!$originalOrderId && $it->relid) {
            if ($it->type === 'Hosting') {
                $originalOrderId = Capsule::table('tblhosting')->where('id', $it->relid)->value('orderid');
            } elseif ($it->type === 'Addon') {
                $originalOrderId = Capsule::table('tblhostingaddons')->where('id', $it->relid)->value('orderid');
            } elseif (in_array($it->type, $domainTypes, true)) {
                $originalOrderId = Capsule::table('tbldomains')->where('id', $it->relid)->value('orderid');
            }
        }

        if (in_array($it->type, $skipTypes, true)) {
            $ref = null;
        } elseif (in_array($it->type, $domainTypes, true)) {
            $ref = 'Domain';
        } elseif ($it->type === 'LateFee') {
            $ref = 'Late Fee';
        } elseif ($it->type === 'Hosting' || $it->type === 'PromoHosting') {
            $ref = Capsule::table('tblhosting as h')
                ->join('tblproducts as p', 'p.id', '=', 'h.packageid')
                ->where('h.id', $it->relid)
                ->value('p.name');
        } elseif ($it->type === 'Addon') {
            $addon = Capsule::table('tblhostingaddons as ha')
                ->leftJoin('tbladdons as a', 'a.id', '=', 'ha.addonid')
                ->where('ha.id', $it->relid)
                ->first(['ha.name as custom_name', 'a.name as addon_name']);
            $ref = $addon ? ($addon->addon_name ?: $addon->custom_name) : null;
        } elseif ($it->type === 'Upgrade') {
            $ref = Capsule::table('tblupgrades as u')
                ->join('tblhosting as h', 'h.id', '=', 'u.relid')
                ->join('tblproducts as p', 'p.id', '=', 'h.packageid')
                ->where('u.id', $it->relid)
                ->value('p.name');
        }
        if (!$ref && !in_array($it->type, $skipTypes, true)) {
            $ref = trim(strtok((string) $it->description, "\n")) ?: ($it->type ?: 'Other');
        }

        if ($ref) {
            $gross = $amount + ($it->taxed ? $amount * $taxRate / 100 : 0);
            $lines[$ref] = ($lines[$ref] ?? 0) + $gross;
        }
    }

    $saleType = $order ? 'new' : ($serviceItems > 0 ? 'renew' : 'other');

    $productList = [];
    $productSum  = 0.0;
    foreach ($lines as $ref => $amt) {
        $productList[] = [
            'product_ref'    => $ref,
            'quantity'       => 1,
            'product_amount' => round($amt, 2),
        ];
        $productSum += round($amt, 2);
    }

    return [
        'sale_type' => $saleType,
        'payload'   => [
            // new  : WHMCS order of this invoice
            // renew: WHMCS order that originally created the service (no order -> WHMCS service id)
            'order_id'          => $order ? (int) $order->id : ($originalOrderId ? (int) $originalOrderId : $serviceId),
            'invoice_number'    => (string) $invoice->id,
            'customer_name'     => trim(($client->firstname ?? '') . ' ' . ($client->lastname ?? '')),
            'coupon_code'       => (string) ($order->promocode ?? ''),
            'incoming_date'     => date('Y-m-d', strtotime($invoice->datepaid ?: $invoice->date)),
            'total_amount'      => round($productSum, 2),
            'stripe_fee'        => round($fees, 2),
            'description'       => 'Automatic sales entry posted from WHMCS',
            // new: "1511"   renew: "387-R2344" (original order - R + renewal invoice)
            'campaign_order_id' => $order
                                    ? (string) $order->id
                                    : ($originalOrderId
                                    ? $originalOrderId . '-R' . $invoice->id      // "387-R2344"
                                    : 'S' . $serviceId . '-R' . $invoice->id),    // "S412-R2408" (service has no order)
            'product'           => $productList,
        ],
    ];
}
