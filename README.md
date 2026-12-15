# zenX Add Customer

Encapsulated Zen Cart 2.2.x plugin that adds **Customers > Add Customer** to admin.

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

## Install

Copy `JnsAddCustomer` into `zc_plugins/`, then install **zenX Add Customer** from
Modules > Plugin Manager. Grant the admin profile access to Customers > Add Customer if needed.

## License

Licensed under the GNU General Public License v2.0 — see LICENSE.

---

## Install

1. Back up your store files and database, and test on a copy of your store
   first if you can.
2. Unzip the download and copy the plugin folder so the store contains
   `zc_plugins/JnsAddCustomer/v1.0.0/manifest.php` (that is, upload the `JnsAddCustomer`
   folder into `zc_plugins/`, keeping the `v1.0.0` version folder inside it).
   Do not rename the `JnsAddCustomer` folder and do not copy the files loose into
   the store root. No core files are edited.
3. In Zen Cart admin go to **Modules > Plugin Manager**, find the plugin,
   and click **Install**.
4. If your admin profile does not see **Customers > Add Customer**, grant
   it under **Admin > Admins > Admin Profiles**.

## Upgrade

Back up first. Replace `zc_plugins/JnsAddCustomer/v1.0.0/` with the new
package contents (or add the newer version folder) and run the Plugin
Manager upgrade/install as prompted. The installer only (re)registers the
admin page; customer data is untouched.

## Uninstall

In **Modules > Plugin Manager**, uninstall **zenX Add Customer**. That
removes the **Customers > Add Customer** admin page registration.

## Data retained / purge (complete removal)

Retained on uninstall: every customer account created with the form —
those are ordinary Zen Cart customers (rows in `customers`,
`address_book`, and `customers_info`, plus the admin activity-log entry)
and are **not** deleted. The plugin creates no tables and no
configuration settings of its own, so nothing else is left behind.

To purge completely after uninstalling, delete the
`zc_plugins/JnsAddCustomer/` folder. There is no plugin SQL to run.
Customer accounts you created remain real accounts; delete any you no
longer want through core **Customers** admin, not by hand-editing tables.

## External services

**None.** The plugin makes no external service calls. The one optional
outbound action is the welcome email, and only when you tick that box: it
is sent through your own store's mail settings (Zen Cart `zen_mail`,
i.e. the mail server/SMTP you configured for the store). Passwords are
never emailed.
