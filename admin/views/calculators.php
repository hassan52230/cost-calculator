<?php
/**
 * Calculators admin page
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
// echo do_shortcode('[cost_calculator id="14"]');
?>


<div class="wrap cost-calculator-admin">
    <h1 class="wp-heading-inline cost-calculator-heading"><?php _e('Cost Calculators', 'cost-calculator'); ?></h1>
    <a href="<?php echo esc_url(admin_url('admin.php?page=cost-calculator-new')); ?>" class="page-title-action add-new-button"><?php _e('Add New', 'cost-calculator'); ?></a>
    
    <?php if (empty($calculators)) : ?>
        <div class="cost-calculator-empty">
            <div class="cost-calculator-empty-icon">
                <span class="dashicons dashicons-calculator"></span>
            </div>
            <h2><?php _e('No Calculators Found', 'cost-calculator'); ?></h2>
            <p><?php _e('Get started by creating your first cost calculator.', 'cost-calculator'); ?></p>
            <a href="<?php echo esc_url(admin_url('admin.php?page=cost-calculator-new')); ?>" class="button button-primary add-new-button">
                <span class="dashicons dashicons-plus-alt"></span> <?php _e('Create Calculator', 'cost-calculator'); ?>
            </a>
        </div>
    <?php else : ?>
        <div class="cost-calculator-dashboard-card">
            <div class="cost-calculator-table-container">
                <table class="wp-list-table widefat fixed striped cost-calculator-table">
                    <thead>
                        <tr>
                            <th scope="col" class="column-id"><?php _e('ID', 'cost-calculator'); ?></th>
                            <th scope="col" class="column-name"><?php _e('Name', 'cost-calculator'); ?></th>
                            <th scope="col" class="column-shortcode"><?php _e('Shortcode', 'cost-calculator'); ?></th>
                            <th scope="col" class="column-date"><?php _e('Created', 'cost-calculator'); ?></th>
                            <th scope="col" class="column-template"><?php _e('Template', 'cost-calculator'); ?></th>
                            <th scope="col" class="column-actions"><?php _e('Actions', 'cost-calculator'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Get all templates
                        $templates_table = $wpdb->prefix . 'rgcc_templates';
                        $all_templates = $wpdb->get_results("SELECT id, name, calculator_id FROM {$templates_table} ORDER BY name ASC");
                        
                        // Group templates by calculator_id for easier access
                        $templates_by_calculator = array();
                        foreach ($all_templates as $template) {
                            $calculator_id = isset($template->calculator_id) ? $template->calculator_id : 0;
                            if (!isset($templates_by_calculator[$calculator_id])) {
                                $templates_by_calculator[$calculator_id] = array();
                            }
                            $templates_by_calculator[$calculator_id][] = $template;
                        }
                        
                        // Get templates that work with any calculator (no specific calculator_id)
                        $generic_templates = isset($templates_by_calculator[0]) ? $templates_by_calculator[0] : array();
                        
                        foreach ($calculators as $calculator) : 
                            // Get the calculator settings
                            $settings = json_decode($calculator->settings, true);
                            $current_template = isset($settings['template']) ? $settings['template'] : 'default';
                        ?>
                            <tr>
                                <td class="column-id"><?php echo esc_html($calculator->id); ?></td>
                                <td class="column-name">
                                    <a href="<?php echo admin_url('admin.php?page=cost-calculator-new&id=' . $calculator->id); ?>">
                                        <?php echo esc_html($calculator->name); ?>
                                    </a>
                                </td>
                                <td class="column-shortcode">
                                    <input type="text" readonly value="[cost_calculator id=&quot;<?php echo esc_attr($calculator->id); ?>&quot;]" 
                                        class="cost-calculator-shortcode-input shortcode-input-<?php echo esc_attr($calculator->id); ?>" 
                                        onclick="this.select()">
                                    <button type="button" class="button button-small cost-calculator-copy-shortcode" 
                                        data-clipboard-text="[cost_calculator id=&quot;<?php echo esc_attr($calculator->id); ?>&quot;]" 
                                        data-calculator-id="<?php echo esc_attr($calculator->id); ?>">
                                        <span class="dashicons dashicons-clipboard"></span>
                                    </button>
                                </td>
                                <td class="column-date"><?php echo date_i18n(get_option('date_format'), strtotime($calculator->created_at)); ?></td>
                                <td class="column-template">
                                    <select name="calculator_template" class="calculator-template-select" data-calculator-id="<?php echo esc_attr($calculator->id); ?>">
                                        <option value="default" <?php selected($current_template, 'default'); ?>>default.php</option>
                                        <option value="modern" <?php selected($current_template, 'modern'); ?>>modern.php</option>
                                        <option value="minimal" <?php selected($current_template, 'minimal'); ?>>minimal.php</option>
                                        
                                        <?php
                                        // Add calculator-specific templates
                                        $calculator_templates = isset($templates_by_calculator[$calculator->id]) ? $templates_by_calculator[$calculator->id] : array();
                                        
                                        if (!empty($calculator_templates)) {
                                            echo '<optgroup label="' . esc_attr__('Calculator-specific Templates', 'cost-calculator') . '">';
                                            foreach ($calculator_templates as $template) {
                                                echo '<option value="' . esc_attr($template->id) . '" ' . selected($current_template, $template->id, false) . '>' . 
                                                    esc_html($template->name) . '</option>';
                                            }
                                            echo '</optgroup>';
                                        }
                                        
                                        // Add generic templates (work with any calculator)
                                        if (!empty($generic_templates)) {
                                            echo '<optgroup label="' . esc_attr__('Generic Templates', 'cost-calculator') . '">';
                                            foreach ($generic_templates as $template) {
                                                echo '<option value="' . esc_attr($template->id) . '" ' . selected($current_template, $template->id, false) . '>' . 
                                                    esc_html($template->name) . '</option>';
                                            }
                                            echo '</optgroup>';
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td class="column-actions">
                                    <div class="cost-calculator-action-buttons">
                                        <a href="<?php echo admin_url('admin.php?page=cost-calculator-new&id=' . $calculator->id); ?>" class="button button-secondary button-small cost-calculator-edit">
                                            <span class="dashicons dashicons-edit"></span> <?php _e('Edit', 'cost-calculator'); ?>
                                        </a>
                                        <a href="#" class="button button-secondary button-small cost-calculator-delete" data-id="<?php echo esc_attr($calculator->id); ?>">
                                            <span class="dashicons dashicons-trash"></span> <?php _e('Delete', 'cost-calculator'); ?>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
jQuery(document).ready(function($) {
    // Handle template selection change
    $('.calculator-template-select').on('change', function() {
        const calculatorId = $(this).data('calculator-id');
        const templateValue = $(this).val();
        const shortcodeInput = $('.shortcode-input-' + calculatorId);
        const copyButton = $('button[data-calculator-id="' + calculatorId + '"]');
        
        // Show loading indicator
        $(this).after('<span class="template-updating dashicons dashicons-update-alt"></span>');
        
        // Update the calculator's template setting via AJAX
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'rgcc_update_calculator_template',
                calculator_id: calculatorId,
                template: templateValue,
                nonce: '<?php echo wp_create_nonce('rgcc_update_template_nonce'); ?>'
            },
            success: function(response) {
                $('.template-updating').remove();
                
                if (response.success) {
                    // Update the shortcode displayed
                    let newShortcode = '[cost_calculator id="' + calculatorId + '"';
                    
                    // Add template parameter only if not default
                    if (templateValue !== 'default') {
                        newShortcode += ' template="' + templateValue + '"';
                    }
                    
                    newShortcode += ']';
                    
                    // Update shortcode input and copy button
                    shortcodeInput.val(newShortcode);
                    copyButton.attr('data-clipboard-text', newShortcode);
                    
                    // Show success message
                    $(this).closest('td').append('<div class="notice notice-success inline"><p>Template updated</p></div>');
                    setTimeout(function() {
                        $('.notice').fadeOut(function() {
                            $(this).remove();
                        });
                    }, 2000);
                } else {
                    // Show error message
                    $(this).closest('td').append('<div class="notice notice-error inline"><p>Error updating template</p></div>');
                }
            },
            error: function() {
                $('.template-updating').remove();
                $(this).closest('td').append('<div class="notice notice-error inline"><p>Server error</p></div>');
            }
        });
    });
});
</script>

<style>
.column-template {
    width: 20%;
}
.calculator-template-select {
    width: 100%;
    max-width: 100%;
}
.template-updating {
    margin-left: 5px;
    animation: spin 1.5s linear infinite;
}
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>