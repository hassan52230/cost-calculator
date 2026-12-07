<?php
/**
 * Shortcode functionality
 */
class Cost_Calculator_Shortcode {
    /**
     * Constructor
     */
    public function __construct() {
        add_shortcode('cost_calculator', array($this, 'render_shortcode'));
    }
    
    /**
     * Render shortcode
     */
    public function render_shortcode($atts) {
        // Enqueue required scripts and styles
        wp_enqueue_style('cost-calculator-styles');
        wp_enqueue_script('cost-calculator-js');
        
        // Parse attributes
        $atts = shortcode_atts(array(
            'id' => 0,
            'title' => '',
            'show_title' => 'yes',
        ), $atts, 'cost_calculator');
        
        // Get calculator
        $calculator_id = intval($atts['id']);
        if (!$calculator_id) {
            return '<p class="cost-calculator-error">' . __('Calculator ID is required.', 'cost-calculator') . '</p>';
        }
        
        $calculator = Cost_Calculator::get_calculator($calculator_id);
        if (!$calculator) {
            return '<p class="cost-calculator-error">' . __('Calculator not found.', 'cost-calculator') . '</p>';
        }
        
        // Get fields
        $fields = Cost_Calculator::get_calculator_fields($calculator_id);
        if (empty($fields)) {
            return '<p class="cost-calculator-error">' . __('No fields found for this calculator.', 'cost-calculator') . '</p>';
        }
        
        // Get template
        $template = new Cost_Calculator_Template($calculator->template);
        
        // Parse settings
        $settings = json_decode($calculator->settings, true);
        
        // Start output buffer
        ob_start();
        
        // Include template
        include $template->get_template_path();
        
        // Return output
        return ob_get_clean();
    }
    
    /**
     * Render field
     */
    public static function render_field($field) {
        $field_obj = new Cost_Calculator_Field($field);
        return $field_obj->render();
    }
}