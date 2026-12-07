<?php
/**
 * Service Quote template
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Get settings
$show_title = ($atts['show_title'] === 'yes');
$title = !empty($atts['title']) ? $atts['title'] : $calculator->name;
$layout = $template->get_setting('layout', 'vertical');
$color_scheme = $template->get_setting('color_scheme', 'green');
$show_total = $template->get_setting('show_total', true);
$show_subtotals = $template->get_setting('show_subtotals', true);
$currency = $template->get_setting('currency', '$');
$currency_position = $template->get_setting('currency_position', 'before');

// Generate unique ID
$calculator_id = 'cost-calculator-' . $calculator->id . '-' . uniqid();
?>

<div id="<?php echo esc_attr($calculator_id); ?>" class="cost-calculator cost-calculator-container cost-calculator-layout-<?php echo esc_attr($layout); ?> cost-calculator-scheme-<?php echo esc_attr($color_scheme); ?>">
    
    <?php if ($show_title && !empty($title)) : ?>
        <h2 class="cost-calculator-title"><?php echo esc_html($title); ?></h2>
    <?php endif; ?>
    
    <form class="cost-calculator-form">
        <div class="cost-calculator-fields">
            <?php foreach ($fields as $field) : ?>
                <div class="cost-calculator-field-wrapper">
                    <?php echo Cost_Calculator_Shortcode::render_field($field); ?>
                    
                    <?php if ($show_subtotals && in_array($field->type, array('number', 'select', 'radio', 'checkbox', 'range'))) : ?>
                        <div class="cost-calculator-subtotal">
                            <span class="cost-calculator-subtotal-label"><?php _e('Subtotal:', 'cost-calculator'); ?></span>
                            <span class="cost-calculator-subtotal-value" data-currency="<?php echo esc_attr($currency); ?>" data-currency-position="<?php echo esc_attr($currency_position); ?>">
                                <?php if ($currency_position === 'before') : ?>
                                    <?php echo esc_html($currency); ?>0.00
                                <?php else : ?>
                                    0.00<?php echo esc_html($currency); ?>
                                <?php endif; ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        
        <?php if ($show_total) : ?>
            <div class="cost-calculator-total">
                <div class="cost-calculator-total-label"><?php _e('Total Quote:', 'cost-calculator'); ?></div>
                <div class="cost-calculator-total-value" data-currency="<?php echo esc_attr($currency); ?>" data-currency-position="<?php echo esc_attr($currency_position); ?>">
                    <?php if ($currency_position === 'before') : ?>
                        <?php echo esc_html($currency); ?>0.00
                    <?php else : ?>
                        0.00<?php echo esc_html($currency); ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="cost-calculator-actions">
            <button type="button" class="cost-calculator-reset"><?php _e('Reset', 'cost-calculator'); ?></button>
            <button type="submit" class="cost-calculator-submit"><?php _e('Get Quote', 'cost-calculator'); ?></button>
        </div>
    </form>
</div>

<style>
    /* Additional styles for service quote template */
    #<?php echo esc_attr($calculator_id); ?> .cost-calculator-field-wrapper {
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 1px dashed rgba(0, 0, 0, 0.1);
    }
    
    #<?php echo esc_attr($calculator_id); ?>.cost-calculator-scheme-dark .cost-calculator-field-wrapper {
        border-bottom-color: rgba(255, 255, 255, 0.1);
    }
    
    #<?php echo esc_attr($calculator_id); ?> .cost-calculator-subtotal {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        margin-top: 10px;
        font-size: 14px;
    }
    
    #<?php echo esc_attr($calculator_id); ?> .cost-calculator-subtotal-label {
        margin-right: 10px;
        font-weight: 500;
    }
    
    #<?php echo esc_attr($calculator_id); ?> .cost-calculator-subtotal-value {
        font-weight: 600;
    }
</style>