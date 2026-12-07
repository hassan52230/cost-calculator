<?php
/**
 * Formula Reference Fix Enqueue Class
 *
 * Handles the enqueuing of scripts and styles for the formula reference fix
 */

if (!class_exists('RGCC_Formula_Reference_Fix_Enqueue')) {

    class RGCC_Formula_Reference_Fix_Enqueue {
        
        /**
         * Initialize the class
         */
        public function __construct() {
            // Add actions to enqueue scripts
            add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        }
        
        /**
         * Enqueue admin scripts and styles
         */
        public function enqueue_admin_scripts($hook) {
            // Only load on calculator edit page
            if ($hook !== 'cost-calculator_page_cost-calculator-new') {
                return;
            }
            
            // Get the plugin directory URL
            $plugin_dir_url = plugin_dir_url(dirname(__FILE__));
            
            // Enqueue formula reference fix script
            wp_enqueue_script(
                'rgcc-formula-reference-fix',
                $plugin_dir_url . 'admin/js/formula-reference-fix.js',
                array('jquery', 'rgcc-formula-conditions'),
                '1.0.0',
                true
            );
        }
    }
    
    // Initialize the class
    new RGCC_Formula_Reference_Fix_Enqueue();
} 