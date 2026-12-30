# zenX Add Customer

Encapsulated Zen Cart 2.0.0-2.2.3 plugin (v1.0.2) that adds **Customers > zenX Add Customer** to admin.

Zen Cart core admin can edit and delete existing customers, reset passwords, and log in as an existing customer, but it does not provide an add-new-customer form. This plugin fills that gap without modifying core files.

## Features

- Customer name, email, telephone, optional password/confirmation
- Blank password generates a random password; the customer can use Forgot Password
- Primary address with country/state-zone selection
- Pricing group, authorization status, referral, newsletter, and email format
- Wholesale level and tax-exempt fields when those customer columns/features exist
- Duplicate-email protection with a link to the existing customer
- Optional welcome email; passwords are never emailed
- Admin activity log entry
- Redirects to the new customer's core edit page after creation
- Sectioned admin layout: collapsible Customer / Primary address / Account options sections, field search, expand/collapse, sticky Create Customer bar with unsaved-changes warning, dark/light styling

## Install

Copy `ZenxAddCustomer` into `zc_plugins/`, then install **zenX Add Customer** from
Modules > Plugin Manager. Grant the admin profile access to Customers > zenX Add Customer if needed.

## Upgrading from v1.0.1

Copy the `ZenxAddCustomer` folder into `zc_plugins/`, then upgrade **zenX Add Customer** to v1.0.2 from Admin > Plugins > Plugin Manager. Layout-only admin cleanup; no settings, data or behavior changes.

## Upgrading from v1.0.0 or earlier (plugin renamed in v1.0.1)

Copy the `ZenxAddCustomer` folder into `zc_plugins/`, then install **zenX Add Customer** v1.0.2 from Admin > Plugins > Plugin Manager. Do not uninstall the old plugin first. The installer migrates the old registration, admin page and profile grants; configuration keys, settings and data are unchanged. Once v1.0.2 shows installed and enabled, delete the old plugin folder from `zc_plugins/`.

## v1.0.3 (2026-12-23)

Compatibility widened to Zen Cart 2.0.0-2.2.3 (PHP 8.0+). Installer already used direct DB writes; wholesale field was already column/constant-guarded (customers_whole exists in 2.0.0 core). No settings or data changes; upgrade via Plugin Manager as usual and delete the old version folder afterwards.


## v1.0.4 (2026-12-30)

- Direct-access guards: opening a plugin PHP file by its web address now shows "Illegal Access" instead of a server error.
