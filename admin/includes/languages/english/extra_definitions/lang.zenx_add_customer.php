<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
$define = [
    'BOX_CUSTOMERS_ZENX_ADD_CUSTOMER' => 'zenX Add Customer',
];
$define['BOX_CUSTOMERS_JNS_ADD_CUSTOMER'] = 'zenX Add Customer'; // legacy language-key alias
return $define;
