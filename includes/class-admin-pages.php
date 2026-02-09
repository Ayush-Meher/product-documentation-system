<?php
/**
 * Admin Pages - Overview and Debug
 */

if (!defined('ABSPATH')) {
    exit;
}

class PDS_Admin_Pages {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_menu', array($this, 'add_admin_pages'));
    }
    
    public function add_admin_pages() {
        add_submenu_page(
            'edit.php?post_type=product',
            'Overview',
            'Overview',
            'manage_options',
            'pds-overview',
            array($this, 'render_overview_page')
        );
        
        add_submenu_page(
            'edit.php?post_type=product',
            'Analytics',
            '📊 Analytics',
            'manage_options',
            'pds-analytics',
            array($this, 'render_analytics_page')
        );
        
        add_submenu_page(
            'edit.php?post_type=product',
            'Debug Info',
            'Debug Info',
            'manage_options',
            'pds-debug',
            array($this, 'render_debug_page')
        );
    }
    
    public function render_overview_page() {
        echo '<div class="wrap"><h1>Product Documentation Overview</h1>';
        
        $products = get_posts(array('post_type' => 'product', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC'));
        
        if (empty($products)) {
            echo '<div class="notice notice-info"><p>No products found. <a href="' . admin_url('post-new.php?post_type=product') . '">Create your first product</a></p></div></div>';
            return;
        }
        
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr><th style="width: 20%;">Product</th><th style="width: 20%;">Versions</th><th style="width: 20%;">Users with Access</th><th style="width: 12%;">Documentation</th><th style="width: 10%;">Views</th><th style="width: 18%;">Actions</th></tr></thead><tbody>';
        
        foreach ($products as $product) {
            $versions = get_post_meta($product->ID, '_pds_versions', true);
            if (!is_array($versions)) $versions = array();
            
            $users_with_access = $this->get_users_with_access($product->ID);
            
            $docs = get_posts(array(
                'post_type' => 'documentation',
                'posts_per_page' => -1,
                'meta_query' => array(array('key' => '_pds_product_id', 'value' => $product->ID))
            ));
            
            $product_views = get_post_meta($product->ID, '_pds_views', true);
            $product_views = $product_views ? intval($product_views) : 0;
            
            echo '<tr>';
            echo '<td><strong>' . esc_html($product->post_title) . '</strong></td>';
            echo '<td>';
            if (empty($versions)) {
                echo '<em style="color: #999;">No versions</em>';
            } else {
                echo '<span style="background: #2271b1; color: white; padding: 3px 8px; border-radius: 3px; font-size: 12px; margin-right: 5px;">' . implode('</span> <span style="background: #2271b1; color: white; padding: 3px 8px; border-radius: 3px; font-size: 12px; margin-right: 5px;">', array_map('esc_html', $versions)) . '</span>';
            }
            echo '</td>';
            echo '<td>';
            if (empty($users_with_access)) {
                echo '<em style="color: #999;">No users</em>';
            } else {
                $user_names = array();
                foreach ($users_with_access as $uid) {
                    $u = get_user_by('ID', $uid);
                    if ($u) $user_names[] = $u->display_name;
                }
                echo implode(', ', array_map('esc_html', $user_names));
            }
            echo '</td>';
            echo '<td><strong>' . count($docs) . '</strong> docs</td>';
            echo '<td><span style="background: #f0f6fc; padding: 4px 10px; border-radius: 4px; font-weight: 600;">' . number_format($product_views) . '</span></td>';
            echo '<td>';
            echo '<a href="' . get_edit_post_link($product->ID) . '" class="button button-small">Edit</a> ';
            echo '<a href="' . admin_url('post-new.php?post_type=documentation&product=' . $product->ID) . '" class="button button-small button-primary">+ Add Doc</a>';
            echo '</td>';
            echo '</tr>';
            
            if (!empty($docs)) {
                foreach ($docs as $doc) {
                    $version = get_post_meta($doc->ID, '_pds_product_version', true);
                    $url = home_url("/docs/{$product->post_name}/" . sanitize_title($version) . "/{$doc->post_name}/");
                    $doc_views = get_post_meta($doc->ID, '_pds_views', true);
                    $doc_views = $doc_views ? intval($doc_views) : 0;
                    
                    echo '<tr style="background: #f6f7f7;">';
                    echo '<td style="padding-left: 30px;">→ ' . esc_html($doc->post_title) . '</td>';
                    echo '<td><span style="background: #ddd; padding: 2px 6px; border-radius: 2px; font-size: 11px;">' . esc_html($version) . '</span></td>';
                    echo '<td colspan="2"><a href="' . esc_url($url) . '" target="_blank" style="font-size: 12px;">' . esc_html($url) . '</a></td>';
                    echo '<td><span style="color: #646970; font-size: 13px;">👁️ ' . number_format($doc_views) . '</span></td>';
                    echo '<td><a href="' . get_edit_post_link($doc->ID) . '" class="button button-small">Edit</a></td>';
                    echo '</tr>';
                }
            }
        }
        
        echo '</tbody></table></div>';
    }
    
    public function render_analytics_page() {
        echo '<div class="wrap"><h1>📊 Documentation Analytics</h1>';
        
        // Summary Stats
        $all_docs = get_posts(array('post_type' => 'documentation', 'posts_per_page' => -1));
        $total_views = 0;
        $total_unique_viewers = 0;
        
        foreach ($all_docs as $doc) {
            $views = get_post_meta($doc->ID, '_pds_views', true);
            $total_views += $views ? intval($views) : 0;
            
            $viewers = get_post_meta($doc->ID, '_pds_viewers', true);
            if (is_array($viewers)) {
                $total_unique_viewers += count($viewers);
            }
        }
        
        echo '<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin: 20px 0;">';
        
        $stats = array(
            array('label' => 'Total Views', 'value' => number_format($total_views), 'icon' => '👁️', 'color' => '#2271b1'),
            array('label' => 'Documentation Pages', 'value' => count($all_docs), 'icon' => '📄', 'color' => '#00a32a'),
            array('label' => 'Products', 'value' => wp_count_posts('product')->publish, 'icon' => '📦', 'color' => '#d63638'),
            array('label' => 'Avg Views/Doc', 'value' => count($all_docs) > 0 ? number_format($total_views / count($all_docs), 1) : 0, 'icon' => '📈', 'color' => '#dba617'),
        );
        
        foreach ($stats as $stat) {
            echo '<div style="background: white; border: 1px solid #c3c4c7; border-radius: 8px; padding: 20px; text-align: center;">';
            echo '<div style="font-size: 32px; margin-bottom: 10px;">' . $stat['icon'] . '</div>';
            echo '<div style="font-size: 28px; font-weight: 600; color: ' . $stat['color'] . ';">' . $stat['value'] . '</div>';
            echo '<div style="color: #646970; font-size: 13px; margin-top: 5px;">' . $stat['label'] . '</div>';
            echo '</div>';
        }
        
        echo '</div>';
        
        // Popular Documentation
        echo '<div style="background: white; border: 1px solid #c3c4c7; border-radius: 8px; padding: 20px; margin: 20px 0;">';
        echo '<h2 style="margin-top: 0;">🔥 Most Viewed Documentation</h2>';
        
        $popular = PDS_Analytics::get_popular_docs(10);
        
        if (empty($popular)) {
            echo '<p style="color: #666;">No views yet. Documentation views will appear here once users start accessing docs.</p>';
        } else {
            echo '<table class="wp-list-table widefat fixed striped">';
            echo '<thead><tr><th style="width: 5%;">#</th><th style="width: 35%;">Documentation</th><th style="width: 25%;">Product</th><th style="width: 15%;">Version</th><th style="width: 10%;">Views</th><th style="width: 10%;">Last Viewed</th></tr></thead><tbody>';
            
            $rank = 1;
            foreach ($popular as $doc) {
                $views = get_post_meta($doc->ID, '_pds_views', true);
                $product_id = get_post_meta($doc->ID, '_pds_product_id', true);
                $version = get_post_meta($doc->ID, '_pds_product_version', true);
                $last_viewed = get_post_meta($doc->ID, '_pds_last_viewed', true);
                
                $product = get_post($product_id);
                
                echo '<tr>';
                echo '<td><strong>' . $rank . '</strong></td>';
                echo '<td><a href="' . get_edit_post_link($doc->ID) . '">' . esc_html($doc->post_title) . '</a></td>';
                echo '<td>' . ($product ? esc_html($product->post_title) : 'N/A') . '</td>';
                echo '<td><span style="background: #f0f0f1; padding: 3px 8px; border-radius: 3px; font-size: 12px;">' . esc_html($version) . '</span></td>';
                echo '<td><strong>' . number_format($views ? $views : 0) . '</strong></td>';
                echo '<td>' . ($last_viewed ? human_time_diff(strtotime($last_viewed), current_time('timestamp')) . ' ago' : 'Never') . '</td>';
                echo '</tr>';
                
                $rank++;
            }
            
            echo '</tbody></table>';
        }
        
        echo '</div>';
        
        // Product Performance
        echo '<div style="background: white; border: 1px solid #c3c4c7; border-radius: 8px; padding: 20px; margin: 20px 0;">';
        echo '<h2 style="margin-top: 0;">📦 Product Performance</h2>';
        
        $products = get_posts(array('post_type' => 'product', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC'));
        
        if (empty($products)) {
            echo '<p>No products found.</p>';
        } else {
            echo '<table class="wp-list-table widefat fixed striped">';
            echo '<thead><tr><th>Product</th><th>Total Docs</th><th>Total Views</th><th>Avg Views/Doc</th><th>Most Popular Version</th></tr></thead><tbody>';
            
            foreach ($products as $product) {
                $stats = PDS_Analytics::get_product_stats($product->ID);
                
                $most_popular_version = 'N/A';
                if (!empty($stats['version_stats'])) {
                    arsort($stats['version_stats']);
                    $most_popular_version = key($stats['version_stats']) . ' (' . number_format(current($stats['version_stats'])) . ' views)';
                }
                
                echo '<tr>';
                echo '<td><strong>' . esc_html($product->post_title) . '</strong></td>';
                echo '<td>' . $stats['total_docs'] . '</td>';
                echo '<td><strong>' . number_format($stats['total_views']) . '</strong></td>';
                echo '<td>' . $stats['avg_views_per_doc'] . '</td>';
                echo '<td>' . esc_html($most_popular_version) . '</td>';
                echo '</tr>';
            }
            
            echo '</tbody></table>';
        }
        
        echo '</div>';
        
        // Recent Activity
        echo '<div style="background: white; border: 1px solid #c3c4c7; border-radius: 8px; padding: 20px; margin: 20px 0;">';
        echo '<h2 style="margin-top: 0;">🕐 Recently Viewed</h2>';
        
        $recent = get_posts(array(
            'post_type' => 'documentation',
            'posts_per_page' => 10,
            'meta_key' => '_pds_last_viewed',
            'orderby' => 'meta_value',
            'order' => 'DESC'
        ));
        
        if (empty($recent)) {
            echo '<p style="color: #666;">No recent views.</p>';
        } else {
            echo '<ul style="list-style: none; margin: 0; padding: 0;">';
            foreach ($recent as $doc) {
                $last_viewed = get_post_meta($doc->ID, '_pds_last_viewed', true);
                $product_id = get_post_meta($doc->ID, '_pds_product_id', true);
                $product = get_post($product_id);
                
                echo '<li style="padding: 10px 0; border-bottom: 1px solid #f0f0f0;">';
                echo '<strong>' . esc_html($doc->post_title) . '</strong>';
                if ($product) {
                    echo ' <span style="color: #999;">(' . esc_html($product->post_title) . ')</span>';
                }
                echo '<br><span style="color: #646970; font-size: 12px;">' . human_time_diff(strtotime($last_viewed), current_time('timestamp')) . ' ago</span>';
                echo '</li>';
            }
            echo '</ul>';
        }
        
        echo '</div>';
        
        echo '</div>';
    }
    
    public function render_debug_page() {
        // Handle sample data installation
        if (isset($_POST['install_sample_data']) && check_admin_referer('pds_install_sample')) {
            require_once PDS_PLUGIN_DIR . 'includes/class-sample-data.php';
            PDS_Sample_Data::install();
            echo '<div class="notice notice-success"><p><strong>✓ Sample data installed!</strong> 3 products with documentation have been created. <a href="' . admin_url('edit.php?post_type=product&page=pds-overview') . '">View Overview</a></p></div>';
        }
        
        echo '<div class="wrap"><h1>Debug Information</h1>';
        
        // Sample Data Installer
        $product_count = wp_count_posts('product')->publish;
        if ($product_count == 0) {
            echo '<div style="background: #fff; border: 1px solid #ccd0d4; padding: 20px; margin: 20px 0;">';
            echo '<h2 style="margin-top: 0;">📦 Install Sample Data</h2>';
            echo '<p>No products found. Install sample data to see how the system works.</p>';
            echo '<p><strong>This will create:</strong></p>';
            echo '<ul><li>3 Products (Analytics Platform, Email Marketing Suite, Cloud Storage Pro)</li>';
            echo '<li>Multiple versions for each product</li>';
            echo '<li>10+ documentation pages</li></ul>';
            echo '<form method="post">';
            wp_nonce_field('pds_install_sample');
            echo '<button type="submit" name="install_sample_data" class="button button-primary button-large">Install Sample Data</button>';
            echo '</form></div>';
        }
        
        echo '<h2>1. Plugin Status</h2>';
        echo '<table class="widefat"><tr><th style="width: 30%;">Check</th><th>Status</th></tr>';
        echo '<tr><td>Plugin Active</td><td><span style="color: green;">✓ Active</span></td></tr>';
        echo '<tr><td>WordPress Version</td><td>' . get_bloginfo('version') . '</td></tr>';
        echo '<tr><td>PHP Version</td><td>' . PHP_VERSION . '</td></tr>';
        echo '<tr><td>Plugin Version</td><td>' . PDS_VERSION . '</td></tr>';
        echo '</table>';
        
        echo '<h2>2. Products & Versions</h2>';
        $products = get_posts(array('post_type' => 'product', 'posts_per_page' => -1));
        if (empty($products)) {
            echo '<p>No products found.</p>';
        } else {
            echo '<table class="widefat"><thead><tr><th>ID</th><th>Product</th><th>Slug</th><th>Versions</th></tr></thead><tbody>';
            foreach ($products as $p) {
                $vers = get_post_meta($p->ID, '_pds_versions', true);
                echo '<tr><td>' . $p->ID . '</td><td>' . esc_html($p->post_title) . '</td><td>' . esc_html($p->post_name) . '</td><td>' . (is_array($vers) ? implode(', ', $vers) : 'None') . '</td></tr>';
            }
            echo '</tbody></table>';
        }
        
        echo '<h2>3. User Access Data</h2>';
        $users = get_users(array('role__not_in' => array('administrator')));
        if (empty($users)) {
            echo '<p>No non-admin users.</p>';
        } else {
            echo '<table class="widefat"><thead><tr><th>User ID</th><th>Name</th><th>Email</th><th>Accessible Products</th></tr></thead><tbody>';
            foreach ($users as $u) {
                $access = get_user_meta($u->ID, '_pds_accessible_products', true);
                $product_names = array();
                if (is_array($access)) {
                    foreach ($access as $pid) {
                        $pr = get_post($pid);
                        if ($pr) $product_names[] = $pr->post_title;
                    }
                }
                echo '<tr><td>' . $u->ID . '</td><td>' . esc_html($u->display_name) . '</td><td>' . esc_html($u->user_email) . '</td><td>' . (empty($product_names) ? '<em>None</em>' : implode(', ', $product_names)) . '</td></tr>';
            }
            echo '</tbody></table>';
        }
        
        echo '<h2>4. Documentation URLs</h2>';
        $docs = get_posts(array('post_type' => 'documentation', 'posts_per_page' => -1));
        if (empty($docs)) {
            echo '<p>No documentation found.</p>';
        } else {
            echo '<table class="widefat"><thead><tr><th>Title</th><th>Product</th><th>Version</th><th>URL</th></tr></thead><tbody>';
            foreach ($docs as $d) {
                $pid = get_post_meta($d->ID, '_pds_product_id', true);
                $ver = get_post_meta($d->ID, '_pds_product_version', true);
                $prod = get_post($pid);
                $url = $prod ? home_url("/docs/{$prod->post_name}/" . sanitize_title($ver) . "/{$d->post_name}/") : 'N/A';
                echo '<tr><td>' . esc_html($d->post_title) . '</td><td>' . ($prod ? esc_html($prod->post_title) : 'N/A') . '</td><td>' . esc_html($ver) . '</td><td><a href="' . esc_url($url) . '" target="_blank">' . esc_html($url) . '</a></td></tr>';
            }
            echo '</tbody></table>';
        }
        
        echo '<h2>5. Rewrite Rules Test</h2>';
        echo '<p>Test if custom URL structure is working:</p>';
        echo '<form method="get">';
        echo '<input type="hidden" name="page" value="pds-debug">';
        echo '<input type="hidden" name="test_rewrite" value="1">';
        echo '<button type="submit" class="button">Test Rewrite Rules</button>';
        echo '</form>';
        
        if (isset($_GET['test_rewrite'])) {
            flush_rewrite_rules();
            echo '<div class="notice notice-success"><p>✓ Rewrite rules flushed! Try accessing your documentation URLs now.</p></div>';
        }
        
        echo '</div>';
    }
    
    private function get_users_with_access($product_id) {
        global $wpdb;
        $ids = $wpdb->get_col($wpdb->prepare("SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = '_pds_accessible_products' AND meta_value LIKE %s", '%' . $wpdb->esc_like('"' . $product_id . '"') . '%'));
        return array_map('intval', $ids);
    }
}
