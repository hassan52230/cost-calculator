<?php
/**
 * Admin class for RecruitGo Calculator
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Admin class
 */
class RecruitGo_Calculator_Admin {
    /**
     * Constructor
     */
    public function __construct() {
        // Nothing to do here
    }

    /**
     * Initialize admin hooks
     */
    public function init() {
        // Add admin menu items
        add_action('admin_menu', array($this, 'add_admin_menu'));
        
        // Register admin scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        // Add AJAX handlers for admin
        add_action('wp_ajax_rgcc_save_calculator', array($this, 'ajax_save_calculator'));
        add_action('wp_ajax_rgcc_delete_calculator', array($this, 'ajax_delete_calculator'));
        add_action('wp_ajax_rgcc_save_template', array($this, 'ajax_save_template'));
        add_action('wp_ajax_rgcc_delete_template', array($this, 'ajax_delete_template'));
        add_action('wp_ajax_rgcc_save_formula', array($this, 'ajax_save_formula'));
        add_action('wp_ajax_rgcc_delete_formula', array($this, 'ajax_delete_formula'));
        add_action('wp_ajax_rgcc_import_tax_data', array($this, 'ajax_import_tax_data'));
        add_action('wp_ajax_rgcc_save_custom_template', array($this, 'ajax_save_custom_template'));
        add_action('wp_ajax_rgcc_get_calculator_data', array($this, 'ajax_get_calculator_data'));
        add_action('wp_ajax_rgcc_update_calculator_template', array($this, 'ajax_update_calculator_template'));
    }

    /**
     * Add admin menu items
     */
    public function add_admin_menu() {
        // Main menu
        add_menu_page(
            __('Cost Calculator', 'recruitgo-calculator'),
            __('Cost Calculator', 'recruitgo-calculator'),
            'manage_options',
            'cost-calculator',
            array($this, 'display_calculators_page'),
            'dashicons-calculator',
            30
        );
        
        // All Calculators submenu
        add_submenu_page(
            'cost-calculator',
            __('All Calculators', 'recruitgo-calculator'),
            __('All Calculators', 'recruitgo-calculator'),
            'manage_options',
            'cost-calculator',
            array($this, 'display_calculators_page')
        );
        
        // Add New submenu
        add_submenu_page(
            'cost-calculator',
            __('Add New', 'recruitgo-calculator'),
            __('Add New', 'recruitgo-calculator'),
            'manage_options',
            'cost-calculator-new',
            array($this, 'display_edit_calculator_page')
        );
        
        // Create Template submenu
        add_submenu_page(
            'cost-calculator',
            __('Create Template', 'recruitgo-calculator'),
            __('Create Template', 'recruitgo-calculator'),
            'manage_options',
            'cost-calculator-template-editor',
            array($this, 'display_template_editor_page')
        );
        
        // Templates submenu
        add_submenu_page(
            'cost-calculator',
            __('Templates', 'recruitgo-calculator'),
            __('Templates', 'recruitgo-calculator'),
            'manage_options',
            'cost-calculator-templates',
            array($this, 'display_templates_page')
        );
        
        // Formula Editor submenu
        // add_submenu_page(
        //     'cost-calculator',
        //     __('Formula Editor', 'recruitgo-calculator'),
        //     __('Formula Editor', 'recruitgo-calculator'),
        //     'manage_options',
        //     'cost-calculator-formulas',
        //     array($this, 'display_formula_editor_page')
        // );
        
        // Settings submenu
        add_submenu_page(
            'cost-calculator',
            __('Settings', 'recruitgo-calculator'),
            __('Settings', 'recruitgo-calculator'),
            'manage_options',
            'cost-calculator-settings',
            array($this, 'display_settings_page')
        );
    }

    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        // Enqueue only on plugin admin pages
        if (strpos($hook, 'cost-calculator') === false) {
            return;
        }
        
        // Admin CSS
        wp_enqueue_style('recruitgo-calculator-admin', plugin_dir_url(__FILE__) . '../admin/css/admin.css', array(), $this->version);
        
        // WordPress color picker
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
        
        // Load template editor CSS and JS
        if ($hook === 'cost-calculator_page_cost-calculator-template-editor') {
            // jQuery UI for drag and drop functionality
            wp_enqueue_script('jquery-ui-core');
            wp_enqueue_script('jquery-ui-draggable');
            wp_enqueue_script('jquery-ui-droppable');
            
            // Load Font Awesome for icons
            wp_enqueue_style(
                'font-awesome',
                'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css',
                array(),
                '5.15.4'
            );
            
            // Load template editor CSS
            wp_enqueue_style(
                'recruitgo-calculator-template-editor-css',
                plugin_dir_url(dirname(__FILE__)) . 'assets/css/template-editor.css',
                array('wp-color-picker'),
                RGCC_PLUGIN_VERSION
            );
            
            // Load template editor JS with added jQuery UI dependencies
            wp_enqueue_script(
                    'recruitgo-calculator-template-editor-js',
                    plugin_dir_url(dirname(__FILE__)) . 'assets/js/template-editor.js',
                    array('jquery', 'jquery-ui-tabs', 'wp-color-picker', 'jquery-ui-draggable', 'jquery-ui-droppable'),
                RGCC_PLUGIN_VERSION,
                true
            );
            
            // Localize script with data for the template editor
            wp_localize_script(
                    'recruitgo-calculator-template-editor-js',
                    'rgccTemplateEditorData',
                array(
                    'ajaxUrl' => admin_url('admin-ajax.php'),
                        'nonce' => wp_create_nonce('rgcc_template_editor_nonce'),
                    'i18n' => array(
                            'saveSuccess' => __('Template saved successfully!', 'recruitgo-calculator'),
                            'saveError' => __('Error saving template. Please try again.', 'recruitgo-calculator'),
                        'serverError' => __('Server error. Please try again.', 'recruitgo-calculator'),
                        'noFormulas' => __('No formulas found for this calculator.', 'recruitgo-calculator'),
                        'visible' => __('Visible', 'recruitgo-calculator'),
                        'labelColor' => __('Label Color', 'recruitgo-calculator'),
                        'resultColor' => __('Result Color', 'recruitgo-calculator'),
                        'fontWeight' => __('Font Weight', 'recruitgo-calculator'),
                        'normal' => __('Normal', 'recruitgo-calculator'),
                        'bold' => __('Bold', 'recruitgo-calculator')
                        ),
                        'plugin_url' => RGCC_PLUGIN_URL,
                        'templatesUrl' => admin_url('admin.php?page=cost-calculator-templates')
                    )
                );
        }
    }

    /**
     * Render calculators page
     */
    public function display_calculators_page() {
        // Get calculators from database
        global $wpdb;
        $calculators = $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}rgcc_calculators ORDER BY created_at DESC"
        );
        
        // Include view
        include RGCC_PLUGIN_DIR . 'admin/views/calculators.php';
    }

    /**
     * Render calculator editor page (add new or edit existing)
     */
    public function display_edit_calculator_page() {
        // Get calculator ID from URL if editing existing calculator
        $calculator_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        $calculator = null;
        $fields = array();
        $formulas = array();
        $calculator_settings = array();
        $calculator_conditions = '[]';
        
        // Add debug information to help diagnose issues
        $debug_info = array(
            'calculator_id' => $calculator_id,
            'db_prefix' => $GLOBALS['wpdb']->prefix,
            'php_version' => PHP_VERSION,
            'wordpress_version' => get_bloginfo('version')
        );
        
        if ($calculator_id > 0) {
            // Get calculator data
            global $wpdb;
            $calculator = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}rgcc_calculators WHERE id = %d",
                    $calculator_id
                )
            );
            
            // Add calculator data to debug info
            $debug_info['calculator_found'] = !empty($calculator);
            if (!empty($calculator)) {
                $debug_info['calculator_name'] = $calculator->name;
            }
            
            if ($calculator) {
                // Get calculator fields
                $fields = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT * FROM {$wpdb->prefix}rgcc_fields WHERE calculator_id = %d ORDER BY position ASC",
                        $calculator_id
                    )
                );
                
                // Add fields info to debug data
                $debug_info['fields_count'] = count($fields);
                $debug_info['fields_query'] = $wpdb->last_query;
                $debug_info['fields_error'] = $wpdb->last_error;
                
                // Get calculator formulas
                $formulas = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT * FROM {$wpdb->prefix}rgcc_formulas WHERE calculator_id = %d",
                        $calculator_id
                    )
                );
                
                // Add formulas info to debug data
                $debug_info['formulas_count'] = count($formulas);
                $debug_info['formulas_query'] = $wpdb->last_query;
                $debug_info['formulas_error'] = $wpdb->last_error;
                
                // Get calculator settings
                $calculator_settings = json_decode($calculator->settings, true);
                
                // Get conditions from settings
                if (isset($calculator_settings['conditions'])) {
                    $calculator_conditions = $calculator_settings['conditions'];
                }
                
                // Check if tables exist and have data
                $tables_info = array();
                $tables = array(
                    'calculators' => $wpdb->prefix . 'rgcc_calculators',
                    'fields' => $wpdb->prefix . 'rgcc_fields',
                    'formulas' => $wpdb->prefix . 'rgcc_formulas'
                );
                
                foreach ($tables as $name => $table) {
                    $exists = $wpdb->get_var("SHOW TABLES LIKE '$table'") === $table;
                    $count = $exists ? $wpdb->get_var("SELECT COUNT(*) FROM $table") : 0;
                    $tables_info[$name] = array('exists' => $exists, 'count' => $count);
                }
                $debug_info['tables'] = $tables_info;
            }
        }
        
        // Store debug info for display in the view
        $edit_debug_info = $debug_info;
        
        // Get field types
        $field_types = $this->get_field_types();
        
        // Include view
        include RGCC_PLUGIN_DIR . 'admin/views/edit-calculator.php';
    }

    /**
     * Render templates page
     */
    public function display_templates_page() {
        // Check if we're editing a template
        $action = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : '';
        $template_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        
        if ($action === 'new' || ($action === 'edit' && $template_id > 0)) {
            // Editing template
            $template = null;
            
            if ($action === 'edit' && $template_id > 0) {
                // Get template data
                global $wpdb;
                $template = $wpdb->get_row(
                    $wpdb->prepare(
                        "SELECT * FROM {$wpdb->prefix}rgcc_templates WHERE id = %d",
                        $template_id
                    )
                );
            }
            
            // Include template editor view
            include RGCC_PLUGIN_DIR . 'admin/views/edit-template.php';
        } else {
            // Get templates from database
            global $wpdb;
            $templates = $wpdb->get_results(
                "SELECT * FROM {$wpdb->prefix}rgcc_templates ORDER BY name ASC"
            );
            
            // Include templates list view
            include RGCC_PLUGIN_DIR . 'admin/views/templates.php';
        }
    }

    /**
     * Render settings page
     */
    public function display_settings_page() {
        include_once plugin_dir_path(dirname(__FILE__)) . 'admin/views/settings.php';
    }

    /**
     * Display the template editor page
     */
    public function display_template_editor_page() {
        include_once plugin_dir_path(dirname(__FILE__)) . 'admin/views/template-editor.php';
    }

    /**
     * Get available field types
     */
    private function get_field_types() {
        return array(
            'text' => array(
                'label' => __('Text', 'recruitgo-calculator'),
                'icon' => 'fas fa-font'
            ),
            'number' => array(
                'label' => __('Number', 'recruitgo-calculator'),
                'icon' => 'fas fa-calculator'
            ),
            'dropdown' => array(
                'label' => __('Dropdown', 'recruitgo-calculator'),
                'icon' => 'fas fa-caret-square-down'
            ),
            'radio' => array(
                'label' => __('Radio Buttons', 'recruitgo-calculator'),
                'icon' => 'fas fa-dot-circle'
            ),
            'checkbox' => array(
                'label' => __('Checkboxes', 'recruitgo-calculator'),
                'icon' => 'fas fa-check-square'
            ),
            'slider' => array(
                'label' => __('Slider', 'recruitgo-calculator'),
                'icon' => 'fas fa-sliders-h'
            ),
            'switch' => array(
                'label' => __('Switch Toggle', 'recruitgo-calculator'),
                'icon' => 'fas fa-toggle-on'
            ),
            'date' => array(
                'label' => __('Date Picker', 'recruitgo-calculator'),
                'icon' => 'fas fa-calendar-alt'
            ),
            'countries' => array(
                'label' => __('Countries', 'recruitgo-calculator'),
                'icon' => 'fas fa-globe'
            ),
            'result' => array(
                'label' => __('Result Field', 'recruitgo-calculator'),
                'icon' => 'fas fa-equals'
            )
        );
    }

    /**
     * AJAX handler for saving calculator
     */
    public function ajax_save_calculator() {
        // Check nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'rgcc_editor_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'recruitgo-calculator')));
        }
        
        // Check required data
        if (!isset($_POST['name']) || empty($_POST['name'])) {
            wp_send_json_error(array('message' => __('Calculator name is required.', 'recruitgo-calculator')));
        }
        
        // Prepare calculator data
        $calculator_id = isset($_POST['calculator_id']) ? intval($_POST['calculator_id']) : 0;
        $name = sanitize_text_field($_POST['name']);
        $fields = isset($_POST['fields']) ? json_decode(stripslashes($_POST['fields']), true) : array();
        $formulas = isset($_POST['formulas']) ? json_decode(stripslashes($_POST['formulas']), true) : array();
        $conditions = isset($_POST['conditions']) ? sanitize_text_field($_POST['conditions']) : '[]';
        
        // Settings
        $settings = array(
            'currency' => isset($_POST['currency']) ? sanitize_text_field($_POST['currency']) : '$',
            'currency_position' => isset($_POST['currency_position']) ? sanitize_text_field($_POST['currency_position']) : 'before',
            'decimal_places' => isset($_POST['decimal_places']) ? intval($_POST['decimal_places']) : 2,
            'thousand_separator' => isset($_POST['thousand_separator']) ? sanitize_text_field($_POST['thousand_separator']) : ',',
            'decimal_separator' => isset($_POST['decimal_separator']) ? sanitize_text_field($_POST['decimal_separator']) : '.',
            'color_scheme' => isset($_POST['color_scheme']) ? sanitize_text_field($_POST['color_scheme']) : 'light',
            'layout' => isset($_POST['layout']) ? sanitize_text_field($_POST['layout']) : 'vertical',
            'template' => isset($_POST['template']) ? sanitize_text_field($_POST['template']) : 'default',
            'show_total' => isset($_POST['show_total']) ? (bool)$_POST['show_total'] : true,
            'show_subtotals' => isset($_POST['show_subtotals']) ? (bool)$_POST['show_subtotals'] : false,
            'lead_capture' => isset($_POST['lead_capture']) ? (bool)$_POST['lead_capture'] : false,
            'pdf_download' => isset($_POST['pdf_download']) ? (bool)$_POST['pdf_download'] : false,
            'email_results' => isset($_POST['email_results']) ? (bool)$_POST['email_results'] : false,
            'conditions' => $conditions // Store conditions in settings
        );
        
        global $wpdb;
        
        // Check if tables exist
        $table_calculators = $wpdb->prefix . 'rgcc_calculators';
        $table_fields = $wpdb->prefix . 'rgcc_fields';
        $table_formulas = $wpdb->prefix . 'rgcc_formulas';
        
        $tables_exist = true;
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_calculators'") !== $table_calculators) {
            $tables_exist = false;
        }
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_fields'") !== $table_fields) {
            $tables_exist = false;
        }
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_formulas'") !== $table_formulas) {
            $tables_exist = false;
        }
        
        // If tables don't exist, create them
        if (!$tables_exist) {
            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
            
            $charset_collate = $wpdb->get_charset_collate();
            
            // Create Calculators table
            $sql_calculators = "CREATE TABLE $table_calculators (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                name varchar(255) NOT NULL,
                settings longtext NOT NULL,
                created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY  (id)
            ) $charset_collate;";
            
            // Create Fields table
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
            
            // Create Formulas table
            $sql_formulas = "CREATE TABLE $table_formulas (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                calculator_id bigint(20) unsigned NOT NULL,
                name varchar(255) NOT NULL,
                formula text NOT NULL,
                description text NOT NULL,
                settings longtext NOT NULL,
                hidden tinyint(1) NOT NULL DEFAULT '0',
                created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY  (id)
            ) $charset_collate;";
            
            // Create tables
            dbDelta($sql_calculators);
            dbDelta($sql_fields);
            dbDelta($sql_formulas);
        }
        
        // Check for settings column in formulas table
        $column_exists = $wpdb->get_results("SHOW COLUMNS FROM {$table_formulas} LIKE 'settings'");
        if (empty($column_exists)) {
            $wpdb->query("ALTER TABLE {$table_formulas} ADD COLUMN settings longtext NOT NULL AFTER description");
        }
        
        // Check for hidden column in formulas table
        $hidden_column_exists = $wpdb->get_results("SHOW COLUMNS FROM {$table_formulas} LIKE 'hidden'");
        if (empty($hidden_column_exists)) {
            $wpdb->query("ALTER TABLE {$table_formulas} ADD COLUMN hidden tinyint(1) NOT NULL DEFAULT '0' AFTER settings");
            error_log('Added hidden column to formulas table');
        } else {
            error_log('Hidden column already exists in formulas table');
        }
        
        // Begin transaction
        $wpdb->query('START TRANSACTION');
        
        try {
            // Insert or update calculator
            if ($calculator_id > 0) {
                // Update existing calculator
                $result = $wpdb->update(
                    $wpdb->prefix . 'rgcc_calculators',
                    array(
                        'name' => $name,
                        'settings' => json_encode($settings)
                    ),
                    array('id' => $calculator_id)
                );
                
                if ($result === false) {
                    throw new Exception(__('Failed to update calculator.', 'recruitgo-calculator'));
                }
            } else {
                // Insert new calculator
                $result = $wpdb->insert(
                    $wpdb->prefix . 'rgcc_calculators',
                    array(
                        'name' => $name,
                        'settings' => json_encode($settings)
                    )
                );
                
                if ($result === false) {
                    throw new Exception(__('Failed to create calculator. Error: ' . $wpdb->last_error, 'recruitgo-calculator'));
                }
                
                $calculator_id = $wpdb->insert_id;
            }
            
            // Delete existing fields
            $wpdb->delete(
                $wpdb->prefix . 'rgcc_fields',
                array('calculator_id' => $calculator_id)
            );
            
            // Insert new fields
            if (!empty($fields)) {
                foreach ($fields as $position => $field) {
                    $result = $wpdb->insert(
                        $wpdb->prefix . 'rgcc_fields',
                        array(
                            'calculator_id' => $calculator_id,
                            'type' => sanitize_text_field($field['type']),
                            'label' => sanitize_text_field($field['label']),
                            'name' => sanitize_key($field['name']),
                            'description' => isset($field['description']) ? sanitize_textarea_field($field['description']) : '',
                            'settings' => json_encode($field['settings']),
                            'position' => intval($position)
                        )
                    );
                    
                    if ($result === false) {
                        throw new Exception(__('Failed to save field. Error: ' . $wpdb->last_error, 'recruitgo-calculator'));
                    }
                }
            }
            
            // Delete existing formulas
            $wpdb->delete(
                $wpdb->prefix . 'rgcc_formulas',
                array('calculator_id' => $calculator_id)
            );
            
            // Insert new formulas
            if (!empty($formulas)) {
                foreach ($formulas as $formula) {
                    // Skip empty formulas
                    if (empty($formula['name']) || empty($formula['formula'])) {
                        continue;
                    }
                    
                    // Check if the settings column exists in the table
                    $has_settings_column = !empty($wpdb->get_results("SHOW COLUMNS FROM {$wpdb->prefix}rgcc_formulas LIKE 'settings'"));
                    
                    // Check if the hidden column exists in the table
                    $has_hidden_column = !empty($wpdb->get_results("SHOW COLUMNS FROM {$wpdb->prefix}rgcc_formulas LIKE 'hidden'"));
                    
                    // Log debugging info
                    error_log('Processing formula: ' . $formula['name']);
                    error_log('Hidden column exists: ' . ($has_hidden_column ? 'Yes' : 'No'));
                    error_log('Hidden value from data: ' . (isset($formula['hidden']) ? $formula['hidden'] : 'Not set'));
                    
                    // Prepare formula data
                    $formula_data = array(
                        'calculator_id' => $calculator_id,
                        'name' => sanitize_text_field($formula['name']),
                        'formula' => $formula['formula'], // Don't sanitize formula expression
                        'description' => isset($formula['description']) ? sanitize_textarea_field($formula['description']) : ''
                    );
                    
                    // Add settings only if the column exists
                    if ($has_settings_column) {
                        $formula_data['settings'] = isset($formula['settings']) ? json_encode($formula['settings']) : '{}';
                    }
                    
                    // Add hidden state if the column exists
                    if ($has_hidden_column) {
                        // Convert to integer to ensure proper database storage (tinyint expects 0 or 1)
                        $hidden_value = isset($formula['hidden']) ? (int)$formula['hidden'] : 0;
                        $formula_data['hidden'] = $hidden_value;
                        error_log('Setting hidden value to integer: ' . $hidden_value . ' (Original value: ' . (isset($formula['hidden']) ? $formula['hidden'] : 'Not set') . ')');
                    }
                    
                    $result = $wpdb->insert(
                        $wpdb->prefix . 'rgcc_formulas',
                        $formula_data
                    );
                    
                    if ($result === false) {
                        throw new Exception(__('Failed to save formula. Error: ' . $wpdb->last_error, 'recruitgo-calculator'));
                    }
                }
            }
            
            // Commit transaction
            $wpdb->query('COMMIT');
            
            // Send success response
            wp_send_json_success(array(
                'message' => __('Calculator saved successfully!', 'recruitgo-calculator'),
                'calculator_id' => $calculator_id
            ));
        } catch (Exception $e) {
            // Rollback transaction
            $wpdb->query('ROLLBACK');
            
            // Send error response
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }

    /**
     * AJAX handler for deleting calculator
     */
    public function ajax_delete_calculator() {
        // Check nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'rgcc_editor_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'recruitgo-calculator')));
        }
        
        // Check required data
        if (!isset($_POST['calculator_id']) || empty($_POST['calculator_id'])) {
            wp_send_json_error(array('message' => __('Calculator ID is required.', 'recruitgo-calculator')));
        }
        
        $calculator_id = intval($_POST['calculator_id']);
        
        global $wpdb;
        
        // Begin transaction
        $wpdb->query('START TRANSACTION');
        
        try {
            // Delete formulas
            $wpdb->delete(
                $wpdb->prefix . 'rgcc_formulas',
                array('calculator_id' => $calculator_id)
            );
            
            // Delete fields
            $wpdb->delete(
                $wpdb->prefix . 'rgcc_fields',
                array('calculator_id' => $calculator_id)
            );
            
            // Delete calculator
            $result = $wpdb->delete(
                $wpdb->prefix . 'rgcc_calculators',
                array('id' => $calculator_id)
            );
            
            if ($result === false) {
                throw new Exception(__('Failed to delete calculator.', 'recruitgo-calculator'));
            }
            
            // Commit transaction
            $wpdb->query('COMMIT');
            
            // Send success response
            wp_send_json_success(array(
                'message' => __('Calculator deleted successfully.', 'recruitgo-calculator')
            ));
        } catch (Exception $e) {
            // Rollback transaction
            $wpdb->query('ROLLBACK');
            
            // Send error response
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }

    /**
     * Display the formula editor page
     */
    public function display_formula_editor_page() {
        // Check if we're editing a calculator
        $calculator_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        
        if ($calculator_id) {
            // Display the formula editor for this calculator
            include plugin_dir_path(dirname(__FILE__)) . 'admin/views/formula-editor.php';
        } else {
            // Display a list of calculators to choose from
            include plugin_dir_path(dirname(__FILE__)) . 'admin/views/calculators.php';
            
            // Add a script to redirect to formula editor when a calculator is selected
            ?>
            <script type="text/javascript">
            jQuery(document).ready(function($) {
                // Add Formula Editor buttons to the calculators list
                $('.wp-list-table .row-actions').each(function() {
                    var editLink = $(this).find('.edit a').attr('href');
                    if (editLink) {
                        var calculatorId = editLink.match(/id=(\d+)/)[1];
                        var formulaEditorLink = 'admin.php?page=cost-calculator-formulas&id=' + calculatorId;
                        
                        $(this).append('<span class="formula-editor"> | <a href="<?php echo admin_url(); ?>' + formulaEditorLink + '"><?php _e('Formula Editor', 'recruitgo-calculator'); ?></a></span>');
                    }
                });
            });
            </script>
            <?php
        }
    }

    /**
     * AJAX handler for deleting a formula
     */
    public function ajax_delete_formula() {
        // Check nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'rgcc_editor_nonce')) {
            wp_send_json_error(array('message' => __('Invalid security token.', 'recruitgo-calculator')));
        }
        
        // Check if formula ID is provided
        if (!isset($_POST['formula_id']) || empty($_POST['formula_id'])) {
            wp_send_json_error(array('message' => __('No formula ID provided.', 'recruitgo-calculator')));
        }
        
        $formula_id = intval($_POST['formula_id']);
        
        // Delete formula
        global $wpdb;
        $table_name = $wpdb->prefix . 'rgcc_formulas';
        $result = $wpdb->delete($table_name, array('id' => $formula_id), array('%d'));
        
        if ($result === false) {
            wp_send_json_error(array('message' => __('Failed to delete formula.', 'recruitgo-calculator')));
        }
        
        wp_send_json_success(array('message' => __('Formula deleted successfully.', 'recruitgo-calculator')));
    }
    
    /**
     * AJAX handler for saving a custom template
     */
    public function ajax_save_custom_template() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'rgcc_template_editor_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed', 'recruitgo-calculator')));
        }
        
        // Debug information
        error_log('Template save request received with data keys: ' . print_r(array_keys($_POST), true));
        
        // Check required data
        if (!isset($_POST['template_name']) || empty($_POST['template_name'])) {
            wp_send_json_error(array('message' => __('Template name is required', 'recruitgo-calculator')));
        }
        
        if (!isset($_POST['template_data']) || empty($_POST['template_data'])) {
            wp_send_json_error(array('message' => __('Template data is required', 'recruitgo-calculator')));
        }
        
        if (!isset($_POST['calculator_id']) || empty($_POST['calculator_id'])) {
            wp_send_json_error(array('message' => __('Calculator ID is required', 'recruitgo-calculator')));
        }
        
        $template_name = sanitize_text_field($_POST['template_name']);
        $template_description = isset($_POST['template_description']) ? sanitize_textarea_field($_POST['template_description']) : '';
        $template_data = isset($_POST['template_data']) ? stripslashes($_POST['template_data']) : ''; // Add stripslashes
        $calculator_id = intval($_POST['calculator_id']);
        
        // Get preview HTML for thumbnail
        $preview_html = isset($_POST['preview_html']) ? $_POST['preview_html'] : '';
        
        // Log raw data for debugging
        error_log('Template data length: ' . strlen($template_data));
        error_log('Preview HTML length: ' . strlen($preview_html));
        
        // Validate JSON format with more detailed error reporting
        $json_decode_result = json_decode($template_data);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $error_message = 'JSON Error: ' . json_last_error_msg();
            error_log($error_message);
            error_log('First 200 characters of template data: ' . substr($template_data, 0, 200));
            
            // Try to provide more helpful error information
            switch (json_last_error()) {
                case JSON_ERROR_DEPTH:
                    $detail = 'Maximum stack depth exceeded';
                    break;
                case JSON_ERROR_STATE_MISMATCH:
                    $detail = 'Underflow or the modes mismatch';
                    break;
                case JSON_ERROR_CTRL_CHAR:
                    $detail = 'Unexpected control character found';
                    break;
                case JSON_ERROR_SYNTAX:
                    $detail = 'Syntax error, malformed JSON';
                    break;
                case JSON_ERROR_UTF8:
                    $detail = 'Malformed UTF-8 characters, possibly incorrectly encoded';
                    break;
                default:
                    $detail = 'Unknown error';
                    break;
            }
            
            // Return specific error details
            wp_send_json_error(array(
                'message' => __('Invalid template data format', 'recruitgo-calculator') . ' - ' . $error_message,
                'detail' => $detail
            ));
        }
        
        // Prepare data for database
        $template_settings = json_decode($template_data, true);
        
        // Process preview HTML separately to avoid JSON issues
        // Don't apply wp_kses_post yet as it might interfere with valid HTML structure
        if (!empty($preview_html)) {
            // Store preview HTML separately, not within the JSON
            $preview_html_safe = $preview_html;
        } else {
            $preview_html_safe = '';
        }
        
        // Clean up text elements to ensure they're serializable
        if (isset($template_settings['text_elements']) && is_array($template_settings['text_elements'])) {
            foreach ($template_settings['text_elements'] as $key => $element) {
                // Ensure custom_position values are integers
                if (isset($element['custom_position'])) {
                    $template_settings['text_elements'][$key]['custom_position'] = array(
                        'top' => isset($element['custom_position']['top']) ? intval($element['custom_position']['top']) : 0,
                        'left' => isset($element['custom_position']['left']) ? intval($element['custom_position']['left']) : 0
                    );
                }
                
                // Ensure other values have appropriate types
                $template_settings['text_elements'][$key]['font_size'] = isset($element['font_size']) ? intval($element['font_size']) : 16;
                $template_settings['text_elements'][$key]['padding'] = isset($element['padding']) ? intval($element['padding']) : 0;
                $template_settings['text_elements'][$key]['border_width'] = isset($element['border_width']) ? intval($element['border_width']) : 1;
                $template_settings['text_elements'][$key]['border_radius'] = isset($element['border_radius']) ? intval($element['border_radius']) : 0;
                
                // Ensure string values
                $template_settings['text_elements'][$key]['title'] = isset($element['title']) ? (string)$element['title'] : '';
                $template_settings['text_elements'][$key]['content'] = isset($element['content']) ? (string)$element['content'] : '';
            }
        }
        
        // Add calculator ID to settings
        $template_settings['calculator_id'] = $calculator_id;
        
        // Now add preview HTML to the database structure but not to the JSON data
        // This prevents preview HTML from breaking the JSON structure
        $template_settings_with_preview = $template_settings;
        if (!empty($preview_html_safe)) {
            $template_settings_with_preview['preview_html'] = $preview_html_safe;
        }
        
        // Re-encode settings with preview HTML and cleaned text elements included
        $template_data_with_preview = json_encode($template_settings_with_preview);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $error_message = 'JSON Error during re-encoding: ' . json_last_error_msg();
            error_log($error_message);
            
            // Try without preview HTML as a fallback
            $template_data_fallback = json_encode($template_settings);
            if (json_last_error() === JSON_ERROR_NONE) {
                // Success with fallback, use this instead
                error_log('Using fallback encoding without preview HTML');
                $template_data_with_preview = $template_data_fallback;
            } else {
                // Still failing, return error
                wp_send_json_error(array('message' => __('Error preparing template data', 'recruitgo-calculator') . ' - ' . $error_message));
                return;
            }
        }
        
        global $wpdb;
        $templates_table = $wpdb->prefix . 'rgcc_templates';
        
        // Check if the calculator_id column exists in the templates table
        $column_exists = $wpdb->get_results("SHOW COLUMNS FROM {$templates_table} LIKE 'calculator_id'");
        if (empty($column_exists)) {
            // Column doesn't exist, add it
            error_log('calculator_id column not found in templates table. Adding it now...');
            
            $result = $wpdb->query("ALTER TABLE {$templates_table} ADD COLUMN calculator_id bigint(20) unsigned NULL DEFAULT NULL AFTER description");
            
            if ($result === false) {
                error_log('Failed to add calculator_id column: ' . $wpdb->last_error);
                wp_send_json_error(array('message' => __('Failed to update database structure', 'recruitgo-calculator') . ': ' . $wpdb->last_error));
                return;
            } else {
                error_log('calculator_id column added successfully');
            }
        }
        
        // Check if we are editing an existing template
        $template_id = isset($_POST['template_id']) ? intval($_POST['template_id']) : 0;
        
        // Debug: Log template ID and action
        error_log('Template action - ID: ' . $template_id . ' | Name: ' . $template_name . ' | Calculator ID: ' . $calculator_id);
        
        if ($template_id > 0) {
            // Update existing template
            error_log('Updating existing template with ID: ' . $template_id);
            
            $updated = $wpdb->update(
                $templates_table,
                array(
                    'name' => $template_name,
                    'description' => $template_description,
                    'calculator_id' => $calculator_id,
                    'settings' => $template_data_with_preview,
                    'updated_at' => current_time('mysql')
                ),
                array('id' => $template_id),
                array('%s', '%s', '%d', '%s', '%s'),
                array('%d')
            );
            
            if ($updated === false) {
                error_log('Database update failed: ' . $wpdb->last_error);
                wp_send_json_error(array('message' => __('Failed to update template', 'recruitgo-calculator') . ' - Database error: ' . $wpdb->last_error));
            } else {
                error_log('Template updated successfully. Rows affected: ' . $updated);
            }
        } else {
            // Create new template
            error_log('Creating new template');
            
            $inserted = $wpdb->insert(
                $templates_table,
                array(
                    'name' => $template_name,
                    'description' => $template_description,
                    'calculator_id' => $calculator_id,
                    'category' => 'custom',
                    'is_default' => 0,
                    'settings' => $template_data_with_preview,
                    'created_at' => current_time('mysql'),
                    'updated_at' => current_time('mysql')
                ),
                array('%s', '%s', '%d', '%s', '%d', '%s', '%s', '%s')
            );
            
            if (!$inserted) {
                error_log('Database insert failed: ' . $wpdb->last_error);
                wp_send_json_error(array('message' => __('Failed to save template', 'recruitgo-calculator') . ' - Database error: ' . $wpdb->last_error));
            } else {
                $template_id = $wpdb->insert_id;
                error_log('New template created with ID: ' . $template_id);
            }
        }
        
        // Check if there's custom CSS to save to a file
        if (isset($template_settings['custom_css']) && !empty($template_settings['custom_css'])) {
            $upload_dir = wp_upload_dir();
            $template_css_dir = $upload_dir['basedir'] . '/cost-calculator/templates';
            
            // Create directory if it doesn't exist
            if (!file_exists($template_css_dir)) {
                wp_mkdir_p($template_css_dir);
            }
            
            $css_file = $template_css_dir . '/template-' . $template_id . '.css';
            $css_write_result = file_put_contents($css_file, $template_settings['custom_css']);
            
            if ($css_write_result === false) {
                error_log('Failed to write custom CSS file: ' . $css_file);
            } else {
                error_log('Custom CSS written successfully: ' . $css_file);
            }
        }
        
        wp_send_json_success(array(
            'message' => __('Template saved successfully', 'recruitgo-calculator'),
            'template_id' => $template_id
        ));
    }

    /**
     * AJAX handler for getting calculator data for the template editor
     */
    public function ajax_get_calculator_data() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'rgcc_template_editor_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'recruitgo-calculator')));
        }
        
        // Get calculator ID
        if (!isset($_POST['calculator_id']) || empty($_POST['calculator_id'])) {
            wp_send_json_error(array('message' => __('Calculator ID is missing.', 'recruitgo-calculator')));
        }
        
        $calculator_id = intval($_POST['calculator_id']);
        error_log('Getting calculator data for ID: ' . $calculator_id);
        
        // Get calculator data from database
        global $wpdb;
        $calculators_table = $wpdb->prefix . 'rgcc_calculators';
        $calculator = $wpdb->get_row($wpdb->prepare("SELECT * FROM $calculators_table WHERE id = %d", $calculator_id));
        
        if (!$calculator) {
            wp_send_json_error(array('message' => __('Calculator not found.', 'recruitgo-calculator')));
        }
        
        // Get fields for this calculator
        $fields_table = $wpdb->prefix . 'rgcc_fields';
        
        // Debug - Check if table exists and structure
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$fields_table'");
        if (!$table_exists) {
            error_log('Fields table does not exist: ' . $fields_table);
            
            // Try alternative table name (some installations may use different prefix)
            $alt_fields_table = $wpdb->prefix . 'cost_calculator_fields';
            $alt_table_exists = $wpdb->get_var("SHOW TABLES LIKE '$alt_fields_table'");
            if ($alt_table_exists) {
                error_log('Found alternative fields table: ' . $alt_fields_table);
                $fields_table = $alt_fields_table;
            } else {
                error_log('Alternative fields table not found either');
            }
        } else {
            error_log('Fields table exists: ' . $fields_table);
            
            // Debug: Show table structure
            $table_columns = $wpdb->get_results("SHOW COLUMNS FROM $fields_table");
            $column_names = array();
            foreach ($table_columns as $column) {
                $column_names[] = $column->Field;
            }
            error_log('Fields table columns: ' . implode(', ', $column_names));
        }
        
        // Check if calculator_id column exists in fields table
        $calculator_id_column = 'calculator_id';
        if (!empty($table_columns)) {
            $has_calculator_id = false;
            foreach ($table_columns as $column) {
                if ($column->Field === 'calculator_id') {
                    $has_calculator_id = true;
                    break;
                }
            }
            
            if (!$has_calculator_id && in_array('form_id', $column_names)) {
                // Some installations might use form_id instead of calculator_id
                $calculator_id_column = 'form_id';
                error_log('Using form_id instead of calculator_id for fields query');
            }
        }
        
        // Try to get fields with the discovered column name
        $fields_query = $wpdb->prepare(
            "SELECT * FROM $fields_table WHERE $calculator_id_column = %d ORDER BY position ASC",
            $calculator_id
        );
        
        error_log('Fields query: ' . $fields_query);
        $fields = $wpdb->get_results($fields_query);
        
        if ($wpdb->last_error) {
            error_log('Database error when retrieving fields: ' . $wpdb->last_error);
        }
        
        if (empty($fields)) {
            error_log('No fields found for calculator ID: ' . $calculator_id);
            
            // If we have formulas, try to create synthetic fields based on formula references
            $formulas_table = $wpdb->prefix . 'rgcc_formulas';
            $formulas = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM $formulas_table WHERE calculator_id = %d ORDER BY id ASC",
                $calculator_id
            ));
            
            if (!empty($formulas)) {
                error_log('Creating synthetic fields based on formula references');
                $synthetic_fields = array();
                $field_id = 1;
                
                foreach ($formulas as $formula) {
                    // Extract field references from formula using regex
                    preg_match_all('/{([^}]+)}/', $formula->formula, $matches);
                    
                    if (!empty($matches[1])) {
                        foreach ($matches[1] as $field_ref) {
                            // Extract field type and ID from reference (e.g., field_dropdown_1)
                            if (preg_match('/field_([a-z]+)_(\d+)/', $field_ref, $parts)) {
                                $field_type = $parts[1];
                                $field_id_from_ref = $parts[2];
                                
                                // Create synthetic field object
                                $synthetic_field = new stdClass();
                                $synthetic_field->id = $field_id_from_ref;
                                $synthetic_field->calculator_id = $calculator_id;
                                $synthetic_field->name = ucfirst($field_type) . ' ' . $field_id_from_ref;
                                $synthetic_field->slug = 'field_' . $field_type . '_' . $field_id_from_ref;
                                $synthetic_field->type = $field_type;
                                $synthetic_field->description = '';
                                $synthetic_field->settings = '{}';
                                $synthetic_field->formula_key = $field_ref;
                                $synthetic_field->position = $field_id;
                                
                                // Add to synthetic fields array if not already present
                                $found = false;
                                foreach ($synthetic_fields as $existing) {
                                    if ($existing->slug === $synthetic_field->slug) {
                                        $found = true;
                                        break;
                                    }
                                }
                                
                                if (!$found) {
                                    $synthetic_fields[] = $synthetic_field;
                                    $field_id++;
                                }
                            }
                        }
                    }
                }
                
                if (!empty($synthetic_fields)) {
                    error_log('Created ' . count($synthetic_fields) . ' synthetic fields from formula references');
                    $fields = $synthetic_fields;
                }
            }
        }
        
        // Format fields to include parsed settings
        $formatted_fields = array();
        foreach ($fields as $field) {
            $field_settings = array();
            
            // Handle settings based on field type
            if (isset($field->settings) && !empty($field->settings)) {
                if (is_string($field->settings)) {
                    $decoded_settings = json_decode($field->settings, true);
                    $field_settings = $decoded_settings ? $decoded_settings : array();
                } else if (is_array($field->settings)) {
                    $field_settings = $field->settings;
                }
            } else {
                // Create default settings based on field type
                switch ($field->type) {
                    case 'dropdown':
                    case 'radio':
                    case 'checkbox':
                        $field_settings = array(
                            'options' => array(
                                array('label' => 'Option 1', 'value' => '10'),
                                array('label' => 'Option 2', 'value' => '20')
                            )
                        );
                        break;
                    case 'slider':
                        $field_settings = array(
                            'min' => 0,
                            'max' => 100,
                            'step' => 1,
                            'default' => 0
                        );
                        break;
                }
            }
            
            $formatted_fields[] = array(
                'id' => $field->id,
                'calculator_id' => $field->calculator_id,
                'name' => $field->name,
                'slug' => $field->slug,
                'type' => $field->type,
                'description' => $field->description,
                'settings' => $field_settings,
                'settings_parsed' => $field_settings,
                'formula_key' => isset($field->formula_key) ? $field->formula_key : 'field_' . $field->type . '_' . $field->id,
                'position' => $field->position
            );
        }
        
        // Get formulas for this calculator
        $formulas_table = $wpdb->prefix . 'rgcc_formulas';
        
        // Check if formulas table exists
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$formulas_table'");
        if (!$table_exists) {
            error_log('Formulas table does not exist: ' . $formulas_table);
            wp_send_json_error(array('message' => __('Formulas table not found.', 'recruitgo-calculator')));
        }
        
        // Check for the 'hidden' column in formulas table
        $has_hidden_column = false;
        $table_columns = $wpdb->get_results("SHOW COLUMNS FROM $formulas_table");
        foreach ($table_columns as $column) {
            if ($column->Field === 'hidden') {
                $has_hidden_column = true;
                break;
            }
        }
        
        error_log('Formulas table has hidden column: ' . ($has_hidden_column ? 'Yes' : 'No'));
        
        // Get formulas
        $formulas_query = $wpdb->prepare(
            "SELECT * FROM $formulas_table WHERE calculator_id = %d ORDER BY id ASC",
            $calculator_id
        );
        
        $formulas = $wpdb->get_results($formulas_query);
        
        if (empty($formulas)) {
            error_log('No formulas found for calculator ID: ' . $calculator_id);
        } else {
            error_log('Found ' . count($formulas) . ' formulas for calculator ID: ' . $calculator_id);
        }
        
        // Format formulas to include parsed settings and hidden state
        $formatted_formulas = array();
        foreach ($formulas as $formula) {
            $formula_settings = !empty($formula->settings) ? json_decode($formula->settings, true) : array();
            
            $formatted_formula = array(
                'id' => $formula->id,
                'calculator_id' => $formula->calculator_id,
                'name' => $formula->name,
                'formula' => $formula->formula,
                'description' => $formula->description,
                'settings' => $formula_settings
            );
            
            // Include hidden state if column exists
            if ($has_hidden_column) {
                // Convert to boolean for JavaScript
                $formatted_formula['hidden'] = (bool) $formula->hidden;
                error_log("Formula {$formula->id} ({$formula->name}) hidden state: " . ($formatted_formula['hidden'] ? 'Hidden' : 'Visible'));
            }
            
            $formatted_formulas[] = $formatted_formula;
        }
        
        // Parse calculator settings
        $calculator_settings = json_decode($calculator->settings, true);
        $calculator->settings_parsed = $calculator_settings ? $calculator_settings : array();
        
        // Return data
        $data = array(
            'calculator' => $calculator,
            'fields' => $formatted_fields,
            'formulas' => $formatted_formulas
        );
        
        error_log('Returning data with ' . count($formatted_fields) . ' fields and ' . count($formatted_formulas) . ' formulas');
        
        // Return the data
        wp_send_json_success($data);
    }

    /**
     * AJAX handler to update calculator template
     */
    public function ajax_update_calculator_template() {
        // Check nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'rgcc_update_template_nonce')) {
            wp_send_json_error(array('message' => 'Invalid nonce'));
            return;
        }
        
        // Get calculator ID and template
        $calculator_id = isset($_POST['calculator_id']) ? intval($_POST['calculator_id']) : 0;
        $template = isset($_POST['template']) ? sanitize_text_field($_POST['template']) : 'default';
        
        if ($calculator_id <= 0) {
            wp_send_json_error(array('message' => 'Invalid calculator ID'));
            return;
        }
        
        // Get current calculator settings
        global $wpdb;
        $calculator = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}rgcc_calculators WHERE id = %d",
            $calculator_id
        ));
        
        if (!$calculator) {
            wp_send_json_error(array('message' => 'Calculator not found'));
            return;
        }
        
        // Update settings with new template
        $settings = json_decode($calculator->settings, true);
        if (!is_array($settings)) {
            $settings = array();
        }
        
        $settings['template'] = $template;
        
        // Save updated settings
        $result = $wpdb->update(
            $wpdb->prefix . 'rgcc_calculators',
            array('settings' => json_encode($settings)),
            array('id' => $calculator_id),
            array('%s'),
            array('%d')
        );
        
        if ($result !== false) {
            wp_send_json_success(array(
                'message' => 'Template updated successfully',
                'calculator_id' => $calculator_id,
                'template' => $template
            ));
        } else {
            wp_send_json_error(array('message' => 'Failed to update template'));
        }
    }
} 