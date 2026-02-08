<?php
/**
 * Template: Documentation Single
 */

get_header();

global $pds_doc, $pds_product, $pds_version;

if (!$pds_doc) {
    get_template_part('404');
    get_footer();
    return;
}

setup_postdata($pds_doc);
?>

<div id="primary" class="content-area" style="max-width: 1200px; margin: 0 auto; padding: 40px 20px;">
    <main id="main" class="site-main">
        
        <!-- Breadcrumb -->
        <nav class="pds-breadcrumb" style="margin-bottom: 30px; padding: 15px; background: #f7f7f7; border-radius: 4px; font-size: 14px;">
            <a href="<?php echo home_url(); ?>">Home</a>
            <span style="margin: 0 8px;">›</span>
            <a href="<?php echo get_permalink($pds_product->ID); ?>">
                <?php echo esc_html($pds_product->post_title); ?>
            </a>
            <span style="margin: 0 8px;">›</span>
            <span style="color: #666;"><?php echo esc_html($pds_version->name); ?></span>
            <span style="margin: 0 8px;">›</span>
            <strong><?php echo esc_html($pds_doc->post_title); ?></strong>
        </nav>
        
        <article class="pds-documentation">
            
            <!-- Product & Version Badge -->
            <div style="margin-bottom: 30px; padding: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 8px; color: white;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div>
                        <div style="font-size: 14px; opacity: 0.9; margin-bottom: 5px;">Product Documentation</div>
                        <h2 style="margin: 0; font-size: 24px; font-weight: 600;">
                            <?php echo esc_html($pds_product->post_title); ?>
                        </h2>
                    </div>
                    <div style="background: rgba(255,255,255,0.2); padding: 8px 20px; border-radius: 20px; font-weight: 600;">
                        Version <?php echo esc_html($pds_version->name); ?>
                    </div>
                </div>
            </div>
            
            <!-- Title -->
            <header class="entry-header" style="margin-bottom: 30px;">
                <h1 style="font-size: 36px; margin: 0; color: #1a1a1a;">
                    <?php echo esc_html($pds_doc->post_title); ?>
                </h1>
            </header>
            
            <!-- Content -->
            <div class="entry-content" style="line-height: 1.8; font-size: 16px; color: #333;">
                <?php echo apply_filters('the_content', $pds_doc->post_content); ?>
            </div>
            
            <!-- Footer Meta -->
            <footer class="entry-footer" style="margin-top: 60px; padding-top: 30px; border-top: 2px solid #e5e5e5;">
                <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 20px; color: #666; font-size: 14px;">
                    <div>
                        <strong>Last Updated:</strong> 
                        <?php echo get_the_modified_time('F j, Y', $pds_doc); ?>
                    </div>
                    <div>
                        <strong>Product:</strong> 
                        <a href="<?php echo get_permalink($pds_product->ID); ?>">
                            <?php echo esc_html($pds_product->post_title); ?>
                        </a>
                    </div>
                </div>
            </footer>
            
        </article>
        
    </main>
</div>

<?php
wp_reset_postdata();
get_footer();
