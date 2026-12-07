<?php
/**
 * Template functionality
 */
class Cost_Calculator_Template {
    /**
     * Template name
     */
    private $name;
    
    /**
     * Template settings
     */
    private $settings;
    
    /**
     * Constructor
     */
    public function __construct($name) {
        $this->name = $name;
        $this->load_template();
    }
    
    /**
     * Load template
     */
    private function load_template() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'cost_calculator_templates';
        
        $template = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE name = %s",
            $this->name
        ));
        
        if ($template) {
            $this->settings = json_decode($template->settings, true);
        } else {
            // Use default template
            $template = $wpdb->get_row("SELECT * FROM $table_name WHERE is_default = 1");
            if ($template) {
                $this->name = $template->name;
                $this->settings = json_decode($template->settings, true);
            } else {
                // Fallback to basic settings
                $this->settings = array(
                    'layout' => 'vertical',
                    'color_scheme' => 'light',
                    'show_total' => true,
                    'currency' => '$',
                    'currency_position' => 'before',
                );
            }
        }
    }
    
    /**
     * Get template path
     */
    public function get_template_path() {
        // Check if template exists in theme
        $theme_template = locate_template('cost-calculator/templates/' . sanitize_file_name($this->name) . '.php');
        
        if ($theme_template) {
            return $theme_template;
        }
        
        // Check if template exists in plugin
        $plugin_template = CC_PLUGIN_DIR . 'templates/' . sanitize_file_name($this->name) . '.php';
        
        if (file_exists($plugin_template)) {
            return $plugin_template;
        }
        
        // Fallback to default template
        return CC_PLUGIN_DIR . 'templates/default.php';
    }
    
    /**
     * Get template setting
     */
    public function get_setting($key, $default = '') {
        return isset($this->settings[$key]) ? $this->settings[$key] : $default;
    }
    
    /**
     * Get all template settings
     */
    public function get_settings() {
        return $this->settings;
    }
    
    /**
     * Get template name
     */
    public function get_name() {
        return $this->name;
    }
}