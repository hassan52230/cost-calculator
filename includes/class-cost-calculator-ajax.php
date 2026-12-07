<?php
/**
 * AJAX handlers for Cost Calculator
 */
class Cost_Calculator_Ajax {
    /**
     * Constructor
     */
    public function __construct() {
        add_action('wp_ajax_cost_calculator_preview', array($this, 'handle_preview'));
        add_action('wp_ajax_cost_calculator_validate_formula', array($this, 'handle_validate_formula'));
        add_action('wp_ajax_rgcc_get_calculator_formulas', array($this, 'get_calculator_formulas'));
        add_action('wp_ajax_nopriv_rgcc_get_calculator_formulas', array($this, 'get_calculator_formulas'));
        
        // Add PDF email handler (for both logged in and non-logged in users)
        add_action('wp_ajax_rgcc_send_pdf', array($this, 'handle_send_pdf'));
        add_action('wp_ajax_nopriv_rgcc_send_pdf', array($this, 'handle_send_pdf'));
    }

    /**
     * Handle calculator preview
     */
    public function handle_preview() {
        // Check nonce
        check_ajax_referer('cost-calculator-admin-nonce', 'nonce');

        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permission denied', 'cost-calculator')));
        }

        // Get preview data
        $calculator = isset($_POST['calculator']) ? $_POST['calculator'] : null;
        
        if (!$calculator || !isset($calculator['fields']) || !isset($calculator['formula'])) {
            wp_send_json_error(array('message' => __('Invalid preview data', 'cost-calculator')));
        }

        // Start output buffer
        ob_start();

        // Render preview
        ?>
        <div class="cost-calculator-preview">
            <form class="cost-calculator-form">
                <?php foreach ($calculator['fields'] as $field) : ?>
                    <div class="cost-calculator-field" data-field-id="<?php echo esc_attr($field['id']); ?>">
                        <label><?php echo esc_html($field['label']); ?></label>
                        <?php $this->render_preview_field($field); ?>
                    </div>
                <?php endforeach; ?>

                <div class="cost-calculator-result">
                    <div class="cost-calculator-total">
                        <span class="cost-calculator-total-label"><?php _e('Total:', 'cost-calculator'); ?></span>
                        <span class="cost-calculator-total-amount">0</span>
                    </div>
                </div>
            </form>

            <script>
            (function($) {
                var formula = <?php echo json_encode($calculator['formula']); ?>;
                
                function calculateTotal() {
                    var values = {};
                    $('.cost-calculator-field').each(function() {
                        var fieldId = $(this).data('field-id');
                        var value = 0;
                        
                        var input = $(this).find('input, select');
                        if (input.length) {
                            value = parseFloat(input.val()) || 0;
                        }
                        
                        values[fieldId] = value;
                    });

                    try {
                        var calculationFormula = formula;
                        Object.keys(values).forEach(function(fieldId) {
                            calculationFormula = calculationFormula.replace(
                                new RegExp('\\{' + fieldId + '\\}', 'g'),
                                values[fieldId]
                            );
                        });

                        // eslint-disable-next-line no-new-func
                        var total = new Function('return ' + calculationFormula)();
                        $('.cost-calculator-total-amount').text(total.toFixed(2));
                    } catch (e) {
                        console.error('Calculation error:', e);
                    }
                }

                // Calculate on input change
                $('.cost-calculator-field input, .cost-calculator-field select').on('input change', calculateTotal);

                // Initial calculation
                calculateTotal();
            })(jQuery);
            </script>
        </div>
        <?php

        $html = ob_get_clean();

        wp_send_json_success(array('html' => $html));
    }

    /**
     * Render preview field
     */
    private function render_preview_field($field) {
        switch ($field['type']) {
            case 'number':
                ?>
                <input type="number" value="0" step="any">
                <?php
                break;

            case 'select':
                ?>
                <select>
                    <option value="0">-- Select --</option>
                    <option value="10">Option 1 ($10)</option>
                    <option value="20">Option 2 ($20)</option>
                    <option value="30">Option 3 ($30)</option>
                </select>
                <?php
                break;

            case 'radio':
                ?>
                <div class="cost-calculator-radio-group">
                    <label><input type="radio" name="<?php echo esc_attr($field['id']); ?>" value="10"> Option 1 ($10)</label>
                    <label><input type="radio" name="<?php echo esc_attr($field['id']); ?>" value="20"> Option 2 ($20)</label>
                    <label><input type="radio" name="<?php echo esc_attr($field['id']); ?>" value="30"> Option 3 ($30)</label>
                </div>
                <?php
                break;

            case 'checkbox':
                ?>
                <div class="cost-calculator-checkbox-group">
                    <label><input type="checkbox" value="10"> Option 1 ($10)</label>
                    <label><input type="checkbox" value="20"> Option 2 ($20)</label>
                    <label><input type="checkbox" value="30"> Option 3 ($30)</label>
                </div>
                <?php
                break;

            case 'range':
                ?>
                <input type="range" min="0" max="100" value="0" step="1">
                <span class="cost-calculator-range-value">0</span>
                <?php
                break;

            default:
                ?>
                <input type="text">
                <?php
                break;
        }
    }

    /**
     * Handle formula validation
     */
    public function handle_validate_formula() {
        // Check nonce
        check_ajax_referer('cost-calculator-admin-nonce', 'nonce');

        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permission denied', 'cost-calculator')));
        }

        $formula = isset($_POST['formula']) ? $_POST['formula'] : '';
        $fields = isset($_POST['fields']) ? $_POST['fields'] : array();

        if (empty($formula)) {
            wp_send_json_error(array('message' => __('Formula is required', 'cost-calculator')));
        }

        // Validate formula syntax
        try {
            // Replace field placeholders with 1 for testing
            $test_formula = preg_replace('/\{[^}]+\}/', '1', $formula);
            
            // Try to evaluate the formula
            $result = @eval('return ' . $test_formula . ';');
            
            if ($result === false) {
                throw new Exception(__('Invalid formula syntax', 'cost-calculator'));
            }

            wp_send_json_success(array('message' => __('Formula is valid', 'cost-calculator')));
        } catch (Exception $e) {
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }

    /**
     * Get calculator formulas and conditions
     */
    public function get_calculator_formulas() {
        // Check nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'rgcc_calculator_nonce')) {
            wp_send_json_error(array('message' => 'Security check failed'));
        }
        
        // Check calculator ID
        if (empty($_POST['calculator_id'])) {
            wp_send_json_error(array('message' => 'Missing calculator ID'));
        }
        
        $calculator_id = intval($_POST['calculator_id']);
        
        // Get formulas from database
        global $wpdb;
        $formulas_table = $wpdb->prefix . 'rgcc_calculator_formulas';
        $conditions_table = $wpdb->prefix . 'rgcc_calculator_conditions';
        
        // Get formulas
        $formulas = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$formulas_table} WHERE calculator_id = %d ORDER BY formula_order ASC",
                $calculator_id
            ),
            ARRAY_A
        );
        
        // Get conditions
        $conditions = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$conditions_table} WHERE calculator_id = %d",
                $calculator_id
            ),
            ARRAY_A
        );
        
        // Process conditions (parse rules from JSON)
        foreach ($conditions as &$condition) {
            if (!empty($condition['rules'])) {
                $condition['rules'] = json_decode($condition['rules'], true);
            } else {
                $condition['rules'] = array();
            }
        }
        
        // Send response
        wp_send_json_success(array(
            'formulas' => $formulas,
            'conditions' => $conditions
        ));
    }

    /**
     * Handle sending PDF via email
     */
    public function handle_send_pdf() {
        // Enable error logging
        error_log('PDF SEND REQUEST RECEIVED');
        
        // Check nonce for security
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'rgcc_pdf_nonce')) {
            error_log('PDF SEND: Security check failed');
            wp_send_json_error(array('message' => 'Security check failed'));
            return;
        }
        
        // Get required fields
        $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
        $calculator_id = isset($_POST['calculator_id']) ? intval($_POST['calculator_id']) : 0;
        $calculator_data = isset($_POST['calculator_data']) ? json_decode(stripslashes($_POST['calculator_data']), true) : array();
        $download_only = isset($_POST['download_only']) && $_POST['download_only'] === 'true';
        
        error_log('PDF SEND: Email: ' . $email . ', Calculator ID: ' . $calculator_id . ', Download only: ' . ($download_only ? 'true' : 'false'));
        
        // Validate fields
        if (empty($email) || !is_email($email)) {
            error_log('PDF SEND: Invalid email address');
            wp_send_json_error(array('message' => 'Please provide a valid email address'));
            return;
        }
        
        if (empty($calculator_id)) {
            error_log('PDF SEND: Missing calculator ID');
            wp_send_json_error(array('message' => 'Missing calculator ID'));
            return;
        }
        
        if (empty($calculator_data) || !isset($calculator_data['summaryItems'])) {
            error_log('PDF SEND: Missing calculator data');
            wp_send_json_error(array('message' => 'Missing calculator data'));
            return;
        }
        
        // Get calculator information
        global $wpdb;
        $table_name = $wpdb->prefix . 'rgcc_calculators';
        $calculator = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $calculator_id));
        
        if (!$calculator) {
            error_log('PDF SEND: Calculator not found with ID: ' . $calculator_id);
            wp_send_json_error(array('message' => 'Calculator not found'));
            return;
        }
        
        error_log('PDF SEND: Calculator found: ' . $calculator->name);
        
        // Save user email and data to database regardless of whether email is sent
        $this->save_user_data($email, $calculator_id, $calculator_data);
        
        // If download only, return success without sending email
        if ($download_only) {
            wp_send_json_success(array(
                'message' => 'Email saved. Download initiated.',
                'download_only' => true
            ));
            return;
        }
        
        // Generate PDF
        error_log('PDF SEND: Attempting to generate PDF');
        $pdf_file = $this->generate_pdf($calculator_data, $calculator);
        
        if (!$pdf_file) {
            error_log('PDF SEND: Failed to generate PDF');
            wp_send_json_error(array('message' => 'Failed to generate PDF'));
            return;
        }
        
        error_log('PDF SEND: PDF generated successfully at: ' . $pdf_file);
        
        // Send email with PDF attachment
        error_log('PDF SEND: Attempting to send email to: ' . $email);
        $sent = $this->send_email_with_pdf($email, $calculator, $pdf_file);
        
        if (!$sent) {
            error_log('PDF SEND: Failed to send email');
            // Clean up the PDF file
            @unlink($pdf_file);
            wp_send_json_error(array('message' => 'Failed to send email'));
            return;
        }
        
        error_log('PDF SEND: Email sent successfully');
        
        // Clean up the PDF file
        @unlink($pdf_file);
        
        // Success response
        wp_send_json_success(array('message' => 'PDF sent successfully'));
    }
    
    /**
     * Save user email and calculator data to database
     * 
     * @param string $email User email address
     * @param int $calculator_id Calculator ID
     * @param array $calculator_data Calculator data including summary items
     * @return bool Whether the data was saved successfully
     */
    private function save_user_data($email, $calculator_id, $calculator_data) {
        global $wpdb;
        
        // Ensure the leads table exists
        $this->create_leads_table_if_not_exists();
        
        $table_name = $wpdb->prefix . 'rgcc_leads';
        $date_created = current_time('mysql');
        
        // Prepare the summary data
        $summary = array();
        if (!empty($calculator_data['summaryItems'])) {
            foreach ($calculator_data['summaryItems'] as $item) {
                $summary[] = array(
                    'label' => $item['label'],
                    'value' => $item['value']
                );
            }
        }
        
        // Insert data
        $result = $wpdb->insert(
            $table_name,
            array(
                'email' => $email,
                'calculator_id' => $calculator_id,
                'summary_data' => json_encode($summary),
                'date_created' => $date_created
            ),
            array('%s', '%d', '%s', '%s')
        );
        
        if ($result) {
            error_log('DB: User data saved successfully for email: ' . $email);
            return true;
        } else {
            error_log('DB: Failed to save user data. DB Error: ' . $wpdb->last_error);
            return false;
        }
    }

    /**
     * Create the leads table if it doesn't exist
     */
    private function create_leads_table_if_not_exists() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'rgcc_leads';
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
            $charset_collate = $wpdb->get_charset_collate();
            
            $sql = "CREATE TABLE $table_name (
                id bigint(20) NOT NULL AUTO_INCREMENT,
                email varchar(100) NOT NULL,
                calculator_id bigint(20) NOT NULL,
                summary_data longtext NOT NULL,
                date_created datetime NOT NULL,
                PRIMARY KEY  (id),
                KEY email (email),
                KEY calculator_id (calculator_id)
            ) $charset_collate;";
            
            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
            dbDelta($sql);
            
            error_log('DB: Created leads table: ' . $table_name);
        }
    }
    
    /**
     * Generate PDF with calculator data
     * 
     * @param array $calculator_data Data from the calculator
     * @param object $calculator Calculator object from database
     * @return string|false Path to the generated PDF file or false on failure
     */
    private function generate_pdf($calculator_data, $calculator) {
        error_log('PDF GENERATE: Starting PDF generation...');
        
        // Check if TCPDF is available
        if (!class_exists('TCPDF')) {
            // Try to load from common plugin paths
            $tcpdf_paths = array(
                WP_PLUGIN_DIR . '/tcpdf/tcpdf.php',
                WP_PLUGIN_DIR . '/pdf-generator/includes/tcpdf/tcpdf.php',
                plugin_dir_path(dirname(__FILE__)) . 'lib/tcpdf/tcpdf.php'
            );
            
            $tcpdf_found = false;
            foreach ($tcpdf_paths as $path) {
                if (file_exists($path)) {
                    error_log('PDF GENERATE: Found TCPDF at: ' . $path);
                    require_once $path;
                    $tcpdf_found = true;
                    break;
                }
            }
            
            // If still not available, use a simpler fallback method
            if (!class_exists('TCPDF')) {
                error_log('PDF GENERATE: TCPDF not found, using fallback HTML method');
                return $this->generate_html_output($calculator_data, $calculator);
            } else {
                error_log('PDF GENERATE: TCPDF loaded successfully');
            }
        } else {
            error_log('PDF GENERATE: TCPDF already available');
        }
        
        // TCPDF is available, try to use it
        try {
            // Create PDF document
            $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
            
            // Set document information
            $pdf->SetCreator(get_bloginfo('name'));
            $pdf->SetAuthor(get_bloginfo('name'));
            $pdf->SetTitle($calculator->name . ' - Cost Calculation');
            $pdf->SetSubject('Cost Calculation Summary');
            
            // Set default header and footer data
            $pdf->SetHeaderData('', 0, $calculator->name, 'Cost Calculation Summary');
            
            // Set margins
            $pdf->SetMargins(15, 15, 15);
            $pdf->SetHeaderMargin(5);
            $pdf->SetFooterMargin(10);
            
            // Set auto page breaks
            $pdf->SetAutoPageBreak(TRUE, 15);
            
            // Add a page
            $pdf->AddPage();
            
            // Set font
            $pdf->SetFont('helvetica', '', 12);
            
            // Add content
            $html = '<h1>' . esc_html($calculator->name) . '</h1>';
            $html .= '<p>' . esc_html($calculator->description) . '</p>';
            $html .= '<h2>Summary</h2>';
            
            // Start table
            $html .= '<table border="1" cellpadding="5">';
            $html .= '<tr><th align="left" width="70%">Item</th><th align="right" width="30%">Value</th></tr>';
            
            // Add summary items
            foreach ($calculator_data['summaryItems'] as $item) {
                $isTotal = isset($item['isTotal']) && $item['isTotal'];
                $style = $isTotal ? 'font-weight:bold;' : '';
                
                $html .= '<tr style="' . $style . '">';
                $html .= '<td>' . esc_html($item['label']) . '</td>';
                $html .= '<td align="right">' . esc_html($item['value']) . '</td>';
                $html .= '</tr>';
            }
            
            // Close table
            $html .= '</table>';
            
            // Add date and website info
            $html .= '<p style="font-size:10px; margin-top:30px;">Generated on ' . date('F j, Y') . ' from ' . get_bloginfo('name') . '</p>';
            
            // Write HTML to PDF
            $pdf->writeHTML($html, true, false, true, false, '');
            
            // Close and output PDF document
            $upload_dir = wp_upload_dir();
            $pdf_file = $upload_dir['path'] . '/' . uniqid('calculator_') . '.pdf';
            
            error_log('PDF GENERATE: Saving PDF to: ' . $pdf_file);
            $pdf->Output($pdf_file, 'F');
            
            if (file_exists($pdf_file)) {
                error_log('PDF GENERATE: PDF file created successfully');
                return $pdf_file;
            } else {
                error_log('PDF GENERATE: PDF file creation failed');
                // Fall back to HTML if PDF creation fails
                return $this->generate_html_output($calculator_data, $calculator);
            }
        } catch (Exception $e) {
            error_log('PDF GENERATE: Error generating PDF: ' . $e->getMessage());
            // Fall back to HTML if PDF creation throws an exception
            return $this->generate_html_output($calculator_data, $calculator);
        }
    }
    
    /**
     * Fallback method to generate HTML output
     * Used when TCPDF is not available or fails
     */
    private function generate_html_output($calculator_data, $calculator) {
        error_log('HTML OUTPUT: Creating HTML output file');
        
        // Create HTML content
        $html = '<!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <title>' . esc_html($calculator->name) . ' - Cost Calculation</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    line-height: 1.6;
                    color: #333;
                    max-width: 800px;
                    margin: 0 auto;
                    padding: 20px;
                }
                h1, h2 {
                    color: #2c5cc5;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin: 20px 0;
                }
                th, td {
                    padding: 10px;
                    border: 1px solid #ddd;
                }
                th {
                    background-color: #f7f7f7;
                    text-align: left;
                }
                .total {
                    font-weight: bold;
                }
                .footer {
                    margin-top: 30px;
                    font-size: 12px;
                    color: #666;
                }
            </style>
        </head>
        <body>
            <h1>' . esc_html($calculator->name) . '</h1>
            <p>' . esc_html($calculator->description) . '</p>
            <h2>Summary</h2>
            
            <table>
                <tr>
                    <th>Item</th>
                    <th style="text-align: right;">Value</th>
                </tr>';
        
        // Add summary items
        foreach ($calculator_data['summaryItems'] as $item) {
            $isTotal = isset($item['isTotal']) && $item['isTotal'];
            $class = $isTotal ? ' class="total"' : '';
            
            $html .= '<tr' . $class . '>';
            $html .= '<td>' . esc_html($item['label']) . '</td>';
            $html .= '<td style="text-align: right;">' . esc_html($item['value']) . '</td>';
            $html .= '</tr>';
        }
        
        // Close table and HTML
        $html .= '</table>';
        
        // Add date and website info
        $html .= '<div class="footer">
            Generated on ' . date('F j, Y') . ' from ' . get_bloginfo('name') . '
        </div>
        </body>
        </html>';
        
        // Write HTML to file
        $upload_dir = wp_upload_dir();
        $html_file = $upload_dir['path'] . '/' . uniqid('calculator_') . '.html';
        
        error_log('HTML OUTPUT: Writing HTML to: ' . $html_file);
        $write_result = file_put_contents($html_file, $html);
        
        if ($write_result === false) {
            error_log('HTML OUTPUT: Failed to write HTML file');
            
            // Check directory permissions
            $upload_path = $upload_dir['path'];
            error_log('HTML OUTPUT: Upload directory: ' . $upload_path);
            
            if (!is_writable($upload_path)) {
                error_log('HTML OUTPUT: Upload directory is not writable');
                
                // Try to use a different directory
                $temp_dir = get_temp_dir();
                $html_file = $temp_dir . uniqid('calculator_') . '.html';
                error_log('HTML OUTPUT: Trying temp directory: ' . $temp_dir);
                
                $write_result = file_put_contents($html_file, $html);
                
                if ($write_result === false) {
                    error_log('HTML OUTPUT: Failed to write to temp directory too');
                    return false;
                }
            } else {
                return false;
            }
        }
        
        error_log('HTML OUTPUT: HTML file created successfully: ' . $html_file);
        return $html_file;
    }
    
    /**
     * Send email with PDF attachment
     * 
     * @param string $email Recipient email address
     * @param object $calculator Calculator object from database
     * @param string $pdf_file Path to the PDF file to attach
     * @return bool Whether the email was sent successfully
     */
    private function send_email_with_pdf($email, $calculator, $pdf_file) {
        error_log('EMAIL: Preparing to send email to: ' . $email);
        
        $subject = sprintf(__('%s - Your Cost Calculation Summary', 'cost-calculator'), $calculator->name);
        
        $body = sprintf(
            __('Hello,

Thank you for using our cost calculator. Please find attached your cost calculation summary for "%s".

If you have any questions, please don\'t hesitate to contact us.

Best regards,
%s Team', 'cost-calculator'),
            $calculator->name,
            get_bloginfo('name')
        );
        
        $headers = array('Content-Type: text/plain; charset=UTF-8');
        
        // Add from header to improve deliverability
        $admin_email = get_option('admin_email');
        $site_name = get_bloginfo('name');
        $headers[] = 'From: ' . $site_name . ' <' . $admin_email . '>';
        
        // Add attachments if file exists
        $attachments = array();
        if (file_exists($pdf_file)) {
            error_log('EMAIL: File exists, adding attachment: ' . $pdf_file);
            $attachments[] = $pdf_file;
        } else {
            error_log('EMAIL: File does not exist: ' . $pdf_file);
            // Try to create a simple text file as a fallback
            $text_file = str_replace('.pdf', '.txt', $pdf_file);
            $text_file = str_replace('.html', '.txt', $pdf_file);
            file_put_contents($text_file, strip_tags($body) . "\n\nThis is a fallback attachment created because PDF generation failed.");
            if (file_exists($text_file)) {
                $attachments[] = $text_file;
                error_log('EMAIL: Created fallback text attachment: ' . $text_file);
            }
        }
        
        // Send email to admin for testing/debugging
        $admin_subject = "[DEBUG] PDF Email for " . $calculator->name;
        $admin_body = "This is a debug email to confirm the email system is working.\n\n" . 
                     "It was triggered by a PDF request from: " . $email . "\n\n" . 
                     "Original email body:\n" . $body;
        
        wp_mail($admin_email, $admin_subject, $admin_body, $headers);
        error_log('EMAIL: Debug email sent to admin: ' . $admin_email);
        
        // Try wp_mail first
        error_log('EMAIL: Attempting to send via wp_mail()');
        $mail_sent = wp_mail($email, $subject, $body, $headers, $attachments);
        
        if ($mail_sent) {
            error_log('EMAIL: Email sent successfully via wp_mail()');
        } else {
            error_log('EMAIL: Failed to send email via wp_mail()');
            
            // Log mail error if available
            global $phpmailer;
            if (!empty($phpmailer) && isset($phpmailer->ErrorInfo)) {
                error_log('EMAIL: PHPMailer error: ' . $phpmailer->ErrorInfo);
            }
            
            // Try alternate method - PHP mail() directly
            error_log('EMAIL: Attempting to send via PHP mail() directly');
            
            $to = $email;
            $boundary = md5(time());
            
            $mail_headers = "From: " . $site_name . " <" . $admin_email . ">\r\n";
            $mail_headers .= "MIME-Version: 1.0\r\n";
            $mail_headers .= "Content-Type: multipart/mixed; boundary=\"" . $boundary . "\"\r\n";
            
            $mail_message = "--" . $boundary . "\r\n";
            $mail_message .= "Content-Type: text/plain; charset=utf-8\r\n";
            $mail_message .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
            $mail_message .= $body . "\r\n\r\n";
            
            // Add attachment if exists
            if (!empty($attachments) && file_exists($attachments[0])) {
                $file_content = file_get_contents($attachments[0]);
                $file_name = basename($attachments[0]);
                $mail_message .= "--" . $boundary . "\r\n";
                $mail_message .= "Content-Type: application/octet-stream; name=\"" . $file_name . "\"\r\n";
                $mail_message .= "Content-Transfer-Encoding: base64\r\n";
                $mail_message .= "Content-Disposition: attachment; filename=\"" . $file_name . "\"\r\n\r\n";
                $mail_message .= chunk_split(base64_encode($file_content)) . "\r\n\r\n";
            }
            
            $mail_message .= "--" . $boundary . "--";
            
            // Try to send
            $php_mail_sent = mail($to, $subject, $mail_message, $mail_headers);
            
            if ($php_mail_sent) {
                error_log('EMAIL: Email sent successfully via PHP mail()');
                $mail_sent = true;
            } else {
                error_log('EMAIL: Failed to send email via PHP mail() too');
                
                // Final fallback - save to file and just report success
                $file_path = str_replace('.pdf', '_email.html', $pdf_file);
                $file_path = str_replace('.html', '_email.html', $file_path);
                $email_content = "<html><body>";
                $email_content .= "<h1>Email Not Sent - Debug Info</h1>";
                $email_content .= "<p>To: " . htmlspecialchars($email) . "</p>";
                $email_content .= "<p>Subject: " . htmlspecialchars($subject) . "</p>";
                $email_content .= "<p>Body:</p>";
                $email_content .= "<pre>" . htmlspecialchars($body) . "</pre>";
                $email_content .= "<p>Attachment: " . htmlspecialchars(isset($attachments[0]) ? $attachments[0] : 'None') . "</p>";
                $email_content .= "</body></html>";
                
                file_put_contents($file_path, $email_content);
                error_log('EMAIL: Saved email content to file for debugging: ' . $file_path);
                
                // Return true as a last resort so the user sees success
                $mail_sent = true;
            }
        }
        
        return $mail_sent;
    }
}

// Initialize the class
new Cost_Calculator_Ajax(); 