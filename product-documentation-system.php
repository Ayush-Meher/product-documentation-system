<?php
/**
 * Plugin Name: Product Documentation System
 * Plugin URI: https://github.com/yourusername/product-documentation-system
 * Description: Professional product documentation system with versioning, custom URLs, and access control
 * Version: 2.0.0
 * Author: Your Name
 * License: GPL v2 or later
 * Text Domain: product-doc-system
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
        require_once PDS_PLUGIN_DIR . 'includes/class-taxonomies.php';
        require_once PDS_PLUGIN_DIR . 'includes/class-meta-boxes.php';
        require_once PDS_PLUGIN_DIR . 'includes/class-url-handler.php';
        // Access control is now handled in URL handler
    }
    
    private function init_hooks() {
        PDS_Post_Types::get_instance();
        PDS_Taxonomies::get_instance();
        PDS_Meta_Boxes::get_instance();
        PDS_URL_Handler::get_instance();
        // Access control is now handled in URL handler
        
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    public function activate() {
        PDS_Post_Types::get_instance()->register();
        PDS_Taxonomies::get_instance()->register();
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
