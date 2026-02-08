<?php
/**
 * Access Control - Server-side permission checking
 */

if (!defined('ABSPATH')) {
    exit;
}

class PDS_Access_Control {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('template_redirect', array($this, 'check_access'), 15);
    }
    
    /**
     * Check documentation access
     */
    public function check_access() {
        global $pds_product;
        
        // Only check on documentation pages
        if (!isset($pds_product)) {
            return;
        }
        
        // Admins have full access
        if (current_user_can('manage_options')) {
            return;
        }
        
        $user_id = get_current_user_id();
        
        // Not logged in - redirect to login
        if (!$user_id) {
            auth_redirect();
            exit;
        }
        
        // Check if user has access to this product
        $has_access = $this->user_has_access($user_id, $pds_product->ID);
        
        // Debug logging (remove after testing)
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('PDS ACCESS CHECK:');
            error_log('  User ID: ' . $user_id);
            error_log('  Product ID: ' . $pds_product->ID);
            error_log('  Has Access: ' . ($has_access ? 'YES' : 'NO'));
            
            $accessible = get_user_meta($user_id, '_pds_accessible_products', true);
            error_log('  User\'s accessible products: ' . print_r($accessible, true));
        }
        
        if (!$has_access) {
            $this->deny_access();
        }
    }
    
    /**
     * Check if user has access to product
     */
    private function user_has_access($user_id, $product_id) {
        $accessible_products = get_user_meta($user_id, '_pds_accessible_products', true);
        
        if (!is_array($accessible_products)) {
            return false;
        }
        
        // Convert product_id to int for strict comparison
        $product_id = intval($product_id);
        
        // Convert all accessible products to int for comparison
        $accessible_products = array_map('intval', $accessible_products);
        
        return in_array($product_id, $accessible_products, true);
    }
    
    /**
     * Deny access
     */
    private function deny_access() {
        status_header(403);
        
        $template = locate_template('access-denied.php');
        
        if (!$template) {
            $template = PDS_PLUGIN_DIR . 'templates/access-denied.php';
        }
        
        if (file_exists($template)) {
            include $template;
            exit;
        }
        
        // Fallback
        wp_die(
            '<h1>Access Denied</h1><p>You do not have permission to view this documentation.</p>',
            'Access Denied',
            array('response' => 403)
        );
    }
}
