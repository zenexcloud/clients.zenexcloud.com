<?php
/**
 * R&D: preview the ERP sales payload for paid invoices (new order OR renewal).
 * Nothing is sent to the ERP from this file.
 *
 *   Browser (only when logged in to WHMCS admin, otherwise 403):
 *     r&d.php                 -> 403 Forbidden (id required)
 *     r&d.php?id=2482         -> ERP payload of one invoice
 *     r&d.php?id=2482&debug=1 -> payload + items/payments
 *   CLI:
 *     php 'r&d.php' 2482
 */

ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('serialize_precision', '-1'); // 494.15, not 494.1499999...

require_once __DIR__ . '/init.php';

use WHMCS\Database\Capsule;

// cPanel's `php` may be the CGI binary, so: no client IP = command line
$isCli  = (PHP_SAPI === 'cli' || empty($_SERVER['REMOTE_ADDR']));
$cliArg = $argv[1] ?? ($_SERVER['argv'][1] ?? 0);

$invoiceID = (int) ($isCli ? $cliArg : ($_GET['id'] ?? 0));
$isAdmin   = $isCli || !empty($_SESSION['adminid']);   // WHMCS admin session
$debug     = !empty($_GET['debug']);

// Not a logged-in WHMCS admin, or no valid invoice id -> Forbidden
if (!$isAdmin || $invoiceID <= 0) {
    http_response_code(403);
    exit('Forbidden');
}

if (!$isCli) {
    header('Content-Type: application/json');
}

/**
 * Build the ERP payload for one invoice.
 * Returns ['sale_type' => new|renew|other, 'payload' => [...], 'check' => [...]] or null.
 */
function erpBuildPayload(int $invoiceID): ?array
{
    $invoice = Capsule::table('tblinvoices')->where('id', $invoiceID)->first();
    if (!$invoice) {
        return null;
    }

    $client = Capsule::table('tblclients')->where('id', $invoice->userid)->first();
    $order  = Capsule::table('tblorders')->where('invoiceid', $invoice->id)->first();
    $items  = Capsule::table('tblinvoiceitems')->where('invoiceid', $invoice->id)->orderBy('id')->get();

    // All payment transactions (an invoice can be paid in several parts)
    $payments = Capsule::table('tblaccounts')
        ->where('invoiceid', $invoice->id)
        ->get(['id', 'date', 'gateway', 'transid', 'amountin', 'fees', 'amountout']);

    $paidIn = 0.0;
    $fees   = 0.0;
    foreach ($payments as $p) {
        $paidIn += (float) $p->amountin - (float) $p->amountout;
        $fees   += (float) $p->fees;
    }

    $domainTypes = ['DomainRegister', 'DomainTransfer', 'Domain', 'DomainAddonDNS', 'DomainAddonEMF', 'DomainAddonIDP', 'PromoDomain'];
    $skipTypes   = ['AddFunds', 'Invoice'];   // credit top-up / mass-pay: not a sale
    $taxRate     = (float) $invoice->taxrate + (float) $invoice->taxrate2;

    $serviceItems    = 0;
    $originalOrderId = null;
    $serviceId       = null;   // WHMCS service id, used when there is no original order
    $lines           = [];   // product_ref => amount incl. tax
    $debugItems      = [];

    foreach ($items as $it) {
        $amount = (float) $it->amount;
        $ref    = null;
        $isService = in_array($it->type, ['Hosting', 'Addon', 'Upgrade'], true) || in_array($it->type, $domainTypes, true);
        if ($isService) {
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

        // product_ref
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

        $gross = $amount + ($it->taxed ? $amount * $taxRate / 100 : 0);

        $debugItems[] = [
            'item_id'     => $it->id,
            'type'        => $it->type,
            'relid'       => $it->relid,
            'description' => $it->description,
            'amount'      => $amount,
            'taxed'       => (bool) $it->taxed,
            'with_tax'    => round($gross, 2),
            'product_ref' => $ref ?? '(skipped)',
        ];

        if ($ref) {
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

    // EXACT ERP structure
    $payload = [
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
        // new  : "1511"
        // renew: "387-R2344" (original order - R + renewal invoice), unique per renewal
        'campaign_order_id' => $order
                                ? (string) $order->id
                                : ($originalOrderId
                                    ? $originalOrderId . '-R' . $invoice->id      // "387-R2344"
                                    : 'S' . $serviceId . '-R' . $invoice->id),    // "S412-R2408" (service has no order)
        'product'           => $productList,
    ];

    return [
        'sale_type' => $saleType,
        'payload'   => $payload,
        'check'     => [
            'invoice_status'    => $invoice->status,
            'invoice_subtotal'  => (float) $invoice->subtotal,
            'invoice_tax'       => (float) $invoice->tax + (float) $invoice->tax2,
            'invoice_credit'    => (float) $invoice->credit,
            'invoice_total'     => (float) $invoice->total,
            'gateway_paid_in'   => round($paidIn, 2),
            'product_sum'       => round($productSum, 2),
            'matches_invoice'   => abs($productSum - ((float) $invoice->subtotal + (float) $invoice->tax + (float) $invoice->tax2)) < 0.01,
            'original_order_id' => $originalOrderId,
            'payments'          => $payments,
            'items'             => $debugItems,
        ],
    ];
}

// ---------------------------------------------------------------------------
// One invoice
// ---------------------------------------------------------------------------
$r = erpBuildPayload($invoiceID);
if (!$r) {
    http_response_code(404);
    echo json_encode(['error' => "Invoice $invoiceID not found"]);
    exit;
}
echo json_encode($debug ? $r : $r['payload'], JSON_PRETTY_PRINT);
exit;
