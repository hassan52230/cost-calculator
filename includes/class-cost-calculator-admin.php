<?php
/**
 * Admin functionality
 */

class Cost_Calculator_Admin {
    /**
     * Constructor
     */
    public function __construct() {
        // Add admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));
        
        // Register AJAX handlers
        add_action('wp_ajax_cost_calculator_save', array($this, 'ajax_save_calculator'));
        add_action('wp_ajax_cost_calculator_delete', array($this, 'ajax_delete_calculator'));
        add_action('wp_ajax_cost_calculator_get_template', array($this, 'ajax_get_template'));
        
        // Add settings link to plugins page
        // add_filter('plugin_action_links_cost-calculator/cost-calculator.php', array($this, 'add_settings_link'));
    }
    
    /**
     * Add admin menu
     */

     public function get_field_icon($field_type) {
        // Define icons for field types
        $icons = [
            'text' => '📝',
            'number' => '🔢',
            'currency' => '💲',
            // Add more field types if necessary
        ];
        return $icons[$field_type] ?? '❓'; // Default icon
    }
    
    public function add_admin_menu() {
        // Main menu
        add_menu_page(
            __('Cost Calculator', 'cost-calculator'),
            __('Cost Calculator', 'cost-calculator'),
            'manage_options',
            'cost-calculator',
            array($this, 'display_calculators_page'),
            'dashicons-calculator',
            30
        );
        
        // Calculators submenu
        add_submenu_page(
            'cost-calculator',
            __('Calculators', 'cost-calculator'),
            __('Calculators', 'cost-calculator'),
            'manage_options',
            'cost-calculator',
            array($this, 'display_calculators_page')
        );
        
        // Add new calculator submenu
        add_submenu_page(
            'cost-calculator',
            __('Add New', 'cost-calculator'),
            __('Add New', 'cost-calculator'),
            'manage_options',
            'cost-calculator-new',
            array($this, 'display_edit_calculator_page')
        );
        
        // Templates submenu
        add_submenu_page(
            'cost-calculator',
            __('Templates', 'cost-calculator'),
            __('Templates', 'cost-calculator'),
            'manage_options',
            'cost-calculator-templates',
            array($this, 'display_templates_page')
        );
        
        // Settings submenu
        add_submenu_page(
            'cost-calculator',
            __('Settings', 'cost-calculator'),
            __('Settings', 'cost-calculator'),
            'manage_options',
            'cost-calculator-settings',
            array($this, 'display_settings_page')
        );
        
        // Leads submenu
        add_submenu_page(
            'cost-calculator',
            __('Leads', 'cost-calculator'),
            __('Leads', 'cost-calculator'),
            'manage_options',
            'cost-calculator-leads',
            array($this, 'display_leads_page')
        );
    }
    
    /**
     * Display calculators page
     */
    public function display_calculators_page() {
        // Get all calculators
        $calculators = Cost_Calculator::get_calculators();
        
        include CC_PLUGIN_DIR . 'admin/views/calculators.php';
    }
    
    /**
     * Display edit calculator page
     */
    public function display_edit_calculator_page() {
        $calculator = null;
        $fields = array();
        $templates = Cost_Calculator::get_templates();
        
        // Check if editing existing calculator
        if (isset($_GET['id']) && !empty($_GET['id'])) {
            $calculator_id = intval($_GET['id']);
            $calculator = Cost_Calculator::get_calculator($calculator_id);
            
            if ($calculator) {
                $fields = Cost_Calculator::get_calculator_fields($calculator_id);
            }
        }
        
        include CC_PLUGIN_DIR . 'admin/views/edit-calculator.php';
    }
    
    /**
     * Display templates page
     */
    public function display_templates_page() {
        // Get all templates
        $templates = Cost_Calculator::get_templates();
        
        include CC_PLUGIN_DIR . 'admin/views/templates.php';
    }
    
    /**
     * Display settings page
     */
    public function display_settings_page() {
        // Save settings if form submitted
        if (isset($_POST['cost_calculator_settings_submit'])) {
            check_admin_referer('cost_calculator_settings');
            
            $settings = array(
                'currency' => sanitize_text_field($_POST['currency']),
                'currency_position' => sanitize_text_field($_POST['currency_position']),
                'decimal_places' => intval($_POST['decimal_places']),
                'thousand_separator' => sanitize_text_field($_POST['thousand_separator']),
                'decimal_separator' => sanitize_text_field($_POST['decimal_separator']),
            );
            
            update_option('cost_calculator_settings', $settings);
            
            // Set individual options for easier access
            foreach ($settings as $key => $value) {
                update_option('cost_calculator_' . $key, $value);
            }
            
            // Save SMTP settings
            update_option('rgcc_smtp_host', sanitize_text_field($_POST['rgcc_smtp_host']));
            update_option('rgcc_smtp_port', absint($_POST['rgcc_smtp_port']));
            update_option('rgcc_smtp_user', sanitize_text_field($_POST['rgcc_smtp_user']));
            
            // Only update password if it was changed (not empty)
            if (!empty($_POST['rgcc_smtp_pass'])) {
                update_option('rgcc_smtp_pass', sanitize_text_field($_POST['rgcc_smtp_pass']));
            }
            
            update_option('rgcc_smtp_secure', sanitize_text_field($_POST['rgcc_smtp_secure']));
            
            $message = __('Settings saved successfully!', 'cost-calculator');
        }
        
        // Get current settings
        $settings = get_option('cost_calculator_settings', array(
            'currency' => '$',
            'currency_position' => 'before',
            'decimal_places' => 2,
            'thousand_separator' => ',',
            'decimal_separator' => '.',
        ));
        
        // Get SMTP settings
        $smtp_host = get_option('rgcc_smtp_host', '');
        $smtp_port = get_option('rgcc_smtp_port', '587');
        $smtp_user = get_option('rgcc_smtp_user', '');
        $smtp_pass = get_option('rgcc_smtp_pass', ''); // Password will be masked in the form
        $smtp_secure = get_option('rgcc_smtp_secure', 'tls');
        
        // Test email sent message
        if (isset($_GET['test']) && $_GET['test'] === 'sent') {
            $message = __('Test email sent. Please check your inbox.', 'cost-calculator');
        }
        
        include CC_PLUGIN_DIR . 'admin/views/settings.php';
        
        // Handle test email
        if (isset($_GET['action']) && $_GET['action'] === 'test_email') {
            $admin_email = get_option('admin_email');
            $subject = __('Cost Calculator - Test Email', 'cost-calculator');
            $message = sprintf(
                __('Hello,

This is a test email from the Cost Calculator plugin on %s.

If you are receiving this email, your email settings are configured correctly.

Regards,
Cost Calculator Plugin', 'cost-calculator'),
                get_bloginfo('name')
            );
            
            $headers = array('Content-Type: text/plain; charset=UTF-8');
            
            // Send the test email
            $sent = wp_mail($admin_email, $subject, $message, $headers);
            
            // Redirect with a message
            wp_redirect(admin_url('admin.php?page=cost-calculator-settings&test=sent'));
            exit;
        }
    }
    
    /**
     * AJAX handler for saving calculator
     */
    public function ajax_save_calculator() {
        // Check nonce
        check_ajax_referer('cost-calculator-admin-nonce', 'nonce');
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permission denied', 'cost-calculator')));
        }
        
        // Get data
        $data = json_decode(stripslashes($_POST['data']), true);
        
        if (!$data) {
            wp_send_json_error(array('message' => __('Invalid data', 'cost-calculator')));
        }
        
        global $wpdb;
        $calculator_table = $wpdb->prefix . 'cost_calculators';
        $fields_table = $wpdb->prefix . 'cost_calculator_fields';
        
        // Begin transaction
        $wpdb->query('START TRANSACTION');
        
        try {
            $calculator_data = array(
                'name' => sanitize_text_field($data['name']),
                'template' => sanitize_text_field($data['template']),
                'settings' => json_encode($data['settings']),
                'updated_at' => current_time('mysql'),
            );
            
            if (isset($data['id']) && !empty($data['id'])) {
                // Update existing calculator
                $wpdb->update(
                    $calculator_table,
                    $calculator_data,
                    array('id' => intval($data['id']))
                );
                $calculator_id = intval($data['id']);
                
                // Delete existing fields
                $wpdb->delete(
                    $fields_table,
                    array('calculator_id' => $calculator_id)
                );
            } else {
                // Insert new calculator
                $calculator_data['created_at'] = current_time('mysql');
                $wpdb->insert(
                    $calculator_table,
                    $calculator_data
                );
                $calculator_id = $wpdb->insert_id;
            }
            
            // Insert fields for the calculator
            if (!empty($data['fields'])) {
                foreach ($data['fields'] as $field_id => $field) {
                    // Process field options if it's a dropdown, radio, or checkbox
                    if (isset($field['type']) && in_array($field['type'], array('dropdown', 'radio', 'checkbox'))) {
                        if (isset($field['options'])) {
                            // Debug log to trace options data
                            error_log("Processing options for field {$field_id}, type: {$field['type']}");
                            
                            if (is_array($field['options'])) {
                                error_log("Field {$field_id} has " . count($field['options']) . " options in array format");
                            } elseif (is_string($field['options'])) {
                                error_log("Field {$field_id} has options as string: " . $field['options']);
                            } else {
                                error_log("Field {$field_id} has options in unknown format: " . gettype($field['options']));
                            }
                            
                            // Array format - already properly structured
                            if (is_array($field['options'])) {
                                // Keep the array as is, it's already properly formatted
                                error_log("Keeping array format for field {$field_id}");
                            }
                            // String format - convert to array of options
                            elseif (is_string($field['options'])) {
                                $options_array = explode("\n", $field['options']);
                                // Trim each option
                                $options_array = array_map('trim', $options_array);
                                // Remove empty options
                                $options_array = array_filter($options_array);
                                
                                // Convert to array of option objects
                                $formatted_options = array();
                                foreach ($options_array as $index => $option) {
                                    // Check if option has label|value format
                                    $parts = explode('|', $option);
                                    $label = trim($parts[0]);
                                    $value = (count($parts) > 1) ? trim($parts[1]) : $label;
                                    
                                    $formatted_options[] = array(
                                        'label' => $label,
                                        'value' => $value
                                    );
                                }
                                
                                // Replace the string with formatted array
                                $field['options'] = $formatted_options;
                                error_log("Converted string options to array for field {$field_id}: " . json_encode($formatted_options));
                            }
                        } else {
                            // No options found - add a default option
                            error_log("No options found for field {$field_id}, adding default option");
                            $field['options'] = array(
                                array(
                                    'label' => 'Option 1',
                                    'value' => 'Option 1'
                                )
                            );
                        }
                        
                        // Store the options in a format that can be easily parsed later
                        if (!isset($field['optionsText']) && isset($field['options']) && is_array($field['options'])) {
                            $option_lines = array();
                            foreach ($field['options'] as $option) {
                                if (isset($option['label'])) {
                                    if (isset($option['value']) && $option['label'] !== $option['value']) {
                                        $option_lines[] = $option['label'] . '|' . $option['value'];
                                    } else {
                                        $option_lines[] = $option['label'];
                                    }
                                }
                            }
                            $field['optionsText'] = implode("\n", $option_lines);
                            error_log("Generated optionsText for field {$field_id}: " . $field['optionsText']);
                        }
                        
                        // Make sure optionsText is never empty if we have options
                        if (empty($field['optionsText']) && !empty($field['options'])) {
                            if (is_array($field['options'])) {
                                $option_lines = array();
                                foreach ($field['options'] as $option) {
                                    if (is_array($option) && isset($option['label'])) {
                                        if (isset($option['value']) && $option['label'] !== $option['value']) {
                                            $option_lines[] = $option['label'] . '|' . $option['value'];
                                        } else {
                                            $option_lines[] = $option['label'];
                                        }
                                    } elseif (is_string($option)) {
                                        $option_lines[] = $option;
                                    }
                                }
                                $field['optionsText'] = implode("\n", $option_lines);
                            } elseif (is_string($field['options'])) {
                                $field['optionsText'] = $field['options'];
                            }
                            
                            error_log("Fixed empty optionsText for field {$field_id}: " . $field['optionsText']);
                        }
                    }

                    $field_data = array(
                        'calculator_id' => $calculator_id,
                        'field_id' => sanitize_text_field($field_id),
                        'type' => sanitize_text_field($field['type']),
                        'label' => isset($field['label']) ? sanitize_text_field($field['label']) : '',
                        'position' => isset($field['position']) ? intval($field['position']) : 0,
                        'settings' => json_encode($field)
                    );
                    
                    $wpdb->insert(
                        $fields_table,
                        $field_data
                    );
                    
                    error_log("Inserted field {$field_id} into database with settings: " . (isset($field_data['settings']) ? substr($field_data['settings'], 0, 100) . '...' : 'none'));
                }
            }
            
            // Commit transaction
            $wpdb->query('COMMIT');
            
            wp_send_json_success(array(
                'message' => __('Calculator saved successfully!', 'cost-calculator'),
                'id' => $calculator_id,
            ));
        } catch (Exception $e) {
            // Rollback transaction
            $wpdb->query('ROLLBACK');
            
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }
    
    /**
     * AJAX handler for deleting calculator
     */
    public function ajax_delete_calculator() {
        // Check nonce
        check_ajax_referer('cost-calculator-admin-nonce', 'nonce');
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permission denied', 'cost-calculator')));
        }
        
        // Get calculator ID
        $calculator_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if (!$calculator_id) {
            wp_send_json_error(array('message' => __('Invalid calculator ID', 'cost-calculator')));
        }
        
        global $wpdb;
        $calculator_table = $wpdb->prefix . 'cost_calculators';
        $fields_table = $wpdb->prefix . 'cost_calculator_fields';
        
        // Begin transaction
        $wpdb->query('START TRANSACTION');
        
        try {
            // Delete fields
            $wpdb->delete(
                $fields_table,
                array('calculator_id' => $calculator_id)
            );
            
            // Delete calculator
            $wpdb->delete(
                $calculator_table,
                array('id' => $calculator_id)
            );
            
            // Commit transaction
            $wpdb->query('COMMIT');
            
            wp_send_json_success(array(
                'message' => __('Calculator deleted successfully!', 'cost-calculator'),
            ));
        } catch (Exception $e) {
            // Rollback transaction
            $wpdb->query('ROLLBACK');
            
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }
    
    /**
     * AJAX handler for getting template
     */
    public function ajax_get_template() {
        // Check nonce
        check_ajax_referer('cost-calculator-admin-nonce', 'nonce');
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permission denied', 'cost-calculator')));
        }
        
        // Get template ID
        $template_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if (!$template_id) {
            wp_send_json_error(array('message' => __('Invalid template ID', 'cost-calculator')));
        }
        
        $template = Cost_Calculator::get_template($template_id);
        
        if (!$template) {
            wp_send_json_error(array('message' => __('Template not found', 'cost-calculator')));
        }
        
        wp_send_json_success(array(
            'template' => $template,
            'settings' => json_decode($template->settings),
        ));
    }
    
    /**
     * Load leads management page
     */
    public function display_leads_page() {
        // Process actions (delete, mark as contacted)
        if (isset($_GET['action'])) {
            $action = sanitize_text_field($_GET['action']);
            $lead_id = isset($_GET['lead_id']) ? intval($_GET['lead_id']) : 0;
            
            if ($action === 'export-csv') {
                $this->export_leads_to_csv();
                return;
            }
            
            if ($lead_id) {
                global $wpdb;
                $table_name = $wpdb->prefix . 'rgcc_leads';
                
                if ($action === 'delete') {
                    // Delete lead
                    $wpdb->delete($table_name, array('id' => $lead_id), array('%d'));
                    $message = __('Lead deleted successfully.', 'cost-calculator');
                } elseif ($action === 'contacted') {
                    // Mark as contacted
                    $wpdb->update(
                        $table_name,
                        array('status' => 'contacted'),
                        array('id' => $lead_id),
                        array('%s'),
                        array('%d')
                    );
                    $message = __('Lead marked as contacted.', 'cost-calculator');
                }
            }
        }
        
        // Get leads with pagination
        global $wpdb;
        $table_name = $wpdb->prefix . 'rgcc_leads';
        
        // Check if table exists
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") === $table_name;
        
        if (!$table_exists) {
            // Table doesn't exist, create it
            $calculator = new Cost_Calculator();
            $calculator->create_database_tables();
            $message = __('Leads database table has been created.', 'cost-calculator');
        }
        
        // Pagination
        $per_page = 20;
        $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $offset = ($current_page - 1) * $per_page;
        
        // Get total count
        $total_leads = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        $total_pages = ceil($total_leads / $per_page);
        
        // Get leads
        $leads = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM $table_name ORDER BY date_created DESC LIMIT %d OFFSET %d", $per_page, $offset),
            ARRAY_A
        );
        
        // Get calculator names
        $calculator_ids = array_column($leads, 'calculator_id');
        $calculator_names = array();
        
        if (!empty($calculator_ids)) {
            $calculator_ids_in = implode(',', array_map('intval', $calculator_ids));
            $calculators = $wpdb->get_results(
                "SELECT ID, post_title FROM $wpdb->posts WHERE ID IN ($calculator_ids_in) AND post_type = 'cost-calculator'",
                ARRAY_A
            );
            
            foreach ($calculators as $calculator) {
                $calculator_names[$calculator['ID']] = $calculator['post_title'];
            }
        }
        
        include CC_PLUGIN_DIR . 'admin/views/leads.php';
    }
    
    /**
     * Export leads to CSV file
     */
    private function export_leads_to_csv() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'rgcc_leads';
        
        // Get all leads
        $leads = $wpdb->get_results("SELECT * FROM $table_name ORDER BY date_created DESC", ARRAY_A);
        
        if (empty($leads)) {
            wp_redirect(admin_url('admin.php?page=cost-calculator-leads'));
            exit;
        }
        
        // Get calculator names
        $calculator_ids = array_column($leads, 'calculator_id');
        $calculator_names = array();
        
        if (!empty($calculator_ids)) {
            $calculator_ids_in = implode(',', array_map('intval', array_unique($calculator_ids)));
            $calculators = $wpdb->get_results(
                "SELECT ID, post_title FROM $wpdb->posts WHERE ID IN ($calculator_ids_in) AND post_type = 'cost-calculator'",
                ARRAY_A
            );
            
            foreach ($calculators as $calculator) {
                $calculator_names[$calculator['ID']] = $calculator['post_title'];
            }
        }
        
        // Set headers for CSV download
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=calculator-leads-' . date('Y-m-d') . '.csv');
        
        // Create output stream
        $output = fopen('php://output', 'w');
        
        // Add BOM (Byte Order Mark) for UTF-8
        fputs($output, "\xEF\xBB\xBF");
        
        // Add headers
        fputcsv($output, array(
            __('ID', 'cost-calculator'),
            __('Email', 'cost-calculator'),
            __('Calculator', 'cost-calculator'),
            __('Date', 'cost-calculator'),
            __('IP Address', 'cost-calculator'),
            __('Status', 'cost-calculator'),
            __('Summary', 'cost-calculator')
        ));
        
        // Add rows
        foreach ($leads as $lead) {
            $calculator_name = isset($calculator_names[$lead['calculator_id']]) 
                ? $calculator_names[$lead['calculator_id']] 
                : $lead['calculator_id'] . ' ' . __('(deleted)', 'cost-calculator');
            
            $summary_text = '';
            $summary = json_decode($lead['summary'], true);
            
            if (!empty($summary) && is_array($summary)) {
                foreach ($summary as $key => $value) {
                    // Skip some technical fields
                    if (in_array($key, ['action', 'nonce', 'calculator_id'])) {
                        continue;
                    }
                    
                    // Format key name
                    $field_name = ucwords(str_replace(['_', '-'], ' ', $key));
                    $summary_text .= $field_name . ': ' . $value . "\n";
                }
            }
            
            fputcsv($output, array(
                $lead['id'],
                $lead['email'],
                $calculator_name,
                date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($lead['date_created'])),
                $lead['ip_address'],
                $lead['status'] ?: 'new',
                $summary_text
            ));
        }
        
        // Close the output stream
        fclose($output);
        exit;
    }
    
    /**
     * Add settings link to plugins page
     */
    // public function add_settings_link($links) {
    //     $settings_link = '<a href="admin.php?page=cost-calculator-settings">' . __('Settings', 'cost-calculator') . '</a>';
    //     array_unshift($links, $settings_link);
    //     return $links;
    // }
}