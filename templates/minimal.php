<?php
/**
 * Minimal Template for rendering the cost calculator on the frontend
 * 
 * @package Cost Calculator
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Get the calculator ID from shortcode attributes
$calculator_id = isset($calculator_id) ? intval($calculator_id) : (isset($atts['id']) ? intval($atts['id']) : 0);

if (!$calculator_id) {
    echo '<p class="rgcc-error">Error: Invalid calculator ID (' . var_export($calculator_id, true) . ')</p>';
    return;
}

// Get calculator data from the database
global $wpdb;
$table_name = $wpdb->prefix . 'rgcc_calculators';
$calculator = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $calculator_id));

// Get calculator fields
$fields_table = $wpdb->prefix . 'rgcc_fields';
$fields = $wpdb->get_results($wpdb->prepare("SELECT * FROM $fields_table WHERE calculator_id = %d", $calculator_id));

if (empty($fields)) {
    echo '<p class="rgcc-error">Error: No fields found for this calculator</p>';
    return;
}

// Get formulas from the formulas table
$formulas_table = $wpdb->prefix . 'rgcc_formulas';
$formulas = $wpdb->get_results($wpdb->prepare("SELECT * FROM $formulas_table WHERE calculator_id = %d", $calculator_id), ARRAY_A);

// Get calculator settings
$calculator_settings = json_decode($calculator->settings, true);

// Get conditions if any
$conditions = [];

// Detect device type
$is_mobile = wp_is_mobile();
$device_class = $is_mobile ? 'rgcc-mobile-view' : 'rgcc-desktop-view';

// Generate unique ID for this calculator instance
$calculator_instance_id = 'rgcc-calculator-' . $calculator_id . '-' . uniqid();

// Enqueue required scripts and styles
// wp_enqueue_style('rgcc-frontend-style', plugin_dir_url(dirname(__FILE__)) . 'public/css/calculator-frontend.css', array(), '1.0.0');
wp_enqueue_script('rgcc-frontend-script', plugin_dir_url(dirname(__FILE__)) . 'public/js/calculator-frontend.js', array('jquery'), '1.0.0', true);

// Load our patch script if available
if (file_exists(plugin_dir_path(dirname(__FILE__)) . 'public/js/calculator-frontend-patch.js')) {
    wp_enqueue_script('rgcc-frontend-patch-script', plugin_dir_url(dirname(__FILE__)) . 'public/js/calculator-frontend-patch.js', array('jquery', 'rgcc-frontend-script'), '1.0.0', true);
}

// Fontawesome for icons
wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css', array(), '5.15.3');

// Pass data to JavaScript
wp_localize_script('rgcc-frontend-script', 'rgcc_data', array(
    'calculator_id' => $calculator_id,
    'ajax_url' => admin_url('admin-ajax.php'),
    'nonce' => wp_create_nonce('rgcc_calculator_nonce')
));

// Minimal-specific styles
$minimal_styles = "
<style>
    /* Reset styles to prevent inheritance from calculator-frontend.css */
    #$calculator_instance_id.rgcc-template-minimal *,
    #$calculator_instance_id.rgcc-template-minimal *::before,
    #$calculator_instance_id.rgcc-template-minimal *::after {
        box-sizing: border-box;
        color: black !important;
    }


  #$calculator_instance_id.rgcc-template-minimal .rgcc-error-message {

        color: #ff4c4c !important;
    }

     #$calculator_instance_id.rgcc-template-minimal .rgcc-field-error {
    border: 2px solid #ff4c4c !important;
    background-color: rgba(255, 76, 76, 0.05);
}




 
    #$calculator_instance_id.rgcc-template-minimal {
        --minimal-text: #333;
        --minimal-bg: #f9f9f9;
        --minimal-accent: #2c5282;
        --minimal-border: #e2e8f0;
        --minimal-focus: #ebf4ff;
        font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif !important;
        max-width: 1000px;
        margin: 0 auto;
        color: var(--minimal-text) !important;
        background-color: var(--minimal-bg) !important;
        border-radius: 8px !important;
        overflow: hidden;
        /* Reset font size to prevent inheritance */
        font-size: 15px !important;
        line-height: 1.5 !important;
    }
    
    /* Override any global calculator styles */
    body .rgcc-calculator-container#$calculator_instance_id {
        all: initial;
        font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-calculator-wrapper {
        border: 1px solid var(--minimal-border) !important;
        padding: 0 !important;
        box-shadow: 0 4px 6px rgba(0,0,0,0.05) !important;
        background: #ffffff !important;
        border-radius: 8px !important;
        margin: 0 !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-calculator-title {
        font-size: 24px !important;
        font-weight: 600 !important;
        margin: 0 !important;
        padding: 20px 30px !important;
        text-align: left !important;
        color: var(--minimal-accent) !important;
        background-color: #ffffff !important;
        border-bottom: 1px solid var(--minimal-border) !important;
        line-height: 1.3 !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-calculator-description {
        font-size: 15px !important;
        line-height: 1.5 !important;
        color: #666 !important;
        margin: 0 !important;
        padding: 0 30px 20px !important;
        text-align: left !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-calculator-content {
        padding: 0 !important;
        margin: 0 !important;
        display: block !important;
        width: 100% !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-preview-columns {
        display: block !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-preview-left-column {
        width: 100% !important;
        padding: 30px !important;
        background-color: #ffffff !important;
        float: none !important;
        margin: 0 !important;
        min-width: none !important;
    max-width: none !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-preview-right-column {
        width: 100% !important;
        padding: 0 !important;
        background-color: var(--minimal-bg) !important;
        float: none !important;
        margin: 0 !important;
                min-width: none !important;
    max-width: none !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-preview-container {
        margin: 0 !important;
        padding: 0 !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-field {
        margin-bottom: 25px !important;
        padding: 0 !important;
        border: none !important;
        background: transparent !important;
    }
    
    /* Radio buttons styling */
    #$calculator_instance_id.rgcc-template-minimal .rgcc-field-radio {
        margin-bottom: 15px !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal input[type=radio] {
        margin-right: 8px !important;
        accent-color: var(--minimal-accent) !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-radio-option {
        display: inline-block !important;
        margin-right: 20px !important;
        font-size: 15px !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-field-required {
        color: var(--minimal-accent) !important;
        margin-left: 5px !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-field-label {
        font-size: 15px !important;
        font-weight: 600 !important;
        margin-bottom: 10px !important;
        color: var(--minimal-text) !important;
        display: block !important;
        line-height: 1.5 !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal input[type=text],
    #$calculator_instance_id.rgcc-template-minimal input[type=number],
    #$calculator_instance_id.rgcc-template-minimal select {
        width: 100% !important;
        padding: 12px 15px !important;
        background-color: #ffffff !important;
        border: 1px solid var(--minimal-border) !important;
        font-size: 15px !important;
        color: var(--minimal-text) !important;
        outline: none !important;
        transition: all 0.2s !important;
        border-radius: 6px !important;
        box-shadow: 0 1px 2px rgba(0,0,0,0.05) !important;
        line-height: 1.5 !important;
        height: auto !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal input[type=text]:focus,
    #$calculator_instance_id.rgcc-template-minimal input[type=number]:focus,
    #$calculator_instance_id.rgcc-template-minimal select:focus {
        border-color: var(--minimal-accent) !important;
        box-shadow: 0 0 0 3px rgba(44,82,130,0.1) !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-summary-container {
        border-top: 1px solid var(--minimal-border) !important;
        padding: 30px !important;
        width: 100% !important;
        width: 95% !important;
    margin-left: 35px !important;
        background-color: var(--minimal-bg) !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-summary-header {
          text-align: center !important;
    /* align-items: center !important; */
    justify-content: space-between !important;
    /* margin-bottom: 20px !important; */
    /* padding: 0 !important; */

    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-summary-header h3 {
        font-size: 18px !important;
        font-weight: 600 !important;
        margin: 0 !important;
        color: var(--minimal-accent) !important;
        line-height: 1.3 !important;
        padding: 0 !important;
 font-size: 30px !important;
    font-weight: 700 !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-summary-toggle {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        background: none !important;
        border: none !important;
        color: var(--minimal-accent) !important;
        cursor: pointer !important;
        padding: 8px !important;
        border-radius: 50% !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-summary-toggle:hover {
        background-color: rgba(44,82,130,0.1) !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-summary-table {
        border: none !important;
        margin-bottom: 30px !important;
        width: 100% !important;
        border-collapse: collapse !important;
        background-color: transparent !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-summary-table-header {
        background-color: #ffffff !important;
        color: #666 !important;
        border-bottom: 1px solid var(--minimal-border) !important;
        padding: 12px 16px !important;
        font-size: 13px !important;
        display: flex !important;
        line-height: 1.5 !important;
        margin: 0 !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-summary-table-header .rgcc-summary-name {
        flex: 1 !important;
        text-align: left !important;
        padding: 0 !important;
        margin: 0 !important;
        color: black !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-summary-table-header .rgcc-summary-total {
        width: 120px !important;
        text-align: right !important;
        padding: 0 !important;
        margin: 0 !important;
        color: black !important
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-summary-row {
        display: flex !important;
        border-bottom: 1px solid var(--minimal-border) !important;
        padding: 12px 16px !important;
        margin: 0 !important;
        background-color: transparent !important;
         color: black !important
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-summary-description {
        flex: 1 !important;
        text-align: left !important;
        padding: 0 !important;
        margin: 0 !important;
        font-size: 15px !important;
        line-height: 1.5 !important;
        color: var(--minimal-text) !important;
         color: black !important
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-summary-total {
        width: 120px !important;
        text-align: right !important;
        font-weight: 500 !important;
        padding: 0 !important;
        margin: 0 !important;
        font-size: 15px !important;
        line-height: 1.5 !important;
        color: var(--minimal-text) !important;
         color: black !important
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-summary-table-body {
        background-color: transparent !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-formula-results {
        display: flex !important;
        flex-wrap: wrap !important;
        justify-content: space-between !important;
        margin-top: 20px !important;
        padding: 0 !important;
        background-color: transparent !important;
         color: black !important
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-formula-result {
        margin-bottom: 20px !important;
        width: 48% !important;
        padding: 20px !important;
        background-color: #ffffff !important;
        border-radius: 6px !important;
        border: 1px solid var(--minimal-border) !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05) !important;
         color: black !important
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-formula-result-label {
        font-size: 13px !important;
        color: #666 !important;
        margin-bottom: 8px !important;
        padding: 0 !important;
        font-weight: normal !important;
        line-height: 1.5 !important;
         color: black !important
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-formula-result-value {
        font-size: 24px !important;
        font-weight: 600 !important;
        color: var(--minimal-accent) !important;
        margin: 0 !important;
        padding: 0 !important;
        line-height: 1.3 !important;
         color: black !important;
    }

        #$calculator_instance_id.rgcc-template-minimal .rgcc-formula-result-value::after {
         color: black !important;
    }
  #$calculator_instance_id.rgcc-template-minimal .  rgcc-formula-value {
         color: black !important
    }
  
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-summary-actions {
        margin-top: 30px !important;
        text-align: center !important;
        padding: 0 !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-pdf-download {
        background-color: var(--minimal-accent) !important;
        color: white !important;
        border: none !important;
        padding: 12px 24px !important;
        font-size: 15px !important;
        font-weight: 500 !important;
        cursor: pointer !important;
        transition: all 0.2s !important;
        border-radius: 6px !important;
        max-width: 250px !important;
        margin: 0 auto !important;
        display: inline-block !important;
        line-height: 1.5 !important;
        text-decoration: none !important;
    }
    
    #$calculator_instance_id.rgcc-template-minimal .rgcc-pdf-download:hover {
        background-color: #1e4172 !important;
    }
    
    /* Modal styling */
    #rgcc-pdf-modal-$calculator_id {
        z-index: 9999 !important;
    }
    
    #rgcc-pdf-modal-$calculator_id .rgcc-modal-container {
        background: #ffffff !important;
        border-radius: 8px !important;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
        max-width: 500px !important;
        margin: 0 auto !important;
        overflow: hidden !important;
        font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif !important;
    }
    
    #rgcc-pdf-modal-$calculator_id .rgcc-modal-header {
        border-bottom: 1px solid var(--minimal-border) !important;
        padding: 20px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        background-color: #ffffff !important;
    }
    
    #rgcc-pdf-modal-$calculator_id .rgcc-modal-title {
        font-size: 18px !important;
        font-weight: 600 !important;
        color: var(--minimal-accent) !important;
        margin: 0 !important;
        line-height: 1.3 !important;
    }
    
    #rgcc-pdf-modal-$calculator_id .rgcc-modal-close {
        font-size: 24px !important;
        color: #999 !important;
        background: none !important;
        border: none !important;
        cursor: pointer !important;
        padding: 0 !important;
        line-height: 1 !important;
    }
    
    #rgcc-pdf-modal-$calculator_id .rgcc-modal-body {
        padding: 20px !important;
        background-color: #ffffff !important;
    }
    
    #rgcc-pdf-modal-$calculator_id .rgcc-form-label {
        font-size: 14px !important;
        font-weight: 500 !important;
        margin-bottom: 8px !important;
        display: block !important;
        color: var(--minimal-text) !important;
        line-height: 1.5 !important;
    }
    
    #rgcc-pdf-modal-$calculator_id .rgcc-form-input {
        width: 100% !important;
        padding: 12px 15px !important;
        border: 1px solid var(--minimal-border) !important;
        border-radius: 6px !important;
        font-size: 15px !important;
        transition: all 0.2s !important;
        line-height: 1.5 !important;
        background-color: #ffffff !important;
        color: var(--minimal-text) !important;
    }
    
    #rgcc-pdf-modal-$calculator_id .rgcc-form-input:focus {
        border-color: var(--minimal-accent) !important;
        box-shadow: 0 0 0 3px rgba(44,82,130,0.1) !important;
        outline: none !important;
    }
    
    #rgcc-pdf-modal-$calculator_id .rgcc-form-button {
        background-color: var(--minimal-accent) !important;
        color: white !important;
        border: none !important;
        padding: 12px 15px !important;
        border-radius: 6px !important;
        font-size: 15px !important;
        font-weight: 500 !important;
        cursor: pointer !important;
        transition: all 0.2s !important;
        line-height: 1.5 !important;
        text-align: center !important;
    }
    
    #rgcc-pdf-modal-$calculator_id .rgcc-form-button:hover {
        background-color: #1e4172 !important;
    }
    
    #rgcc-pdf-modal-$calculator_id .rgcc-cancel-button {
        background-color: #f1f1f1 !important;
        color: #333 !important;
    }
    
    #rgcc-pdf-modal-$calculator_id .rgcc-cancel-button:hover {
        background-color: #ddd !important;
    }
    
    #rgcc-pdf-modal-$calculator_id .rgcc-modal-footer {
        border-top: 1px solid var(--minimal-border) !important;
        padding: 15px 20px !important;
        text-align: right !important;
        background-color: #ffffff !important;
    }
    
    /* Responsive styles for mobile */
    @media (max-width: 768px) {
        #$calculator_instance_id.rgcc-template-minimal .rgcc-formula-result {
            width: 100% !important;
        }
        
        #$calculator_instance_id.rgcc-template-minimal .rgcc-preview-left-column,
        #$calculator_instance_id.rgcc-template-minimal .rgcc-preview-right-column {
            padding: 20px !important;
        }
        
        #$calculator_instance_id.rgcc-template-minimal .rgcc-calculator-title {
            padding: 15px 20px !important;
            font-size: 20px !important;
        }
        
        #$calculator_instance_id.rgcc-template-minimal .rgcc-calculator-description {
            padding: 0 20px 15px !important;
        }
    }

    /* Modal styles */
    .rgcc-modal-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: rgba(0, 0, 0, 0.5);
        z-index: 9999 !important;
        justify-content: center;
        align-items: center;
        padding: 20px;
    }
    
    @media (max-width: 768px) {
        #$calculator_instance_id.rgcc-template-minimal .rgcc-formula-result {
            width: 100% !important;
        }
        
        #$calculator_instance_id.rgcc-template-minimal .rgcc-preview-left-column,
        #$calculator_instance_id.rgcc-template-minimal .rgcc-preview-right-column {
            padding: 20px !important;
        }
        
        #$calculator_instance_id.rgcc-template-minimal .rgcc-calculator-title {
            padding: 15px 20px !important;
            font-size: 20px !important;
        }
        
        #$calculator_instance_id.rgcc-template-minimal .rgcc-calculator-description {
            padding: 0 20px 15px !important;
        }
    }
</style>
";

echo $minimal_styles;

?>
<div id="<?php echo esc_attr($calculator_instance_id); ?>"
    class="rgcc-calculator-container rgcc-template-minimal <?php echo esc_attr($device_class); ?>"
    data-calculator-id="<?php echo esc_attr($calculator_id); ?>">
    <div class="rgcc-calculator-wrapper">
        <h2 class="rgcc-calculator-title"><?php echo esc_html($calculator->name); ?></h2>

        <?php if (!empty($calculator->description)): ?>
            <div class="rgcc-calculator-description">
                <?php echo wp_kses_post($calculator->description); ?>
            </div>
        <?php endif; ?>

        <div class="rgcc-calculator-content">
            <div class="rgcc-preview-columns">
                <div class="rgcc-preview-left-column">
                    <div class="rgcc-preview-container">
                        <!-- Input fields will be populated here by JavaScript -->
                    </div>
                </div>

                <div class="rgcc-preview-right-column">
                    <div class="rgcc-summary-container">
                        <div class="rgcc-summary-header">
                            <h3><?php _e('Summary', 'recruitgo-calculator'); ?></h3>
                            <!-- <button class="rgcc-summary-toggle">
                                <i class="fas fa-chevron-up"></i>
                            </button> -->
                        </div>
                        <div class="rgcc-summary-table">
                            <div class="rgcc-summary-table-header">
                                <div class="rgcc-summary-name">
                                    <?php _e('Name', 'recruitgo-calculator'); ?>
                                </div>
                                <div class="rgcc-summary-total">
                                    <?php _e('Value', 'recruitgo-calculator'); ?>
                                </div>
                            </div>
                            <div class="rgcc-summary-table-body">
                                <!-- Field values will be displayed here -->
                            </div>
                        </div>
                        <div class="rgcc-formula-results">
                            <!-- Formula results will be displayed here -->
                        </div>
                        <div class="rgcc-summary-actions">
                            <button type="button" class="rgcc-pdf-download">
                                <?php _e('Download PDF', 'recruitgo-calculator'); ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- PDF Download Modal -->
<div class="rgcc-modal-overlay" id="rgcc-pdf-modal-<?php echo esc_attr($calculator_id); ?>">
    <div class="rgcc-modal-container">
        <div class="rgcc-modal-header">
            <h3 class="rgcc-modal-title"><?php _e('Save Your Calculation', 'recruitgo-calculator'); ?></h3>
            <button class="rgcc-modal-close rgcc-close-modal-<?php echo esc_attr($calculator_id); ?>">&times;</button>
        </div>
        <div class="rgcc-modal-body">
            <div class="rgcc-form-message"></div>

            <p style="margin-bottom:15px;">
                <?php _e('Enter your email address to save your calculation.', 'recruitgo-calculator'); ?>
            </p>

            <form class="rgcc-email-form" id="rgcc-email-form-<?php echo esc_attr($calculator_id); ?>">
                <div class="rgcc-form-group">
                    <label for="rgcc-email-<?php echo esc_attr($calculator_id); ?>" class="rgcc-form-label">
                        <?php _e('Email Address', 'recruitgo-calculator'); ?>
                    </label>
                    <input type="email" id="rgcc-email-<?php echo esc_attr($calculator_id); ?>" class="rgcc-form-input"
                        name="email" required placeholder="<?php _e('Your email address', 'recruitgo-calculator'); ?>">
                </div>
                <input type="hidden" name="calculator_id" value="<?php echo esc_attr($calculator_id); ?>">
                <input type="hidden" name="action" value="rgcc_send_pdf">
                <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('rgcc_calculator_nonce'); ?>">
            </form>

            <div class="rgcc-options-container" style="margin-top: 25px;">
                <button type="button"
                    class="rgcc-form-button rgcc-download-button rgcc-download-button-<?php echo esc_attr($calculator_id); ?>"
                    style="width:100%;">
                    <?php _e('Download as PDF', 'recruitgo-calculator'); ?>
                </button>

                <div style="margin-top: 15px; text-align: center;">
                    <span>or</span>
                </div>

                <button type="submit" form="rgcc-email-form-<?php echo esc_attr($calculator_id); ?>"
                    class="rgcc-form-button rgcc-submit-button" style="width:100%; margin-top: 15px;">
                    <?php _e('Send to Email', 'recruitgo-calculator'); ?>
                </button>
            </div>
        </div>
        <div class="rgcc-modal-footer">
            <button type="button"
                class="rgcc-form-button rgcc-cancel-button rgcc-close-modal-<?php echo esc_attr($calculator_id); ?>">
                <?php _e('Cancel', 'recruitgo-calculator'); ?>
            </button>
        </div>
    </div>
</div>

<script type="text/javascript">
    // Pass all calculator data to JavaScript
    var rgcc_calculator_<?php echo esc_js($calculator_id); ?> = {
        id: <?php echo esc_js($calculator_id); ?>,
        calculator: <?php echo json_encode($calculator); ?>,
        fields: <?php echo json_encode($fields); ?>,
        formulas: <?php echo json_encode($formulas); ?>,
        conditions: <?php echo json_encode($conditions); ?>,
        nonce: '<?php echo wp_create_nonce('rgcc_calculator_nonce'); ?>',
        template: <?php 
            // Include template settings from custom_template_data if it exists
            if (isset($custom_template_data) && !empty($custom_template_data)) {
                echo json_encode($custom_template_data);
            } else {
                echo 'null';
            }
        ?>
    };

    // Initialize the calculator when the document is ready
    jQuery(document).ready(function ($) {
        console.log('Minimal template loaded for ID: <?php echo esc_js($calculator_id); ?>');
        console.log('Calculator instance ID: <?php echo esc_js($calculator_instance_id); ?>');

        // Initialize the calculator functionality
        if (typeof CostCalculator !== 'undefined') {
            window.calculatorInstance = new CostCalculator('#<?php echo esc_js($calculator_instance_id); ?>');

            // Set up PDF download button handling
            $(document).on('click', '.rgcc-pdf-download', function(e) {
                e.preventDefault();
                console.log('PDF download button clicked');
                
                // Ensure the modal is properly initialized
                window.calculatorInstance.initializeModalButtons();
                
                // Open the modal
                window.calculatorInstance.openPdfModal();
            });
            
            // Download button (inside modal) direct binding
            $(document).on('click', '.rgcc-download-button-<?php echo esc_js($calculator_id); ?>', function(e) {
                e.preventDefault();
                console.log('Download button clicked via direct binding');
                window.calculatorInstance.downloadPdfDirect();
            });
            
            // Close buttons
            $(document).on('click', '.rgcc-close-modal-<?php echo esc_js($calculator_id); ?>', function(e) {
                e.preventDefault();
                console.log('Modal close button clicked');
                window.calculatorInstance.closePdfModal();
            });
            
            // Modal background click
            $(document).on('click', '#rgcc-pdf-modal-<?php echo esc_js($calculator_id); ?>', function(e) {
                if ($(e.target).attr('id') === 'rgcc-pdf-modal-<?php echo esc_js($calculator_id); ?>') {
                    console.log('Modal background clicked');
                    window.calculatorInstance.closePdfModal();
                }
            });
        } else {
            console.error('CostCalculator class not found. Make sure calculator-frontend.js is properly loaded.');
        }
    });
</script>