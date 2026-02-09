<?php
/**
 * Analytics - Track documentation views and generate insights
 */

if (!defined('ABSPATH')) {
    exit;
}

class PDS_Analytics {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('template_redirect', array($this, 'track_view'), 20);
        add_action('wp_dashboard_setup', array($this, 'add_dashboard_widget'));
    }
    
    /**
     * Track documentation view
     */
    public function track_view() {
        global $pds_doc, $pds_product;
        
        if (!isset($pds_doc) || !isset($pds_product)) {
            return;
        }
        
        $doc_id = $pds_doc->ID;
        $product_id = $pds_product->ID;
        
        // Increment total views
        $views = get_post_meta($doc_id, '_pds_views', true);
        $views = $views ? intval($views) : 0;
        update_post_meta($doc_id, '_pds_views', $views + 1);
        
        // Track last viewed
        update_post_meta($doc_id, '_pds_last_viewed', current_time('mysql'));
        
        // Track product views
        $product_views = get_post_meta($product_id, '_pds_views', true);
        $product_views = $product_views ? intval($product_views) : 0;
        update_post_meta($product_id, '_pds_views', $product_views + 1);
        
        // Track unique users (simplified)
        $user_id = get_current_user_id();
        if ($user_id) {
            $viewers = get_post_meta($doc_id, '_pds_viewers', true);
            if (!is_array($viewers)) $viewers = array();
            if (!in_array($user_id, $viewers)) {
                $viewers[] = $user_id;
                update_post_meta($doc_id, '_pds_viewers', $viewers);
            }
        }
    }
    
    /**
     * Get popular documentation
     */
    public static function get_popular_docs($limit = 10) {
        $docs = get_posts(array(
            'post_type' => 'documentation',
            'posts_per_page' => $limit,
            'post_status' => 'publish',
            'meta_key' => '_pds_views',
            'orderby' => 'meta_value_num',
            'order' => 'DESC'
        ));
        
        return $docs;
    }
    
    /**
     * Get product stats
     */
    public static function get_product_stats($product_id) {
        $docs = get_posts(array(
            'post_type' => 'documentation',
            'posts_per_page' => -1,
            'meta_query' => array(
                array('key' => '_pds_product_id', 'value' => $product_id)
            )
        ));
        
        $total_views = 0;
        $versions = array();
        
        foreach ($docs as $doc) {
            $views = get_post_meta($doc->ID, '_pds_views', true);
            $total_views += $views ? intval($views) : 0;
            
            $version = get_post_meta($doc->ID, '_pds_product_version', true);
            if ($version) {
                if (!isset($versions[$version])) {
                    $versions[$version] = 0;
                }
                $versions[$version] += $views ? intval($views) : 0;
            }
        }
        
        return array(
            'total_docs' => count($docs),
            'total_views' => $total_views,
            'version_stats' => $versions,
            'avg_views_per_doc' => count($docs) > 0 ? round($total_views / count($docs), 1) : 0
        );
    }
    
    /**
     * Add dashboard widget
     */
    public function add_dashboard_widget() {
        if (current_user_can('edit_posts')) {
            wp_add_dashboard_widget(
                'pds_analytics_widget',
                '📊 Documentation Analytics',
                array($this, 'render_dashboard_widget')
            );
        }
    }
    
    /**
     * Render dashboard widget
     */
    public function render_dashboard_widget() {
        $popular = self::get_popular_docs(5);
        
        $total_docs = wp_count_posts('documentation')->publish;
        $total_products = wp_count_posts('product')->publish;
        
        $all_views = 0;
        $all_docs = get_posts(array('post_type' => 'documentation', 'posts_per_page' => -1));
        foreach ($all_docs as $doc) {
            $views = get_post_meta($doc->ID, '_pds_views', true);
            $all_views += $views ? intval($views) : 0;
        }
        
        echo '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">';
        echo '<div style="background: #f0f6fc; padding: 15px; border-radius: 4px; text-align: center;">';
        echo '<div style="font-size: 28px; font-weight: 600; color: #2271b1;">' . number_format($all_views) . '</div>';
        echo '<div style="color: #646970; font-size: 12px;">Total Views</div>';
        echo '</div>';
        
        echo '<div style="background: #f0f6fc; padding: 15px; border-radius: 4px; text-align: center;">';
        echo '<div style="font-size: 28px; font-weight: 600; color: #2271b1;">' . $total_docs . '</div>';
        echo '<div style="color: #646970; font-size: 12px;">Documentation Pages</div>';
        echo '</div>';
        echo '</div>';
        
        if (!empty($popular)) {
            echo '<h4 style="margin: 15px 0 10px 0;">🔥 Most Viewed</h4>';
            echo '<ul style="margin: 0; padding: 0; list-style: none;">';
            foreach ($popular as $doc) {
                $views = get_post_meta($doc->ID, '_pds_views', true);
                $product_id = get_post_meta($doc->ID, '_pds_product_id', true);
                $product = get_post($product_id);
                
                echo '<li style="padding: 8px 0; border-bottom: 1px solid #f0f0f0; display: flex; justify-content: space-between;">';
                echo '<span>' . esc_html($doc->post_title);
                if ($product) {
                    echo ' <span style="color: #999; font-size: 12px;">(' . esc_html($product->post_title) . ')</span>';
                }
                echo '</span>';
                echo '<span style="background: #2271b1; color: white; padding: 2px 8px; border-radius: 3px; font-size: 11px;">' . number_format($views ? $views : 0) . ' views</span>';
                echo '</li>';
            }
            echo '</ul>';
        }
        
        echo '<p style="margin-top: 15px; text-align: center;">';
        echo '<a href="' . admin_url('edit.php?post_type=product&page=pds-analytics') . '" class="button button-primary">View Full Analytics</a>';
        echo '</p>';
    }
}
