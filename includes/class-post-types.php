<?php
/**
 * Post Types Registration
 */

if (!defined('ABSPATH')) {
    exit;
}

class PDS_Post_Types {
    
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
        $this->register_product();
        $this->register_documentation();
    }
    
    private function register_product() {
        register_post_type('product', array(
            'labels' => array(
                'name' => 'Products',
                'singular_name' => 'Product',
                'add_new' => 'Add New',
                'add_new_item' => 'Add New Product',
                'edit_item' => 'Edit Product',
                'menu_name' => 'Products',
            ),
            'public' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'menu_icon' => 'dashicons-products',
            'menu_position' => 5,
            'supports' => array('title', 'editor', 'thumbnail'),
            'has_archive' => true,
            'rewrite' => array('slug' => 'product'),
            'show_in_rest' => true,
        ));
    }
    
    private function register_documentation() {
        register_post_type('documentation', array(
            'labels' => array(
                'name' => 'Documentation',
                'singular_name' => 'Documentation',
                'add_new' => 'Add New',
                'add_new_item' => 'Add New Documentation',
                'edit_item' => 'Edit Documentation',
                'menu_name' => 'Documentation',
            ),
            'public' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'menu_icon' => 'dashicons-media-document',
            'menu_position' => 6,
            'supports' => array('title', 'editor', 'thumbnail'),
            'has_archive' => false,
            'rewrite' => false,
            'show_in_rest' => true,
        ));
    }
}
