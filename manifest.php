<?php
return [
    'pluginVersion' => 'v1.0.4',
    'pluginName' => 'zenX Add Customer',
    'pluginDescription' => 'Add a new customer account from admin under Customers > Add Customer, with primary address, pricing group, authorization status, newsletter and email-format choices, duplicate-email protection, and optional password. Zen Cart core admin can edit, delete, reset passwords, and log in as an existing customer, but does not provide an add-new-customer form.',
    'pluginAuthor' => 'zenX',
    'pluginId' => 0,
    'zcVersions' => ['v200', 'v201', 'v210', 'v221', 'v222', 'v223'],
    'changelog' => 'v1.0.4 2026-12-30: direct-access guards on plugin PHP files (typing a plugin file URL now shows Illegal Access instead of a server error). v1.0.3 2026-12-23: compatibility widened to Zen Cart 2.0.0-2.2.3 (manifest zcVersions now v200/v201/v210/v221/v222/v223; installer already used direct DB writes; wholesale field was already column/constant-guarded (customers_whole exists in 2.0.0 core); no settings or data changes). v1.0.2 2026-12-21: admin page cleaned up into collapsible Customer / Primary address / Account options sections with field search, expand/collapse, section badges, labels-left/fields-right rows with help text, sticky Create Customer bar and unsaved-changes warning, dark/light styling (layout only - same field names, handler, validation and customer-creation behavior); v1.0.1 2026-12-17: plugin folder and all internal names renamed to zenX (ZenxAddCustomer folder, zenx_* admin page/files/classes/functions, zenx-* CSS/JS ids), with installer migration from the pre-rename registration, admin page, profile grants and stored setting helpers - configuration keys and zenx_ tables unchanged, delete the old plugin folder after installing; v1.0.0 initial release 2026-12-10',
    'github_repo' => '',
    'pluginGroups' => [],
    'removesOldVersions' => true,
];
