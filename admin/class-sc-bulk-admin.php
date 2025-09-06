<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class SC_Bulk_Admin {
    public function __construct() {
        add_action('admin_menu', [ $this, 'register_menu' ]);
    }

    public function register_menu() {
        add_submenu_page(
            'skillcertify',
            __('Bulk Upload', 'sc-bulk-uploader'),
            __('Bulk Upload', 'sc-bulk-uploader'),
            'edit_posts',
            'skillcertify-bulk-upload',
            [ $this, 'render_page' ]
        );
    }

    public function render_page() {
        // Only admins/editors
        if ( ! current_user_can('edit_posts') ) {
            wp_die( esc_html__('You do not have permission to access this page.', 'sc-bulk-uploader') );
        }
        require_once SC_BULK_UPLOADER_PATH . 'views/upload-form.php';
    }
}
