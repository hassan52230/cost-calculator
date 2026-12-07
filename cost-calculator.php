<?php
/**
 * Plugin Name:  Cost Calculator
 * Plugin URI: https://recruitgo.com/cost-calculator
 * Description: A drag-and-drop calculator builder for creating payroll and hiring cost calculators.
 * Version: 1.0.3
 * Author: RecruitGo
 * Author URI: https://recruitgo.com
 * Text Domain: cost-calculator
 * Domain Path: /languages
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define constants
define('RGCC_PLUGIN_FILE', __FILE__);
define('RGCC_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('RGCC_PLUGIN_URL', plugin_dir_url(__FILE__));
define('RGCC_PLUGIN_VERSION', '1.0.0');
add_filter('site_transient_update_plugins', '__return_null');
add_filter('the_content', 'do_shortcode');

// Include the formula hide feature
if (file_exists(RGCC_PLUGIN_DIR . 'admin/class-formula-hide-enqueue.php')) {
    require_once RGCC_PLUGIN_DIR . 'admin/class-formula-hide-enqueue.php';
}

// Include the formula hide installer
if (file_exists(RGCC_PLUGIN_DIR . 'admin/class-formula-hide-installer.php')) {
    require_once RGCC_PLUGIN_DIR . 'admin/class-formula-hide-installer.php';
}

// Include the formula reference fix
if (file_exists(RGCC_PLUGIN_DIR . 'admin/class-formula-reference-fix-enqueue.php')) {
    require_once RGCC_PLUGIN_DIR . 'admin/class-formula-reference-fix-enqueue.php';
}

// Include the jQuery UI fix
if (file_exists(RGCC_PLUGIN_DIR . 'admin/class-jquery-ui-fix-enqueue.php')) {
    require_once RGCC_PLUGIN_DIR . 'admin/class-jquery-ui-fix-enqueue.php';
}

function cost_calculator_admin_styles($hook)
{
    // For debugging
    error_log('Cost Calculator: Loading styles for hook: ' . $hook);
    
    // Load CSS on all Cost Calculator admin pages
    if (strpos($hook, 'cost-calculator') === false) {
        return;
    }

    // Load Font Awesome for icons
    wp_enqueue_style(
        'font-awesome',
        'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css',
        array(),
        '5.15.4'
    );

    // Basic admin styles for all calculator pages
    wp_enqueue_style(
        'cost-calculator-admin-style',
        plugin_dir_url(__FILE__) . 'admin/css/admin.css',
        array('font-awesome'),
        '1.0.0',
        'all'
    );
    
    // Get the current page from $_GET
    $current_page = isset($_GET['page']) ? $_GET['page'] : '';
    
    // Log the current page for debugging
    error_log('Cost Calculator: Current page parameter: ' . $current_page);
    
    // Load appropriate CSS based on the current page
    switch ($current_page) {
        case 'cost-calculator-new':
            // Calculator editor styles (for both new and edit)
            wp_enqueue_style(
                'calculator-admin-css',
                plugin_dir_url(__FILE__) . 'admin/css/calculator-admin.css',
                array('cost-calculator-admin-style'),
                '1.0.0',
                'all'
            );
            wp_enqueue_style(
                'calculator-editor-style',
                plugin_dir_url(__FILE__) . 'admin/css/calculator-editor.css',
                array('cost-calculator-admin-style', 'calculator-admin-css'),
                '1.0.0',
                'all'
            );
            // Also load the edit-calculator CSS if it exists
            if (file_exists(RGCC_PLUGIN_DIR . 'assets/css/edit-calculator.css')) {
                wp_enqueue_style(
                    'calculator-edit-style',
                    plugin_dir_url(__FILE__) . 'assets/css/edit-calculator.css',
                    array('cost-calculator-admin-style', 'calculator-editor-style'),
                    '1.0.0',
                    'all'
                );
            }
            error_log('Cost Calculator: Loaded calculator editor styles');
            break;
            
        case 'cost-calculator-template-editor':
            // Template editor styles
            wp_enqueue_style(
                'calculator-admin-css',
                plugin_dir_url(__FILE__) . 'admin/css/calculator-admin.css',
                array('cost-calculator-admin-style'),
                '1.0.0',
                'all'
            );
            wp_enqueue_style(
                'template-editor-style',
                plugin_dir_url(__FILE__) . 'assets/css/template-editor.css',
                array('cost-calculator-admin-style', 'calculator-admin-css', 'wp-color-picker'),
                '1.0.0',
                'all'
            );
            error_log('Cost Calculator: Loaded template editor styles');
            break;
            
        case 'cost-calculator-templates':
            // Templates list page
            wp_enqueue_style(
                'calculator-admin-css',
                plugin_dir_url(__FILE__) . 'admin/css/calculator-admin.css',
                array('cost-calculator-admin-style'),
                '1.0.0',
                'all'
            );
            error_log('Cost Calculator: Loaded templates list styles');
            break;
            
        default:
            // Default calculator admin styles
            wp_enqueue_style(
                'calculator-admin-css',
                plugin_dir_url(__FILE__) . 'admin/css/calculator-admin.css',
                array('cost-calculator-admin-style'),
                '1.0.0',
                'all'
            );
            error_log('Cost Calculator: Loaded default calculator admin styles');
            break;
    }
}
add_action('admin_enqueue_scripts', 'cost_calculator_admin_styles');


/**
 * Register scripts and styles for the frontend
 */
function rgcc_register_frontend_assets() {
    // wp_register_style('rgcc-frontend-style', plugin_dir_url(__FILE__) . 'public/css/calculator-frontend.css', array(), RGCC_PLUGIN_VERSION);
    wp_register_script('rgcc-frontend-script', plugin_dir_url(__FILE__) . 'public/js/calculator-frontend.js', array('jquery'), RGCC_PLUGIN_VERSION, true);
    
    // Register our patch script to fix if-else formula issues
    wp_register_script('rgcc-frontend-patch-script', plugin_dir_url(__FILE__) . 'public/js/calculator-frontend-patch.js', array('jquery', 'rgcc-frontend-script'), RGCC_PLUGIN_VERSION, true);
}
add_action('wp_enqueue_scripts', 'rgcc_register_frontend_assets');


/**
 * Shortcode function for the cost calculator
 * 
 * @param array $atts Shortcode attributes
 * @return string HTML output
 */
function rgcc_cost_calculator_shortcode($atts) {
    $atts = shortcode_atts(array(
        'id' => 0,
        'template' => '', // Template parameter
    ), $atts, 'cost_calculator');
    
    // Validate calculator ID
    $calculator_id = intval($atts['id']);
    if ($calculator_id <= 0) {
        return '<div class="rgcc-error">Error: Invalid calculator ID.</div>';
    }
    
    // Enqueue required assets
    wp_enqueue_style('rgcc-frontend-style');
    wp_enqueue_script('rgcc-frontend-script');
    wp_enqueue_script('rgcc-frontend-patch-script'); // Enqueue our patch script
    
    // Get calculator settings to determine which template to use
    global $wpdb;
    $table_name = $wpdb->prefix . 'rgcc_calculators';
    $calculator = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $calculator_id));
    
    if (!$calculator) {
        return '<div class="rgcc-error">Error: Calculator not found.</div>';
    }
    
    // Get template from settings
    $calculator_settings = json_decode($calculator->settings, true);
    if (!is_array($calculator_settings)) {
        $calculator_settings = array();
    }
    
    // Override with shortcode parameter if provided
    if (!empty($atts['template'])) {
        $template = $atts['template'];
    } else {
        $template = isset($calculator_settings['template']) ? $calculator_settings['template'] : 'default';
    }
    
    error_log("Loading template: " . $template . " for calculator ID: " . $calculator_id);
    
    // Initialize template data
    $is_custom_template = false;
    $template_settings = array();
    $custom_template_data = array();
    $template_file = plugin_dir_path(__FILE__) . 'templates/default.php';
    
    if (is_numeric($template)) {
        // If template is a number, it's a database template ID
        $templates_table = $wpdb->prefix . 'rgcc_templates';
        $custom_template = $wpdb->get_row($wpdb->prepare("SELECT * FROM $templates_table WHERE id = %d", intval($template)));
        
        if ($custom_template) {
            $is_custom_template = true;
            $custom_template_data = json_decode($custom_template->settings, true);
            
            // Store template settings for use in the template file
            $template_settings = $custom_template_data;
            
            // Log template information for debugging formula settings
            if (isset($template_settings['formula_settings']) && !empty($template_settings['formula_settings'])) {
                error_log("Template has formula settings: " . json_encode($template_settings['formula_settings']));
            } else {
                error_log("Template has no formula settings");
            }
            
            // Log template information for debugging text elements
            if (isset($template_settings['text_elements']) && !empty($template_settings['text_elements'])) {
                error_log("Template has " . count($template_settings['text_elements']) . " text elements");
            } else {
                error_log("Template has no text elements in settings");
            }
            
            // Log template information
            error_log("Loaded custom template: " . $custom_template->name . " (ID: " . $custom_template->id . ")");
            
            // Ensure the template is compatible with this calculator
            $template_calculator_id = isset($custom_template->calculator_id) ? intval($custom_template->calculator_id) : 0;
            if ($template_calculator_id > 0 && $template_calculator_id !== $calculator_id) {
                // Log this mismatch but still allow it to be used
                error_log("Template {$template} is designed for calculator {$template_calculator_id} but used with {$calculator_id}");
            }
            
            // Enqueue custom template CSS if it exists
            $css_file = RGCC_PLUGIN_DIR . 'assets/css/templates/' . sanitize_file_name($custom_template->name) . '.css';
            if (file_exists($css_file)) {
                wp_enqueue_style(
                    'rgcc-custom-template-' . sanitize_title($custom_template->name),
                    RGCC_PLUGIN_URL . 'assets/css/templates/' . sanitize_file_name($custom_template->name) . '.css',
                    array(),
                    filemtime($css_file)
                );
            }
            
            // If there's custom CSS in the template settings, apply it inline
            if (isset($template_settings['custom_css']) && !empty($template_settings['custom_css'])) {
                wp_add_inline_style(
                    'rgcc-frontend-style', 
                    $template_settings['custom_css']
                );
            }
            
            // Create a special stylesheet for this template to ensure visual fidelity
            $template_specific_css = "
                /* Template-specific styles for template ID: {$template} */
                .rgcc-calculator-container[data-template-id='{$template}'] {
                    /* These !important rules ensure template styles aren't overridden */
                    background-color: " . (isset($template_settings['main_bg_color']) ? $template_settings['main_bg_color'] : '#ffffff') . " !important;
                    color: " . (isset($template_settings['text_color']) ? $template_settings['text_color'] : '#333333') . " !important;
                    font-family: " . (isset($template_settings['font_family']) ? $template_settings['font_family'] : 'inherit') . " !important;
                    font-size: " . (isset($template_settings['font_size']) ? $template_settings['font_size'] : '14') . "px !important;
                }
                
                /* Header styling */
                .rgcc-calculator-container[data-template-id='{$template}'] .rgcc-calculator-title {
                    background-color: " . (isset($template_settings['header_bg_color']) ? $template_settings['header_bg_color'] : '#f5f5f5') . " !important;
                    color: " . (isset($template_settings['header_text_color']) ? $template_settings['header_text_color'] : '#333333') . " !important;
                }
                
                /* Fields container */
                .rgcc-calculator-container[data-template-id='{$template}'] .rgcc-preview-container {
                    background-color: " . (isset($template_settings['fields_container_bg_color']) ? $template_settings['fields_container_bg_color'] : '#f9f9f9') . " !important;
                }
                
                /* Formula container */
                .rgcc-calculator-container[data-template-id='{$template}'] .rgcc-summary-container {
                    background-color: " . (isset($template_settings['formula_container_bg_color']) ? $template_settings['formula_container_bg_color'] : '#f9f9f9') . " !important;
                }
                
                /* Summary header */
                .rgcc-calculator-container[data-template-id='{$template}'] .rgcc-summary-header {
                    background-color: " . (isset($template_settings['summary_bg_color']) ? $template_settings['summary_bg_color'] : '#f5f5f5') . " !important;
                    color: " . (isset($template_settings['summary_text_color']) ? $template_settings['summary_text_color'] : '#333333') . " !important;
                }
                
                /* Buttons */
                .rgcc-calculator-container[data-template-id='{$template}'] .rgcc-pdf-download,
                .rgcc-calculator-container[data-template-id='{$template}'] .rgcc-form-button {
                    background-color: " . (isset($template_settings['button_bg_color']) ? $template_settings['button_bg_color'] : '#0073aa') . " !important;
                    color: " . (isset($template_settings['button_text_color']) ? $template_settings['button_text_color'] : '#ffffff') . " !important;
                }
                
                /* Formula results - general styles */
                .rgcc-calculator-container[data-template-id='{$template}'] .rgcc-formula-result {
                    background-color: " . (isset($template_settings['formula_bg_color']) ? $template_settings['formula_bg_color'] : '#ffffff') . " !important;
                    color: " . (isset($template_settings['text_color']) ? $template_settings['text_color'] : '#333333') . " !important;
                    font-family: " . (isset($template_settings['font_family']) ? $template_settings['font_family'] : 'inherit') . " !important;
                    border-color: " . (isset($template_settings['border_color']) ? $template_settings['border_color'] : '#dddddd') . " !important;
                    border-radius: " . (isset($template_settings['border_radius']) ? $template_settings['border_radius'] : '4') . "px !important;
                    display: flex !important;
                    align-items: center !important;
                    justify-content: space-between !important;
                    overflow: visible !important;
                    min-height: 45px !important;
                }
                
                .rgcc-calculator-container[data-template-id='{$template}'] .rgcc-formula-name {
                    font-family: " . (isset($template_settings['font_family']) ? $template_settings['font_family'] : 'inherit') . " !important;
                    color: " . (isset($template_settings['text_color']) ? $template_settings['text_color'] : '#333333') . " !important;
                    flex: 1 !important;
                    overflow-wrap: break-word !important;
                    word-wrap: break-word !important;
                    word-break: break-word !important;
                }
                
                .rgcc-calculator-container[data-template-id='{$template}'] .rgcc-formula-value {
                    font-family: " . (isset($template_settings['font_family']) ? $template_settings['font_family'] : 'inherit') . " !important;
                    color: " . (isset($template_settings['formula_value_color']) ? $template_settings['formula_value_color'] : '#0073aa') . " !important;
                    white-space: nowrap !important;
                    text-align: right !important;
                    min-width: 120px !important;
                }
                
                /* Layout specific styles */
                .rgcc-calculator-container[data-template-id='{$template}'] .rgcc-preview-columns {
                    display: " . (isset($template_settings['layout_style']) && $template_settings['layout_style'] === 'stacked' ? 'block' : 'flex') . " !important;
                }
            ";
            
            // Add template-specific styles inline to ensure they override any others
            wp_add_inline_style('rgcc-frontend-style', $template_specific_css);
            
            // Use modern.php as the base for custom templates
            $template_file = plugin_dir_path(__FILE__) . 'templates/modern.php';
        }
    } else {
        // Handle built-in templates
    switch ($template) {
        case 'modern':
            $template_file = plugin_dir_path(__FILE__) . 'templates/modern.php';
            break;
        case 'minimal':
            $template_file = plugin_dir_path(__FILE__) . 'templates/minimal.php';
            break;
        case 'default':
        default:
                $template_file = plugin_dir_path(__FILE__) . 'templates/default.php';
                break;
        }
    }
    
    // Merge settings: template settings take priority over calculator settings
    if ($is_custom_template) {
        // When using a custom template, only use calculator settings for calculations
        // but use template settings for all visual aspects
        $calculation_settings = array();
        if (isset($calculator_settings['conditions'])) {
            $calculation_settings['conditions'] = $calculator_settings['conditions'];
        }
        
        // Start with template settings as the base
        $merged_settings = $template_settings;
        
        // Add only calculation-related settings from calculator
        foreach ($calculation_settings as $key => $value) {
            $merged_settings[$key] = $value;
        }
        
        // Ensure text elements are properly preserved
        if (isset($template_settings['text_elements']) && !empty($template_settings['text_elements'])) {
            $merged_settings['text_elements'] = $template_settings['text_elements'];
            error_log("Preserved " . count($template_settings['text_elements']) . " text elements in merged settings");
        }

        // Ensure formula settings are properly preserved
        if (isset($template_settings['formula_settings']) && !empty($template_settings['formula_settings'])) {
            $merged_settings['formula_settings'] = $template_settings['formula_settings'];
            error_log("Preserved formula settings in merged settings");
        }
        
        error_log("Using template settings with calculator calculation settings only");
    } else {
        // For built-in templates, merge calculator settings with template settings
        $merged_settings = array_merge($calculator_settings, $template_settings);
        error_log("Merging calculator settings with template settings");
    }
    
    // Ensure we preserve the calculator's formulas and conditions
    if (isset($calculator_settings['conditions'])) {
        $merged_settings['conditions'] = $calculator_settings['conditions'];
    }
    
    // Fallback to calculator-template.php if template doesn't exist
    if (!file_exists($template_file)) {
        error_log("Template file not found: " . $template_file . ", using fallback");
        $template_file = plugin_dir_path(__FILE__) . 'templates/calculator-template.php';
        
        if (!file_exists($template_file)) {
            return '<div class="rgcc-error">Error: Calculator template file not found.</div>';
        }
    }
    
    // Set up variables for the template file
    $calculator_data = array(
        'id' => $calculator_id,
        'name' => $calculator->name,
        'settings' => $merged_settings,
        'template' => $template,
        'is_custom_template' => $is_custom_template,
        'template_settings' => $template_settings
    );
    
    // Debug output for formula settings
    if (isset($template_settings['formula_settings']) && !empty($template_settings['formula_settings'])) {
        error_log("Template data contains formula settings: " . json_encode($template_settings['formula_settings']));
        
        // Add JavaScript data for formula settings
        $formula_settings_js_data = "var rgcc_formula_settings_" . $calculator_id . " = " . json_encode($template_settings['formula_settings']) . ";";
        wp_add_inline_script('rgcc-frontend-script', $formula_settings_js_data, 'before');
    }
    
    // Debug output for text elements
    if (isset($template_settings['text_elements']) && !empty($template_settings['text_elements'])) {
        error_log("Template data contains " . count($template_settings['text_elements']) . " text elements");
    }
    if (isset($merged_settings['text_elements']) && !empty($merged_settings['text_elements'])) {
        error_log("Merged settings contains " . count($merged_settings['text_elements']) . " text elements");
    }
    
    // Add javascript data for template text elements
    $text_elements_js_data = "var rgcc_template_text_elements_" . $calculator_id . " = " . json_encode(!empty($template_settings['text_elements']) ? $template_settings['text_elements'] : []) . ";";
    wp_add_inline_script('rgcc-frontend-script', $text_elements_js_data, 'before');
    
    // Prepare needed data for the template
    $unique_id = 'rgcc_' . $calculator_id . '_' . uniqid();
    
    // Get fields
    $fields_table = $wpdb->prefix . 'rgcc_fields';
    $fields = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $fields_table WHERE calculator_id = %d ORDER BY position ASC",
        $calculator_id
    ));
    
    // Get formulas
    $formulas_table = $wpdb->prefix . 'rgcc_formulas';
    $formulas = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $formulas_table WHERE calculator_id = %d",
        $calculator_id
    ));
    
    // Process formula visibility based on template settings
    if ($is_custom_template) {
        foreach ($formulas as $key => $formula) {
            $should_hide = false;
            $formula_styles = null;
            
            // Check formula_visibility format (direct boolean mapping)
            if (isset($template_settings['formula_visibility']) && 
                is_array($template_settings['formula_visibility']) && 
                isset($template_settings['formula_visibility'][$formula->id])) {
                
                $should_hide = !$template_settings['formula_visibility'][$formula->id];
            }
            
            // Check formula_settings format (has hidden property) - takes precedence
            if (isset($template_settings['formula_settings']) && 
                is_array($template_settings['formula_settings']) && 
                isset($template_settings['formula_settings'][$formula->id])) {
                
                $formula_settings = $template_settings['formula_settings'][$formula->id];
                
                // Check if hidden property exists
                if (isset($formula_settings['hidden'])) {
                    $should_hide = $formula_settings['hidden'];
                }
                
                // Store formula styles for use in JavaScript
                $formula_styles = $formula_settings;
            }
            
            // Apply visibility setting to formula object
            $formulas[$key]->hidden = $should_hide;
            
            // Apply style settings to formula object
            $formulas[$key]->styles = $formula_styles;
            
            if ($should_hide) {
                error_log("Formula {$formula->id} hidden by template settings");
            }
            
            if ($formula_styles) {
                error_log("Formula {$formula->id} has custom styles: " . json_encode($formula_styles));
            }
        }
    }
    
    // Create an inline script with formula-specific style data
    $formula_styles_data = array();
    foreach ($formulas as $formula) {
        if (isset($formula->styles)) {
            $formula_styles_data[$formula->id] = $formula->styles;
        }
    }
    
    if (!empty($formula_styles_data)) {
        $formula_styles_js = "var rgcc_formula_styles_" . $calculator_id . " = " . json_encode($formula_styles_data) . ";";
        wp_add_inline_script('rgcc-frontend-patch-script', $formula_styles_js, 'before');
        error_log("Added formula styles JavaScript data");
    }
    
    // Include the template file
    ob_start();
    include $template_file;
    return ob_get_clean();
}

// Remove any existing shortcode registrations to avoid conflicts
remove_shortcode('cost_calculator');

// Register our shortcode
add_shortcode('cost_calculator', 'rgcc_cost_calculator_shortcode');


// Include available files
if (file_exists(RGCC_PLUGIN_DIR . 'includes/class-recruitgo-calculator-admin.php')) {
    require_once RGCC_PLUGIN_DIR . 'includes/class-recruitgo-calculator-admin.php';
}

// Include AJAX handler
if (file_exists(RGCC_PLUGIN_DIR . 'includes/class-cost-calculator-ajax.php')) {
    require_once RGCC_PLUGIN_DIR . 'includes/class-cost-calculator-ajax.php';
}

/**
 * Main plugin class
 */
class RecruitGo_Calculator
{
    /**
     * Instance of this class
     */
    protected static $instance = null;

    /**
     * Return an instance of this class
     */
    public static function get_instance()
    {
        if (null == self::$instance) {
            self::$instance = new self;
        }

        return self::$instance;
    }

    /**
     * Constructor
     */
    public function __construct()
    {
        // Initialize the plugin
        add_action('plugins_loaded', array($this, 'init'));

        // Register activation and deactivation hooks
        register_activation_hook(RGCC_PLUGIN_FILE, array($this, 'activate'));
        register_deactivation_hook(RGCC_PLUGIN_FILE, array($this, 'deactivate'));
    }

    /**
     * Initialize the plugin
     */
    public function init()
    {
        // Load text domain for internationalization
        load_plugin_textdomain('recruitgo-calculator', false, dirname(plugin_basename(RGCC_PLUGIN_FILE)) . '/languages');

        // Initialize admin class if in admin
        if (is_admin() && class_exists('RecruitGo_Calculator_Admin')) {
            $admin = new RecruitGo_Calculator_Admin();
            $admin->init();
        }

        // Register shortcode
        add_shortcode('recruitgo_calculator', array($this, 'shortcode'));
    }

    /**
     * Plugin activation
     */
    public function activate()
    {
        // Create database tables
        $this->create_tables();

        // Create default templates
        $this->create_default_templates();

        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation
     */
    public function deactivate()
    {
        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Create plugin database tables
     */
    private function create_tables()
    {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        // Calculators table
        $table_calculators = $wpdb->prefix . 'rgcc_calculators';
        $sql_calculators = "CREATE TABLE $table_calculators (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            settings longtext NOT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset_collate;";

        // Fields table
        $table_fields = $wpdb->prefix . 'rgcc_fields';
        $sql_fields = "CREATE TABLE $table_fields (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            calculator_id bigint(20) unsigned NOT NULL,
            type varchar(50) NOT NULL,
            label varchar(255) NOT NULL,
            name varchar(255) NOT NULL,
            description text NOT NULL,
            settings longtext NOT NULL,
            position int(11) NOT NULL DEFAULT '0',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY calculator_id (calculator_id)
        ) $charset_collate;";

        // Templates table
        $table_templates = $wpdb->prefix . 'rgcc_templates';
        $sql_templates = "CREATE TABLE $table_templates (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            category varchar(50) NOT NULL,
            description text NOT NULL,
            settings longtext NOT NULL,
            is_default tinyint(1) NOT NULL DEFAULT '0',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset_collate;";

        // Formulas table
        $table_formulas = $wpdb->prefix . 'rgcc_formulas';
        $sql_formulas = "CREATE TABLE $table_formulas (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            calculator_id bigint(20) unsigned NOT NULL,
            name varchar(255) NOT NULL,
            formula text NOT NULL,
            description text NOT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY calculator_id (calculator_id)
        ) $charset_collate;";

        // Tax data table
        $table_tax_data = $wpdb->prefix . 'rgcc_tax_data';
        $sql_tax_data = "CREATE TABLE $table_tax_data (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            country varchar(100) NOT NULL,
            region varchar(100) NOT NULL,
            tax_type varchar(100) NOT NULL,
            rate decimal(10,4) NOT NULL,
            description text NOT NULL,
            effective_date date NOT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY country (country),
            KEY tax_type (tax_type)
        ) $charset_collate;";

        // Include WordPress database upgrade functions
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

        // Create tables
        dbDelta($sql_calculators);
        dbDelta($sql_fields);
        dbDelta($sql_templates);
        dbDelta($sql_formulas);
        dbDelta($sql_tax_data);
    }

    /**
     * Create default templates
     */
    private function create_default_templates()
    {
        global $wpdb;

        $template_table = $wpdb->prefix . 'rgcc_templates';

        // Check if default templates already exist
        $count = $wpdb->get_var("SELECT COUNT(*) FROM $template_table WHERE is_default = 1");

        if ($count > 0) {
            return;
        }

        // Default templates data
        $default_templates = array(
            array(
                'name' => 'Payroll Cost Calculator',
                'category' => 'payroll',
                'description' => 'Calculate total payroll costs including taxes and benefits',
                'settings' => json_encode(array(
                    'color_scheme' => 'light',
                    'layout' => 'vertical',
                    'fields' => array(
                        // Fields definition will go here
                    ),
                    'formulas' => array(
                        // Formulas definition will go here
                    )
                )),
                'is_default' => 1
            ),
            array(
                'name' => 'Hiring Cost Calculator',
                'category' => 'hiring',
                'description' => 'Calculate total hiring costs including recruitment and onboarding',
                'settings' => json_encode(array(
                    'color_scheme' => 'light',
                    'layout' => 'vertical',
                    'fields' => array(
                        // Fields definition will go here
                    ),
                    'formulas' => array(
                        // Formulas definition will go here
                    )
                )),
                'is_default' => 1
            )
        );

        // Insert default templates
        foreach ($default_templates as $template) {
            $wpdb->insert(
                $template_table,
                $template
            );
        }
    }

    /**
     * Shortcode handler
     */
    public function shortcode($atts)
    {
        $atts = shortcode_atts(array(
            'id' => 0
        ), $atts, 'recruitgo_calculator');

        $calculator_id = intval($atts['id']);

        if ($calculator_id <= 0) {
            return '<p>' . __('Invalid calculator ID.', 'recruitgo-calculator') . '</p>';
        }

        // Return calculator HTML
        return '<p>' . __('Calculator ID:', 'recruitgo-calculator') . ' ' . $calculator_id . '</p>';
    }
}

// Initialize the plugin
RecruitGo_Calculator::get_instance();