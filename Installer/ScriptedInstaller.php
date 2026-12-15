<?php
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    protected function executeInstall()
    {
        global $db;
        zen_deregister_admin_pages(['customersJnsAddCustomer']);
        zen_register_admin_page('customersJnsAddCustomer', 'BOX_CUSTOMERS_JNS_ADD_CUSTOMER',
            'FILENAME_JNS_ADD_CUSTOMER', '', 'customers', 'Y', 5);
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES . " (profile_id, page_key)
            SELECT DISTINCT profile_id, 'customersJnsAddCustomer' FROM " . TABLE_ADMIN_PAGES_TO_PROFILES . "
            WHERE page_key = 'customers'");
        parent::executeInstall();
    }

    protected function executeUpgrade($oldVersion)
    {
        // Idempotent: re-register pages / re-check schema, keep all data.
        $this->executeInstall();
        parent::executeUpgrade($oldVersion);
    }

    protected function executeUninstall()
    {
        zen_deregister_admin_pages(['customersJnsAddCustomer']);
        parent::executeUninstall();
    }
}
