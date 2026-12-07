<?php

class Cost_Calculator_Admin {
    
    private $version = '1.0.0'; // Define version
    
    public function enqueue_scripts() {
        $screen = get_current_screen();

        if (isset($screen->id) && ($screen->id === 'cost-calculator_page_cost-calculator-add-new' || $screen->id === 'toplevel_page_cost-calculator')) {
            wp_enqueue_style('cost-calculator-admin-css', plugin_dir_url(__FILE__) . 'css/cost-calculator-admin.css', array(), $this->version, 'all');
            wp_enqueue_script('cost-calculator-admin-js', plugin_dir_url(__FILE__) . 'js/cost-calculator-admin.js', array('jquery'), $this->version, false);
            wp_enqueue_script('cost-calculator-js', plugin_dir_url(__FILE__) . 'js/calculator.js', array('jquery', 'jquery-ui-sortable', 'jquery-ui-draggable', 'jquery-ui-droppable'), $this->version, false);

            // Add diagnostic script for edit calculator page
            if ($screen->id === 'cost-calculator_page_cost-calculator-add-new') {
                wp_enqueue_script('field-id-diagnostic', plugin_dir_url(__FILE__) . 'js/field-id-diagnostic.js', array('jquery'), time(), true);
                wp_enqueue_script('field-options-handler', plugin_dir_url(__FILE__) . 'js/field-options-handler.js', array('jquery'), time(), true);
            }

            wp_localize_script('cost-calculator-admin-js', 'cost_calculator_admin_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('cost_calculator_nonce')
            ));
        }
    }
}
