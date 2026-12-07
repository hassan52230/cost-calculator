<?php
/**
 * Formula Hide Enqueue
 * 
 * Enqueues the custom CSS and JS files for the formula hiding feature
 */

class RGCC_Formula_Hide_Enqueue {
    
    /**
     * Initialize the class and add hooks
     */
    public function __construct() {
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_filter('rgcc_before_save_calculator', array($this, 'save_formula_hidden_states'), 10, 2);
        add_action('wp_ajax_rgcc_save_calculator', array($this, 'intercept_save_calculator'), 1);
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        // Only enqueue on calculator edit page
        if (strpos($hook, 'cost-calculator') === false) {
            return;
        }
        
        // Get plugin directory URL
        $plugin_dir_url = plugin_dir_url(dirname(__FILE__));
        
        // Enqueue CSS
        wp_enqueue_style(
            'rgcc-formula-toggle-css',
            $plugin_dir_url . 'admin/css/formula-toggle.css',
            array(),
            filemtime(plugin_dir_path(dirname(__FILE__)) . 'admin/css/formula-toggle.css')
        );
        
        // Enqueue JS
        wp_enqueue_script(
            'rgcc-formula-hide-js',
            $plugin_dir_url . 'admin/js/hide-formula-customizations.js',
            array('jquery'),
            filemtime(plugin_dir_path(dirname(__FILE__)) . 'admin/js/hide-formula-customizations.js'),
            true
        );
        
        // Enqueue patch JS
        wp_enqueue_script(
            'rgcc-formula-toggle-patch-js',
            $plugin_dir_url . 'admin/js/formula-toggle-patch.js',
            array('jquery', 'rgcc-formula-hide-js'),
            filemtime(plugin_dir_path(dirname(__FILE__)) . 'admin/js/formula-toggle-patch.js'),
            true
        );
    }
    
    /**
     * Enqueue frontend scripts
     */
    public function enqueue_frontend_scripts() {
        // Only enqueue if the calculator frontend script is enqueued
        if (!wp_script_is('rgcc-frontend-script', 'enqueued')) {
            return;
        }
        
        // Get plugin directory URL
        $plugin_dir_url = plugin_dir_url(dirname(__FILE__));
        
        // Enqueue frontend patch JS
        wp_enqueue_script(
            'rgcc-calculator-frontend-patch',
            $plugin_dir_url . 'public/js/calculator-frontend-patch.js',
            array('jquery', 'rgcc-frontend-script'),
            filemtime(plugin_dir_path(dirname(__FILE__)) . 'public/js/calculator-frontend-patch.js'),
            true
        );
    }
    
    /**
     * Intercept the save calculator AJAX request to modify the formulas data
     */
    public function intercept_save_calculator() {
        if (!isset($_POST['formulas'])) {
            error_log('RGCC Debug: No formulas found in POST data');
            return;
        }
        
        $formulas = json_decode(stripslashes($_POST['formulas']), true);
        
        if (!is_array($formulas)) {
            error_log('RGCC Debug: Formulas is not an array after decoding');
            return;
        }
        
        // Get the hidden states from the POST data
        $hidden_states = isset($_POST['formula_hidden_state']) ? $_POST['formula_hidden_state'] : array();
        error_log('RGCC Debug: Hidden states from POST: ' . print_r($hidden_states, true));
        
        // Add hidden state to each formula
        foreach ($formulas as $index => &$formula) {
            $hidden_value = isset($hidden_states[$index]) ? $hidden_states[$index] : '0';
            $formula['hidden'] = $hidden_value;
            error_log('RGCC Debug: Setting formula ' . $index . ' (' . $formula['name'] . ') hidden state to: ' . $hidden_value);
        }
        
        // For debugging: log the modified formulas array
        error_log('RGCC Debug: Modified formulas data: ' . print_r($formulas, true));
        
        // Update the formulas in the POST data with JSON_UNESCAPED_UNICODE to preserve special characters
        $_POST['formulas'] = json_encode($formulas, JSON_UNESCAPED_UNICODE);
    }
    
    /**
     * Save formula hidden states
     * 
     * @param array $post_data
     * @param int $calculator_id
     * @return array
     */
    public function save_formula_hidden_states($post_data, $calculator_id) {
        if (isset($post_data['formula_hidden_state'])) {
            update_post_meta($calculator_id, '_rgcc_formula_hidden_states', $post_data['formula_hidden_state']);
        }
        
        return $post_data;
    }
    
    /**
     * Get formula hidden states
     * 
     * @param int $calculator_id
     * @return array
     */
    public static function get_formula_hidden_states($calculator_id) {
        $hidden_states = get_post_meta($calculator_id, '_rgcc_formula_hidden_states', true);
        
        if (!is_array($hidden_states)) {
            $hidden_states = array();
        }
        
        return $hidden_states;
    }
}

// Initialize the class
$rgcc_formula_hide_enqueue = new RGCC_Formula_Hide_Enqueue(); 