<?php
/**
 * Default Template for rendering the cost calculator on the frontend
 * 
 * @package Cost Calculator
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Get the calculator data passed from the shortcode
if (isset($calculator_data) && is_array($calculator_data)) {
    $calculator_id = $calculator_data['id'];
    $merged_settings = $calculator_data['settings'];
    $is_custom_template = $calculator_data['is_custom_template'];
    $template_settings = $calculator_data['template_settings'];
} else {
    // Fallback for direct access
    $calculator_id = isset($calculator_id) ? intval($calculator_id) : (isset($atts['id']) ? intval($atts['id']) : 0);
    
    // Get calculator data from the database if not provided
    if (!isset($calculator) || !isset($fields) || !isset($formulas)) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'rgcc_calculators';
        $calculator = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $calculator_id));
        
        // Get calculator fields
        $fields_table = $wpdb->prefix . 'rgcc_fields';
        $fields = $wpdb->get_results($wpdb->prepare("SELECT * FROM $fields_table WHERE calculator_id = %d", $calculator_id));
        
        // Get formulas from the formulas table
        $formulas_table = $wpdb->prefix . 'rgcc_formulas';
        $formulas = $wpdb->get_results($wpdb->prepare("SELECT * FROM $formulas_table WHERE calculator_id = %d", $calculator_id));
    }
    
    // Get calculator settings
    $merged_settings = json_decode($calculator->settings, true);
    $is_custom_template = false;
    $template_settings = array();
}

if (!$calculator_id) {
    echo '<p class="rgcc-error">Error: Invalid calculator ID (' . var_export($calculator_id, true) . ')</p>';
    return;
}

if (empty($fields)) {
    echo '<p class="rgcc-error">Error: No fields found for this calculator</p>';
    return;
}

// Get template specific settings
$layout_style = isset($merged_settings['layout_style']) ? $merged_settings['layout_style'] : 'columns';
$main_bg_color = isset($merged_settings['main_bg_color']) ? $merged_settings['main_bg_color'] : '#ffffff';
$text_color = isset($merged_settings['text_color']) ? $merged_settings['text_color'] : '#333333';
$header_bg_color = isset($merged_settings['header_bg_color']) ? $merged_settings['header_bg_color'] : '#f5f5f5';
$header_text_color = isset($merged_settings['header_text_color']) ? $merged_settings['header_text_color'] : '#333333';
$fields_container_bg_color = isset($merged_settings['fields_container_bg_color']) ? $merged_settings['fields_container_bg_color'] : '#f9f9f9';
$formula_container_bg_color = isset($merged_settings['formula_container_bg_color']) ? $merged_settings['formula_container_bg_color'] : '#f9f9f9';
$button_bg_color = isset($merged_settings['button_bg_color']) ? $merged_settings['button_bg_color'] : '#0073aa';
$button_text_color = isset($merged_settings['button_text_color']) ? $merged_settings['button_text_color'] : '#ffffff';
$summary_bg_color = isset($merged_settings['summary_bg_color']) ? $merged_settings['summary_bg_color'] : '#f5f5f5';
$summary_text_color = isset($merged_settings['summary_text_color']) ? $merged_settings['summary_text_color'] : '#333333';

// Box shadow settings
$box_shadow_enable = isset($merged_settings['box_shadow_enable']) ? $merged_settings['box_shadow_enable'] === 'yes' : false;
$box_shadow_color = isset($merged_settings['box_shadow_color']) ? $merged_settings['box_shadow_color'] : 'rgba(0,0,0,0.1)';
$box_shadow_h_offset = isset($merged_settings['box_shadow_h_offset']) ? intval($merged_settings['box_shadow_h_offset']) : 0;
$box_shadow_v_offset = isset($merged_settings['box_shadow_v_offset']) ? intval($merged_settings['box_shadow_v_offset']) : 5;
$box_shadow_blur = isset($merged_settings['box_shadow_blur']) ? intval($merged_settings['box_shadow_blur']) : 15;
$box_shadow_spread = isset($merged_settings['box_shadow_spread']) ? intval($merged_settings['box_shadow_spread']) : 0;

// Border settings
$border_enable = isset($merged_settings['border_enable']) ? $merged_settings['border_enable'] === 'yes' : true;
$border_color = isset($merged_settings['border_color']) ? $merged_settings['border_color'] : '#dddddd';
$border_width = isset($merged_settings['border_width']) ? intval($merged_settings['border_width']) : 1;
$border_radius = isset($merged_settings['border_radius']) ? intval($merged_settings['border_radius']) : 4;

// Font settings
$font_family = isset($merged_settings['font_family']) ? $merged_settings['font_family'] : 'inherit';
$font_size = isset($merged_settings['font_size']) ? intval($merged_settings['font_size']) : 14;
$heading_font_family = isset($merged_settings['heading_font_family']) ? $merged_settings['heading_font_family'] : 'inherit';
$heading_font_size = isset($merged_settings['heading_font_size']) ? intval($merged_settings['heading_font_size']) : 18;

// Field width settings
$field_width = isset($merged_settings['field_width']) ? $merged_settings['field_width'] : '100%';

// Get conditions if any
$conditions = isset($merged_settings['conditions']) ? $merged_settings['conditions'] : [];

// Detect device type
$is_mobile = wp_is_mobile();
$device_class = $is_mobile ? 'rgcc-mobile-view' : 'rgcc-desktop-view';

// Generate unique ID for this calculator instance
$calculator_instance_id = 'rgcc-calculator-' . $calculator_id . '-' . uniqid();

// Collect text elements by position
$text_elements = array();
// Check merged_settings first
if (isset($merged_settings['text_elements']) && is_array($merged_settings['text_elements'])) {
    $text_elements = $merged_settings['text_elements'];
    echo '<!-- Found ' . count($text_elements) . ' text elements in merged settings -->';
} 
// If none found, check template_settings
elseif (isset($template_settings['text_elements']) && is_array($template_settings['text_elements'])) {
    $text_elements = $template_settings['text_elements'];
    echo '<!-- Found ' . count($text_elements) . ' text elements in template settings -->';
}

// Group text elements by position
$text_elements_by_position = array(
    'above_calculator' => array(),
    'above_fields' => array(),
    'below_fields' => array(),
    'above_formulas' => array(),
    'below_formulas' => array(),
    'default' => array()
);

// Sort text elements into position groups
if (!empty($text_elements)) {
    foreach ($text_elements as $element) {
        $position = isset($element['position']) ? $element['position'] : 'below_formulas';
        if (isset($text_elements_by_position[$position])) {
            $text_elements_by_position[$position][] = $element;
        } else {
            $text_elements_by_position['default'][] = $element;
        }
    }
}

// Function to render a text element
function render_text_element($element) {
    $element_style = 'margin-top: 20px; padding: 15px; clear: both;';
    
    if (isset($element['bg_color'])) {
        $element_style .= 'background-color: ' . $element['bg_color'] . ';';
    }
    
    if (isset($element['text_color'])) {
        $element_style .= 'color: ' . $element['text_color'] . ';';
    }
    
    if (isset($element['font_size'])) {
        $element_style .= 'font-size: ' . $element['font_size'] . 'px;';
    }
    
    $position_class = isset($element['position']) ? 'rgcc-text-element-' . esc_attr($element['position']) : 'rgcc-text-element-default';
    echo '<div class="rgcc-text-element ' . $position_class . '" style="' . esc_attr($element_style) . '">';
    if (!empty($element['title'])) {
        echo '<h3>' . esc_html($element['title']) . '</h3>';
    }
    if (!empty($element['content'])) {
        echo '<div>' . wp_kses_post($element['content']) . '</div>';
    }
    echo '</div>';
}

// Enqueue required scripts and styles
wp_enqueue_style('rgcc-frontend-style', plugin_dir_url(dirname(__FILE__)) . 'public/css/calculator-frontend.css', array(), '1.0.0');
wp_enqueue_script('rgcc-frontend-script', plugin_dir_url(dirname(__FILE__)) . 'public/js/calculator-frontend.js', array('jquery'), '1.0.0', true);

// Fontawesome for icons
wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css', array(), '5.15.3');

// Pass data to JavaScript
wp_localize_script('rgcc-frontend-script', 'rgcc_data', array(
    'calculator_id' => $calculator_id,
    'ajax_url' => admin_url('admin-ajax.php'),
    'nonce' => wp_create_nonce('rgcc_calculator_nonce')
));

// Create dynamic inline styles based on template settings
$inline_styles = "
#$calculator_instance_id {
    background-color: $main_bg_color;
    color: $text_color;
    font-family: $font_family;
    font-size: {$font_size}px;
    " . ($box_shadow_enable ? "box-shadow: {$box_shadow_h_offset}px {$box_shadow_v_offset}px {$box_shadow_blur}px {$box_shadow_spread}px $box_shadow_color;" : "") . "
    " . ($border_enable ? "border: {$border_width}px solid $border_color; border-radius: {$border_radius}px;" : "") . "
}
#$calculator_instance_id .rgcc-calculator-title {
    background-color: $header_bg_color;
    color: $header_text_color;
    font-family: $heading_font_family;
    font-size: {$heading_font_size}px;
    padding: 15px;
    margin: 0;
    " . ($border_enable ? "border-radius: {$border_radius}px {$border_radius}px 0 0;" : "") . "
}
#$calculator_instance_id .rgcc-preview-container {
    background-color: $fields_container_bg_color;
    padding: 15px;
    " . ($layout_style === 'columns' ? 'flex: 1;' : '') . "
}
#$calculator_instance_id .rgcc-summary-container {
    background-color: $formula_container_bg_color;
    padding: 15px;
    " . ($layout_style === 'columns' ? 'flex: 1;' : '') . "
}
#$calculator_instance_id .rgcc-summary-header {
    background-color: $summary_bg_color;
    color: $summary_text_color;
    padding: 10px 15px;
    margin-bottom: 15px;
    " . ($border_enable ? "border-radius: {$border_radius}px;" : "") . "
}
#$calculator_instance_id .rgcc-pdf-download, 
#$calculator_instance_id .rgcc-form-button {
    background-color: $button_bg_color;
    color: $button_text_color;
    border: none;
    padding: 10px 20px;
    cursor: pointer;
    " . ($border_enable ? "border-radius: {$border_radius}px;" : "") . "
}
#$calculator_instance_id .rgcc-calculator-content {
    padding: 15px;
}
#$calculator_instance_id .rgcc-preview-columns {
    display: " . ($layout_style === 'columns' ? 'flex' : 'block') . ";
    gap: 20px;
    flex-wrap: wrap;
}
#$calculator_instance_id .rgcc-preview-left-column, 
#$calculator_instance_id .rgcc-preview-right-column {
    " . ($layout_style === 'columns' ? 'flex: 1; min-width: 300px;' : 'width: 100%; margin-bottom: 20px;') . "
}
#$calculator_instance_id .rgcc-field-container {
    width: $field_width;
}

/* Formula result styles */
#$calculator_instance_id .rgcc-formula-result {
    background-color: " . (isset($merged_settings['formula_bg_color']) ? $merged_settings['formula_bg_color'] : '#ffffff') . ";
    color: " . (isset($merged_settings['text_color']) ? $merged_settings['text_color'] : '#333333') . ";
    font-family: " . (isset($merged_settings['font_family']) ? $merged_settings['font_family'] : 'inherit') . ";
    border-color: " . (isset($merged_settings['border_color']) ? $merged_settings['border_color'] : '#dddddd') . ";
    border-radius: " . (isset($merged_settings['border_radius']) ? $merged_settings['border_radius'] : '4') . "px;
    padding: 12px;
    margin-bottom: 12px;
    border: 1px solid " . (isset($merged_settings['border_color']) ? $merged_settings['border_color'] : '#dddddd') . ";
}

#$calculator_instance_id .rgcc-formula-name {
    font-family: " . (isset($merged_settings['font_family']) ? $merged_settings['font_family'] : 'inherit') . ";
    color: " . (isset($merged_settings['text_color']) ? $merged_settings['text_color'] : '#333333') . ";
    font-weight: 600;
}

#$calculator_instance_id .rgcc-formula-value {
    font-family: " . (isset($merged_settings['font_family']) ? $merged_settings['font_family'] : 'inherit') . ";
    color: " . (isset($merged_settings['formula_value_color']) ? $merged_settings['formula_value_color'] : '#0073aa') . ";
    font-weight: bold;
}
";

// Add any custom CSS from the template
if (isset($merged_settings['custom_css']) && !empty($merged_settings['custom_css'])) {
    $inline_styles .= $merged_settings['custom_css'];
}

// If this is a custom template, add a class to identify it
if ($is_custom_template) {
    $template_class = 'rgcc-custom-template rgcc-template-' . sanitize_html_class(isset($template_settings['template_name']) ? $template_settings['template_name'] : 'custom');
} else {
    $template_class = 'rgcc-template-default';
}

// Add a data attribute to help JavaScript identify the template
$template_data_attr = $is_custom_template ? ' data-template-id="' . esc_attr($calculator_data['template']) . '"' : '';

// Print inline styles
echo '<style>' . $inline_styles . '</style>';
?>

<div id="<?php echo esc_attr($calculator_instance_id); ?>" class="rgcc-calculator-container <?php echo esc_attr($template_class); ?> <?php echo esc_attr($device_class); ?>" data-calculator-id="<?php echo esc_attr($calculator_id); ?>"<?php echo $template_data_attr; ?>>
    <div class="rgcc-calculator-wrapper">
        <h2 class="rgcc-calculator-title"><?php echo esc_html($calculator->name); ?></h2>
        
        <?php if (!empty($calculator->description)) : ?>
        <div class="rgcc-calculator-description">
            <?php echo wp_kses_post($calculator->description); ?>
        </div>
        <?php endif; ?>
        
        <?php 
        // Render text elements above calculator
        if (!empty($text_elements_by_position['above_calculator'])) {
            echo '<div class="rgcc-text-elements-above-calculator">';
            foreach ($text_elements_by_position['above_calculator'] as $element) {
                render_text_element($element);
            }
            echo '</div>';
        }
        ?>
        
        <div class="rgcc-calculator-content">
            <div class="rgcc-preview-columns">
                <div class="rgcc-preview-left-column">
                    <?php 
                    // Render text elements above fields
                    if (!empty($text_elements_by_position['above_fields'])) {
                        echo '<div class="rgcc-text-elements-above-fields">';
                        foreach ($text_elements_by_position['above_fields'] as $element) {
                            render_text_element($element);
                        }
                        echo '</div>';
                    }
                    ?>
                    
                    <div class="rgcc-preview-container">
                        <!-- Input fields will be populated here by JavaScript -->
                        <?php if (empty($fields)) : ?>
                            <p class="rgcc-no-fields"><?php _e('No fields available for this calculator', 'recruitgo-calculator'); ?></p>
                        <?php else : ?>
                            <div class="rgcc-fields-loading"><?php _e('Loading calculator fields...', 'recruitgo-calculator'); ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <?php 
                    // Render text elements below fields
                    if (!empty($text_elements_by_position['below_fields'])) {
                        echo '<div class="rgcc-text-elements-below-fields">';
                        foreach ($text_elements_by_position['below_fields'] as $element) {
                            render_text_element($element);
                        }
                        echo '</div>';
                    }
                    ?>
                </div>
                
                <div class="rgcc-preview-right-column">
                    <div class="rgcc-summary-container">
                        <div class="rgcc-summary-header">
                            <h3><?php _e('Summary', 'recruitgo-calculator'); ?></h3>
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
                                <?php if (empty($fields)) : ?>
                                    <div class="rgcc-summary-row">
                                        <div class="rgcc-summary-message" colspan="2"><?php _e('No fields to display', 'recruitgo-calculator'); ?></div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <?php 
                        // Render text elements above formulas
                        if (!empty($text_elements_by_position['above_formulas'])) {
                            echo '<div class="rgcc-text-elements-above-formulas">';
                            foreach ($text_elements_by_position['above_formulas'] as $element) {
                                render_text_element($element);
                            }
                            echo '</div>';
                        }
                        ?>
                        
                        <div class="rgcc-formula-results">
                            <!-- Formula results will be displayed here -->
                            <?php if (empty($formulas)) : ?>
                                <div class="rgcc-formula-message"><?php _e('No formulas available', 'recruitgo-calculator'); ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <?php 
                        // Render text elements below formulas
                        if (!empty($text_elements_by_position['below_formulas'])) {
                            echo '<div class="rgcc-text-elements-below-formulas">';
                            foreach ($text_elements_by_position['below_formulas'] as $element) {
                                render_text_element($element);
                            }
                            echo '</div>';
                        }
                        ?>
                        
                        <?php if (isset($merged_settings['pdf_download']) && $merged_settings['pdf_download']) : ?>
                        <div class="rgcc-summary-actions">
                            <button type="button" class="rgcc-pdf-download">
                                <i class="fas fa-file-pdf"></i>
                                <?php _e('Download PDF', 'recruitgo-calculator'); ?> 
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <?php 
            // Render default text elements (those without position or with unknown position)
            if (!empty($text_elements_by_position['default'])) {
                echo '<div class="rgcc-text-elements-default">';
                foreach ($text_elements_by_position['default'] as $element) {
                    render_text_element($element);
                }
                echo '</div>';
            }
            ?>
        </div>
    </div>
</div>

<!-- PDF Download Modal -->
<?php if (isset($merged_settings['pdf_download']) && $merged_settings['pdf_download']) : ?>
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
<?php endif; ?>

<script type="text/javascript">
// Pass all calculator data to JavaScript
var rgcc_calculator_<?php echo esc_js($calculator_id); ?> = {
    id: <?php echo esc_js($calculator_id); ?>,
    calculator: <?php echo json_encode($calculator); ?>,
    fields: <?php echo json_encode($fields); ?>,
    formulas: <?php echo json_encode($formulas); ?>,
    conditions: <?php echo json_encode($conditions); ?>,
    settings: <?php echo json_encode($merged_settings); ?>,
    nonce: '<?php echo wp_create_nonce('rgcc_calculator_nonce'); ?>',
    template: <?php echo json_encode($template_settings); ?>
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