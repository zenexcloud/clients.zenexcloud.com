<?php

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Module\Server\VirtFusionDirect\ModuleFunctions;

function VirtFusionDirect_MetaData()
{
    return [
        'DisplayName' => 'VirtFusion Direct Provisioning',
        'APIVersion' => '1.1',
        'RequiresServer' => true,
        'ServiceSingleSignOnLabel' => false,
        'AdminSingleSignOnLabel' => false,
    ];
}

function VirtFusionDirect_ConfigOptions()
{
    return [
        "defaultHypervisorGroupId" => [
            "FriendlyName" => "Hypervisor Group ID",
            "Type" => "text",
            "Size" => "20",
            "Description" => "The default hypervisor group ID",
            "Default" => "1",
        ],
        "packageID" => [
            "FriendlyName" => "Package ID",
            "Type" => "text",
            "Size" => "20",
            "Description" => "The package ID",
            "Default" => "1",
        ],
        "defaultIPv4" => [
            "FriendlyName" => "Default IPv4",
            "Type" => "dropdown",
            "Options" => "0,1,2,3,4,5,6,7,8,9,10",
            "Description" => "The default amount of IPv4 addresses to assign to the server.",
            "Default" => "1",
        ],
    ];
}

function VirtFusionDirect_AdminCustomButtonArray()
{
    $buttonarray = array(
        "Update Server Object" => "updateServerObject",
        "Install OS from Order" => "installOsFromOrder",
    );
    return $buttonarray;
}

/**
 * ZenexCloud: install the OS selected on the order form (refuses if an OS is already installed).
 */
function VirtFusionDirect_installOsFromOrder(array $params)
{
    return (new \WHMCS\Module\Server\VirtFusionDirect\OsBuild())->adminBuildFromOrder($params);
}

/**
 *
 *
 * Service functions
 *
 */
function VirtFusionDirect_CreateAccount(array $params)
{
    return (new ModuleFunctions())->createAccount($params);
}

function VirtFusionDirect_SuspendAccount(array $params)
{
    return (new ModuleFunctions())->suspendAccount($params);
}

function VirtFusionDirect_UnsuspendAccount(array $params)
{
    return (new ModuleFunctions())->unsuspendAccount($params);
}

function VirtFusionDirect_TerminateAccount(array $params)
{
    return (new ModuleFunctions())->terminateAccount($params);
}

function VirtFusionDirect_updateServerObject(array $params)
{
    return (new ModuleFunctions())->updateServerObject($params);
}

function VirtFusionDirect_ChangePackage(array $params)
{
    return 'success';
}

function VirtFusionDirect_AdminServicesTabFields(array $params)
{
    return (new ModuleFunctions())->adminServicesTabFields($params);
}

function VirtFusionDirect_AdminServicesTabFieldsSave(array $params)
{
    (new ModuleFunctions())->adminServicesTabFieldsSave($params);
}

function VirtFusionDirect_ClientArea(array $params)
{
    return (new ModuleFunctions())->clientArea($params);
}

/**
 * ZenexCloud: client-area custom page "Reinstall OS"
 * (clientarea.php?action=productdetails&id=X&modop=custom&a=reinstallOsPage).
 */
function VirtFusionDirect_ClientAreaAllowedFunctions()
{
    return ['reinstallOsPage'];
}

function VirtFusionDirect_reinstallOsPage(array $params)
{
    $serviceId = (int)$params['serviceid'];
    $systemUrl = \WHMCS\Module\Server\VirtFusionDirect\Database::getSystemUrl();
    $pageUrl = 'clientarea.php?action=productdetails&id=' . $serviceId . '&modop=custom&a=reinstallOsPage';

    $vars = [
        'serviceid' => $serviceId,
        'systemURL' => $systemUrl,
        'overviewUrl' => 'clientarea.php?action=productdetails&id=' . $serviceId,
        'serviceStatus' => $params['status'],
        'product' => $params['model']->product->name ?? '',
        'ri' => ['error' => ''],
    ];

    if ($params['status'] === 'Active') {
        try {
            $vars['ri'] = (new \WHMCS\Module\Server\VirtFusionDirect\OsBuild())->clientPageData($serviceId);
        } catch (\Throwable $e) {
            $vars['ri'] = ['error' => 'The operating system list is unavailable right now. Please try again later.'];
        }
    }

    return [
        'templatefile' => 'reinstall',
        'pagetitle' => 'Reinstall OS',
        'breadcrumb' => [$pageUrl => 'Reinstall OS'],
        'vars' => $vars,
    ];
}
