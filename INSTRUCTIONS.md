# zenX Add Customer v1.0.3 - Instructions

1. Copy `ZenxAddCustomer` into `zc_plugins/` so the plugin lives at `zc_plugins/ZenxAddCustomer/v1.0.2/`.
2. Install **zenX Add Customer** from Admin > Plugins > Plugin Manager.
3. Configure it under Customers > zenX Add Customer.

## Upgrading from v1.0.1

Copy the `ZenxAddCustomer` folder into `zc_plugins/`, then upgrade **zenX Add Customer** to v1.0.2 from Admin > Plugins > Plugin Manager. v1.0.2 is a layout-only admin cleanup (collapsible sections, field search, sticky Create Customer bar); field names, validation and customer-creation behavior are unchanged, and no settings or data are touched.

## Upgrading from v1.0.0 or earlier (plugin renamed in v1.0.1)

Copy the `ZenxAddCustomer` folder into `zc_plugins/`, then install **zenX Add Customer** v1.0.2 from Admin > Plugins > Plugin Manager. Do not uninstall the old plugin first. The installer migrates the old registration, admin page and profile grants; configuration keys, settings and data are unchanged. Once v1.0.2 shows installed and enabled, delete the old plugin folder from `zc_plugins/`.

## Disable / uninstall

Disable or uninstall from Admin > Plugins > Plugin Manager. Uninstall removes the admin menu entry; customer/product data and image files are kept. Delete the plugin folder from `zc_plugins/` afterwards if you want it gone completely.

## v1.0.3 (2026-12-23)

Compatibility widened to Zen Cart 2.0.0-2.2.3 (PHP 8.0+). Installer already used direct DB writes; wholesale field was already column/constant-guarded (customers_whole exists in 2.0.0 core). No settings or data changes; upgrade via Plugin Manager as usual and delete the old version folder afterwards.


## v1.0.4 (2026-12-30)

- Direct-access guards: opening a plugin PHP file by its web address now shows "Illegal Access" instead of a server error.
