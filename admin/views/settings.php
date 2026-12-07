<?php
/**
 * Settings admin page
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap cost-calculator-admin">
    <h1><?php _e('Cost Calculator Settings', 'cost-calculator'); ?></h1>
    
    <?php if (isset($message)) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php echo esc_html($message); ?></p>
        </div>
    <?php endif; ?>
    
    <form method="post" action="">
        <?php wp_nonce_field('cost_calculator_settings'); ?>
        
        <h2 class="nav-tab-wrapper">
            <a href="#general-settings" class="nav-tab nav-tab-active"><?php _e('General Settings', 'cost-calculator'); ?></a>
            <a href="#email-settings" class="nav-tab"><?php _e('Email Settings', 'cost-calculator'); ?></a>
        </h2>
        
        <div id="general-settings" class="tab-content active">
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="currency"><?php _e('Currency Symbol', 'cost-calculator'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="currency" name="currency" value="<?php echo esc_attr($settings['currency']); ?>" class="regular-text">
                        <p class="description"><?php _e('The currency symbol to display (e.g., $, €, £).', 'cost-calculator'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="currency_position"><?php _e('Currency Position', 'cost-calculator'); ?></label>
                    </th>
                    <td>
                        <select id="currency_position" name="currency_position">
                            <option value="before" <?php selected($settings['currency_position'], 'before'); ?>><?php _e('Before - $100', 'cost-calculator'); ?></option>
                            <option value="after" <?php selected($settings['currency_position'], 'after'); ?>><?php _e('After - 100$', 'cost-calculator'); ?></option>
                        </select>
                        <p class="description"><?php _e('The position of the currency symbol.', 'cost-calculator'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="decimal_places"><?php _e('Decimal Places', 'cost-calculator'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="decimal_places" name="decimal_places" value="<?php echo esc_attr($settings['decimal_places']); ?>" min="0" max="4" class="small-text">
                        <p class="description"><?php _e('Number of decimal places to show in the calculated total.', 'cost-calculator'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="thousand_separator"><?php _e('Thousand Separator', 'cost-calculator'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="thousand_separator" name="thousand_separator" value="<?php echo esc_attr($settings['thousand_separator']); ?>" class="small-text">
                        <p class="description"><?php _e('The symbol to use for thousand separators (e.g., ,).', 'cost-calculator'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="decimal_separator"><?php _e('Decimal Separator', 'cost-calculator'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="decimal_separator" name="decimal_separator" value="<?php echo esc_attr($settings['decimal_separator']); ?>" class="small-text">
                        <p class="description"><?php _e('The symbol to use for decimal separators (e.g., .).', 'cost-calculator'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        
        <div id="email-settings" class="tab-content">
            <h3><?php _e('SMTP Configuration', 'cost-calculator'); ?></h3>
            <p><?php _e('Configure SMTP settings for sending calculator PDF results via email. Leave empty to use default WordPress mail settings.', 'cost-calculator'); ?></p>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="rgcc_smtp_host"><?php _e('SMTP Host', 'cost-calculator'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="rgcc_smtp_host" name="rgcc_smtp_host" value="<?php echo esc_attr($smtp_host); ?>" class="regular-text">
                        <p class="description"><?php _e('The SMTP server hostname (e.g., smtp.gmail.com).', 'cost-calculator'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="rgcc_smtp_port"><?php _e('SMTP Port', 'cost-calculator'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="rgcc_smtp_port" name="rgcc_smtp_port" value="<?php echo esc_attr($smtp_port); ?>" class="small-text">
                        <p class="description"><?php _e('The SMTP server port (usually 587 for TLS, 465 for SSL).', 'cost-calculator'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="rgcc_smtp_secure"><?php _e('Security Type', 'cost-calculator'); ?></label>
                    </th>
                    <td>
                        <select id="rgcc_smtp_secure" name="rgcc_smtp_secure">
                            <option value="tls" <?php selected($smtp_secure, 'tls'); ?>><?php _e('TLS', 'cost-calculator'); ?></option>
                            <option value="ssl" <?php selected($smtp_secure, 'ssl'); ?>><?php _e('SSL', 'cost-calculator'); ?></option>
                            <option value="" <?php selected($smtp_secure, ''); ?>><?php _e('None', 'cost-calculator'); ?></option>
                        </select>
                        <p class="description"><?php _e('The encryption method to use when connecting to the SMTP server.', 'cost-calculator'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="rgcc_smtp_user"><?php _e('SMTP Username', 'cost-calculator'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="rgcc_smtp_user" name="rgcc_smtp_user" value="<?php echo esc_attr($smtp_user); ?>" class="regular-text">
                        <p class="description"><?php _e('The username for authentication with the SMTP server.', 'cost-calculator'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="rgcc_smtp_pass"><?php _e('SMTP Password', 'cost-calculator'); ?></label>
                    </th>
                    <td>
                        <input type="password" id="rgcc_smtp_pass" name="rgcc_smtp_pass" value="" class="regular-text" placeholder="<?php echo !empty($smtp_pass) ? '********' : ''; ?>">
                        <p class="description"><?php _e('The password for authentication with the SMTP server. Leave empty to keep existing password.', 'cost-calculator'); ?></p>
                    </td>
                </tr>
            </table>
            
            <p>
                <a href="<?php echo esc_url(admin_url('admin.php?page=cost-calculator-settings&action=test_email')); ?>" class="button button-secondary">
                    <?php _e('Send Test Email', 'cost-calculator'); ?>
                </a>
                <span class="description" style="margin-left: 10px;"><?php _e('Sends a test email to the admin email address using current settings.', 'cost-calculator'); ?></span>
            </p>
        </div>
        
        <p class="submit">
            <input type="submit" name="cost_calculator_settings_submit" class="button button-primary" value="<?php _e('Save Settings', 'cost-calculator'); ?>">
        </p>
    </form>
</div>

<style>
.tab-content {
    display: none;
    padding-top: 20px;
}
.tab-content.active {
    display: block;
}
</style>

<script>
jQuery(document).ready(function($) {
    // Tab navigation
    $('.nav-tab').on('click', function(e) {
        e.preventDefault();
        
        // Remove active class from all tabs and tab content
        $('.nav-tab').removeClass('nav-tab-active');
        $('.tab-content').removeClass('active');
        
        // Add active class to clicked tab
        $(this).addClass('nav-tab-active');
        
        // Show the corresponding tab content
        $($(this).attr('href')).addClass('active');
    });
});
</script>