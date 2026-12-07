<?php
/**
 * Tax Calculator template
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Get settings
$show_title = ($atts['show_title'] === 'yes');
$title = !empty($atts['title']) ? $atts['title'] : $calculator->name;
$layout = $template->get_setting('layout', 'horizontal');
$color_scheme = $template->get_setting('color_scheme', 'blue');
$show_total = $template->get_setting('show_total', true);
$currency = $template->get_setting('currency', '$');
$currency_position = $template->get_setting('currency_position', 'before');
$decimal_places = $template->get_setting('decimal_places', 2);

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
                <?php echo Cost_Calculator_Shortcode::render_field($field); ?>
            <?php endforeach; ?>
        </div>
        
        <?php if ($show_total) : ?>
            <div class="cost-calculator-total">
                <div class="cost-calculator-total-label"><?php _e('Total Tax:', 'cost-calculator'); ?></div>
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
            <button type="submit" class="cost-calculator-submit"><?php _e('Calculate Tax', 'cost-calculator'); ?></button>
        </div>
    </form>
</div>