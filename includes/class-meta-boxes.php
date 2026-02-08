<?php
/**
 * Meta Boxes - Simple, Professional, No JavaScript Required
 */

if (!defined('ABSPATH')) {
    exit;
}

class PDS_Meta_Boxes {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'), 10);
        add_action('save_post', array($this, 'save_documentation_meta'), 10, 3);
        add_action('save_post', array($this, 'save_product_access'), 10, 3);
        add_filter('post_row_actions', array($this, 'add_view_link'), 10, 2);
        add_action('admin_notices', array($this, 'show_save_notice'));
        
        // Ensure meta boxes are enabled by default in Block Editor
        add_filter('default_hidden_meta_boxes', array($this, 'show_meta_boxes_by_default'), 10, 2);
    }
    
    /**
     * Show save notice
     */
    public function show_save_notice() {
        global $post;
        if ($post && $post->post_type === 'product') {
            $count = get_transient('pds_access_updated_' . $post->ID);
            if ($count !== false) {
                delete_transient('pds_access_updated_' . $post->ID);
                echo '<div class="notice notice-success is-dismissible">';
                echo '<p><strong>User Access Updated!</strong> ' . absint($count) . ' user(s) now have access to this product.</p>';
                echo '</div>';
            }
        }
    }
    
    /**
     * Show meta boxes by default in Block Editor
     */
    public function show_meta_boxes_by_default($hidden, $screen) {
        // Make sure our meta boxes are NOT in the hidden list
        if ($screen && isset($screen->id)) {
            if ($screen->id === 'product') {
                // Remove our meta box from hidden list if it's there
                $hidden = array_diff($hidden, array('pds_user_access'));
            }
            if ($screen->id === 'documentation') {
                $hidden = array_diff($hidden, array('pds_product_assignment'));
            }
        }
        return $hidden;
    }
    
    /**
     * Register meta boxes
     */
    public function add_meta_boxes() {
        // Documentation: Product assignment
        add_meta_box(
            'pds_product_assignment',
            'Product Assignment',
            array($this, 'render_product_assignment'),
            'documentation',
            'side',
            'default'
        );
        
        // Product: User access control - IMPORTANT: Use 'normal' context for Block Editor
        add_meta_box(
            'pds_user_access',
            'User Access Control',
            array($this, 'render_user_access'),
            'product',
            'normal',
            'default'
        );
    }
    
    /**
     * Render product assignment meta box
     * Simple dropdown - shows all products with their versions
     */
    public function render_product_assignment($post) {
        wp_nonce_field('pds_product_meta', 'pds_product_nonce');
        
        $selected_product = get_post_meta($post->ID, '_pds_product_id', true);
        $selected_version = get_post_meta($post->ID, '_pds_product_version', true);
        
        $products = get_posts(array(
            'post_type' => 'product',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ));
        
        echo '<div style="margin-bottom: 15px;">';
        echo '<label style="display: block; margin-bottom: 5px; font-weight: 600;">Product:</label>';
        echo '<select name="pds_product_id" id="pds_product_id" style="width: 100%;">';
        echo '<option value="">-- Select Product --</option>';
        
        foreach ($products as $product) {
            printf(
                '<option value="%d" %s>%s</option>',
                $product->ID,
                selected($selected_product, $product->ID, false),
                esc_html($product->post_title)
            );
        }
        
        echo '</select>';
        echo '</div>';
        
        // Get all versions
        $all_versions = get_terms(array(
            'taxonomy' => 'product_version',
            'hide_empty' => false,
            'orderby' => 'name',
            'order' => 'ASC',
        ));
        
        echo '<div style="margin-bottom: 15px;">';
        echo '<label style="display: block; margin-bottom: 5px; font-weight: 600;">Version:</label>';
        echo '<select name="pds_product_version" id="pds_product_version" style="width: 100%;">';
        echo '<option value="">-- Select Version --</option>';
        
        if (!is_wp_error($all_versions) && !empty($all_versions)) {
            foreach ($all_versions as $version) {
                printf(
                    '<option value="%s" %s>%s</option>',
                    esc_attr($version->slug),
                    selected($selected_version, $version->slug, false),
                    esc_html($version->name)
                );
            }
        }
        
        echo '</select>';
        echo '</div>';
        
        echo '<p class="description">';
        echo 'Select the product and version for this documentation. ';
        echo 'Make sure to assign the version to the product in Products → Versions.';
        echo '</p>';
        
        // Show current URL if saved
        if ($selected_product && $selected_version && $post->post_status === 'publish') {
            $product = get_post($selected_product);
            if ($product) {
                $url = home_url("/docs/{$product->post_name}/{$selected_version}/{$post->post_name}/");
                echo '<div style="margin-top: 15px; padding: 10px; background: #e8f4f8; border-left: 3px solid #0073aa;">';
                echo '<strong>Documentation URL:</strong><br>';
                echo '<a href="' . esc_url($url) . '" target="_blank" style="word-break: break-all;">' . esc_html($url) . '</a>';
                echo '</div>';
            }
        }
    }
    
    /**
     * Render user access control meta box
     */
    public function render_user_access($post) {
        wp_nonce_field('pds_user_access_meta', 'pds_user_access_nonce');
        
        $users_with_access = $this->get_users_with_product_access($post->ID);
        
        $users = get_users(array(
            'role__not_in' => array('administrator'),
            'orderby' => 'display_name',
            'order' => 'ASC',
        ));
        
        if (empty($users)) {
            echo '<div style="padding: 20px; background: #f0f6fc; border-left: 4px solid #2271b1; margin: 10px 0;">';
            echo '<p style="margin: 0 0 10px 0;"><strong>No users found.</strong></p>';
            echo '<p style="margin: 0;">Create some users first to assign access to this product.</p>';
            echo '<p style="margin: 10px 0 0 0;"><a href="' . admin_url('user-new.php') . '" class="button button-primary">Add New User</a></p>';
            echo '</div>';
            return;
        }
        
        echo '<div style="background: #f0f6fc; padding: 15px; border-left: 4px solid #2271b1; margin: 10px 0;">';
        echo '<p style="margin: 0; font-weight: 600; color: #1d2327;">';
        echo '👥 Select users who can access this product\'s documentation';
        echo '</p>';
        echo '<p style="margin: 5px 0 0 0; font-size: 13px; color: #646970;">';
        echo 'Administrators always have full access to all products.';
        echo '</p>';
        echo '</div>';
        
        echo '<div style="margin: 15px 0; max-height: 400px; overflow-y: auto; border: 1px solid #c3c4c7; background: #fff;">';
        echo '<table class="widefat striped" style="margin: 0; border: none;">';
        echo '<thead>';
        echo '<tr style="background: #f6f7f7;">';
        echo '<th style="width: 40px; padding: 12px;"><input type="checkbox" id="pds_select_all" style="margin: 0;"></th>';
        echo '<th style="padding: 12px;"><strong>User</strong></th>';
        echo '<th style="padding: 12px;"><strong>Email</strong></th>';
        echo '<th style="padding: 12px;"><strong>Role</strong></th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        foreach ($users as $user) {
            $has_access = in_array($user->ID, $users_with_access);
            $roles = implode(', ', array_map('ucfirst', $user->roles));
            
            echo '<tr>';
            echo '<td style="padding: 12px;">';
            printf(
                '<input type="checkbox" name="pds_user_access[]" value="%d" %s class="pds-user-checkbox" style="margin: 0;">',
                $user->ID,
                checked($has_access, true, false)
            );
            echo '</td>';
            echo '<td style="padding: 12px;"><strong>' . esc_html($user->display_name) . '</strong></td>';
            echo '<td style="padding: 12px; color: #646970;">' . esc_html($user->user_email) . '</td>';
            echo '<td style="padding: 12px;">' . esc_html($roles) . '</td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
        
        // Count selected users
        $access_count = count($users_with_access);
        echo '<div style="padding: 10px; background: #f6f7f7; border: 1px solid #c3c4c7; border-top: none; font-size: 13px; color: #646970;">';
        echo '<strong>' . $access_count . '</strong> ' . ($access_count === 1 ? 'user has' : 'users have') . ' access to this product';
        echo '</div>';
        
        // Simple JavaScript for "select all"
        echo '<script>
        (function() {
            var selectAll = document.getElementById("pds_select_all");
            if (selectAll) {
                selectAll.addEventListener("change", function() {
                    var checkboxes = document.querySelectorAll(".pds-user-checkbox");
                    for (var i = 0; i < checkboxes.length; i++) {
                        checkboxes[i].checked = this.checked;
                    }
                });
            }
        })();
        </script>';
    }
    
    /**
     * Save documentation meta
     */
    public function save_documentation_meta($post_id, $post, $update) {
        // Only run on documentation post type
        if (!$post || $post->post_type !== 'documentation') {
            return;
        }
        
        if (!isset($_POST['pds_product_nonce']) || !wp_verify_nonce($_POST['pds_product_nonce'], 'pds_product_meta')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Save product ID
        if (isset($_POST['pds_product_id'])) {
            update_post_meta($post_id, '_pds_product_id', absint($_POST['pds_product_id']));
        } else {
            delete_post_meta($post_id, '_pds_product_id');
        }
        
        // Save version
        if (isset($_POST['pds_product_version'])) {
            update_post_meta($post_id, '_pds_product_version', sanitize_text_field($_POST['pds_product_version']));
        } else {
            delete_post_meta($post_id, '_pds_product_version');
        }
    }
    
    /**
     * Save product access
     */
    public function save_product_access($post_id, $post, $update) {
        // Only run on product post type
        if (!$post || $post->post_type !== 'product') {
            return;
        }
        
        // Check if this is a REST request (Block Editor autosave)
        if (defined('REST_REQUEST') && REST_REQUEST) {
            return;
        }
        
        if (!isset($_POST['pds_user_access_nonce']) || !wp_verify_nonce($_POST['pds_user_access_nonce'], 'pds_user_access_meta')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Get selected users (or empty array if none selected)
        $selected_users = isset($_POST['pds_user_access']) ? array_map('absint', $_POST['pds_user_access']) : array();
        
        // Get all non-admin users
        $all_users = get_users(array(
            'role__not_in' => array('administrator'),
            'fields' => 'ID',
        ));
        
        // Update each user's access
        $updated = 0;
        foreach ($all_users as $user_id) {
            $accessible_products = get_user_meta($user_id, '_pds_accessible_products', true);
            if (!is_array($accessible_products)) {
                $accessible_products = array();
            }
            
            if (in_array($user_id, $selected_users)) {
                // Grant access
                if (!in_array($post_id, $accessible_products)) {
                    $accessible_products[] = $post_id;
                    update_user_meta($user_id, '_pds_accessible_products', $accessible_products);
                    $updated++;
                }
            } else {
                // Revoke access
                $key = array_search($post_id, $accessible_products);
                if ($key !== false) {
                    unset($accessible_products[$key]);
                    update_user_meta($user_id, '_pds_accessible_products', array_values($accessible_products));
                    $updated++;
                }
            }
        }
        
        // Add admin notice
        if ($updated > 0) {
            set_transient('pds_access_updated_' . $post_id, count($selected_users), 30);
        }
    }
    
    /**
     * Get users with access to a product
     */
    private function get_users_with_product_access($product_id) {
        global $wpdb;
        
        $user_ids = $wpdb->get_col($wpdb->prepare(
            "SELECT user_id FROM {$wpdb->usermeta} 
            WHERE meta_key = '_pds_accessible_products' 
            AND meta_value LIKE %s",
            '%' . $wpdb->esc_like('"' . $product_id . '"') . '%'
        ));
        
        return array_map('intval', $user_ids);
    }
    
    /**
     * Add "View Documentation" link to documentation list
     */
    public function add_view_link($actions, $post) {
        if ($post->post_type === 'documentation' && $post->post_status === 'publish') {
            $product_id = get_post_meta($post->ID, '_pds_product_id', true);
            $version = get_post_meta($post->ID, '_pds_product_version', true);
            
            if ($product_id && $version) {
                $product = get_post($product_id);
                if ($product) {
                    $url = home_url("/docs/{$product->post_name}/{$version}/{$post->post_name}/");
                    $actions['view_doc'] = '<a href="' . esc_url($url) . '" target="_blank">View Documentation</a>';
                }
            }
        }
        
        return $actions;
    }
}
