<?php
/*
Plugin Name: SkillCertify Bulk Uploader
Description: Bulk import multiple-choice questions to SC Skill Test via CSV. Extension for SC Skill Test.
Version: 1.1
Author: SkillCertify
*/
if ( ! defined( 'ABSPATH' ) ) exit;

// Define plugin constants
define('SC_BULK_UPLOADER_PATH', plugin_dir_path(__FILE__));
define('SC_BULK_UPLOADER_URL', plugin_dir_url(__FILE__));

define('SC_BULK_UPLOADER_VERSION', '1.1');

// Include main admin and includes
require_once SC_BULK_UPLOADER_PATH . 'admin/class-sc-bulk-admin.php';
require_once SC_BULK_UPLOADER_PATH . 'includes/class-sc-csv-parser.php';
require_once SC_BULK_UPLOADER_PATH . 'admin/add-import-button.php';

// Activation/Deactivation hooks (future use)
register_activation_hook(__FILE__, function(){});
register_deactivation_hook(__FILE__, function(){});

// Init admin
add_action('plugins_loaded', function() {
    if (is_admin()) {
        new SC_Bulk_Admin();
    }
});
