<?php
/**
 * Meta Boxes - Product-specific version management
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
        add_action('save_post', array($this, 'save_product_meta'), 10, 3);
        add_filter('post_row_actions', array($this, 'add_view_link'), 10, 2);
        add_filter('default_hidden_meta_boxes', array($this, 'show_meta_boxes_by_default'), 10, 2);
        add_action('wp_ajax_pds_get_product_versions', array($this, 'ajax_get_product_versions'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }
    
    public function add_meta_boxes() {
        add_meta_box('pds_product_assignment', 'Product & Version', array($this, 'render_product_assignment'), 'documentation', 'side', 'default');
        add_meta_box('pds_version_management', 'Version Management', array($this, 'render_version_management'), 'product', 'normal', 'default');
        add_meta_box('pds_user_access', 'User Access Control', array($this, 'render_user_access'), 'product', 'normal', 'default');
    }
    
    public function show_meta_boxes_by_default($hidden, $screen) {
        if ($screen && isset($screen->id)) {
            if ($screen->id === 'product') {
                $hidden = array_diff($hidden, array('pds_user_access', 'pds_version_management'));
            }
            if ($screen->id === 'documentation') {
                $hidden = array_diff($hidden, array('pds_product_assignment'));
            }
        }
        return $hidden;
    }
    
    public function render_product_assignment($post) {
        wp_nonce_field('pds_product_meta', 'pds_product_nonce');
        
        $selected_product = get_post_meta($post->ID, '_pds_product_id', true);
        $selected_version = get_post_meta($post->ID, '_pds_product_version', true);
        
        $products = get_posts(array('post_type' => 'product', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC'));
        
        echo '<div style="margin-bottom: 15px;">';
        echo '<label style="display: block; margin-bottom: 5px; font-weight: 600;">Product:</label>';
        echo '<select name="pds_product_id" id="pds_product_id" style="width: 100%;" required>';
        echo '<option value="">-- Select Product --</option>';
        
        foreach ($products as $product) {
            printf('<option value="%d" %s>%s</option>', $product->ID, selected($selected_product, $product->ID, false), esc_html($product->post_title));
        }
        
        echo '</select></div>';
        
        echo '<div style="margin-bottom: 15px;">';
        echo '<label style="display: block; margin-bottom: 5px; font-weight: 600;">Version:</label>';
        echo '<select name="pds_product_version" id="pds_product_version" style="width: 100%;" required>';
        echo '<option value="">-- Select Product First --</option>';
        
        if ($selected_product) {
            $product_versions = get_post_meta($selected_product, '_pds_versions', true);
            if ($product_versions && is_array($product_versions)) {
                foreach ($product_versions as $version) {
                    printf('<option value="%s" %s>%s</option>', esc_attr($version), selected($selected_version, $version, false), esc_html($version));
                }
            }
        }
        
        echo '</select></div>';
        echo '<p class="description">Select product and its version.</p>';
        
        if ($selected_product && $selected_version && $post->post_status === 'publish') {
            $product = get_post($selected_product);
            if ($product) {
                $url = home_url("/docs/{$product->post_name}/" . sanitize_title($selected_version) . "/{$post->post_name}/");
                echo '<div style="margin-top: 15px; padding: 10px; background: #e8f4f8; border-left: 3px solid #0073aa;"><strong>URL:</strong><br><a href="' . esc_url($url) . '" target="_blank" style="word-break: break-all; font-size: 12px;">' . esc_html($url) . '</a></div>';
            }
        }
    }
    
    public function render_version_management($post) {
        wp_nonce_field('pds_version_meta', 'pds_version_nonce');
        
        $versions = get_post_meta($post->ID, '_pds_versions', true);
        if (!is_array($versions)) $versions = array();
        
        echo '<div style="background: #f0f6fc; padding: 15px; border-left: 4px solid #2271b1; margin-bottom: 15px;">';
        echo '<p style="margin: 0; font-weight: 600;">📦 Manage versions for this product</p>';
        echo '<p style="margin: 5px 0 0 0; font-size: 13px; color: #646970;">Add versions like: 1.0, 1.1, 2.0, etc.</p></div>';
        
        echo '<div id="pds-versions-list" style="margin-bottom: 15px;">';
        if (empty($versions)) {
            echo '<p style="color: #666; font-style: italic;">No versions yet.</p>';
        } else {
            foreach ($versions as $index => $version) {
                echo '<div class="pds-version-item" style="display: flex; gap: 10px; margin-bottom: 10px; align-items: center;">';
                echo '<input type="text" name="pds_versions[]" value="' . esc_attr($version) . '" style="flex: 1;" placeholder="e.g., 1.0" />';
                echo '<button type="button" class="button pds-remove-version" style="color: #d63638;">Remove</button></div>';
            }
        }
        echo '</div>';
        
        echo '<button type="button" id="pds-add-version" class="button button-secondary">+ Add Version</button>';
        
        echo '<script>jQuery(document).ready(function($) {
            $("#pds-add-version").on("click", function() {
                $("#pds-versions-list").append(\'<div class="pds-version-item" style="display: flex; gap: 10px; margin-bottom: 10px; align-items: center;"><input type="text" name="pds_versions[]" value="" style="flex: 1;" placeholder="e.g., 1.0" /><button type="button" class="button pds-remove-version" style="color: #d63638;">Remove</button></div>\');
            });
            $(document).on("click", ".pds-remove-version", function() { $(this).closest(".pds-version-item").remove(); });
        });</script>';
    }
    
    public function render_user_access($post) {
        wp_nonce_field('pds_user_access_meta', 'pds_user_access_nonce');
        
        $users_with_access = $this->get_users_with_product_access($post->ID);
        $users = get_users(array('role__not_in' => array('administrator'), 'orderby' => 'display_name', 'order' => 'ASC'));
        
        if (empty($users)) {
            echo '<div style="padding: 20px; background: #f0f6fc; border-left: 4px solid #2271b1;"><p style="margin: 0 0 10px 0;"><strong>No users found.</strong></p><p style="margin: 0;">Create users to assign access.</p><p style="margin: 10px 0 0 0;"><a href="' . admin_url('user-new.php') . '" class="button button-primary">Add New User</a></p></div>';
            return;
        }
        
        echo '<div style="background: #f0f6fc; padding: 15px; border-left: 4px solid #2271b1; margin: 10px 0;"><p style="margin: 0; font-weight: 600;">👥 Grant users access</p><p style="margin: 5px 0 0 0; font-size: 13px; color: #646970;">Administrators always have full access.</p></div>';
        
        echo '<div style="margin: 15px 0; max-height: 400px; overflow-y: auto; border: 1px solid #c3c4c7; background: #fff;"><table class="widefat striped" style="margin: 0; border: none;"><thead><tr style="background: #f6f7f7;"><th style="width: 40px; padding: 12px;"><input type="checkbox" id="pds_select_all"></th><th style="padding: 12px;">User</th><th style="padding: 12px;">Email</th><th style="padding: 12px;">Role</th></tr></thead><tbody>';
        
        foreach ($users as $user) {
            $has_access = in_array($user->ID, $users_with_access);
            $roles = implode(', ', array_map('ucfirst', $user->roles));
            echo '<tr><td style="padding: 12px;"><input type="checkbox" name="pds_user_access[]" value="' . $user->ID . '" ' . checked($has_access, true, false) . ' class="pds-user-checkbox"></td>';
            echo '<td style="padding: 12px;"><strong>' . esc_html($user->display_name) . '</strong></td>';
            echo '<td style="padding: 12px; color: #646970;">' . esc_html($user->user_email) . '</td>';
            echo '<td style="padding: 12px;">' . esc_html($roles) . '</td></tr>';
        }
        
        echo '</tbody></table></div>';
        
        $count = count($users_with_access);
        echo '<div style="padding: 10px; background: #f6f7f7; border: 1px solid #c3c4c7; border-top: none;"><strong>' . $count . '</strong> ' . ($count === 1 ? 'user has' : 'users have') . ' access</div>';
        
        echo '<script>(function() { var s = document.getElementById("pds_select_all"); if (s) { s.addEventListener("change", function() { var c = document.querySelectorAll(".pds-user-checkbox"); for (var i = 0; i < c.length; i++) { c[i].checked = this.checked; } }); } })();</script>';
    }
    
    public function enqueue_admin_scripts($hook) {
        if ('post.php' !== $hook && 'post-new.php' !== $hook) return;
        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== 'documentation') return;
        
        wp_enqueue_script('jquery');
        $script = "jQuery(document).ready(function($) { $('#pds_product_id').on('change', function() { var p = $(this).val(); var v = $('#pds_product_version'); if (!p) { v.html('<option value=\"\">-- Select Product First --</option>'); return; } v.prop('disabled', true).html('<option>Loading...</option>'); $.ajax({ url: ajaxurl, type: 'POST', data: { action: 'pds_get_product_versions', product_id: p }, success: function(r) { v.prop('disabled', false); if (r.success && r.data.length > 0) { var o = '<option value=\"\">-- Select Version --</option>'; $.each(r.data, function(i, ver) { o += '<option value=\"' + ver + '\">' + ver + '</option>'; }); v.html(o); } else { v.html('<option>No versions - Add to product</option>'); } }, error: function() { v.prop('disabled', false).html('<option>Error</option>'); } }); }); });";
        wp_add_inline_script('jquery', $script);
    }
    
    public function ajax_get_product_versions() {
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        if (!$product_id) wp_send_json_error('Invalid product');
        
        $versions = get_post_meta($product_id, '_pds_versions', true);
        if (!is_array($versions)) $versions = array();
        wp_send_json_success($versions);
    }
    
    public function save_documentation_meta($post_id, $post, $update) {
        if (!$post || $post->post_type !== 'documentation') return;
        if (!isset($_POST['pds_product_nonce']) || !wp_verify_nonce($_POST['pds_product_nonce'], 'pds_product_meta')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;
        
        if (isset($_POST['pds_product_id'])) update_post_meta($post_id, '_pds_product_id', absint($_POST['pds_product_id']));
        if (isset($_POST['pds_product_version'])) update_post_meta($post_id, '_pds_product_version', sanitize_text_field($_POST['pds_product_version']));
    }
    
    public function save_product_meta($post_id, $post, $update) {
        if (!$post || $post->post_type !== 'product') return;
        if (defined('REST_REQUEST') && REST_REQUEST) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;
        
        if (isset($_POST['pds_version_nonce']) && wp_verify_nonce($_POST['pds_version_nonce'], 'pds_version_meta')) {
            $versions = isset($_POST['pds_versions']) ? array_map('sanitize_text_field', $_POST['pds_versions']) : array();
            $versions = array_filter($versions);
            update_post_meta($post_id, '_pds_versions', $versions);
        }
        
        if (isset($_POST['pds_user_access_nonce']) && wp_verify_nonce($_POST['pds_user_access_nonce'], 'pds_user_access_meta')) {
            $selected = isset($_POST['pds_user_access']) ? array_map('absint', $_POST['pds_user_access']) : array();
            $all_users = get_users(array('role__not_in' => array('administrator'), 'fields' => 'ID'));
            
            foreach ($all_users as $uid) {
                $access = get_user_meta($uid, '_pds_accessible_products', true);
                if (!is_array($access)) $access = array();
                
                if (in_array($uid, $selected)) {
                    if (!in_array($post_id, $access)) {
                        $access[] = $post_id;
                        update_user_meta($uid, '_pds_accessible_products', $access);
                    }
                } else {
                    $key = array_search($post_id, $access);
                    if ($key !== false) {
                        unset($access[$key]);
                        update_user_meta($uid, '_pds_accessible_products', array_values($access));
                    }
                }
            }
        }
    }
    
    private function get_users_with_product_access($product_id) {
        global $wpdb;
        $ids = $wpdb->get_col($wpdb->prepare("SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = '_pds_accessible_products' AND meta_value LIKE %s", '%' . $wpdb->esc_like('"' . $product_id . '"') . '%'));
        return array_map('intval', $ids);
    }
    
    public function add_view_link($actions, $post) {
        if ($post->post_type === 'documentation' && $post->post_status === 'publish') {
            $pid = get_post_meta($post->ID, '_pds_product_id', true);
            $ver = get_post_meta($post->ID, '_pds_product_version', true);
            if ($pid && $ver) {
                $p = get_post($pid);
                if ($p) {
                    $url = home_url("/docs/{$p->post_name}/" . sanitize_title($ver) . "/{$post->post_name}/");
                    $actions['view_doc'] = '<a href="' . esc_url($url) . '" target="_blank">View Documentation</a>';
                }
            }
        }
        return $actions;
    }
}
