<?php
/**
 * Plugin Name: Product Documentation System
 * Plugin URI: https://github.com/ayushmeher/product-documentation-system
 * Description: Professional product documentation system with version control, custom URL routing, and granular user access management. Create versioned documentation for multiple products with beautiful URLs and server-side access control.
 * Version: 2.0.0
 * Author: Ayush Meher
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: product-doc-system
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

define('PDS_VERSION', '2.0.0');
define('PDS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('PDS_PLUGIN_URL', plugin_dir_url(__FILE__));

class Product_Documentation_System {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }
    
    private function load_dependencies() {
        require_once PDS_PLUGIN_DIR . 'includes/class-post-types.php';
        require_once PDS_PLUGIN_DIR . 'includes/class-meta-boxes.php';
        require_once PDS_PLUGIN_DIR . 'includes/class-url-handler.php';
        require_once PDS_PLUGIN_DIR . 'includes/class-admin-pages.php';
        require_once PDS_PLUGIN_DIR . 'includes/class-analytics.php';
    }
    
    private function init_hooks() {
        PDS_Post_Types::get_instance();
        PDS_Meta_Boxes::get_instance();
        PDS_URL_Handler::get_instance();
        PDS_Admin_Pages::get_instance();
        PDS_Analytics::get_instance();
        
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    public function activate() {
        PDS_Post_Types::get_instance()->register();
        PDS_URL_Handler::get_instance()->add_rewrite_rules();
        flush_rewrite_rules();
    }
    
    public function deactivate() {
        flush_rewrite_rules();
    }
}

function pds_init() {
    return Product_Documentation_System::get_instance();
}

pds_init();
