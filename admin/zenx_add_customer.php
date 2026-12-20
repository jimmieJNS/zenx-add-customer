<?php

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
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<div class="container-fluid">
<h1>zenX Add Customer</h1>
<p>Create a customer account and primary address from admin. Leave the password blank to generate a random
password; the customer can then use Forgot Password to set their own. No email is sent unless you check the
welcome-email box.</p>

<?php if ($errors) { ?>
<div class="alert alert-danger"><strong>Please fix the following:</strong>
<ul><?php foreach ($errors as $error) { ?><li><?php echo zenx_add_customer_e($error); ?></li><?php } ?></ul>
<?php if (!empty($existingId)) { ?>
<p><a class="btn btn-default" href="<?php echo zen_href_link(FILENAME_CUSTOMERS, 'cID=' . (int)$existingId . '&action=edit'); ?>">Open existing customer #<?php echo (int)$existingId; ?></a></p>
<?php } ?>
</div>
<?php } ?>

<form method="post" action="<?php echo zen_href_link(FILENAME_ZENX_ADD_CUSTOMER); ?>" class="form-horizontal">
<input type="hidden" name="securityToken" value="<?php echo zenx_add_customer_e($_SESSION['securityToken'] ?? ''); ?>">

<div class="panel panel-default"><div class="panel-heading"><strong>Customer</strong></div><div class="panel-body">
<div class="row">
<div class="col-md-6"><div class="form-group"><label for="firstname">First name *</label>
<input class="form-control" id="firstname" name="firstname" maxlength="32" required value="<?php echo zenx_add_customer_e($values['firstname']); ?>"></div></div>
<div class="col-md-6"><div class="form-group"><label for="lastname">Last name *</label>
<input class="form-control" id="lastname" name="lastname" maxlength="32" required value="<?php echo zenx_add_customer_e($values['lastname']); ?>"></div></div>
<div class="col-md-6"><div class="form-group"><label for="email">Email address *</label>
<input class="form-control" type="email" id="email" name="email" maxlength="96" required value="<?php echo zenx_add_customer_e($values['email']); ?>"></div></div>
<div class="col-md-6"><div class="form-group"><label for="telephone">Telephone</label>
<input class="form-control" type="tel" id="telephone" name="telephone" maxlength="32" value="<?php echo zenx_add_customer_e($values['telephone']); ?>"></div></div>
<div class="col-md-6"><div class="form-group"><label for="password">Password</label>
<input class="form-control" type="password" id="password" name="password" autocomplete="new-password">
<span class="help-block">Blank = random password. Minimum <?php echo $passwordMin; ?> characters if entered.</span></div></div>
<div class="col-md-6"><div class="form-group"><label for="password_confirm">Confirm password</label>
<input class="form-control" type="password" id="password_confirm" name="password_confirm" autocomplete="new-password"></div></div>
</div>
<label><input type="checkbox" name="newsletter" value="1"<?php echo $values['newsletter'] ? ' checked' : ''; ?>> Subscribe to newsletter</label><br>
<label><input type="checkbox" name="send_welcome" value="1"<?php echo $values['send_welcome'] ? ' checked' : ''; ?>> Email the customer that an account was created (password is never emailed)</label>
<div class="form-group" style="margin-top:12px"><label>Email format</label><br>
<label><input type="radio" name="email_format" value="HTML"<?php echo $values['email_format'] === 'HTML' ? ' checked' : ''; ?>> HTML</label>
&nbsp;&nbsp;<label><input type="radio" name="email_format" value="TEXT"<?php echo $values['email_format'] === 'TEXT' ? ' checked' : ''; ?>> Text</label></div>
</div></div>

<div class="panel panel-default"><div class="panel-heading"><strong>Primary address</strong></div><div class="panel-body">
<div class="row">
<div class="col-md-6"><div class="form-group"><label for="company">Company</label>
<input class="form-control" id="company" name="company" maxlength="64" value="<?php echo zenx_add_customer_e($values['company']); ?>"></div></div>
<div class="col-md-6"><div class="form-group"><label for="street">Street address *</label>
<input class="form-control" id="street" name="street" maxlength="128" required value="<?php echo zenx_add_customer_e($values['street']); ?>"></div></div>
<div class="col-md-6"><div class="form-group"><label for="suburb">Address line 2 / suburb</label>
<input class="form-control" id="suburb" name="suburb" maxlength="128" value="<?php echo zenx_add_customer_e($values['suburb']); ?>"></div></div>
<div class="col-md-6"><div class="form-group"><label for="city">City *</label>
<input class="form-control" id="city" name="city" maxlength="128" required value="<?php echo zenx_add_customer_e($values['city']); ?>"></div></div>
<div class="col-md-6"><div class="form-group"><label for="country_id">Country *</label>
<select class="form-control" id="country_id" name="country_id" required>
<?php foreach ($countries as $country) { ?>
<option value="<?php echo $country['id']; ?>"<?php echo $values['country_id'] === $country['id'] ? ' selected' : ''; ?>><?php echo zenx_add_customer_e($country['name']); ?></option>
<?php } ?>
</select></div></div>
<div class="col-md-6"><div class="form-group"><label for="zone_id">State / province</label>
<select class="form-control" id="zone_id" name="zone_id"></select>
<input class="form-control" id="state" name="state" maxlength="128" value="<?php echo zenx_add_customer_e($values['state']); ?>" style="display:none">
</div></div>
<div class="col-md-6"><div class="form-group"><label for="postcode">Postcode / ZIP *</label>
<input class="form-control" id="postcode" name="postcode" maxlength="64" required value="<?php echo zenx_add_customer_e($values['postcode']); ?>"></div></div>
</div>
</div></div>

<div class="panel panel-default"><div class="panel-heading"><strong>Account options</strong></div><div class="panel-body">
<div class="row">
<div class="col-md-6"><div class="form-group"><label for="group_pricing">Pricing group</label>
<select class="form-control" id="group_pricing" name="group_pricing">
<?php foreach ($groups as $group) { ?>
<option value="<?php echo $group['id']; ?>"<?php echo $values['group_pricing'] === $group['id'] ? ' selected' : ''; ?>><?php echo zenx_add_customer_e($group['name']); ?></option>
<?php } ?>
</select></div></div>
<div class="col-md-6"><div class="form-group"><label for="authorization">Authorization status</label>
<select class="form-control" id="authorization" name="authorization">
<?php foreach ($authorizationOptions as $id => $label) { ?>
<option value="<?php echo $id; ?>"<?php echo $values['authorization'] === $id ? ' selected' : ''; ?>><?php echo zenx_add_customer_e($label); ?></option>
<?php } ?>
</select></div></div>
<?php if ($hasWholesale) { ?>
<div class="col-md-6"><div class="form-group"><label for="wholesale">Wholesale level</label>
<input class="form-control" type="number" min="0" step="1" id="wholesale" name="wholesale" value="<?php echo (int)$values['wholesale']; ?>">
<span class="help-block">0 = Retail. 1 or higher = wholesale pricing level.</span></div></div>
<?php } ?>
<?php if ($hasTaxExempt) { ?>
<div class="col-md-6"><div class="form-group"><label for="tax_exempt">Tax exempt</label>
<input class="form-control" id="tax_exempt" name="tax_exempt" placeholder="ALL" value="<?php echo zenx_add_customer_e($values['tax_exempt']); ?>">
<span class="help-block">Enter ALL for full tax exemption, or leave blank if not exempt.</span></div></div>
<?php } ?>
<div class="col-md-6"><div class="form-group"><label for="referral">Referral</label>
<input class="form-control" id="referral" name="referral" maxlength="32" value="<?php echo zenx_add_customer_e($values['referral']); ?>"></div></div>
</div>
</div></div>

<button type="submit" class="btn btn-primary">Create Customer</button>
<a class="btn btn-default" href="<?php echo zen_href_link(FILENAME_CUSTOMERS); ?>">Cancel</a>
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
})();
</script>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
<?php require DIR_WS_INCLUDES . 'application_bottom.php'; ?>
