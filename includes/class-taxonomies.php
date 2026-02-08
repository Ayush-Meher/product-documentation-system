<?php
/**
 * Taxonomies Registration
 */

if (!defined('ABSPATH')) {
    exit;
}

class PDS_Taxonomies {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('init', array($this, 'register'));
    }
    
    public function register() {
        register_taxonomy('product_version', array('product', 'documentation'), array(
            'labels' => array(
                'name' => 'Versions',
                'singular_name' => 'Version',
                'add_new_item' => 'Add New Version',
                'search_items' => 'Search Versions',
                'menu_name' => 'Versions',
            ),
            'hierarchical' => false,
            'public' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'show_admin_column' => true,
            'show_in_rest' => true,
            'rewrite' => false,
        ));
    }
}
