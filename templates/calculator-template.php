<?php
/**
 * Template for rendering the cost calculator on the frontend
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

// if (!$calculator) {
//     echo '<p class="rgcc-error">Error: Calculator not found</p>';
//     return;
// }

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

// Get conditions if any
$conditions = [];

// Detect device type
$is_mobile = wp_is_mobile();
$device_class = $is_mobile ? 'rgcc-mobile-view' : 'rgcc-desktop-view';

// Generate unique ID for this calculator instance
$calculator_instance_id = 'rgcc-calculator-' . $calculator_id . '-' . uniqid();

// Enqueue required scripts and styles
wp_enqueue_style('rgcc-frontend-style', plugin_dir_url(dirname(__FILE__)) . 'public/css/calculator-frontend.css', array(), '1.0.0');
wp_enqueue_script('rgcc-frontend-script', plugin_dir_url(dirname(__FILE__)) . 'public/js/calculator-frontend.js', array('jquery'), '1.0.0', true);
wp_enqueue_script('rgcc-frontend-patch', plugin_dir_url(dirname(__FILE__)) . 'public/js/calculator-frontend-patch.js', array('jquery', 'rgcc-frontend-script'), '1.0.0', true);

// Fontawesome for icons
wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css', array(), '5.15.3');

// Pass data to JavaScript
wp_localize_script('rgcc-frontend-script', 'rgcc_data', array(
    'calculator_id' => $calculator_id,
    'ajax_url' => admin_url('admin-ajax.php'),
    'nonce' => wp_create_nonce('rgcc_calculator_nonce')
));

?>
<div id="<?php echo esc_attr($calculator_instance_id); ?>" class="rgcc-calculator-container <?php echo esc_attr($device_class); ?>" data-calculator-id="<?php echo esc_attr($calculator_id); ?>">
    <div class="rgcc-calculator-wrapper">
        <h2 class="rgcc-calculator-title"><?php echo esc_html($calculator->name); ?></h2>
        
        <?php if (!empty($calculator->description)) : ?>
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
                            <!-- <button class="rgcc-summary-toggle"
                                aria-label="Toggle summary"><i
                                    class="fas fa-chevron-up"></i></button> -->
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
                                <i class="fas fa-file-pdf"></i>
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
            <h3 class="rgcc-modal-title"><?php _e('Get Your Calculation Summary', 'recruitgo-calculator'); ?></h3>
            <button class="rgcc-modal-close rgcc-close-modal-<?php echo esc_attr($calculator_id); ?>">&times;</button>
        </div>
        <div class="rgcc-modal-body">
            <div class="rgcc-form-message"></div>
            
            <p style="margin-bottom:15px;"><?php _e('Please enter your email address to receive or download your calculation summary. Your email is required.', 'recruitgo-calculator'); ?></p>
            
            <form class="rgcc-email-form" id="rgcc-email-form-<?php echo esc_attr($calculator_id); ?>">
                <div class="rgcc-form-group">
                    <label for="rgcc-email-<?php echo esc_attr($calculator_id); ?>" class="rgcc-form-label">
                        <?php _e('Email Address', 'recruitgo-calculator'); ?> <span style="color:#e74c3c;">*</span>
                    </label>
                    <input type="email" id="rgcc-email-<?php echo esc_attr($calculator_id); ?>" 
                           class="rgcc-form-input" name="email" required 
                           placeholder="<?php _e('Your email address', 'recruitgo-calculator'); ?>">
                </div>
                <input type="hidden" name="calculator_id" value="<?php echo esc_attr($calculator_id); ?>">
                <input type="hidden" name="action" value="rgcc_send_pdf">
                <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('rgcc_calculator_nonce'); ?>">
            </form>
            
            <div class="rgcc-options-container" style="margin-top: 25px; display: flex; justify-content: space-between;">
                <div class="rgcc-option" style="flex: 1; padding-right: 10px;">
                    <h4 style="margin-top:0;"><?php _e('Download Now', 'recruitgo-calculator'); ?></h4>
                    <p style="font-size:14px;"><?php _e('Get an instant download of your calculation summary. Email required.', 'recruitgo-calculator'); ?></p>
                    <button type="button" class="rgcc-form-button rgcc-download-button rgcc-download-button-<?php echo esc_attr($calculator_id); ?>" style="width:100%;">
                        <i class="fas fa-download"></i> <?php _e('Download Summary', 'recruitgo-calculator'); ?>
                    </button>
                </div>
                
                <div class="rgcc-option" style="flex: 1; padding-left: 10px; border-left: 1px solid #eee;">
                    <h4 style="margin-top:0;"><?php _e('Receive by Email', 'recruitgo-calculator'); ?></h4>
                    <p style="font-size:14px;"><?php _e('We\'ll send the calculation summary to your email address.', 'recruitgo-calculator'); ?></p>
                    <button type="submit" form="rgcc-email-form-<?php echo esc_attr($calculator_id); ?>" class="rgcc-form-button rgcc-submit-button" style="width:100%;">
                        <i class="fas fa-envelope"></i> <?php _e('Send to Email', 'recruitgo-calculator'); ?>
                    </button>
                </div>
            </div>
        </div>
        <div class="rgcc-modal-footer">
            <button type="button" class="rgcc-form-button rgcc-cancel-button rgcc-close-modal-<?php echo esc_attr($calculator_id); ?>">
                <?php _e('Cancel', 'recruitgo-calculator'); ?>
            </button>
            <div style="display: inline-block; font-size: 12px; color: #666;">
                <?php _e('By providing your email, you agree to receive information about our services. Your email is required for all downloads.', 'recruitgo-calculator'); ?>
            </div>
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
    nonce: '<?php echo wp_create_nonce('rgcc_calculator_nonce'); ?>'
};

// Initialize the calculator when the document is ready
jQuery(document).ready(function($) {
    console.log('Calculator template loaded for ID: <?php echo esc_js($calculator_id); ?>');
    console.log('Calculator instance ID: <?php echo esc_js($calculator_instance_id); ?>');
    
    // Initialize the calculator functionality
    if (typeof CostCalculator !== 'undefined') {
        window.calculatorInstance = new CostCalculator('#<?php echo esc_js($calculator_instance_id); ?>');
        
        // Ensure modal buttons are initialized after a short delay
        setTimeout(function() {
            window.calculatorInstance.initializeModalButtons();
            
            // Explicitly bind the download button click event
            $('.rgcc-download-button-<?php echo esc_js($calculator_id); ?>').on('click', function(e) {
                e.preventDefault();
                console.log('Download button clicked via direct binding');
                window.calculatorInstance.downloadPdfDirect();
            });
        }, 500);
    } else {
        console.error('CostCalculator class not found. Make sure calculator-frontend.js is properly loaded.');
    }
});
</script>

<?php
// Remove this return statement since we want the shortcode function to handle the buffer
// return ob_get_clean();
?> 