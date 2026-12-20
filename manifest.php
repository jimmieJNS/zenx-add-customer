<?php
return [
    'pluginVersion' => 'v1.0.1',
    'pluginName' => 'zenX Add Customer',
    'pluginDescription' => 'Add a new customer account from admin under Customers > Add Customer, with primary address, pricing group, authorization status, newsletter and email-format choices, duplicate-email protection, and optional password. Zen Cart core admin can edit, delete, reset passwords, and log in as an existing customer, but does not provide an add-new-customer form.',
    'pluginAuthor' => 'zenX',
    'pluginId' => 0,
    'zcVersions' => ['v2.2.0', 'v2.2.1', 'v2.2.2'],
    'changelog' => 'v1.0.1 2026-12-17: plugin folder and all internal names renamed to zenX (ZenxAddCustomer folder, zenx_* admin page/files/classes/functions, zenx-* CSS/JS ids), with installer migration from the pre-rename registration, admin page, profile grants and stored setting helpers - configuration keys and zenx_ tables unchanged, delete the old plugin folder after installing; v1.0.0 initial release 2026-12-10',
    'github_repo' => '',
    'pluginGroups' => [],
];
