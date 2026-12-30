<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
define('FILENAME_ZENX_ADD_CUSTOMER', 'zenx_add_customer');
// Legacy constant alias (pre-rename name) for companion plugins/templates.
if (!defined('FILENAME_JNS_ADD_CUSTOMER')) define('FILENAME_JNS_ADD_CUSTOMER', 'zenx_add_customer');
