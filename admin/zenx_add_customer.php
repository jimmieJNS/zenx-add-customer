<?php
if (!defined('IS_ADMIN_FLAG') && !is_file('includes/application_top.php')) { die('Illegal Access'); }

// Legacy function-name aliases (pre-rename) for companion code.
if (!function_exists('jns_add_customer_e')) { function jns_add_customer_e($value) { return zenx_add_customer_e($value); } }
if (!function_exists('jns_add_customer_column_exists')) { function jns_add_customer_column_exists(string $table, string $column) { return zenx_add_customer_column_exists($table, $column); } }
/** Customers > Add Customer (zenX). Core admin has no add-new-customer form. */
require 'includes/application_top.php';
global $db, $messageStack;

if (!function_exists('zen_encrypt_password')) {
    require_once DIR_FS_CATALOG . 'includes/functions/password_funcs.php';
}

function zenx_add_customer_e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function zenx_add_customer_column_exists(string $table, string $column): bool
{
    global $db;
    $check = $db->Execute(
        "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . zen_db_input($table) . "'
            AND COLUMN_NAME = '" . zen_db_input($column) . "' LIMIT 1"
    );
    return !$check->EOF;
}

$hasTaxExempt = zenx_add_customer_column_exists(TABLE_CUSTOMERS, 'customers_tax_exempt');
$hasWholesale = zenx_add_customer_column_exists(TABLE_CUSTOMERS, 'customers_whole')
    && (!defined('WHOLESALE_PRICING_CONFIG') || WHOLESALE_PRICING_CONFIG !== 'false');
$passwordMin = max(8, (int)(defined('ENTRY_PASSWORD_MIN_LENGTH') ? ENTRY_PASSWORD_MIN_LENGTH : 8));

$values = [
    'firstname' => '', 'lastname' => '', 'email' => '', 'telephone' => '',
    'company' => '', 'street' => '', 'suburb' => '', 'city' => '',
    'state' => '', 'postcode' => '',
    'country_id' => (int)(defined('STORE_COUNTRY') ? STORE_COUNTRY : 223),
    'zone_id' => (int)(defined('STORE_ZONE') ? STORE_ZONE : 0),
    'group_pricing' => 0, 'authorization' => 0, 'wholesale' => 0,
    'tax_exempt' => '', 'referral' => '', 'newsletter' => 0,
    'email_format' => 'HTML', 'send_welcome' => 0,
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['securityToken'])
        || !hash_equals((string)($_SESSION['securityToken'] ?? ''), (string)$_POST['securityToken'])) {
        $messageStack->add_session('Security token mismatch. Please try again.', 'error');
        zen_redirect(zen_href_link(FILENAME_ZENX_ADD_CUSTOMER));
    }

    foreach (['firstname', 'lastname', 'email', 'telephone', 'company', 'street', 'suburb',
              'city', 'state', 'postcode', 'tax_exempt', 'referral'] as $key) {
        $values[$key] = trim((string)($_POST[$key] ?? ''));
    }
    $values['email'] = strtolower($values['email']);
    $values['country_id'] = (int)($_POST['country_id'] ?? 0);
    $values['zone_id'] = (int)($_POST['zone_id'] ?? 0);
    $values['group_pricing'] = (int)($_POST['group_pricing'] ?? 0);
    $values['authorization'] = (int)($_POST['authorization'] ?? 0);
    $values['wholesale'] = max(0, (int)($_POST['wholesale'] ?? 0));
    $values['newsletter'] = !empty($_POST['newsletter']) ? 1 : 0;
    $values['send_welcome'] = !empty($_POST['send_welcome']) ? 1 : 0;
    $values['email_format'] = (($_POST['email_format'] ?? 'HTML') === 'TEXT') ? 'TEXT' : 'HTML';
    $password = (string)($_POST['password'] ?? '');
    $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

    $limits = [
        'firstname' => 32, 'lastname' => 32, 'email' => 96, 'telephone' => 32,
        'company' => 64, 'street' => 128, 'suburb' => 128, 'city' => 128,
        'state' => 128, 'postcode' => 64, 'referral' => 32,
    ];
    foreach ($limits as $key => $limit) {
        if (mb_strlen($values[$key]) > $limit) {
            $errors[] = ucfirst($key) . ' must be ' . $limit . ' characters or fewer.';
        }
    }
    if ($values['firstname'] === '') $errors[] = 'First name is required.';
    if ($values['lastname'] === '') $errors[] = 'Last name is required.';
    if ($values['email'] === '' || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }
    if ($values['street'] === '') $errors[] = 'Street address is required.';
    if ($values['city'] === '') $errors[] = 'City is required.';
    if ($values['postcode'] === '') $errors[] = 'Postcode / ZIP is required.';
    if (!in_array($values['authorization'], [0, 1, 2, 3, 4], true)) {
        $errors[] = 'Choose a valid authorization status.';
    }
    if ($password !== '' && mb_strlen($password) < $passwordMin) {
        $errors[] = 'Password must be at least ' . $passwordMin . ' characters, or leave it blank to generate one.';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'Password and confirmation do not match.';
    }

    $country = $db->Execute(
        "SELECT countries_id, countries_name FROM " . TABLE_COUNTRIES .
        " WHERE countries_id = " . $values['country_id'] . " LIMIT 1"
    );
    if ($country->EOF) {
        $errors[] = 'Choose a valid country.';
    }

    $zoneCount = 0;
    if (!$country->EOF) {
        $zones = $db->Execute(
            "SELECT COUNT(*) AS total FROM " . TABLE_ZONES .
            " WHERE zone_country_id = " . $values['country_id']
        );
        $zoneCount = (int)$zones->fields['total'];
        if ($zoneCount > 0) {
            $zone = $db->Execute(
                "SELECT zone_id FROM " . TABLE_ZONES .
                " WHERE zone_id = " . $values['zone_id'] .
                " AND zone_country_id = " . $values['country_id'] . " LIMIT 1"
            );
            if ($zone->EOF) {
                $errors[] = 'Choose a valid state / province for the selected country.';
            }
        } else {
            $values['zone_id'] = 0;
            if ((defined('ACCOUNT_STATE') && ACCOUNT_STATE === 'true') && $values['state'] === '') {
                $errors[] = 'State / province is required.';
            }
        }
    }

    if ($values['group_pricing'] > 0) {
        $group = $db->Execute(
            "SELECT group_id FROM " . TABLE_GROUP_PRICING .
            " WHERE group_id = " . $values['group_pricing'] . " LIMIT 1"
        );
        if ($group->EOF) $errors[] = 'Choose a valid pricing group.';
    }

    $existingId = 0;
    if ($values['email'] !== '' && filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $existing = $db->Execute(
            "SELECT customers_id FROM " . TABLE_CUSTOMERS .
            " WHERE LOWER(customers_email_address) = '" . zen_db_input($values['email']) . "' LIMIT 1"
        );
        if (!$existing->EOF) {
            $existingId = (int)$existing->fields['customers_id'];
            $errors[] = 'A customer with that email address already exists (customer #' . $existingId . ').';
        }
    }

    if (!$errors) {
        $plainPassword = $password !== '' ? $password : bin2hex(random_bytes(16));
        $customerData = [
            ['fieldName' => 'customers_firstname', 'value' => $values['firstname'], 'type' => 'string'],
            ['fieldName' => 'customers_lastname', 'value' => $values['lastname'], 'type' => 'string'],
            ['fieldName' => 'customers_email_address', 'value' => $values['email'], 'type' => 'string'],
            ['fieldName' => 'customers_nick', 'value' => '', 'type' => 'string'],
            ['fieldName' => 'customers_telephone', 'value' => $values['telephone'], 'type' => 'string'],
            ['fieldName' => 'customers_fax', 'value' => '', 'type' => 'string'],
            ['fieldName' => 'customers_newsletter', 'value' => $values['newsletter'], 'type' => 'integer'],
            ['fieldName' => 'customers_email_format', 'value' => $values['email_format'], 'type' => 'string'],
            ['fieldName' => 'customers_default_address_id', 'value' => 0, 'type' => 'integer'],
            ['fieldName' => 'customers_password', 'value' => zen_encrypt_password($plainPassword), 'type' => 'string'],
            ['fieldName' => 'customers_authorization', 'value' => $values['authorization'], 'type' => 'integer'],
            ['fieldName' => 'customers_group_pricing', 'value' => $values['group_pricing'], 'type' => 'integer'],
            ['fieldName' => 'customers_referral', 'value' => $values['referral'], 'type' => 'string'],
            ['fieldName' => 'registration_ip', 'value' => '', 'type' => 'string'],
            ['fieldName' => 'last_login_ip', 'value' => '', 'type' => 'string'],
        ];
        if (zenx_add_customer_column_exists(TABLE_CUSTOMERS, 'activation_required')) {
            $customerData[] = ['fieldName' => 'activation_required', 'value' => 0, 'type' => 'integer'];
        }
        if (zenx_add_customer_column_exists(TABLE_CUSTOMERS, 'welcome_email_sent')) {
            $customerData[] = ['fieldName' => 'welcome_email_sent', 'value' => 0, 'type' => 'integer'];
        }
        if ($hasWholesale) {
            $customerData[] = ['fieldName' => 'customers_whole', 'value' => $values['wholesale'], 'type' => 'integer'];
        }
        if ($hasTaxExempt) {
            $customerData[] = ['fieldName' => 'customers_tax_exempt', 'value' => $values['tax_exempt'], 'type' => 'stringIgnoreNull'];
        }

        $customerId = 0;
        $addressId = 0;
        try {
            $db->perform(TABLE_CUSTOMERS, $customerData);
            $customerId = (int)$db->insert_ID();
            if ($customerId <= 0) throw new RuntimeException('Customer record was not created.');

            $addressData = [
                ['fieldName' => 'customers_id', 'value' => $customerId, 'type' => 'integer'],
                ['fieldName' => 'entry_firstname', 'value' => $values['firstname'], 'type' => 'string'],
                ['fieldName' => 'entry_lastname', 'value' => $values['lastname'], 'type' => 'string'],
                ['fieldName' => 'entry_company', 'value' => $values['company'], 'type' => 'stringIgnoreNull'],
                ['fieldName' => 'entry_street_address', 'value' => $values['street'], 'type' => 'string'],
                ['fieldName' => 'entry_suburb', 'value' => $values['suburb'], 'type' => 'stringIgnoreNull'],
                ['fieldName' => 'entry_postcode', 'value' => $values['postcode'], 'type' => 'string'],
                ['fieldName' => 'entry_city', 'value' => $values['city'], 'type' => 'string'],
                ['fieldName' => 'entry_state', 'value' => $zoneCount > 0 ? '' : $values['state'], 'type' => 'stringIgnoreNull'],
                ['fieldName' => 'entry_country_id', 'value' => $values['country_id'], 'type' => 'integer'],
                ['fieldName' => 'entry_zone_id', 'value' => $values['zone_id'], 'type' => 'integer'],
            ];
            $db->perform(TABLE_ADDRESS_BOOK, $addressData);
            $addressId = (int)$db->insert_ID();
            if ($addressId <= 0) throw new RuntimeException('Customer address was not created.');

            $db->Execute(
                "UPDATE " . TABLE_CUSTOMERS . " SET customers_default_address_id = " . $addressId .
                " WHERE customers_id = " . $customerId . " LIMIT 1"
            );
            $db->Execute(
                "INSERT INTO " . TABLE_CUSTOMERS_INFO .
                " (customers_info_id, customers_info_number_of_logons, customers_info_date_account_created,
                   customers_info_date_of_last_logon, global_product_notifications)
                  VALUES (" . $customerId . ", 0, now(), NULL, 0)"
            );

            if ($values['send_welcome']) {
                if (!function_exists('zen_mail')) {
                    require_once DIR_FS_CATALOG . 'includes/functions/functions_email.php';
                }
                $storeName = defined('STORE_NAME') ? STORE_NAME : 'Our Store';
                $fromName = defined('EMAIL_FROM') ? EMAIL_FROM : $storeName;
                $fromAddress = defined('STORE_OWNER_EMAIL_ADDRESS') ? STORE_OWNER_EMAIL_ADDRESS : '';
                $loginUrl = defined('HTTP_CATALOG_SERVER') && defined('DIR_WS_CATALOG')
                    ? HTTP_CATALOG_SERVER . DIR_WS_CATALOG . 'index.php?main_page=login'
                    : '';
                $body = "Hello " . $values['firstname'] . ",\n\n" .
                    "An account has been created for you at " . $storeName . " using this email address.\n\n" .
                    "To set your password, use the Forgot Password link on the login page" .
                    ($loginUrl !== '' ? ":\n" . $loginUrl : '.') . "\n\nThank you.";
                $sent = $fromAddress !== '' && zen_mail(
                    $values['firstname'] . ' ' . $values['lastname'],
                    $values['email'],
                    'Your ' . $storeName . ' account',
                    $body,
                    $fromName,
                    $fromAddress,
                    [],
                    'default'
                );
                if ($sent && zenx_add_customer_column_exists(TABLE_CUSTOMERS, 'welcome_email_sent')) {
                    $db->Execute(
                        "UPDATE " . TABLE_CUSTOMERS . " SET welcome_email_sent = 1 WHERE customers_id = " . $customerId . " LIMIT 1"
                    );
                } elseif (!$sent) {
                    $messageStack->add_session('Customer created, but the welcome email could not be sent.', 'warning');
                }
            }

            if (function_exists('zen_record_admin_activity')) {
                zen_record_admin_activity(
                    'zenX Add Customer created customer #' . $customerId . ' (' . $values['email'] . ').',
                    'notice'
                );
            }
            $messageStack->add_session(
                'Customer #' . $customerId . ' created for ' . $values['firstname'] . ' ' . $values['lastname'] . '.',
                'success'
            );
            zen_redirect(zen_href_link(FILENAME_CUSTOMERS, 'cID=' . $customerId . '&action=edit'));
        } catch (Throwable $e) {
            if ($addressId > 0) {
                $db->Execute("DELETE FROM " . TABLE_ADDRESS_BOOK . " WHERE address_book_id = " . $addressId . " LIMIT 1");
            }
            if ($customerId > 0) {
                $db->Execute("DELETE FROM " . TABLE_CUSTOMERS_INFO . " WHERE customers_info_id = " . $customerId . " LIMIT 1");
                $db->Execute("DELETE FROM " . TABLE_CUSTOMERS . " WHERE customers_id = " . $customerId . " LIMIT 1");
            }
            $errors[] = 'The customer could not be created: ' . $e->getMessage();
        }
    }
}

$countries = [];
$countryQuery = $db->Execute(
    "SELECT countries_id, countries_name FROM " . TABLE_COUNTRIES . " ORDER BY countries_name"
);
foreach ($countryQuery as $row) {
    $countries[] = ['id' => (int)$row['countries_id'], 'name' => $row['countries_name']];
}
$zonesByCountry = [];
$zoneQuery = $db->Execute(
    "SELECT zone_id, zone_country_id, zone_name, zone_code FROM " . TABLE_ZONES .
    " ORDER BY zone_country_id, zone_name"
);
foreach ($zoneQuery as $row) {
    $zonesByCountry[(int)$row['zone_country_id']][] = [
        'id' => (int)$row['zone_id'],
        'name' => $row['zone_name'] . ($row['zone_code'] !== '' ? ' (' . $row['zone_code'] . ')' : ''),
    ];
}
$groups = [['id' => 0, 'name' => 'None']];
$groupQuery = $db->Execute(
    "SELECT group_id, group_name, group_percentage FROM " . TABLE_GROUP_PRICING . " ORDER BY group_name"
);
foreach ($groupQuery as $row) {
    $groups[] = [
        'id' => (int)$row['group_id'],
        'name' => $row['group_name'] . ' (' . $row['group_percentage'] . '%)',
    ];
}
$authorizationOptions = [
    0 => 'Approved',
    1 => 'Pending Approval - Must be Authorized to Browse',
    2 => 'Pending Approval - May Browse No Prices',
    3 => 'Pending Approval - May browse with prices but may not buy',
    4 => 'Banned - Not allowed to login or shop',
];
?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
<style>
/* zenX Add Customer v1.0.2 — sectioned layout (layout only: same field
   names/ids, same POST handler above, same values and validation). */
.zenx-ac-admin .zac-note{background:#eef5fc;border:1px solid #c9def2;border-radius:8px;padding:10px 14px;margin:0 0 14px}
body.zenx-admin-skin.zenx-dark .zenx-ac-admin .zac-note,body.zenx-dark .zenx-ac-admin .zac-note{background:#16222f;border-color:#2b4a68}
.zenx-ac-admin .zac-badges{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 14px}
.zenx-ac-admin .zac-badge{display:inline-block;padding:2px 10px;border-radius:10px;background:#e8eef5;color:#1b3a5c;font-size:12px;font-weight:700}
body.zenx-admin-skin.zenx-dark .zenx-ac-admin .zac-badge,body.zenx-dark .zenx-ac-admin .zac-badge{background:#2c3846;color:#c7d5e4}
.zenx-ac-admin .zac-toolbar{display:flex;gap:14px;flex-wrap:wrap;align-items:end;margin:6px 0 14px}
.zenx-ac-admin .zac-search{flex:1 1 280px}
.zenx-ac-admin .zac-search label{font-weight:700;margin-bottom:4px}
.zenx-ac-admin .zac-tools{display:flex;gap:8px;flex-wrap:wrap}
.zenx-ac-admin .zac-btn{background:#fff;color:#1b3a5c;border:1px solid #b9c9dc;font-weight:600}
.zenx-ac-admin .zac-btn:hover{background:#e8eef5;color:#1b3a5c}
body.zenx-admin-skin.zenx-dark .zenx-ac-admin .zac-btn,body.zenx-dark .zenx-ac-admin .zac-btn{background:#2c3846;color:#e6edf5;border-color:#46566b}
body.zenx-admin-skin.zenx-dark .zenx-ac-admin .zac-btn:hover,body.zenx-dark .zenx-ac-admin .zac-btn:hover{background:#37465a;color:#fff}
.zenx-ac-admin .zac-count{flex-basis:100%;margin:0;color:#64748b}
body.zenx-admin-skin.zenx-dark .zenx-ac-admin .zac-count,body.zenx-dark .zenx-ac-admin .zac-count{color:#9aa7b5}
.zenx-ac-admin .zac-section{border:1px solid #dbe4ef;border-radius:10px;margin:0 0 14px;background:#fff}
body.zenx-admin-skin.zenx-dark .zenx-ac-admin .zac-section,body.zenx-dark .zenx-ac-admin .zac-section{background:#232b36;border-color:#333c48}
.zenx-ac-admin .zac-section>summary{cursor:pointer;padding:14px 16px;list-style:none}
.zenx-ac-admin .zac-section>summary::-webkit-details-marker{display:none}
.zenx-ac-admin .zac-section>summary:before{content:"\25B8";display:inline-block;margin-right:8px;color:#2b6cb0;font-weight:700}
.zenx-ac-admin .zac-section[open]>summary:before{content:"\25BE"}
.zenx-ac-admin .zac-title{font-size:17px;font-weight:700}
.zenx-ac-admin .zac-section-badge{display:inline-block;margin-left:10px;padding:1px 9px;border-radius:10px;background:#e8eef5;color:#1b3a5c;font-size:12px;font-weight:700;vertical-align:2px}
body.zenx-admin-skin.zenx-dark .zenx-ac-admin .zac-section-badge,body.zenx-dark .zenx-ac-admin .zac-section-badge{background:#2c3846;color:#c7d5e4}
.zenx-ac-admin .zac-section-help{display:block;margin:4px 0 0 22px;color:#64748b;font-size:13px}
body.zenx-admin-skin.zenx-dark .zenx-ac-admin .zac-section-help,body.zenx-dark .zenx-ac-admin .zac-section-help{color:#9aa7b5}
.zenx-ac-admin .zac-body{padding:2px 16px 14px}
.zenx-ac-admin .zac-row{display:grid;grid-template-columns:minmax(220px,340px) 1fr;gap:8px 22px;padding:11px 0;border-bottom:1px solid #e8eef5;align-items:start}
body.zenx-admin-skin.zenx-dark .zenx-ac-admin .zac-row,body.zenx-dark .zenx-ac-admin .zac-row{border-color:#333c48}
.zenx-ac-admin .zac-row:last-child{border-bottom:0}
.zenx-ac-admin .zac-label label{margin:6px 0 2px;font-weight:600}
.zenx-ac-admin .zac-help{display:block;color:#64748b;font-size:13px}
body.zenx-admin-skin.zenx-dark .zenx-ac-admin .zac-help,body.zenx-dark .zenx-ac-admin .zac-help{color:#9aa7b5}
.zenx-ac-admin .zac-field select,.zenx-ac-admin .zac-field input[type="text"],.zenx-ac-admin .zac-field input[type="email"],.zenx-ac-admin .zac-field input[type="tel"],.zenx-ac-admin .zac-field input[type="password"],.zenx-ac-admin .zac-field input[type="number"],.zenx-ac-admin .zac-field input:not([type]){max-width:520px}
.zenx-ac-admin .zac-check{display:block;margin:6px 0;font-weight:400}
.zenx-ac-admin .zac-radio{display:inline-block;margin:6px 18px 6px 0;font-weight:400}
.zenx-ac-admin .zac-savebar{position:sticky;bottom:0;z-index:20;display:flex;gap:14px;align-items:center;justify-content:space-between;flex-wrap:wrap;background:#fff;border-top:2px solid #dbe4ef;padding:12px 4px;margin-top:14px}
body.zenx-admin-skin.zenx-dark .zenx-ac-admin .zac-savebar,body.zenx-dark .zenx-ac-admin .zac-savebar{background:#1e242e;border-color:#333c48}
.zenx-ac-admin .zac-dirty{color:#64748b;font-weight:600}
body.zenx-admin-skin.zenx-dark .zenx-ac-admin .zac-dirty,body.zenx-dark .zenx-ac-admin .zac-dirty{color:#9aa7b5}
.zenx-ac-admin .zac-savebar.zac-dirty-on{border-top-color:#d97706}
.zenx-ac-admin .zac-savebar.zac-dirty-on .zac-dirty{color:#b45309}
body.zenx-admin-skin.zenx-dark .zenx-ac-admin .zac-savebar.zac-dirty-on .zac-dirty,body.zenx-dark .zenx-ac-admin .zac-savebar.zac-dirty-on .zac-dirty{color:#fbbf24}
.zenx-ac-admin .zac-actions{display:flex;gap:8px;flex-wrap:wrap}
@media(max-width:700px){
 .zenx-ac-admin .zac-row{grid-template-columns:1fr;gap:2px}
 .zenx-ac-admin .zac-section-help{margin-left:0}
 .zenx-ac-admin .zac-body{padding:2px 10px 12px}
 .zenx-ac-admin .zac-section>summary{padding:12px 10px}
}
</style>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<div class="container-fluid zenx-ac-admin">
<h1>zenX Add Customer</h1>
<div class="zac-note">Create a customer account and primary address from admin. Leave the password blank to generate a random
password; the customer can then use Forgot Password to set their own. No email is sent unless you check the
welcome-email box.</div>
<div class="zac-badges">
<span class="zac-badge">Required: name, email, street, city, postcode / ZIP</span>
<span class="zac-badge">Password optional</span>
<span class="zac-badge">Welcome email optional</span>
</div>

<?php if ($errors) { ?>
<div class="alert alert-danger"><strong>Please fix the following:</strong>
<ul><?php foreach ($errors as $error) { ?><li><?php echo zenx_add_customer_e($error); ?></li><?php } ?></ul>
<?php if (!empty($existingId)) { ?>
<p><a class="btn btn-default" href="<?php echo zen_href_link(FILENAME_CUSTOMERS, 'cID=' . (int)$existingId . '&action=edit'); ?>">Open existing customer #<?php echo (int)$existingId; ?></a></p>
<?php } ?>
</div>
<?php } ?>

<div class="zac-toolbar">
  <div class="zac-search">
    <label for="zacSearch">Search fields</label>
    <input type="search" id="zacSearch" class="form-control"
      placeholder="Try: email, password, city, wholesale, newsletter…" autocomplete="off">
  </div>
  <div class="zac-tools">
    <a class="btn btn-default btn-sm zac-btn" href="#zac-customer">Customer</a>
    <a class="btn btn-default btn-sm zac-btn" href="#zac-address">Primary address</a>
    <a class="btn btn-default btn-sm zac-btn" href="#zac-options">Account options</a>
    <button type="button" class="btn btn-default btn-sm zac-btn" id="zacExpand">Expand all</button>
    <button type="button" class="btn btn-default btn-sm zac-btn" id="zacCollapse">Collapse all</button>
  </div>
  <p class="zac-count" id="zacCount" aria-live="polite"></p>
</div>
<p id="zacNoResults" hidden>No fields match that search. Clear the search box to see everything again.</p>

<form method="post" id="zacForm" action="<?php echo zen_href_link(FILENAME_ZENX_ADD_CUSTOMER); ?>">
<input type="hidden" name="securityToken" value="<?php echo zenx_add_customer_e($_SESSION['securityToken'] ?? ''); ?>">

<details class="zac-section" id="zac-customer" open>
<summary><span class="zac-title">Customer</span><span class="zac-section-badge">9 fields</span><span class="zac-section-help">Name, contact details, password and email choices.</span></summary>
<div class="zac-body">
<div class="zac-row" data-search="customer first name firstname required">
<div class="zac-label"><label for="firstname">First name *</label><span class="zac-help">Required.</span></div>
<div class="zac-field"><input class="form-control" id="firstname" name="firstname" maxlength="32" required value="<?php echo zenx_add_customer_e($values['firstname']); ?>"></div>
</div>
<div class="zac-row" data-search="customer last name lastname required">
<div class="zac-label"><label for="lastname">Last name *</label><span class="zac-help">Required.</span></div>
<div class="zac-field"><input class="form-control" id="lastname" name="lastname" maxlength="32" required value="<?php echo zenx_add_customer_e($values['lastname']); ?>"></div>
</div>
<div class="zac-row" data-search="customer email address required duplicate">
<div class="zac-label"><label for="email">Email address *</label><span class="zac-help">Required. Must not already belong to another customer.</span></div>
<div class="zac-field"><input class="form-control" type="email" id="email" name="email" maxlength="96" required value="<?php echo zenx_add_customer_e($values['email']); ?>"></div>
</div>
<div class="zac-row" data-search="customer telephone phone">
<div class="zac-label"><label for="telephone">Telephone</label><span class="zac-help">Optional.</span></div>
<div class="zac-field"><input class="form-control" type="tel" id="telephone" name="telephone" maxlength="32" value="<?php echo zenx_add_customer_e($values['telephone']); ?>"></div>
</div>
<div class="zac-row" data-search="customer password blank random generate forgot">
<div class="zac-label"><label for="password">Password</label><span class="zac-help">Blank = random password. Minimum <?php echo $passwordMin; ?> characters if entered.</span></div>
<div class="zac-field"><input class="form-control" type="password" id="password" name="password" autocomplete="new-password"></div>
</div>
<div class="zac-row" data-search="customer confirm password">
<div class="zac-label"><label for="password_confirm">Confirm password</label><span class="zac-help">Repeat the password above, or leave both blank.</span></div>
<div class="zac-field"><input class="form-control" type="password" id="password_confirm" name="password_confirm" autocomplete="new-password"></div>
</div>
<div class="zac-row" data-search="customer newsletter subscribe">
<div class="zac-label"><label for="newsletter">Newsletter</label><span class="zac-help">Subscribe this customer to the newsletter.</span></div>
<div class="zac-field"><label class="zac-check"><input type="checkbox" id="newsletter" name="newsletter" value="1"<?php echo $values['newsletter'] ? ' checked' : ''; ?>> Subscribe to newsletter</label></div>
</div>
<div class="zac-row" data-search="customer welcome email account created send">
<div class="zac-label"><label for="send_welcome">Welcome email</label><span class="zac-help">No email is sent unless this is checked. The password is never emailed.</span></div>
<div class="zac-field"><label class="zac-check"><input type="checkbox" id="send_welcome" name="send_welcome" value="1"<?php echo $values['send_welcome'] ? ' checked' : ''; ?>> Email the customer that an account was created (password is never emailed)</label></div>
</div>
<div class="zac-row" data-search="customer email format html text">
<div class="zac-label"><label>Email format</label><span class="zac-help">Format for emails sent to this customer.</span></div>
<div class="zac-field">
<label class="zac-radio"><input type="radio" name="email_format" value="HTML"<?php echo $values['email_format'] === 'HTML' ? ' checked' : ''; ?>> HTML</label>
<label class="zac-radio"><input type="radio" name="email_format" value="TEXT"<?php echo $values['email_format'] === 'TEXT' ? ' checked' : ''; ?>> Text</label>
</div>
</div>
</div>
</details>

<details class="zac-section" id="zac-address" open>
<summary><span class="zac-title">Primary address</span><span class="zac-section-badge">7 fields</span><span class="zac-section-help">The customer's default address. Street, city and postcode / ZIP are required.</span></summary>
<div class="zac-body">
<div class="zac-row" data-search="address company business">
<div class="zac-label"><label for="company">Company</label><span class="zac-help">Optional.</span></div>
<div class="zac-field"><input class="form-control" id="company" name="company" maxlength="64" value="<?php echo zenx_add_customer_e($values['company']); ?>"></div>
</div>
<div class="zac-row" data-search="address street required">
<div class="zac-label"><label for="street">Street address *</label><span class="zac-help">Required.</span></div>
<div class="zac-field"><input class="form-control" id="street" name="street" maxlength="128" required value="<?php echo zenx_add_customer_e($values['street']); ?>"></div>
</div>
<div class="zac-row" data-search="address line 2 suburb">
<div class="zac-label"><label for="suburb">Address line 2 / suburb</label><span class="zac-help">Optional.</span></div>
<div class="zac-field"><input class="form-control" id="suburb" name="suburb" maxlength="128" value="<?php echo zenx_add_customer_e($values['suburb']); ?>"></div>
</div>
<div class="zac-row" data-search="address city required">
<div class="zac-label"><label for="city">City *</label><span class="zac-help">Required.</span></div>
<div class="zac-field"><input class="form-control" id="city" name="city" maxlength="128" required value="<?php echo zenx_add_customer_e($values['city']); ?>"></div>
</div>
<div class="zac-row" data-search="address country required">
<div class="zac-label"><label for="country_id">Country *</label><span class="zac-help">Required. Changing the country reloads the state / province list.</span></div>
<div class="zac-field"><select class="form-control" id="country_id" name="country_id" required>
<?php foreach ($countries as $country) { ?>
<option value="<?php echo $country['id']; ?>"<?php echo $values['country_id'] === $country['id'] ? ' selected' : ''; ?>><?php echo zenx_add_customer_e($country['name']); ?></option>
<?php } ?>
</select></div>
</div>
<div class="zac-row" data-search="address state province zone">
<div class="zac-label"><label for="zone_id">State / province</label><span class="zac-help">Pick from the list when the country has zones; otherwise type it in.</span></div>
<div class="zac-field"><select class="form-control" id="zone_id" name="zone_id"></select>
<input class="form-control" id="state" name="state" maxlength="128" value="<?php echo zenx_add_customer_e($values['state']); ?>" style="display:none"></div>
</div>
<div class="zac-row" data-search="address postcode zip required">
<div class="zac-label"><label for="postcode">Postcode / ZIP *</label><span class="zac-help">Required.</span></div>
<div class="zac-field"><input class="form-control" id="postcode" name="postcode" maxlength="64" required value="<?php echo zenx_add_customer_e($values['postcode']); ?>"></div>
</div>
</div>
</details>

<details class="zac-section" id="zac-options" open>
<summary><span class="zac-title">Account options</span><span class="zac-section-badge"><?php echo 3 + ($hasWholesale ? 1 : 0) + ($hasTaxExempt ? 1 : 0); ?> fields</span><span class="zac-section-help">Pricing, authorization and referral for the new account.</span></summary>
<div class="zac-body">
<div class="zac-row" data-search="options pricing group discount">
<div class="zac-label"><label for="group_pricing">Pricing group</label><span class="zac-help">Group pricing discount for this customer, or None.</span></div>
<div class="zac-field"><select class="form-control" id="group_pricing" name="group_pricing">
<?php foreach ($groups as $group) { ?>
<option value="<?php echo $group['id']; ?>"<?php echo $values['group_pricing'] === $group['id'] ? ' selected' : ''; ?>><?php echo zenx_add_customer_e($group['name']); ?></option>
<?php } ?>
</select></div>
</div>
<div class="zac-row" data-search="options authorization status approved pending banned">
<div class="zac-label"><label for="authorization">Authorization status</label><span class="zac-help">Approved lets the customer shop straight away.</span></div>
<div class="zac-field"><select class="form-control" id="authorization" name="authorization">
<?php foreach ($authorizationOptions as $id => $label) { ?>
<option value="<?php echo $id; ?>"<?php echo $values['authorization'] === $id ? ' selected' : ''; ?>><?php echo zenx_add_customer_e($label); ?></option>
<?php } ?>
</select></div>
</div>
<?php if ($hasWholesale) { ?>
<div class="zac-row" data-search="options wholesale level retail">
<div class="zac-label"><label for="wholesale">Wholesale level</label><span class="zac-help">0 = Retail. 1 or higher = wholesale pricing level.</span></div>
<div class="zac-field"><input class="form-control" type="number" min="0" step="1" id="wholesale" name="wholesale" value="<?php echo (int)$values['wholesale']; ?>"></div>
</div>
<?php } ?>
<?php if ($hasTaxExempt) { ?>
<div class="zac-row" data-search="options tax exempt exemption">
<div class="zac-label"><label for="tax_exempt">Tax exempt</label><span class="zac-help">Enter ALL for full tax exemption, or leave blank if not exempt.</span></div>
<div class="zac-field"><input class="form-control" id="tax_exempt" name="tax_exempt" placeholder="ALL" value="<?php echo zenx_add_customer_e($values['tax_exempt']); ?>"></div>
</div>
<?php } ?>
<div class="zac-row" data-search="options referral referred">
<div class="zac-label"><label for="referral">Referral</label><span class="zac-help">Optional referral code or source.</span></div>
<div class="zac-field"><input class="form-control" id="referral" name="referral" maxlength="32" value="<?php echo zenx_add_customer_e($values['referral']); ?>"></div>
</div>
</div>
</details>

<div class="zac-savebar" id="zacSavebar">
<span class="zac-dirty" id="zacDirty">No unsaved changes</span>
<span class="zac-actions">
<a class="btn btn-default" href="<?php echo zen_href_link(FILENAME_CUSTOMERS); ?>">Cancel</a>
<button type="submit" class="btn btn-primary" id="zacCreate">Create Customer</button>
</span>
</div>
</form>
</div>
<script>
(function () {
  var zonesByCountry = <?php echo json_encode($zonesByCountry, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var country = document.getElementById('country_id');
  var zone = document.getElementById('zone_id');
  var state = document.getElementById('state');
  var selectedZone = <?php echo (int)$values['zone_id']; ?>;
  function refreshZones() {
    var zones = zonesByCountry[country.value] || [];
    zone.innerHTML = '';
    if (zones.length) {
      var blank = document.createElement('option');
      blank.value = '0';
      blank.textContent = 'Please select';
      zone.appendChild(blank);
      zones.forEach(function (item) {
        var option = document.createElement('option');
        option.value = item.id;
        option.textContent = item.name;
        if (item.id === selectedZone) option.selected = true;
        zone.appendChild(option);
      });
      zone.style.display = '';
      zone.disabled = false;
      state.style.display = 'none';
      state.disabled = true;
    } else {
      zone.style.display = 'none';
      zone.disabled = true;
      state.style.display = '';
      state.disabled = false;
    }
  }
  country.addEventListener('change', function () { selectedZone = 0; refreshZones(); });
  refreshZones();

  var form = document.getElementById('zacForm');
  if (!form) return;
  var search = document.getElementById('zacSearch');
  var count = document.getElementById('zacCount');
  var noResults = document.getElementById('zacNoResults');
  var sections = Array.prototype.slice.call(form.querySelectorAll('.zac-section'));
  var initialOpen = sections.map(function (s) { return s.open; });
  function applySearch() {
    var q = (search.value || '').trim().toLowerCase();
    var terms = q === '' ? [] : q.split(/\s+/);
    var matches = 0;
    sections.forEach(function (section, i) {
      var sectionMatches = 0;
      section.querySelectorAll('.zac-row').forEach(function (row) {
        var hay = row.getAttribute('data-search') || '';
        var show = terms.every(function (t) { return hay.indexOf(t) !== -1; });
        row.style.display = show ? '' : 'none';
        if (show) { sectionMatches++; matches++; }
      });
      section.style.display = sectionMatches > 0 ? '' : 'none';
      section.open = terms.length > 0 ? sectionMatches > 0 : initialOpen[i];
    });
    count.textContent = terms.length === 0 ? '' :
      matches + (matches === 1 ? ' field matches' : ' fields match');
    noResults.hidden = !(terms.length > 0 && matches === 0);
  }
  if (search) {
    search.addEventListener('input', applySearch);
    search.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') e.preventDefault();
    });
  }
  var expand = document.getElementById('zacExpand');
  var collapse = document.getElementById('zacCollapse');
  if (expand) expand.addEventListener('click', function () {
    sections.forEach(function (s) { s.open = true; });
  });
  if (collapse) collapse.addEventListener('click', function () {
    sections.forEach(function (s) { s.open = false; });
  });

  var saveBar = document.getElementById('zacSavebar');
  var dirtyLabel = document.getElementById('zacDirty');
  var inputs = Array.prototype.slice.call(form.querySelectorAll('input, select'));
  function snapshot(el) {
    return (el.type === 'checkbox' || el.type === 'radio') ? (el.checked ? '1' : '0') : el.value;
  }
  var initial = inputs.map(snapshot);
  var submitting = false;
  function isDirty() {
    return inputs.some(function (el, i) { return snapshot(el) !== initial[i]; });
  }
  function refreshDirty() {
    var dirty = isDirty();
    dirtyLabel.textContent = dirty ? 'Unsaved changes — press Create Customer' : 'No unsaved changes';
    saveBar.classList.toggle('zac-dirty-on', dirty);
  }
  inputs.forEach(function (el) {
    el.addEventListener('input', refreshDirty);
    el.addEventListener('change', refreshDirty);
  });
  // A required field hidden by search or a collapsed section cannot be
  // focused by browser validation, so reveal everything before it runs.
  var create = document.getElementById('zacCreate');
  if (create) create.addEventListener('click', function () {
    if (search && search.value !== '') { search.value = ''; applySearch(); }
    sections.forEach(function (s) { s.style.display = ''; s.open = true; });
  });
  form.addEventListener('submit', function () { submitting = true; });
  window.addEventListener('beforeunload', function (e) {
    if (!submitting && isDirty()) {
      e.preventDefault();
      e.returnValue = '';
    }
  });
  refreshDirty();
})();
</script>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
<?php require DIR_WS_INCLUDES . 'application_bottom.php'; ?>
