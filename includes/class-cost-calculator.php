<?php
/**
 * Main plugin class
 */
class Cost_Calculator {
    /**
     * Constructor
     */
    public function __construct() {
        $this->version = RGCC_PLUGIN_VERSION;
        
        // Initialize admin
        if (is_admin()) {
            new Cost_Calculator_Admin();
        }
        
        // Initialize shortcode
        new Cost_Calculator_Shortcode();
        
        // Register scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'register_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'register_admin_scripts'));
        
        // Add shortcode
        add_shortcode('cost_calculator', array($this, 'shortcode'));
        
        // Register AJAX handlers
        add_action('wp_ajax_rgcc_send_pdf', array($this, 'ajax_send_pdf'));
        add_action('wp_ajax_nopriv_rgcc_send_pdf', array($this, 'ajax_send_pdf'));
        add_action('wp_ajax_rgcc_download_pdf', array($this, 'ajax_download_pdf'));
        add_action('wp_ajax_nopriv_rgcc_download_pdf', array($this, 'ajax_download_pdf'));
        
        // Initialize the plugin
        $this->init();
        
        // Register activation hook for database creation
        register_activation_hook(RGCC_PLUGIN_FILE, array($this, 'create_database_tables'));
    }
    
    /**
     * Initialize the plugin
     */
    public function init() {
        // Register shortcode
        add_shortcode('cost_calculator', array($this, 'shortcode_callback'));
        
        // Configure email settings
        add_action('phpmailer_init', array($this, 'configure_smtp_settings'));
    }
    
    /**
     * Create database tables on plugin activation
     */
    public function create_database_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Leads table
        $table_name = $wpdb->prefix . 'rgcc_leads';
        
        $sql = "CREATE TABLE $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            email varchar(100) NOT NULL,
            calculator_id bigint(20) NOT NULL,
            summary longtext NOT NULL,
            ip_address varchar(45) DEFAULT NULL,
            date_created datetime DEFAULT CURRENT_TIMESTAMP,
            status varchar(20) DEFAULT 'new',
            PRIMARY KEY  (id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Configure PHPMailer to use SMTP if settings are available
     * 
     * @param PHPMailer $phpmailer The PHPMailer instance
     */
    public function configure_smtp_settings($phpmailer) {
        // Check if we have SMTP settings (these could be set in wp-config.php or via a settings page)
        $smtp_host = defined('SMTP_HOST') ? SMTP_HOST : get_option('rgcc_smtp_host');
        $smtp_port = defined('SMTP_PORT') ? SMTP_PORT : get_option('rgcc_smtp_port', 587);
        $smtp_user = defined('SMTP_USER') ? SMTP_USER : get_option('rgcc_smtp_user');
        $smtp_pass = defined('SMTP_PASS') ? SMTP_PASS : get_option('rgcc_smtp_pass');
        $smtp_secure = defined('SMTP_SECURE') ? SMTP_SECURE : get_option('rgcc_smtp_secure', 'tls');
        
        // Only configure if we have the necessary settings
        if (!empty($smtp_host) && !empty($smtp_user) && !empty($smtp_pass)) {
            $phpmailer->isSMTP();
            $phpmailer->Host = $smtp_host;
            $phpmailer->SMTPAuth = true;
            $phpmailer->Port = $smtp_port;
            $phpmailer->Username = $smtp_user;
            $phpmailer->Password = $smtp_pass;
            $phpmailer->SMTPSecure = $smtp_secure;
            $phpmailer->From = $smtp_user;
            $phpmailer->FromName = get_bloginfo('name');
        }
    }
    
    /**
     * Register frontend scripts and styles
     */
    public function register_scripts() {
        // CSS
        wp_register_style(
            'cost-calculator-styles',
            CC_PLUGIN_URL . 'assets/css/cost-calculator.css',
            array(),
            CC_PLUGIN_VERSION
        );
        
        // JavaScript
        wp_register_script(
            'cost-calculator-js',
            CC_PLUGIN_URL . 'assets/js/cost-calculator.js',
            array('jquery', 'jquery-ui-sortable', 'jquery-ui-draggable', 'jquery-ui-droppable'),
            CC_PLUGIN_VERSION,
            true
        );
        
        // Localize script
        wp_localize_script('cost-calculator-js', 'costCalculator', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('cost-calculator-nonce'),
            'currency' => get_option('cost_calculator_currency', '$'),
            'currencyPosition' => get_option('cost_calculator_currency_position', 'before'),
            'decimalPlaces' => get_option('cost_calculator_decimal_places', 2),
            'thousandSeparator' => get_option('cost_calculator_thousand_separator', ','),
            'decimalSeparator' => get_option('cost_calculator_decimal_separator', '.'),
        ));
        
        // Also add the frontend script data for the calculator
        wp_localize_script('cost-calculator-js', 'rgcc_data', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('rgcc_calculator_nonce'),
            'i18n' => array(
                'emailRequired' => __('Please enter your email address', 'cost-calculator'),
                'pdfSent' => __('PDF sent successfully', 'cost-calculator'),
                'pdfError' => __('Error sending PDF', 'cost-calculator'),
                'processingPDF' => __('Processing PDF...', 'cost-calculator'),
            )
        ));
    }
    
    /**
     * Register admin scripts and styles
     */
    public function register_admin_scripts($hook) {
        // Only load on plugin pages
        if (strpos($hook, 'cost-calculator') === false) {
            return;
        }
        
        // CSS
        wp_enqueue_style(
            'cost-calculator-admin-styles',
            CC_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            CC_PLUGIN_VERSION
        );
        
        // JavaScript
        wp_enqueue_script(
            'cost-calculator-admin-js',
            CC_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery', 'jquery-ui-sortable', 'jquery-ui-draggable', 'jquery-ui-droppable'),
            CC_PLUGIN_VERSION,
            true
        );
        
        // Localize script
        wp_localize_script('cost-calculator-admin-js', 'costCalculatorAdmin', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('cost-calculator-admin-nonce'),
            'i18n' => array(
                'confirmDelete' => __('Are you sure you want to delete this item?', 'cost-calculator'),
                'saved' => __('Changes saved successfully!', 'cost-calculator'),
                'error' => __('An error occurred. Please try again.', 'cost-calculator'),
            ),
        ));
    }
    
    /**
     * Get all calculators
     */
    public static function get_calculators() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'cost_calculators';
        
        return $wpdb->get_results("SELECT * FROM $table_name ORDER BY name ASC");
    }
    
    /**
     * Get calculator by ID
     */
    public static function get_calculator($id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'cost_calculators';
        
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $id));
    }
    
    /**
     * Get fields for a calculator
     */
    public static function get_calculator_fields($calculator_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'cost_calculator_fields';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_name WHERE calculator_id = %d ORDER BY position ASC",
            $calculator_id
        ));
    }
    
    /**
     * Get all templates
     */
    public static function get_templates($category = '') {
        global $wpdb;
        $table_name = $wpdb->prefix . 'cost_calculator_templates';
        
        $sql = "SELECT * FROM $table_name";
        if (!empty($category)) {
            $sql .= $wpdb->prepare(" WHERE category = %s", $category);
        }
        $sql .= " ORDER BY name ASC";
        
        return $wpdb->get_results($sql);
    }
    
    /**
     * Get template by ID
     */
    public static function get_template($id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'cost_calculator_templates';
        
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $id));
    }

    public function enqueue_scripts() {
        // Enqueue main stylesheet
        wp_enqueue_style('cost-calculator-styles', plugin_dir_url(__FILE__) . '../assets/css/cost-calculator.css', array(), $this->version);
        
        // Enqueue Font Awesome for icons
        wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css', array(), '5.15.4');
        
        // Enqueue jsPDF for PDF generation
        wp_enqueue_script('jspdf', 'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js', array(), '2.5.1', true);
        wp_enqueue_script('jspdf-autotable', 'https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js', array('jspdf'), '3.5.28', true);
        
        // Enqueue main script
        wp_enqueue_script('cost-calculator-script', plugin_dir_url(__FILE__) . '../assets/js/cost-calculator.js', array('jquery', 'jspdf', 'jspdf-autotable'), $this->version, true);
        
        // Localize script with AJAX URL and nonce
        wp_localize_script('cost-calculator-script', 'rgccData', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('rgcc_calculator_nonce'),
            'i18n' => array(
                'emailRequired' => __('Please enter your email address', 'cost-calculator'),
                'pdfSent' => __('PDF sent successfully', 'cost-calculator'),
                'pdfError' => __('Error sending PDF', 'cost-calculator'),
                'processingPDF' => __('Processing PDF...', 'cost-calculator'),
            )
        ));
    }
    
    /**
     * Store lead information in the database
     * 
     * @param string $email Email address
     * @param int $calculator_id Calculator ID
     * @param array $summary Calculator summary data
     * @return int|false The ID of the inserted lead or false on failure
     */
    public function store_lead($email, $calculator_id, $summary) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'rgcc_leads';
        
        // Get client IP address
        $ip_address = '';
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip_address = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip_address = $_SERVER['REMOTE_ADDR'];
        }
        
        // Insert lead data
        $result = $wpdb->insert(
            $table_name,
            array(
                'email' => sanitize_email($email),
                'calculator_id' => intval($calculator_id),
                'summary' => wp_json_encode($summary),
                'ip_address' => sanitize_text_field($ip_address),
                'date_created' => current_time('mysql'),
                'status' => 'new'
            ),
            array('%s', '%d', '%s', '%s', '%s', '%s')
        );
        
        if ($result) {
            return $wpdb->insert_id;
        }
        
        return false;
    }
    
    /**
     * AJAX handler for sending PDF via email
     */
    public function ajax_send_pdf() {
        // Log the request to help debugging
        error_log('PDF email request received: ' . print_r($_POST, true));
        
        // Check if nonce exists in request
        if (!isset($_POST['nonce'])) {
            error_log('PDF email missing nonce field');
            wp_send_json_error(array('message' => 'Security nonce is missing'));
            return;
        }
        
        // Verify nonce
        $nonce = sanitize_text_field($_POST['nonce']);
        $is_valid_nonce = wp_verify_nonce($nonce, 'rgcc_calculator_nonce');
        
        error_log('Nonce verification result: ' . ($is_valid_nonce ? 'Success' : 'Failed') . ' for nonce: ' . $nonce);
        
        if (!$is_valid_nonce) {
            error_log('PDF email nonce verification failed. Provided nonce: ' . $nonce);
            wp_send_json_error(array('message' => 'Security check failed. Please refresh the page and try again.'));
            return;
        }
        
        // Check required fields
        if (!isset($_POST['email'])) {
            error_log('PDF email missing required email field');
            wp_send_json_error(array('message' => 'Email address is required'));
            return;
        }
        
        $email = sanitize_email($_POST['email']);
        $calculator_id = isset($_POST['calculator_id']) ? intval($_POST['calculator_id']) : 0;
        $calculator_name = isset($_POST['calculator_name']) ? sanitize_text_field($_POST['calculator_name']) : 'Cost Calculator';
        $calculator_data = isset($_POST['calculator_data']) ? $_POST['calculator_data'] : array();
        
        // Validate email
        if (!is_email($email)) {
            error_log('PDF email invalid email address: ' . $email);
            wp_send_json_error(array('message' => 'Invalid email address'));
            return;
        }
        
        // Store lead in database
        $lead_id = $this->store_lead($email, $calculator_id, $calculator_data);
        if (!$lead_id) {
            error_log('Failed to store lead in database');
            // Continue with email sending even if lead storage fails
        } else {
            error_log('Lead stored successfully with ID: ' . $lead_id);
        }
        
        // Check if this is a direct download request
        $is_direct_download = isset($_POST['download_direct']) && $_POST['download_direct'] === 'true';
        
        // Generate PDF content
        $pdf_content = $this->generate_pdf($calculator_name, $calculator_data);
        if (!$pdf_content) {
            error_log('PDF content is empty');
            wp_send_json_error(array('message' => 'Failed to generate PDF content'));
            return;
        }
        
        // For direct download, save the PDF to a temporary file and return the URL
        if ($is_direct_download) {
            $upload_dir = wp_upload_dir();
            $pdf_dir = $upload_dir['basedir'] . '/cost-calculator-pdfs';
            
            // Create directory if it doesn't exist
            if (!file_exists($pdf_dir)) {
                wp_mkdir_p($pdf_dir);
                
                // Create .htaccess to protect the directory
                file_put_contents($pdf_dir . '/.htaccess', 'deny from all');
                
                // Create index.php to prevent directory listing
                file_put_contents($pdf_dir . '/index.php', '<?php // Silence is golden');
            }
            
            // Create a unique filename
            $pdf_name = 'calculator-results-' . $calculator_id . '-' . time() . '.pdf';
            $pdf_path = $pdf_dir . '/' . $pdf_name;
            
            // Save PDF content to file
            file_put_contents($pdf_path, $pdf_content);
            
            // Create a temporary download URL with a nonce for security
            $nonce = wp_create_nonce('download_pdf_' . $pdf_name);
            $download_url = admin_url('admin-ajax.php?action=rgcc_download_pdf&file=' . $pdf_name . '&nonce=' . $nonce);
            
            // Return success with download URL
            wp_send_json_success(array(
                'message' => 'PDF generated successfully',
                'pdf_url' => $download_url,
                'pdf_name' => $pdf_name
            ));
            return;
        }
        
        // If not a direct download, send via email
        try {
            // Set up email
            $to = $email;
            $subject = sprintf(__('Your %s Results', 'cost-calculator'), $calculator_name);
            
            // Email headers
            $headers = array(
                'Content-Type: text/html; charset=UTF-8',
                'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>',
            );
            
            // Create email body
            $body = '<div style="font-family: Arial, sans-serif; line-height: 1.5; max-width: 600px; margin: 0 auto;">';
            $body .= '<h2 style="color: #333;">' . sprintf(__('Your %s Results', 'cost-calculator'), $calculator_name) . '</h2>';
            $body .= '<p>' . __('Thank you for using our calculator. Your results are attached as a PDF.', 'cost-calculator') . '</p>';
            $body .= '<p>' . __('If you have any questions, please feel free to contact us.', 'cost-calculator') . '</p>';
            $body .= '<p style="margin-top: 30px; font-size: 12px; color: #777;">';
            $body .= __('This email was sent from', 'cost-calculator') . ' ' . get_bloginfo('name') . ' (' . site_url() . ')';
            $body .= '</p>';
            $body .= '</div>';
            
            // Create attachments
            $attachments = array();
            $upload_dir = wp_upload_dir();
            $pdf_dir = $upload_dir['basedir'] . '/cost-calculator-pdfs';
            
            // Create directory if it doesn't exist
            if (!file_exists($pdf_dir)) {
                wp_mkdir_p($pdf_dir);
                
                // Create .htaccess to protect the directory
                file_put_contents($pdf_dir . '/.htaccess', 'deny from all');
            }
            
            // Create temporary file for attachment
            $pdf_name = 'calculator-results-' . date('Y-m-d') . '.pdf';
            $temp_pdf_path = $pdf_dir . '/' . $pdf_name;
            file_put_contents($temp_pdf_path, $pdf_content);
            $attachments[] = $temp_pdf_path;
            
            // Send email
            $result = wp_mail($to, $subject, $body, $headers, $attachments);
            
            // Log result
            error_log('PDF email send attempt to ' . $email . ': ' . ($result ? 'Success' : 'Failed'));
            
            // Clean up temporary file
            if (file_exists($temp_pdf_path)) {
                unlink($temp_pdf_path);
            }
            
            if ($result) {
                wp_send_json_success(array('message' => sprintf(__('PDF sent to %s', 'cost-calculator'), $email)));
            } else {
                wp_send_json_error(array('message' => __('Failed to send email. Please check your WordPress mail settings.', 'cost-calculator')));
            }
        } catch (Exception $e) {
            error_log('PDF email exception: ' . $e->getMessage());
            wp_send_json_error(array('message' => 'Error: ' . $e->getMessage()));
        }
    }
    
    /**
     * Handle PDF download requests
     */
    public function ajax_download_pdf() {
        // Log the request
        error_log('PDF download request received: ' . print_r($_GET, true));
        
        // Verify nonce and file exist
        if (!isset($_GET['nonce'])) {
            error_log('PDF download missing nonce');
            wp_die('Security token is missing');
            return;
        }
        
        if (!isset($_GET['file'])) {
            error_log('PDF download missing file parameter');
            wp_die('File parameter is missing');
            return;
        }
        
        $file = sanitize_file_name($_GET['file']);
        $nonce = sanitize_text_field($_GET['nonce']);
        
        error_log('PDF download checking nonce for file: ' . $file);
        $is_valid_nonce = wp_verify_nonce($nonce, 'download_pdf_' . $file);
        error_log('Nonce verification result: ' . ($is_valid_nonce ? 'Success' : 'Failed') . ' for nonce: ' . $nonce);
        
        if (!$is_valid_nonce) {
            error_log('PDF download nonce verification failed. Provided nonce: ' . $nonce);
            wp_die('Security check failed. Please try downloading again.');
            return;
        }
        
        $upload_dir = wp_upload_dir();
        $pdf_dir = $upload_dir['basedir'] . '/cost-calculator-pdfs';
        $file_path = $pdf_dir . '/' . $file;
        
        if (!file_exists($file_path)) {
            wp_die('File not found');
        }
        
        // Set headers for download
        header('Content-Description: File Transfer');
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($file_path));
        
        // Clear output buffer
        ob_clean();
        flush();
        
        // Read file and output
        readfile($file_path);
        
        // Delete the file after download
        unlink($file_path);
        
        exit;
    }
    
    /**
     * Generate a PDF from calculator data
     * 
     * @param string $calculator_name The name of the calculator
     * @param array $calculator_data Calculator data to include in the PDF
     * @return string|false PDF content as string or false on failure
     */
    public function generate_pdf($calculator_name, $calculator_data) {
        // Log the data we received
        error_log('Generating PDF for calculator: ' . $calculator_name);
        error_log('Calculator data keys: ' . print_r(array_keys($calculator_data), true));
        
        // Simple PDF generation using PHP
        $html = '<html><head><title>' . $calculator_name . ' Results</title>';
        $html .= '<style>
            body { font-family: Arial, sans-serif; margin: 0; padding: 20px; color: #333; }
            h1 { color: #2c3e50; border-bottom: 1px solid #eee; padding-bottom: 10px; }
            h2 { color: #3498db; margin-top: 30px; border-bottom: 1px solid #eee; padding-bottom: 8px; }
            table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            table, th, td { border: 1px solid #ddd; }
            th, td { padding: 12px; text-align: left; }
            th { background-color: #f8f9fa; }
            .summary { margin-top: 30px; background: #f8f9fa; padding: 15px; border-radius: 5px; }
            .total-row { font-weight: bold; background-color: #f2f2f2; }
            .footer { margin-top: 50px; font-size: 12px; color: #777; text-align: center; }
        </style></head><body>';
        
        // Add header
        $html .= '<h1>' . $calculator_name . ' Results</h1>';
        
        // Date and time
        $html .= '<p>Generated on: ' . date('F j, Y, g:i a') . '</p>';
        
        // Prepare formatter for currency values
        $currency = get_option('cost_calculator_currency', '$');
        $currency_position = get_option('cost_calculator_currency_position', 'before');
        $decimal_places = get_option('cost_calculator_decimal_places', 2);
        $thousand_separator = get_option('cost_calculator_thousand_separator', ',');
        $decimal_separator = get_option('cost_calculator_decimal_separator', '.');
        
        // Helper function to format values
        $format_value = function($value) use ($currency, $currency_position, $decimal_places, $thousand_separator, $decimal_separator) {
            if (is_numeric($value)) {
                $formatted_value = number_format($value, $decimal_places, $decimal_separator, $thousand_separator);
                
                if ($currency_position === 'before') {
                    return $currency . $formatted_value;
                } else {
                    return $formatted_value . $currency;
                }
            }
            return $value;
        };
        
        // Input Fields Section
        $html .= '<h2>Input Fields</h2>';
        if (!empty($calculator_data) && is_array($calculator_data)) {
            $html .= '<table>';
            $html .= '<tr><th>Field</th><th>Value</th></tr>';
            
            $field_regex = '/^field_\d+$/'; // Pattern to identify field_X keys
            $formula_regex = '/formula_\d+$/'; // Pattern to identify formula_X keys
            
            // First, show regular fields (not field_X or formula_X)
            foreach ($calculator_data as $key => $value) {
                // Skip technical fields, field_X pattern, formula_X pattern, and totals
                if (in_array($key, ['action', 'nonce', 'calculator_id', 'total', 'totalAmount']) ||
                    preg_match($field_regex, $key) || 
                    preg_match($formula_regex, $key)) {
                    continue;
                }
                
                // Format field label
                $label = ucwords(str_replace(['_', '-'], ' ', $key));
                
                // Format value
                $display_value = $format_value($value);
                
                $html .= '<tr><td>' . $label . '</td><td>' . $display_value . '</td></tr>';
            }
            
            $html .= '</table>';
        } else {
            $html .= '<p>No input field data available.</p>';
        }
        
        // Results Section
        $html .= '<h2>Calculation Results</h2>';
        if (!empty($calculator_data) && is_array($calculator_data)) {
            $html .= '<table>';
            $html .= '<tr><th>Item</th><th>Result</th></tr>';
            
            $formula_regex = '/formula_\d+$/'; // Pattern to identify formula_X keys
            $has_formulas = false;
            
            // Show formula results
            foreach ($calculator_data as $key => $value) {
                if (preg_match($formula_regex, $key)) {
                    $has_formulas = true;
                    // Try to get the formula name from a matching key without the _formula_ prefix
                    $formula_name = $key;
                    foreach ($calculator_data as $label_key => $label_value) {
                        if (strpos($key, $label_key) === 0 && $label_key !== $key) {
                            $formula_name = ucwords(str_replace(['_', '-'], ' ', $label_key));
                            break;
                        }
                    }
                    
                    $display_value = $format_value($value);
                    $html .= '<tr><td>' . $formula_name . '</td><td>' . $display_value . '</td></tr>';
                }
            }
            
            // If no formulas were found, show a message
            if (!$has_formulas) {
                $html .= '<tr><td colspan="2">No formula results available.</td></tr>';
            }
            
            // Show total as the last row with special styling
            if (isset($calculator_data['total']) || isset($calculator_data['totalAmount'])) {
                $total_value = isset($calculator_data['total']) ? $calculator_data['total'] : $calculator_data['totalAmount'];
                $formatted_total = $format_value($total_value);
                $html .= '<tr class="total-row"><td>Total</td><td>' . $formatted_total . '</td></tr>';
            }
            
            $html .= '</table>';
        } else {
            $html .= '<p>No calculation results available.</p>';
        }
        
        // Footer
        $html .= '<div class="footer">';
        $html .= '<p>This document was generated by ' . get_bloginfo('name') . '.</p>';
        $html .= '<p>' . site_url() . '</p>';
        $html .= '</div>';
        
        $html .= '</body></html>';
        
        // Use mPDF if available
        if (class_exists('\\Mpdf\\Mpdf')) {
            try {
                $mpdf = new \Mpdf\Mpdf([
                    'margin_left' => 20,
                    'margin_right' => 20,
                    'margin_top' => 20,
                    'margin_bottom' => 20,
                ]);
                $mpdf->SetTitle($calculator_name . ' Results');
                $mpdf->WriteHTML($html);
                return $mpdf->Output('', 'S');
            } catch (Exception $e) {
                error_log('mPDF generation failed: ' . $e->getMessage());
                // Fall back to simple PDF generation
            }
        }
        
        // Use TCPDF if available (and mPDF is not)
        if (class_exists('TCPDF')) {
            try {
                require_once(ABSPATH . 'wp-admin/includes/file.php');
                
                $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8');
                $pdf->SetTitle($calculator_name . ' Results');
                $pdf->SetAuthor(get_bloginfo('name'));
                $pdf->SetMargins(20, 20, 20);
                $pdf->AddPage();
                $pdf->writeHTML($html);
                return $pdf->Output('', 'S');
            } catch (Exception $e) {
                error_log('TCPDF generation failed: ' . $e->getMessage());
                // Fall back to simple PDF generation below
            }
        }
        
        // If no PDF library is available, use a simple HTML to PDF conversion
        try {
            // Create a temporary HTML file
            $upload_dir = wp_upload_dir();
            $temp_dir = $upload_dir['basedir'] . '/cost-calculator-temp';
            
            if (!file_exists($temp_dir)) {
                wp_mkdir_p($temp_dir);
                // Protect directory
                file_put_contents($temp_dir . '/.htaccess', 'deny from all');
            }
            
            $temp_html_file = $temp_dir . '/temp-' . time() . '.html';
            $temp_pdf_file = $temp_dir . '/temp-' . time() . '.pdf';
            
            // Write HTML to temp file
            file_put_contents($temp_html_file, $html);
            
            // Try to use wkhtmltopdf if available
            $wk_command = 'wkhtmltopdf ' . escapeshellarg($temp_html_file) . ' ' . escapeshellarg($temp_pdf_file) . ' 2>&1';
            
            @exec($wk_command, $output, $return_var);
            
            if ($return_var === 0 && file_exists($temp_pdf_file)) {
                $pdf_content = file_get_contents($temp_pdf_file);
                
                // Clean up temp files
                @unlink($temp_html_file);
                @unlink($temp_pdf_file);
                
                return $pdf_content;
            }
            
            // If wkhtmltopdf fails, try other methods or return the HTML as text
            // Clean up temp file
            @unlink($temp_html_file);
            
            // As a last resort, return the HTML content with PDF headers
            error_log('No PDF generation methods available, returning HTML with PDF headers');
            return $html;
            
        } catch (Exception $e) {
            error_log('Simple PDF generation failed: ' . $e->getMessage());
            return false;
        }
    }
}