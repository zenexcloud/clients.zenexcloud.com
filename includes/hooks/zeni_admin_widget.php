<?php
/**
 * Zeni admin home widget: a button on the WHMCS admin home page that opens the Zeni addon page.
 * Upload to: <whmcs>/includes/hooks/zeni_admin_widget.php   (PHP 7.4+, no dependencies)
 * Needs the addon module (modules/addons/zeni). Holds no secrets and makes no requests.
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

if (!class_exists('ZeniAdminHomeWidget') && class_exists('\WHMCS\Module\AbstractWidget')) {
    class ZeniAdminHomeWidget extends \WHMCS\Module\AbstractWidget
    {
        protected $title = 'Zeni Live Chat';
        protected $description = 'Open Zeni support chats.';
        protected $weight = 150;
        protected $columns = 1;
        protected $cache = false;

        public function getData()
        {
            return [];
        }

        public function generateOutput($data)
        {
            try {
                return '<div style="padding:15px;text-align:center">'
                    . '<a class="btn btn-primary" href="addonmodules.php?module=zeni">Open Zeni chats</a></div>';
            } catch (\Throwable $e) {
                return '';
            }
        }
    }

    add_hook('AdminHomeWidgets', 1, function () {
        return new ZeniAdminHomeWidget();
    });
}
