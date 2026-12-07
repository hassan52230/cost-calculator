<?php
/**
 * jQuery UI Fix Enqueue Class
 *
 * Handles the enqueuing of scripts to fix jQuery UI loading issues
 */

if (!class_exists('RGCC_jQuery_UI_Fix_Enqueue')) {

    class RGCC_jQuery_UI_Fix_Enqueue {
        
        /**
         * Initialize the class
         */
        public function __construct() {
            // Add actions to enqueue scripts
            add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'), 5); // Priority 5 to load early
        }
        
        /**
         * Enqueue admin scripts and styles
         */
        public function enqueue_admin_scripts($hook) {
            // Only load on calculator pages
            if (strpos($hook, 'cost-calculator') === false) {
                return;
            }
            
            // Get the plugin directory URL
            $plugin_dir_url = plugin_dir_url(dirname(__FILE__));
            
            // First explicitly enqueue jQuery UI components we need
            wp_enqueue_script('jquery');
            wp_enqueue_script('jquery-ui-core');
            wp_enqueue_script('jquery-ui-widget');
            wp_enqueue_script('jquery-ui-mouse');
            wp_enqueue_script('jquery-ui-sortable');
            wp_enqueue_script('jquery-ui-draggable');
            wp_enqueue_script('jquery-ui-droppable');
            
            // Load jQuery UI CSS with higher priority to ensure it's not overridden
            wp_enqueue_style(
                'jquery-ui-styles',
                '//code.jquery.com/ui/1.13.2/themes/smoothness/jquery-ui.css',
                array(),
                '1.13.2'
            );
            
            // Additional jQuery UI theme for better visual appearance
            wp_enqueue_style(
                'jquery-ui-theme-custom',
                $plugin_dir_url . 'admin/css/jquery-ui-custom.css',
                array('jquery-ui-styles'),
                '1.0.0',
                'all'
            );
            
            // Now enqueue our fix script which will check if UI was loaded correctly
            wp_enqueue_script(
                'rgcc-jquery-ui-fix',
                $plugin_dir_url . 'admin/js/jquery-ui-fix.js',
                array('jquery', 'jquery-ui-core', 'jquery-ui-draggable', 'jquery-ui-droppable'),
                '1.0.0',
                false // Load in header to ensure it's available early
            );
            
            // Add inline script to store the admin URL for loading jQuery UI components
            $admin_url = admin_url('load-scripts.php');
            $inline_script = "var rgccJQueryUIAdminUrl = '" . esc_js($admin_url) . "';";
            wp_add_inline_script('rgcc-jquery-ui-fix', $inline_script, 'before');
            
            // Debug information
            error_log('RGCC jQuery UI Fix: Scripts enqueued for ' . $hook);
        }
    }
    
    // Initialize the class
    new RGCC_jQuery_UI_Fix_Enqueue();
} 