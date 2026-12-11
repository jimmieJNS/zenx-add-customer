# zenX Add Customer — Instructions

Version v1.0.0 · Requires Zen Cart 2.2.0, 2.2.1 or 2.2.2 · Author: zenX

## What it does

Adds a **Customers > Add Customer** form to admin. Zen Cart core admin can edit and delete existing customers, reset passwords and log in as an existing customer, but it has no form to create a brand-new customer. This plugin fills that gap without changing any core files.

## Requirements

Zen Cart 2.2.x only. No other plugin required. No third-party service.

## Install

1. In your Zen Cart admin, go to **Modules > Plugin Manager**.
2. If the plugin is already listed, skip to step 4. Otherwise, upload the
   plugin folder (`JnsAddCustomer`) into your store's
   `zc_plugins/` directory, keeping the version folder inside it
   (`zc_plugins/JnsAddCustomer/v1.0.0/`).
3. In **Modules > Plugin Manager**, find the plugin in the list and click
   **Install**. The installer creates the tables and settings it needs.
4. If your admin profile does not see the new menu item, go to
   **Admin > Admins > Admin Profiles**, edit your profile, and tick the
   new page.
5. Test on a copy of your store first if you can, and take a backup
   (files + database) before installing any plugin.

## Uninstall

Go to **Modules > Plugin Manager**, select the plugin and click
**Uninstall**. Uninstalling removes the plugin's files from the store
and its admin pages. Check the plugin's own notes below for anything
it stores in the database that uninstalling does or does not remove.

## Configure

There are no settings to configure. The form itself has the choices: customer name, email and telephone; optional password (leave blank and a random password is generated — the customer can use Forgot Password; passwords are never emailed); primary address with country/state selection; pricing group, authorization status, referral, newsletter and email format; wholesale level and tax-exempt fields when those customer columns exist on your store.

## How to use it

1. Go to **Customers > Add Customer**.
2. Fill in the customer and their primary address and save.
3. You are taken to the new customer's core edit page. If the email already exists, the plugin stops you and links to the existing customer instead of creating a duplicate.
4. An entry is written to the admin activity log.

Day to day: use it whenever a customer phones or visits and you need to create their account for them, instead of asking them to register on the storefront.

## Notes and conflicts

Does not send a welcome email with a password. If you leave the password blank, tell the customer to use Forgot Password on the login page.

---
*zenX plugin for Zen Cart. Install on a test copy of your store first, and keep a backup.*
