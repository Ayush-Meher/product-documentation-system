<?php
/**
 * Template: Access Denied
 */

get_header();
?>

<div id="primary" class="content-area" style="max-width: 800px; margin: 0 auto; padding: 80px 20px; text-align: center;">
    <main id="main" class="site-main">
        
        <div style="font-size: 80px; margin-bottom: 20px;">🔒</div>
        
        <h1 style="font-size: 48px; margin: 0 0 20px 0; color: #d63638;">
            Access Denied
        </h1>
        
        <p style="font-size: 20px; color: #666; margin-bottom: 40px;">
            You don't have permission to view this documentation.
        </p>
        
        <div style="background: #f0f0f1; padding: 30px; border-radius: 8px; margin-bottom: 40px;">
            <p style="margin: 0 0 15px 0; color: #333;">
                This documentation is restricted to authorized users only.
            </p>
            <p style="margin: 0; color: #666; font-size: 14px;">
                If you believe you should have access, please contact your administrator.
            </p>
        </div>
        
        <?php if (is_user_logged_in()) : ?>
            <p style="color: #666; font-size: 14px; margin-bottom: 30px;">
                Logged in as: <strong><?php echo wp_get_current_user()->display_name; ?></strong>
            </p>
        <?php endif; ?>
        
        <a href="<?php echo home_url(); ?>" style="display: inline-block; padding: 15px 40px; background: #2271b1; color: white; text-decoration: none; border-radius: 4px; font-weight: 600; font-size: 16px;">
            Return to Homepage
        </a>
        
    </main>
</div>

<?php
get_footer();
