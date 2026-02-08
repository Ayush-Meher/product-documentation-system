<?php
/**
 * URL Handler - Manages custom URL structure
 */

if (!defined('ABSPATH')) {
    exit;
}

class PDS_URL_Handler {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('init', array($this, 'add_rewrite_rules'));
        add_filter('query_vars', array($this, 'add_query_vars'));
        add_action('template_redirect', array($this, 'handle_documentation_request'), 10);
    }
    
    /**
     * Add rewrite rules
     */
    public function add_rewrite_rules() {
        add_rewrite_rule(
            '^docs/([^/]+)/([^/]+)/([^/]+)/?$',
            'index.php?product_slug=$matches[1]&version_slug=$matches[2]&doc_slug=$matches[3]',
            'top'
        );
    }
    
    /**
     * Add query vars
     */
    public function add_query_vars($vars) {
        $vars[] = 'product_slug';
        $vars[] = 'version_slug';
        $vars[] = 'doc_slug';
        return $vars;
    }
    
    /**
     * Handle documentation request
     */
    public function handle_documentation_request() {
        $product_slug = get_query_var('product_slug');
        $version_slug = get_query_var('version_slug');
        $doc_slug = get_query_var('doc_slug');
        
        if (empty($product_slug) || empty($version_slug) || empty($doc_slug)) {
            return;
        }
        
        // Find product
        $product = get_page_by_path($product_slug, OBJECT, 'product');
        if (!$product) {
            $this->show_404('Product not found');
            return;
        }
        
        // Find documentation
        $docs = get_posts(array(
            'post_type' => 'documentation',
            'name' => $doc_slug,
            'posts_per_page' => 1,
            'post_status' => 'publish',
            'meta_query' => array(
                array(
                    'key' => '_pds_product_id',
                    'value' => $product->ID,
                ),
            ),
        ));
        
        if (empty($docs)) {
            $this->show_404('Documentation not found');
            return;
        }
        
        // Verify version matches
        $doc_version = get_post_meta($docs[0]->ID, '_pds_product_version', true);
        
        // Compare using sanitized slugs
        if (sanitize_title($doc_version) !== $version_slug) {
            $this->show_404('Version mismatch');
            return;
        }
        
        // Store for template and access control
        global $pds_doc, $pds_product, $pds_version;
        $pds_doc = $docs[0];
        $pds_product = $product;
        $pds_version = $doc_version; // Use the actual version from doc meta
        
        // CHECK ACCESS BEFORE LOADING TEMPLATE
        $this->check_access();
        
        // Set up query
        global $wp_query;
        $wp_query->is_singular = true;
        $wp_query->is_single = true;
        $wp_query->is_404 = false;
        
        // Load template
        $this->load_template();
    }
    
    /**
     * Check user access to this product
     */
    private function check_access() {
        global $pds_product;
        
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
        $accessible_products = get_user_meta($user_id, '_pds_accessible_products', true);
        
        if (!is_array($accessible_products)) {
            $accessible_products = array();
        }
        
        // Convert to integers for comparison
        $product_id = intval($pds_product->ID);
        $accessible_products = array_map('intval', $accessible_products);
        
        if (!in_array($product_id, $accessible_products, true)) {
            $this->deny_access();
        }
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
    
    /**
     * Load template
     */
    private function load_template() {
        $template = locate_template('single-documentation.php');
        
        if (!$template) {
            $template = PDS_PLUGIN_DIR . 'templates/single-documentation.php';
        }
        
        if (file_exists($template)) {
            include $template;
            exit;
        }
        
        // Fallback
        get_template_part('single');
        exit;
    }
    
    /**
     * Show 404
     */
    private function show_404($message = '') {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        get_template_part('404');
        exit;
    }
}
