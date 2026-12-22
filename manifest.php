<?php
return [
    'pluginVersion' => 'v1.0.2',
    'pluginName' => 'zenX Add Customer',
    'pluginDescription' => 'Add a new customer account from admin under Customers > Add Customer, with primary address, pricing group, authorization status, newsletter and email-format choices, duplicate-email protection, and optional password. Zen Cart core admin can edit, delete, reset passwords, and log in as an existing customer, but does not provide an add-new-customer form.',
    'pluginAuthor' => 'zenX',
    'pluginId' => 0,
    'zcVersions' => ['v2.2.2', 'v2.2.3'],
    'changelog' => 'v1.0.2 2026-12-21: admin page cleaned up into collapsible Customer / Primary address / Account options sections with field search, expand/collapse, section badges, labels-left/fields-right rows with help text, sticky Create Customer bar and unsaved-changes warning, dark/light styling (layout only - same field names, handler, validation and customer-creation behavior); v1.0.1 2026-12-17: plugin folder and all internal names renamed to zenX (ZenxAddCustomer folder, zenx_* admin page/files/classes/functions, zenx-* CSS/JS ids), with installer migration from the pre-rename registration, admin page, profile grants and stored setting helpers - configuration keys and zenx_ tables unchanged, delete the old plugin folder after installing; v1.0.0 initial release 2026-12-10',
    'github_repo' => '',
    'pluginGroups' => [],
    'removesOldVersions' => true,
];
