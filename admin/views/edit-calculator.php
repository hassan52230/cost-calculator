<?php
/**
 * Edit calculator admin page
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Default values
$calculator_id = isset($calculator) ? $calculator->id : 0;
$calculator_name = isset($calculator) ? $calculator->name : '';
$calculator_settings = isset($calculator) ? json_decode($calculator->settings, true) : array();

// Field icons
$field_icons = array(
    'text' => 'fas fa-font',
    'number' => 'fas fa-calculator',
    'dropdown' => 'fas fa-caret-square-down',
    'radio' => 'fas fa-dot-circle',
    'checkbox' => 'fas fa-check-square',
    'switch_toggle' => 'fas fa-toggle-on',
);

// Field types
$field_types = array(
    'text' => array(
        'label' => __('Text', 'cost-calculator'),
        'icon' => $field_icons['text']
    ),
    'number' => array(
        'label' => __('Number', 'cost-calculator'),
        'icon' => $field_icons['number']
    ),
    'dropdown' => array(
        'label' => __('Dropdown List', 'cost-calculator'),
        'icon' => $field_icons['dropdown']
    ),
    'radio' => array(
        'label' => __('Radio Buttons', 'cost-calculator'),
        'icon' => $field_icons['radio']
    ),
    'checkbox' => array(
        'label' => __('Checkboxes', 'cost-calculator'),
        'icon' => $field_icons['checkbox']
    ),
    'switch' => array(
        'label' => __('Switch Toggle', 'cost-calculator'),
        'icon' => $field_icons['switch_toggle']
    ),
);

// Function to ensure field options are properly formatted
function prepare_field_settings($field)
{
    if (empty($field) || !is_array($field)) {
        return $field;
    }

    // First, check for settings that might contain options
    if (isset($field['settings']) && !empty($field['settings'])) {
        // If settings are stored as a JSON string, decode them
        if (is_string($field['settings'])) {
            $settings = json_decode($field['settings'], true);
            if ($settings) {
                // Merge settings into the field
                $field = array_merge($field, $settings);
            }
        } elseif (is_array($field['settings'])) {
            // Merge settings array into the field
            $field = array_merge($field, $field['settings']);
        }
    }

    // Handle options for dropdown, radio, and checkbox fields
    if (isset($field['type']) && in_array($field['type'], ['dropdown', 'radio', 'checkbox'])) {
        // Debug log
        error_log("Preparing options for field {$field['field_id']}, type: {$field['type']}");
        error_log("Options data: " . print_r($field['options'] ?? 'no options', true));

        // Create a data variable to store parsed options for JavaScript
        $parsedOptions = [];

        // Create a data attribute with the original options data for JavaScript to access
        if (isset($field['options']) && !empty($field['options'])) {
            // Process options based on format
            if (is_array($field['options'])) {
                foreach ($field['options'] as $option) {
                    if (is_array($option) || is_object($option)) {
                        // Convert to array if object
                        $option = (array) $option;

                        if (isset($option['label'])) {
                            $label = $option['label'];
                            $value = isset($option['value']) ? $option['value'] : $label;

                            $parsedOptions[] = [
                                'label' => $label,
                                'value' => $value
                            ];
                        } elseif (isset($option['value'])) {
                            $parsedOptions[] = [
                                'label' => $option['value'],
                                'value' => $option['value']
                            ];
                        }
                    } else {
                        // Simple string option
                        $parsedOptions[] = [
                            'label' => $option,
                            'value' => $option
                        ];
                    }
                }
            } elseif (is_string($field['options'])) {
                // Process string format options (line by line)
                $lines = explode("\n", $field['options']);
                foreach ($lines as $line) {
                    $line = trim($line);
                    if (empty($line))
                        continue;

                    // Check for label|value format
                    $parts = explode('|', $line);
                    $label = trim($parts[0]);
                    $value = isset($parts[1]) ? trim($parts[1]) : $label;

                    $parsedOptions[] = [
                        'label' => $label,
                        'value' => $value
                    ];
                }
            }

            // Store the parsed options as a JSON string in a data attribute
            echo '<input type="hidden" id="field-' . esc_attr($field['field_id']) . '-data" value="' .
                esc_attr(json_encode(['options' => $parsedOptions])) . '">';

            // Also store a data attribute on the field for easier access
            echo '<script>
                jQuery(document).ready(function($) {
                    $("#field-' . esc_attr($field['field_id']) . '").attr("data-options", \'' .
                esc_attr(json_encode($parsedOptions)) . '\');
                });
            </script>';
        }

        // If optionsText is set and not empty, use that directly for display
        if (isset($field['optionsText']) && !empty($field['optionsText'])) {
            // Keep optionsText as is - it's already in textarea format
        }
        // If we have parsed options, convert to optionsText format
        elseif (!empty($parsedOptions)) {
            // Convert options array to text format for textarea
            $optionsTextArray = [];

            foreach ($parsedOptions as $option) {
                if ($option['label'] !== $option['value']) {
                    $optionsTextArray[] = $option['label'] . '|' . $option['value'];
                } else {
                    $optionsTextArray[] = $option['label'];
                }
            }

            // Make sure we found some options
            if (!empty($optionsTextArray)) {
                $field['optionsText'] = implode("\n", $optionsTextArray);
                error_log("Converted options to text: " . $field['optionsText']);
            }
        }
        // Provide a default option if none found
        else {
            $field['optionsText'] = 'Option 1';
            error_log("No options found for field {$field['field_id']}, using default");
        }
    }

    return $field;
}

// Process fields before outputting to JavaScript
$processed_fields = [];
if (!empty($fields)) {
    foreach ($fields as $field_id => $field) {
        $processed_fields[$field_id] = prepare_field_settings($field);
    }
}

// Add debugging
error_log('Processed fields: ' . print_r($processed_fields, true));

// Convert to JSON for JavaScript use
$fields_json = json_encode($processed_fields);

// Debug output to JavaScript console
echo "<script>console.log('Processed fields:', " . json_encode($processed_fields) . ");</script>";
?>

<div class="wrap cost-calculator-admin">
    <h1 class="wp-heading-inline">
        <?php echo $calculator_id > 0 ? __('Edit Calculator', 'recruitgo-calculator') : __('Add New Calculator', 'recruitgo-calculator'); ?>
    </h1>
    


    <div class="rgcc-editor-container">
        <div class="rgcc-sidebar">
            <div class="rgcc-available-fields">
                <h3><?php _e('Available Fields', 'recruitgo-calculator'); ?></h3>
                <div class="rgcc-field-list">
                    <div class="rgcc-field-item" data-type="text">
                        <span class="rgcc-field-grip"><i class="fas fa-grip-vertical"></i></span>
                        <span class="rgcc-field-icon"><i class="fas fa-font"></i></span>
                        <span class="rgcc-field-label">Text</span>
            </div>
                    <div class="rgcc-field-item" data-type="number">
                        <span class="rgcc-field-grip"><i class="fas fa-grip-vertical"></i></span>
                        <span class="rgcc-field-icon"><i class="fas fa-calculator"></i></span>
                        <span class="rgcc-field-label">Number</span>
        </div>
                    <div class="rgcc-field-item" data-type="dropdown">
                        <span class="rgcc-field-grip"><i class="fas fa-grip-vertical"></i></span>
                        <span class="rgcc-field-icon"><i class="fas fa-caret-square-down"></i></span>
                        <span class="rgcc-field-label">Dropdown List</span>
                </div>
                    <div class="rgcc-field-item" data-type="radio">
                        <span class="rgcc-field-grip"><i class="fas fa-grip-vertical"></i></span>
                        <span class="rgcc-field-icon"><i class="fas fa-dot-circle"></i></span>
                        <span class="rgcc-field-label">Radio Buttons</span>
                        </div>
                    <div class="rgcc-field-item" data-type="checkbox">
                        <span class="rgcc-field-grip"><i class="fas fa-grip-vertical"></i></span>
                        <span class="rgcc-field-icon"><i class="fas fa-check-square"></i></span>
                        <span class="rgcc-field-label">Checkboxes</span>
                </div>
                    <div class="rgcc-field-item" data-type="switch">
                        <div class="rgcc-field-icon"><i class="fas fa-toggle-on"></i></div>
                        <div class="rgcc-field-label"><?php _e('Switch', 'recruitgo-calculator'); ?></div>
                    </div>
                    <div class="rgcc-field-item" data-type="range">
                        <div class="rgcc-field-icon"><i class="fas fa-sliders-h"></i></div>
                        <div class="rgcc-field-label"><?php _e('Range Slider', 'recruitgo-calculator'); ?></div>
                        </div>
                    </div>
                </div>
            </div>
            
        <div class="rgcc-main">
            <form id="calculator-form" method="post">
                <input type="hidden" name="calculator_conditions" id="calculator_conditions"
                    value="<?php echo esc_attr($calculator_conditions ?? '[]'); ?>">
                <div class="rgcc-form-header">
                    <input type="text" name="calculator_name" id="calculator_name"
                        value="<?php echo esc_attr($calculator ? $calculator->name : ''); ?>"
                        placeholder="<?php _e('Enter calculator name...', 'recruitgo-calculator'); ?>" required>
                    <div class="rgcc-form-actions" style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-top: 10px;">
                        <!-- <div class="rgcc-settings-options" style="display: flex; flex-wrap: wrap; gap: 10px; flex: 1; margin-right: 10px;">
                            <div class="rgcc-radio-group" style="background: #f5f5f5; padding: 5px 10px; border-radius: 4px; border: 1px solid #ddd;">
                                <span style="font-weight: bold; margin-right: 10px; white-space: nowrap;"><?php _e('Layout:', 'recruitgo-calculator'); ?></span>
                                <label style="margin-right: 10px; cursor: pointer; white-space: nowrap;">
                                    <input type="radio" name="layout" value="vertical" <?php checked(isset($calculator_settings['layout']) ? $calculator_settings['layout'] : 'vertical', 'vertical'); ?>>
                                    <?php _e('Vertical', 'recruitgo-calculator'); ?>
                                </label>
                                <label style="cursor: pointer; white-space: nowrap;">
                                    <input type="radio" name="layout" value="horizontal" <?php checked(isset($calculator_settings['layout']) ? $calculator_settings['layout'] : 'vertical', 'horizontal'); ?>>
                                    <?php _e('Horizontal', 'recruitgo-calculator'); ?>
                                </label>
                            </div>
                            <div class="rgcc-radio-group" style="background: #f5f5f5; padding: 5px 10px; border-radius: 4px; border: 1px solid #ddd;">
                                <span style="font-weight: bold; margin-right: 10px; white-space: nowrap;"><?php _e('Template:', 'recruitgo-calculator'); ?></span>
                                <label style="margin-right: 8px; cursor: pointer; white-space: nowrap;">
                                    <input type="radio" name="template" value="default" <?php checked(isset($calculator_settings['template']) ? $calculator_settings['template'] : 'default', 'default'); ?>>
                                    <?php _e('Default', 'cost-calculator'); ?>
                                </label>
                                <label style="margin-right: 8px; cursor: pointer; white-space: nowrap;">
                                    <input type="radio" name="template" value="modern" <?php checked(isset($calculator_settings['template']) ? $calculator_settings['template'] : 'default', 'modern'); ?>>
                                    <?php _e('Modern', 'cost-calculator'); ?>
                                </label>
                                <label style="cursor: pointer; white-space: nowrap;">
                                    <input type="radio" name="template" value="minimal" <?php checked(isset($calculator_settings['template']) ? $calculator_settings['template'] : 'default', 'minimal'); ?>>
                                    <?php _e('Minimal', 'cost-calculator'); ?>
                                </label>
                            </div>
                        </div> -->
                        <div class="rgcc-button-group" style="display: flex; gap: 5px; align-items: center;">
                            <button type="button" class="button rgcc-back-button"
                                style="display: none;"><?php _e('Back', 'recruitgo-calculator'); ?></button>
                            <a href="<?php echo admin_url('admin.php?page=cost-calculator'); ?>"
                                class="button"><?php _e('Cancel', 'recruitgo-calculator'); ?></a>
                            <button type="button"
                                class="button button-primary rgcc-next-button"><?php _e('Next', 'recruitgo-calculator'); ?></button>
                        </div>
                    </div>
                </div>
                
                <div id="calculator-step-1">
                    <div id="calculator-fields" class="rgcc-fields-container">
                        <!-- Fields will be populated via JavaScript -->
                        <div class="rgcc-empty-fields-message"
                            style="background-color: #f8f8f8; border: 2px dashed #ddd; padding: 20px; text-align: center; margin: 20px 0; border-radius: 4px;">
                            <h3 style="margin-top: 0; color: #555;">
                                <?php _e('No Fields Yet', 'recruitgo-calculator'); ?>
                            </h3>
                            <p style="font-size: 16px; color: #666;">
                                <?php _e('Drag fields from the left sidebar and drop them here to build your calculator.', 'recruitgo-calculator'); ?>
                            </p>
                            <div style="margin-top: 15px; font-size: 20px; color: #aaa;">
                                <i class="fas fa-arrow-left"></i>
                                <?php _e('Select fields from the left panel', 'recruitgo-calculator'); ?>
        </div>
                        </div>
            </div>
        </div>
        
                <div id="calculator-step-2" style="display: none;">
                    <div class="rgcc-step-2-container">
                        
                        <!-- Settings Panel has been moved to the header section -->
                        
                        <div class="rgcc-step-2-actions">
                            <div class="rgcc-formula-editor">
                                <div class="rgcc-formula-sidebar">
                                    <h3><?php _e('Calculator Fields', 'recruitgo-calculator'); ?></h3>
                                    <div class="rgcc-field-list" id="available-calculator-fields">
                                        <!-- This will be populated dynamically with JavaScript -->
        </div>

                                    <h3><?php _e('Operators', 'recruitgo-calculator'); ?></h3>
                                    <div class="rgcc-operators-list">
                                        <div class="rgcc-operator-item" data-operator="+">
                                            <span class="rgcc-operator-symbol">+</span>
                                            <span
                                                class="rgcc-operator-label"><?php _e('Addition', 'recruitgo-calculator'); ?></span>
                </div>
                                        <div class="rgcc-operator-item" data-operator="-">
                                            <span class="rgcc-operator-symbol">-</span>
                                            <span
                                                class="rgcc-operator-label"><?php _e('Subtraction', 'recruitgo-calculator'); ?></span>
                </div>
                                        <div class="rgcc-operator-item" data-operator="*">
                                            <span class="rgcc-operator-symbol">×</span>
                                            <span
                                                class="rgcc-operator-label"><?php _e('Multiplication', 'recruitgo-calculator'); ?></span>
                </div>
                                        <div class="rgcc-operator-item" data-operator="/">
                                            <span class="rgcc-operator-symbol">÷</span>
                                            <span
                                                class="rgcc-operator-label"><?php _e('Division', 'recruitgo-calculator'); ?></span>
                                        </div>
                                        <div class="rgcc-operator-item" data-operator="(">
                                            <span class="rgcc-operator-symbol">(</span>
                                            <span
                                                class="rgcc-operator-label"><?php _e('Left Parenthesis', 'recruitgo-calculator'); ?></span>
                                        </div>
                                        <div class="rgcc-operator-item" data-operator=")">
                                            <span class="rgcc-operator-symbol">)</span>
                                            <span
                                                class="rgcc-operator-label"><?php _e('Right Parenthesis', 'recruitgo-calculator'); ?></span>
                </div>
        </div>
        
                                    <h3><?php _e('Functions', 'recruitgo-calculator'); ?></h3>
                                    <div class="rgcc-functions-list">
                                        <div class="rgcc-function-item" data-function="sqrt">
                                            <span class="rgcc-function-name">sqrt</span>
                                            <span
                                                class="rgcc-function-desc"><?php _e('Square Root', 'recruitgo-calculator'); ?></span>
                </div>
                                        <div class="rgcc-function-item" data-function="pow">
                                            <span class="rgcc-function-name">pow</span>
                                            <span
                                                class="rgcc-function-desc"><?php _e('Power', 'recruitgo-calculator'); ?></span>
                </div>
                                        <div class="rgcc-function-item" data-function="ceil">
                                            <span class="rgcc-function-name">ceil</span>
                                            <span
                                                class="rgcc-function-desc"><?php _e('Ceil', 'recruitgo-calculator'); ?></span>
                </div>
                                        <div class="rgcc-function-item" data-function="floor">
                                            <span class="rgcc-function-name">floor</span>
                                            <span
                                                class="rgcc-function-desc"><?php _e('Floor', 'recruitgo-calculator'); ?></span>
                </div>
                                        <div class="rgcc-function-item" data-function="round">
                                            <span class="rgcc-function-name">round</span>
                                            <span
                                                class="rgcc-function-desc"><?php _e('Round', 'recruitgo-calculator'); ?></span>
                </div>
                                        <div class="rgcc-function-item" data-function="abs">
                                            <span class="rgcc-function-name">abs</span>
                                            <span
                                                class="rgcc-function-desc"><?php _e('Absolute', 'recruitgo-calculator'); ?></span>
                </div>

                                        <!-- New Conditional Functions -->
                                        <div class="rgcc-function-section">
                                            <h4>
                                                <?php _e('Conditional', 'recruitgo-calculator'); ?>
                                                <span class="rgcc-help-icon" data-tippy-content="<?php echo esc_attr('Use JavaScript-like conditions in formulas:

EXAMPLE: if ({field_number_1} > 5) { 100 }
This returns 100 when field_number_1 is greater than 5, or 0 otherwise.

COMPLETE EXAMPLE: if ({field_number_1} > 5) { 100 } else { 50 }
This returns 100 when field_number_1 is greater than 5, or 50 otherwise.

TROUBLESHOOTING:
1. If your condition isn\'t working, check the browser console (F12)
2. Make sure field values are set in the preview tab
3. Empty fields will be treated as 0 during evaluation
4. Spaces are allowed anywhere in the formula

TIP: The simplified if statement without else is now supported!
You can use either format:
- if (condition) { result }
- if (condition) { result } else { alternative }'); ?>"><i class="fas fa-question-circle"></i></span>
                                            </h4>
                                        </div>

                                        <div class="rgcc-function-item" data-function="if">
                                            <span class="rgcc-function-name">if</span>
                                            <span
                                                class="rgcc-function-desc"><?php _e('If Condition', 'recruitgo-calculator'); ?></span>
                                        </div>
                                        <div class="rgcc-function-item" data-function="else">
                                            <span class="rgcc-function-name">else</span>
                                            <span
                                                class="rgcc-function-desc"><?php _e('Else Statement', 'recruitgo-calculator'); ?></span>
                                        </div>

            </div>
            <div class="rgcc-settings-options" style="display: flex; flex-wrap: wrap; gap: 10px; margin-right: auto;">
                            <!-- <div class="rgcc-radio-group" style="background: #f5f5f5; padding: 5px 10px; border-radius: 4px; border: 1px solid #ddd;">
                                <span style="font-weight: bold; margin-right: 10px; white-space: nowrap;"><?php _e('Layout:', 'recruitgo-calculator'); ?></span>
                                <label style="margin-right: 10px; cursor: pointer; white-space: nowrap;">
                                    <input type="radio" name="layout" value="vertical" <?php checked(isset($calculator_settings['layout']) ? $calculator_settings['layout'] : 'vertical', 'vertical'); ?>>
                                    <?php _e('Vertical', 'recruitgo-calculator'); ?>
                                </label>
                                <label style="cursor: pointer; white-space: nowrap;">
                                    <input type="radio" name="layout" value="horizontal" <?php checked(isset($calculator_settings['layout']) ? $calculator_settings['layout'] : 'vertical', 'horizontal'); ?>>
                                    <?php _e('Horizontal', 'recruitgo-calculator'); ?>
                                </label>
                            </div> -->
                            <div class="rgcc-radio-group" style="background: #f5f5f5; padding: 5px 10px; border-radius: 4px; border: 1px solid #ddd;">
                                <span style="font-weight: bold; margin-right: 10px; white-space: nowrap;"><?php _e('Template:', 'recruitgo-calculator'); ?></span>
                                <label style="margin-right: 8px; cursor: pointer; white-space: nowrap;">
                                    <input type="radio" name="template" value="default" <?php checked(isset($calculator_settings['template']) ? $calculator_settings['template'] : 'default', 'default'); ?>>
                                    <?php _e('Default', 'cost-calculator'); ?>
                                </label>
                                <!-- <label style="margin-right: 8px; cursor: pointer; white-space: nowrap;">
                                    <input type="radio" name="template" value="modern" <?php checked(isset($calculator_settings['template']) ? $calculator_settings['template'] : 'default', 'modern'); ?>>
                                    <?php _e('Modern', 'cost-calculator'); ?>
                                </label>
                                <label style="cursor: pointer; white-space: nowrap;">
                                    <input type="radio" name="template" value="minimal" <?php checked(isset($calculator_settings['template']) ? $calculator_settings['template'] : 'default', 'minimal'); ?>>
                                    <?php _e('Minimal', 'cost-calculator'); ?>
                                </label> -->
                            </div>
                        </div>
            </div>

                            <div class="rgcc-formula-main">
                                <div class="rgcc-formula-tabs">
                                    <button type="button" class="rgcc-formula-tab active"
                                        data-tab="formulas"><?php _e('Formulas', 'recruitgo-calculator'); ?></button>
                                    <button type="button" class="rgcc-formula-tab"
                                        data-tab="preview"><?php _e('Preview', 'recruitgo-calculator'); ?></button>
        </div>
        
                                <div class="rgcc-formula-tab-content" id="formulas-tab">
                                    <div class="rgcc-formula-header">
                                        <h3><?php _e('Create Formulas', 'recruitgo-calculator'); ?></h3>
                                        <div class="rgcc-formula-actions">
                                            <!-- Load saved formulas button -->
                                            <!-- <?php if (!empty($formulas)): ?>
                                                <button type="button" id="rgcc-load-formulas" class="button"
                                                    title="<?php _e('Load Saved Formulas', 'recruitgo-calculator'); ?>">
                                                    <i class="fas fa-sync"></i>
                                                    <?php _e('Load Saved Formulas', 'recruitgo-calculator'); ?>
                                                    (<?php echo count($formulas); ?>)
                                                </button>
                                            <?php endif; ?> -->
                                        <button type="button"
                                            class="button rgcc-add-formula-btn"><?php _e('Add Formula', 'recruitgo-calculator'); ?></button>
                                        </div>
            </div>

                                    <div class="rgcc-formulas-container">
                                        <!-- Initially empty, formulas will be added dynamically -->
            </div>
            </div>

                                <div class="rgcc-formula-tab-content" id="preview-tab" style="display: none;">
                                    <div class="rgcc-preview-header">
                                        <h3><?php _e('Calculator Preview', 'recruitgo-calculator'); ?></h3>
                                        <div class="rgcc-view-toggles">
                                            <button type="button" class="rgcc-view-toggle active" data-view="desktop"><i
                                                    class="fas fa-desktop"></i></button>
                                            <button type="button" class="rgcc-view-toggle" data-view="mobile"><i
                                                    class="fas fa-mobile-alt"></i></button>
                                            <!-- <button type="button" class="rgcc-shortcode-btn"
                                                id="rgcc-generate-shortcode"><i class="fas fa-code"></i>
                                                <?php _e('Shortcode', 'recruitgo-calculator'); ?></button> -->
            </div>
                    </div>



                                    <div class="rgcc-preview-wrapper desktop-view">
                                        <div class="rgcc-preview-columns">
                                            <div class="rgcc-preview-left-column">
                                                <div class="rgcc-preview-container">
                                                    <!-- Input fields will be populated here -->
                </div>
            </div>
                                            <div class="rgcc-preview-right-column">
                                                <div class="rgcc-summary-container">
                                                    <div class="rgcc-summary-header">
                                                        <h3><?php _e('Summary', 'recruitgo-calculator'); ?></h3>
                                                        <button class="rgcc-summary-toggle"
                                                            aria-label="Toggle summary"><i
                                                                class="fas fa-chevron-up"></i></button>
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
                                                            <?php _e('Download PDF', 'recruitgo-calculator'); ?> <span
                                                                class="rgcc-demo-label">(Demo)</span>
                                                        </button>
            </div>
            </div>
            </div>
        </div>
            </div>
            </div>
            </div>
            </div>
        </div>
            </div>
            </form>
            </div>
            </div>
        </div>
        
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

<script type="text/javascript">
    document.addEventListener("DOMContentLoaded", function () {
        const nextButton = document.querySelector(".rgcc-next-button");
        const backButton = document.querySelector(".rgcc-back-button");
        const availableFields = document.querySelector(".rgcc-available-fields");
        const sidebar = document.querySelector(".rgcc-sidebar");
        const mainContent = document.querySelector(".rgcc-main");

        // Initialize calculator steps tracking
        window.calculatorCurrentStep = 1;

        // Note: The button click handlers are now managed by jQuery below
        // This code is kept for reference but the actual handling is done in the jQuery section
    });

    jQuery(document).ready(function ($) {
        let fieldCounter = <?php echo !empty($fields) ? count($fields) : 0; ?>;

        // Initialize confirmation dialog text
        if (typeof rgccEditorData === 'undefined') {
            window.rgccEditorData = {
                i18n: {
                    confirmDelete: 'Are you sure you want to delete this field?'
                }
            };
        }

        // Make available fields draggable (left side)
        $('.rgcc-field-item').draggable({
            helper: 'clone',
            connectToSortable: false,
            revert: 'invalid',
            appendTo: 'body',
            zIndex: 999,
            start: function (event, ui) {
                $(ui.helper).addClass('rgcc-dragging');
            }
        });

        // Make calculator fields container droppable and sortable (right side)
        $('#calculator-fields').droppable({
            accept: '.rgcc-field-item',
            activeClass: 'rgcc-dropzone-active',
            hoverClass: 'rgcc-dropzone-hover',
            drop: function (event, ui) {
                // Remove empty message if it exists
                $('.rgcc-empty-fields-message').remove();

                var fieldType = $(ui.draggable).data('type');
                fieldCounter++;
                var fieldId = 'field_' + fieldType + '_' + fieldCounter;
                var fieldLabel = $(ui.draggable).find('.rgcc-field-label').text();
                var fieldIcon = $(ui.draggable).find('.rgcc-field-icon i').attr('class');

                // Create the new calculator field
                var $newField = $(createCalculatorFieldHtml(fieldType, fieldId, fieldLabel, fieldIcon));
                $(this).append($newField);
                initializeCalculatorField($newField);
                updateFieldPositions();
            }
        }).sortable({
            placeholder: 'rgcc-field-placeholder',
            handle: '.rgcc-field-grip',
            items: '.rgcc-field',
            tolerance: 'pointer',
        update: function (event, ui) {
                updateFieldPositions();
            }
        });

        function createCalculatorFieldHtml(fieldType, fieldId, fieldLabel, fieldIcon) {
            return '<div id="' + fieldId + '" class="rgcc-field" data-type="' + fieldType + '">' +
                '<div class="rgcc-field-header">' +
                '<span class="rgcc-field-grip"><i class="fas fa-grip-vertical"></i></span>' +
                '<span class="rgcc-field-icon"><i class="' + fieldIcon + '"></i></span>' +
                '<span class="rgcc-field-label">' + fieldLabel + '</span>' +
                '<div class="rgcc-field-actions">' +
                '<button type="button" class="rgcc-edit-field"><i class="fas fa-cog"></i></button>' +
                '<button type="button" class="rgcc-delete-field"><i class="fas fa-trash"></i></button>' +
                '</div>' +
                '</div>' +
                '<div class="rgcc-field-settings">' +
                createFieldSettings(fieldType, fieldId) +
                '</div>' +
                '<input type="hidden" name="fields[' + fieldId + '][type]" value="' + fieldType + '">' +
                '<input type="hidden" class="field-position" name="fields[' + fieldId + '][position]" value="">' +
                '</div>';
        }

        function createFieldSettings(fieldType, fieldId) {
            var html = '<div class="rgcc-settings-content">' +
                '<div class="rgcc-setting-group">' +
                    '<div class="rgcc-setting-row">' +
                        '<label for="' + fieldId + '_label">Field Label <span class="required">*</span></label>' +
                        '<input type="text" id="' + fieldId + '_label" name="fields[' + fieldId + '][label]" class="widefat" required>' +
                '</div>' +
                    '<div class="rgcc-setting-row">' +
                        '<label for="' + fieldId + '_desc">Field Description</label>' +
                        '<textarea id="' + fieldId + '_desc" name="fields[' + fieldId + '][description]" class="widefat" rows="2"></textarea>' +
                    '</div>' +
                '</div>';

            // Add field-specific settings
            switch (fieldType) {
                case 'text':
                    html += '<div class="rgcc-setting-group">' +
                        '<h4>Text Field Settings</h4>' +
                        '<div class="rgcc-setting-row">' +
                            '<label for="' + fieldId + '_placeholder">Placeholder Text</label>' +
                            '<input type="text" id="' + fieldId + '_placeholder" name="fields[' + fieldId + '][placeholder]" class="widefat">' +
                        '</div>' +
                        '<div class="rgcc-setting-row rgcc-setting-inline">' +
                            '<label class="rgcc-checkbox-label">' +
                                '<input type="checkbox" name="fields[' + fieldId + '][required]" value="1">' +
                                'Required Field' +
                            '</label>' +
                        '</div>' +
                    '</div>';
                    break;

                case 'number':
                    html += '<div class="rgcc-setting-group">' +
                        '<h4>Number Field Settings</h4>' +
                        '<div class="rgcc-setting-row rgcc-setting-inline">' +
                            '<div class="rgcc-setting-col">' +
                                '<label for="' + fieldId + '_min">Min Value</label>' +
                                '<input type="number" id="' + fieldId + '_min" name="fields[' + fieldId + '][min]" class="small-text">' +
                            '</div>' +
                            '<div class="rgcc-setting-col">' +
                                '<label for="' + fieldId + '_max">Max Value</label>' +
                                '<input type="number" id="' + fieldId + '_max" name="fields[' + fieldId + '][max]" class="small-text">' +
                            '</div>' +
                            '<div class="rgcc-setting-col">' +
                                '<label for="' + fieldId + '_step">Step</label>' +
                                '<input type="number" id="' + fieldId + '_step" name="fields[' + fieldId + '][step]" class="small-text" value="1" min="0.01" step="0.01">' +
                            '</div>' +
                        '</div>' +
                        '<div class="rgcc-setting-row">' +
                            '<label for="' + fieldId + '_placeholder">Placeholder Text</label>' +
                            '<input type="text" id="' + fieldId + '_placeholder" name="fields[' + fieldId + '][placeholder]" class="widefat">' +
                        '</div>' +
                        '<div class="rgcc-setting-row rgcc-setting-inline">' +
                            '<label class="rgcc-checkbox-label">' +
                                '<input type="checkbox" name="fields[' + fieldId + '][required]" value="1">' +
                                'Required Field' +
                            '</label>' +
                        '</div>' +
                    '</div>';
                    break;

                case 'range':
                    html += '<div class="rgcc-setting-group">' +
                        '<h4>Range Slider Settings</h4>' +
                        '<div class="rgcc-setting-row rgcc-setting-inline">' +
                            '<div class="rgcc-setting-col">' +
                                '<label for="' + fieldId + '_min">Min Value</label>' +
                                '<input type="number" id="' + fieldId + '_min" name="fields[' + fieldId + '][min]" class="small-text" value="0">' +
                            '</div>' +
                            '<div class="rgcc-setting-col">' +
                                '<label for="' + fieldId + '_max">Max Value</label>' +
                                '<input type="number" id="' + fieldId + '_max" name="fields[' + fieldId + '][max]" class="small-text" value="100">' +
                            '</div>' +
                        '</div>' +
                        '<div class="rgcc-setting-row rgcc-setting-inline">' +
                            '<div class="rgcc-setting-col">' +
                                '<label for="' + fieldId + '_step">Step</label>' +
                                '<input type="number" id="' + fieldId + '_step" name="fields[' + fieldId + '][step]" class="small-text" value="1" min="0.01" step="0.01">' +
                            '</div>' +
                            '<div class="rgcc-setting-col">' +
                                '<label for="' + fieldId + '_default">Default Value</label>' +
                                '<input type="number" id="' + fieldId + '_default" name="fields[' + fieldId + '][default]" class="small-text" value="50">' +
                            '</div>' +
                        '</div>' +
                    '</div>';
                    break;

                case 'dropdown':
                case 'radio':
                case 'checkbox':
                    var fieldTypeLabel = fieldType.charAt(0).toUpperCase() + fieldType.slice(1);
                    html += '<div class="rgcc-setting-group">' +
                        '<h4>' + fieldTypeLabel + ' Options</h4>' +
                        '<div class="rgcc-setting-row">' +
                            '<div class="rgcc-options-table">' +
                                '<div class="rgcc-options-header">' +
                                    '<div class="rgcc-option-label">Label</div>' +
                                    '<div class="rgcc-option-value">Value <i class="fas fa-info-circle" title="The value used in calculations"></i></div>' +
                                    '<div class="rgcc-option-actions"></div>' +
                                '</div>' +
                                '<div class="rgcc-options-body">' +
                                    '<div class="rgcc-option-row">' +
                                        '<div class="rgcc-option-drag"><i class="fas fa-grip-vertical"></i></div>' +
                                        '<div class="rgcc-option-inputs">' +
                                            '<input type="text" class="rgcc-option-label-input" placeholder="Option label">' +
                                            '<input type="text" class="rgcc-option-value-input" placeholder="Option value">' +
                                        '</div>' +
                                        '<div class="rgcc-option-actions">' +
                                            '<button type="button" class="rgcc-delete-option"><i class="fas fa-times"></i></button>' +
                                        '</div>' +
                                    '</div>' +
                                '</div>' +
                                '<div class="rgcc-options-footer">' +
                                    '<button type="button" class="button rgcc-add-option">Add Option</button>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                        '<div class="rgcc-setting-row rgcc-setting-inline">' +
                            '<label class="rgcc-checkbox-label">' +
                                '<input type="checkbox" name="fields[' + fieldId + '][required]" value="1">' +
                                'Required Field' +
                            '</label>' +
                        '</div>' +
                    '</div>';
                    break;

                case 'switch':
                    html += '<div class="rgcc-setting-group">' +
                        '<h4>Switch Toggle Settings</h4>' +
                        '<div class="rgcc-setting-row rgcc-setting-inline">' +
                            '<div class="rgcc-setting-col">' +
                                '<label for="' + fieldId + '_on_text">ON Text</label>' +
                                '<input type="text" id="' + fieldId + '_on_text" name="fields[' + fieldId + '][on_text]" class="medium-text" value="Yes">' +
                            '</div>' +
                            '<div class="rgcc-setting-col">' +
                                '<label for="' + fieldId + '_off_text">OFF Text</label>' +
                                '<input type="text" id="' + fieldId + '_off_text" name="fields[' + fieldId + '][off_text]" class="medium-text" value="No">' +
                            '</div>' +
                        '</div>' +
                        '<div class="rgcc-setting-row rgcc-setting-inline">' +
                            '<div class="rgcc-setting-col">' +
                                '<label for="' + fieldId + '_on_value">ON Value</label>' +
                                '<input type="number" id="' + fieldId + '_on_value" name="fields[' + fieldId + '][on_value]" class="small-text" value="1">' +
                            '</div>' +
                            '<div class="rgcc-setting-col">' +
                                '<label for="' + fieldId + '_off_value">OFF Value</label>' +
                                '<input type="number" id="' + fieldId + '_off_value" name="fields[' + fieldId + '][off_value]" class="small-text" value="0">' +
                            '</div>' +
                        '</div>' +
                        '<div class="rgcc-setting-row rgcc-setting-inline">' +
                            '<label class="rgcc-checkbox-label">' +
                                '<input type="checkbox" name="fields[' + fieldId + '][default_on]" value="1">' +
                                'Default to ON position' +
                            '</label>' +
                        '</div>' +
                    '</div>';
                    break;
            }

            html += '<div class="rgcc-setting-actions">' +
                '<button type="button" class="button rgcc-back-to-fields">Done</button>' +
                '</div></div>';

            return html;
        }

        // Initialize calculator fields
        function initializeCalculatorField($field) {
            // Set field label default
            var fieldLabel = $field.find('.rgcc-field-label').text();
            $field.find('input[name="fields[' + $field.attr('id') + '][label]"]').val(fieldLabel);
            
            // Add field settings toggle
            // $field.find('.rgcc-edit-field').on('click', function (e) {
            //     e.preventDefault();
            //     // Hide all other fields
            //     $('.rgcc-field').not($field).hide();
            //     // Show this field's settings
            //     $field.addClass('rgcc-field-editing');
            //     $field.find('.rgcc-field-settings').slideDown(200);
            // });

            $field.find('.rgcc-edit-field').on('click', function (e) {
                e.preventDefault();

                // Check if this field is already open
                if ($field.hasClass('rgcc-field-editing')) {
                    // Close it if it's open
                    $field.removeClass('rgcc-field-editing');
                    $field.find('.rgcc-field-settings').slideUp(200);
                } else {
                    // Close all other fields before opening this one
                    $('.rgcc-field').not($field).removeClass('rgcc-field-editing').find('.rgcc-field-settings').slideUp(200);

                    // Open this field
                $field.addClass('rgcc-field-editing');
                $field.find('.rgcc-field-settings').slideDown(200);
                }
            });


            // Back to fields button
            $field.find('.rgcc-back-to-fields').on('click', function (e) {
                e.preventDefault();
                // Show all fields
                $('.rgcc-field').show();
                // Hide settings
                $field.removeClass('rgcc-field-editing');
                $field.find('.rgcc-field-settings').slideUp(200);
            });
            
            // Handle field deletion
            $field.find('.rgcc-delete-field').on('click', function (e) {
                e.preventDefault();
                e.stopPropagation();

                if (confirm(rgccEditorData.i18n.confirmDelete)) {
                    $field.fadeOut(200, function () {
                        $field.remove();
                        updateFieldPositions();
                        
                        // If no fields left, show the empty message
                        if ($('#calculator-fields').children('.rgcc-field').length === 0) {
                            $('#calculator-fields').append('<div class="rgcc-empty-fields-message"><p>' +
                                '<?php _e("Drag fields here from the left sidebar to build your calculator.", "recruitgo-calculator"); ?>' +
                                '</p></div>');
                        }
                    });
                }
            });
        }

        // Update field positions
        function updateFieldPositions() {
            $('.rgcc-field').each(function (index) {
                $(this).find('.field-position').val(index);
            });
        }

        // Initialize existing calculator fields on page load
        $('.rgcc-field').each(function () {
            initializeCalculatorField($(this));
        });

        // Handle navigation between steps
        $('.rgcc-next-button').on('click', function () {
            // Save the current step data
            var currentStep = $('#calculator-step-1').is(':visible') ? 1 : 2;

            if (currentStep === 1) {
                // Validate calculator name
                var calculatorName = $('#calculator_name').val();
                if (!calculatorName) {
                    alert('<?php _e("Please enter a calculator name", "recruitgo-calculator"); ?>');
                    $('#calculator_name').focus();
                    return;
                }

                // Check if at least one field has been added to the calculator
                if ($('#calculator-fields').length === 0) {
                    alert('<?php _e("Please add at least one field to your calculator", "recruitgo-calculator"); ?>');
                    return;
                }

                // Populate field list for Step 2
                populateCalculatorFields();

                // Hide step 1 and show step 2
                $('#calculator-step-1').hide();
                $('#calculator-step-2').show();

                // Hide available fields in the left sidebar when moving to step 2
                $('.rgcc-available-fields').addClass('hidden');
                $('.rgcc-sidebar').addClass('hidden');
                $('.rgcc-main').addClass('full-width');

                // Show back button
                $('.rgcc-back-button').show();

                // Update next button to show "Save" instead of "Next"
                $(this).text('<?php _e("Save Calculator", "recruitgo-calculator"); ?>');

                // Update page state to step 2
                window.calculatorCurrentStep = 2;
            } else {
                // Handle step 2 next button
                // Here you would normally save the entire calculator
                $('#calculator-form').submit();
            }
        });

        // Handle back button click
        $('.rgcc-back-button').on('click', function () {
            // Show step 1 and hide step 2
            $('#calculator-step-1').show();
            $('#calculator-step-2').hide();

            // Show available fields in the left sidebar when returning to step 1
            $('.rgcc-available-fields').removeClass('hidden');
            $('.rgcc-sidebar').removeClass('hidden');
            $('.rgcc-main').removeClass('full-width');

            // Hide back button since we're back at step 1
            $(this).hide();

            // Reset next button text back to "Next"
            $('.rgcc-next-button').text('<?php _e("Next", "recruitgo-calculator"); ?>');

            // Update page state to step 1
            window.calculatorCurrentStep = 1;
        });

        // Handle form submission for saving the calculator
        $('#calculator-form').on('submit', function (e) {
            e.preventDefault();
            saveCalculator();
        });

        // Function to collect and save calculator data
        function saveCalculator() {
            // Show loading indicator
            const $saveBtn = $('.rgcc-next-button');
            const originalBtnText = $saveBtn.text();
            $saveBtn.text('<?php _e("Saving...", "recruitgo-calculator"); ?>').prop('disabled', true);

            // Get calculator data
            const calculatorName = $('#calculator_name').val();

            // Collect all field data
            const fields = [];

            // Debug message to help diagnose field collection
            console.log('Collecting fields from:', $('#calculator-fields, .rgcc-fields-container'));

            // Use both classes to ensure we find the fields
            $('#calculator-fields .rgcc-field, .rgcc-fields-container .rgcc-field').each(function (index) {
                const $field = $(this);
                console.log($field);
                const fieldId = $field.attr('id') || 'field_' + (index + 1);
                const fieldType = $field.data('type');
                const fieldLabel = $field.find('.rgcc-field-label').text();
                // const fieldLabel = $field.find('input[name="fields[' + fieldId + '][label]"]').val() || $field.find('.rgcc-field-label').text();

                console.log('Processing field:', { fieldId, fieldType, fieldLabel });

                // Get field settings
                const fieldSettings = {};

                // Add basic settings for each field type
                if (fieldType === 'text') {
                    fieldSettings.placeholder = $field.find('input[name="fields[' + fieldId + '][placeholder]"]').val() || '';
                    fieldSettings.required = $field.find('input[name="fields[' + fieldId + '][required]"]').prop('checked') || false;
                    fieldSettings.label = $field.find('input[name="fields[' + fieldId + '][label]"]').val() || $field.find('.rgcc-field-label').text();
                } else if (fieldType === 'number') {
                    fieldSettings.default = $field.find('input[name="fields[' + fieldId + '][default]"]').val() || '0';
                    fieldSettings.min = $field.find('input[name="fields[' + fieldId + '][min]"]').val() || '';
                    fieldSettings.max = $field.find('input[name="fields[' + fieldId + '][max]"]').val() || '';
                    fieldSettings.step = $field.find('input[name="fields[' + fieldId + '][step]"]').val() || '1';
                    fieldSettings.unit = $field.find('input[name="fields[' + fieldId + '][unit]"]').val() || '';
                    fieldSettings.required = $field.find('input[name="fields[' + fieldId + '][required]"]').prop('checked') || false;
                    fieldSettings.label = $field.find('input[name="fields[' + fieldId + '][label]"]').val() || $field.find('.rgcc-field-label').text();
                } else if (fieldType === 'dropdown' || fieldType === 'radio' || fieldType === 'checkbox') {
                    // Handle options for select elements
                    // First force update of the hidden textarea from the UI
                    var $optionsBody = $field.find('.rgcc-options-body');

                    // Use a more robust selector to find the textarea - look in both the field and field settings
                    var $optionsTextarea = $('textarea[name="fields[' + fieldId + '][options]"]');
                    if (!$optionsTextarea.length) {
                        // Try to find it by different selector
                        $optionsTextarea = $('[name="fields[' + fieldId + '][options]"]');
                    }

                    console.log('Finding options textarea for field ' + fieldId + ':', $optionsTextarea.length ? 'Found' : 'Not found');

                    // If the options body exists, update the textarea from the UI first
                    if ($optionsBody.length) {
                        var optionsArray = [];
                        $optionsBody.find('.rgcc-option-row').each(function () {
                            var label = $(this).find('.rgcc-option-label input').val();
                            var value = $(this).find('.rgcc-option-value input').val();

                            // Add null/undefined checks before calling trim()
                            if (label && typeof label === 'string') {
                                label = label.trim();
                                if (value && typeof value === 'string') {
                                    value = value.trim();
                                    if (value && label !== value) {
                                        optionsArray.push(label + '|' + value);
                                    } else {
                                        optionsArray.push(label);
                                    }
                                } else {
                                    optionsArray.push(label);
                                }
                            }
                        });

                        // Update the textarea value
                        if (optionsArray.length > 0 && $optionsTextarea.length) {
                            $optionsTextarea.val(optionsArray.join('\n'));
                            console.log('Updated options textarea before save for ' + fieldId + ':', optionsArray);
                        }
                    }

                    // Try to get options text from various possible sources
                    var optionsText = '';

                    // First try the textarea
                    if ($optionsTextarea.length) {
                        optionsText = $optionsTextarea.val() || '';
                    }
                    // If that fails, try to get from the field data
                    else if ($field.data('options')) {
                        var dataOptions = $field.data('options');
                        if (Array.isArray(dataOptions)) {
                            optionsText = dataOptions.map(function (opt) {
                                if (typeof opt === 'object') {
                                    if (opt.label && opt.value && opt.label !== opt.value) {
                                        return opt.label + '|' + opt.value;
                                    }
                                    return opt.label || opt.value || '';
                                }
                                return opt;
                            }).join('\n');
                        } else if (typeof dataOptions === 'string') {
                            optionsText = dataOptions;
                        }
                    }

                    fieldSettings.options = [];

                    // Store the original options text for debugging and backup
                    fieldSettings.optionsText = optionsText;

                    console.log('Options text for ' + fieldId + ':', optionsText);

                    if (optionsText) {
                        const optionLines = optionsText.split('\n');
                        optionLines.forEach(function (line, index) {
                            if (line.trim()) {
                                const parts = line.split('|');
                                const option = {
                                    label: parts[0].trim() || '',
                                    value: parts.length > 1 ? parts[1].trim() : parts[0].trim()
                                };
                                fieldSettings.options.push(option);
                                console.log('Added option ' + (index + 1) + ':', option);
                            }
                        });
                    }

                    // Ensure we have at least one option
                    if (fieldSettings.options.length === 0) {
                        console.warn('No options found for ' + fieldId + ', adding a default option');
                        fieldSettings.options.push({
                            label: 'Option 1',
                            value: 'Option 1'
                        });
                    }

                    fieldSettings.label = $field.find('input[name="fields[' + fieldId + '][label]"]').val() || $field.find('.rgcc-field-label').text();
                    fieldSettings.required = $field.find('input[name="fields[' + fieldId + '][required]"]').prop('checked') || false;
                    console.log('Final fieldSettings for ' + fieldId + ':', fieldSettings);
                } else if (fieldType === 'range') {
                    fieldSettings.min = $field.find('input[name="fields[' + fieldId + '][min]"]').val() || '0';
                    fieldSettings.max = $field.find('input[name="fields[' + fieldId + '][max]"]').val() || '100';
                    fieldSettings.step = $field.find('input[name="fields[' + fieldId + '][step]"]').val() || '1';
                    fieldSettings.label = $field.find('input[name="fields[' + fieldId + '][label]"]').val() || $field.find('.rgcc-field-label').text();
                    fieldSettings.default = $field.find('input[name="fields[' + fieldId + '][default]"]').val() || '50';
                }
                console.log("fieldSettings",fieldSettings)
                fields.push({
                    id: fieldId,
                    type: fieldType,
                    label: fieldLabel,
                    // name: 'field_' + fieldId.replace(/[^a-z0-9]/gi, '_').toLowerCase(),
                    name: fieldId.toLowerCase().includes('field')
                        ? fieldId
                        : 'field_' + fieldId.replace(/[^a-z0-9]/gi, '_').toLowerCase(),
                    description: $field.find('textarea[name="fields[' + fieldId + '][description]"]').val() || '',
                    settings: fieldSettings,
                    // Store the numeric ID part for formula references
                    field_number: fieldId.match(/\d+/) ? fieldId.match(/\d+/)[0] : ''
                });
            });

            // Log collected fields for debugging
            console.log('Fields to save:', fields);

            // Collect all formula data
            const formulas = [];
            $('.rgcc-formula-item').each(function () {
                const $formula = $(this);
                const formulaName = $formula.find('.rgcc-formula-name-input').val();
                const formulaExpression = $formula.find('input[name="formula_expression[]"]').val();
                const hiddenState = $formula.find('.rgcc-hidden-state').val() || '0'; // Get hidden state
                console.log('Formula "' + formulaName + '" hidden state:', hiddenState);
                
                if (formulaName && formulaExpression) {
                    formulas.push({
                        name: formulaName,
                        formula: formulaExpression,
                        description: '',
                        hidden: parseInt(hiddenState) , // Add hidden state
                        settings: {
                            unit_symbol: $formula.find('input[name="formula_unit_symbol[]"]').val() || '$',
                            symbol_position: $formula.find('select[name="formula_symbol_position[]"]').val() || 'left',
                            thousands_separator: $formula.find('select[name="formula_thousands_separator[]"]').val() || ',',
                            decimal_separator: $formula.find('select[name="formula_decimal_separator[]"]').val() || '.',
                            decimals: $formula.find('input[name="formula_decimals[]"]').val() || '2'
                        }
                    });
                }
            });
            
            console.log('Full formulas data to be sent:', formulas);

            // Collect conditions if any
            const conditions = $('#calculator_conditions').val() || '[]';
            
            // Get the selected template from the radio buttons
            const selectedTemplate = $('input[name="template"]:checked').val() || 'default';
            console.log('Selected template:', selectedTemplate);
            
            // Prepare data for AJAX
            const data = {
                action: 'rgcc_save_calculator',
                nonce: '<?php echo wp_create_nonce('rgcc_editor_nonce'); ?>',
                calculator_id: <?php echo $calculator_id ?? 0; ?>,
                name: calculatorName,
                fields: JSON.stringify(fields),
                formulas: JSON.stringify(formulas),
                conditions: conditions,
                // Add general settings
                currency: '$',
                currency_position: 'before',
                decimal_places: 2,
                thousand_separator: ',',
                decimal_separator: '.',
                color_scheme: 'light',
                layout: $('input[name="layout"]:checked').val() || 'vertical',
                template: $('input[name="template"]:checked').val() || 'default',
                show_total: true,
                show_subtotals: true,
                lead_capture: false,
                pdf_download: true,
                email_results: false
            };
            console.log("data",data)
            // Send AJAX request
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: data,
                success: function (response) {
                    if (response.success) {
                        // Show success message
                        alert(response.data.message);

                        // Redirect to calculators list
                        window.location.href = '<?php echo admin_url('admin.php?page=cost-calculator'); ?>';
                    } else {
                        // Show error message
                        alert(response.data.message || '<?php _e("An error occurred while saving the calculator.", "recruitgo-calculator"); ?>');
                        $saveBtn.text(originalBtnText).prop('disabled', false);
                    }
                },
                error: function () {
                    // Show general error message
                    alert('<?php _e("An error occurred while saving the calculator. Please try again.", "recruitgo-calculator"); ?>');
                    $saveBtn.text(originalBtnText).prop('disabled', false);
                }
            });
        }

        // Populate calculator fields list for the formula editor
        function populateCalculatorFields() {
            var $fieldList = $('#available-calculator-fields');
            $fieldList.empty();

            // Loop through all the fields in the calculator
            $('.rgcc-field').each(function (index) {
                var fieldId = $(this).attr('id');
                // Make sure we have a valid field ID that can be used in formulas
                if (!fieldId || !fieldId.match(/\d+/)) {
                    console.warn('Field without proper ID found:', $(this));
                    fieldId = 'field_' + (index + 1);
                    // Set the ID if it's missing
                    $(this).attr('id', fieldId);
                }

                var fieldType = $(this).data('type');
                var fieldLabel = $(this).find('.rgcc-field-label').text() || 'Field ' + (index + 1);
                var fieldIcon = '';

                // Set icon based on field type
                switch (fieldType) {
                    case 'text':
                        fieldIcon = '<i class="fas fa-font"></i>';
                        break;
                    case 'number':
                        fieldIcon = '<i class="fas fa-calculator"></i>';
                        break;
                    case 'dropdown':
                        fieldIcon = '<i class="fas fa-caret-square-down"></i>';
                        break;
                    case 'radio':
                        fieldIcon = '<i class="fas fa-dot-circle"></i>';
                        break;
                    case 'checkbox':
                        fieldIcon = '<i class="fas fa-check-square"></i>';
                        break;
                    case 'switch':
                        fieldIcon = '<i class="fas fa-toggle-on"></i>';
                        break;
                    case 'range':
                        fieldIcon = '<i class="fas fa-sliders-h"></i>';
                        break;
                    default:
                        fieldIcon = '<i class="fas fa-square"></i>';
                }

                // Create field item element
                var $fieldItem = $('<div class="rgcc-field-item" data-field-id="' + fieldId + '"></div>');
                $fieldItem.append('<span class="rgcc-field-icon">' + fieldIcon + '</span>');
                $fieldItem.append('<span class="rgcc-field-label">' + fieldLabel + ' <small>(' + fieldId + ')</small></span>');

                // Add to the list
                $fieldList.append($fieldItem);

                // Add to condition selects
                $('.rgcc-condition-field, .rgcc-condition-target').each(function () {
                    $(this).append('<option value="' + fieldId + '">' + fieldLabel + ' (' + fieldId + ')</option>');
                });
            });

            // Make field items draggable for formula building
            $('.rgcc-field-item, .rgcc-operator-item, .rgcc-function-item').draggable({
                helper: 'clone',
                opacity: 0.7,
                cursor: 'move',
                revert: 'invalid'
            });

            // Make formula expression inputs droppable
            $('input[name="formula_expression[]"]').droppable({
                accept: '.rgcc-field-item, .rgcc-operator-item, .rgcc-function-item',
                drop: function (event, ui) {
                    var $input = $(this);
                    var currentValue = $input.val();
                    var element = '';

                    if (ui.draggable.hasClass('rgcc-field-item')) {
                        element = '{' + ui.draggable.data('field-id') + '}';
                    } else if (ui.draggable.hasClass('rgcc-operator-item')) {
                        element = ' ' + ui.draggable.data('operator') + ' ';
                    } else if (ui.draggable.hasClass('rgcc-function-item')) {
                        element = ui.draggable.data('function') + '()';
                    }

                    // Add element to formula
                    $input.val(currentValue + element);
                }
            });
        }

        // Tab switching for formula editor
        $('.rgcc-formula-tab').on('click', function () {
            $('.rgcc-formula-tab').removeClass('active');
            $(this).addClass('active');

            var tab = $(this).data('tab');
            $('.rgcc-formula-tab-content').hide();
            $('#' + tab + '-tab').show();
            console.log('Preview tab CLICKEDDDD')
        });

        // Special handler for preview tab to update the preview
        $('.rgcc-formula-tab[data-tab="preview"]').on('click', function () {
            console.log('Preview tab CLICKEDDDD 22222')
            populatePreview();
            
            // Force formulas to be calculated after a delay
            setTimeout(function() {
                console.log('Preview tab clicked - calculating formulas');
                calculateResults();
                
                // Also evaluate with the formula condition handler if available
                if (window.formulaTools && typeof window.formulaTools.evaluateFormulas === 'function') {
                    window.formulaTools.evaluateFormulas();
                }
            }, 500);
        });
        
        // Add event listener for field changes in the preview to recalculate formulas
        $(document).on('change input', '.rgcc-preview-field, .rgcc-radio-group input, .rgcc-checkbox-group input', function() {
            console.log('Field value changed - recalculating formulas');
            
            // Throttle calculations during rapid input
            clearTimeout(window.formulaCalculationTimeout);
            window.formulaCalculationTimeout = setTimeout(function() {
                calculateResults();
                
                // Also evaluate with the formula condition handler if available
                if (window.formulaTools && typeof window.formulaTools.evaluateFormulas === 'function') {
                    window.formulaTools.evaluateFormulas();
                }
            }, 300);
        });

        // Update the add formula function to include an editable input for the formula name
        $('.rgcc-add-formula-btn').on('click', function () {
            var $container = $('.rgcc-formulas-container');
            var formulaCount = $container.children().length + 1;

            var $newFormula = $('<div class="rgcc-formula-item"></div>');
            $newFormula.append(
                '<div class="rgcc-formula-item-header">' +
                '<input type="text" class="rgcc-formula-name-input" value="<?php _e("Formula", "recruitgo-calculator"); ?> ' + formulaCount + '" />' +
                // '<div style="color: rgb(25, 123, 255); border: 2px solid rgb(25, 123, 255); border-radius: 20px; background-color: white; padding: 10px; font-weight: bold;">{formula_'+formulaCount+'}</div>' +
                '<div class="rgcc-formula-actions">' +
                '<button type="button" class="rgcc-formula-settings" title="Formula Settings"><i class="fas fa-cog"></i></button>' +
                '<button type="button" class="rgcc-delete-formula" title="Delete Formula"><i class="fas fa-trash"></i></button>' +
                '</div>' +
                '</div>' +
                '<div class="rgcc-formula-expression">' +
                '<input type="text" name="formula_expression[]" class="widefat" placeholder="<?php _e("Build your formula here...", "recruitgo-calculator"); ?>">' +
                '</div>' +
                '<div class="rgcc-formula-settings-panel" style="display: none;">' +
                '<div class="rgcc-setting-row">' +
                '<label>Unit Symbol</label>' +
                '<input type="text" name="formula_unit_symbol[]" class="widefat" value="$">' +
                '</div>' +
                '<div class="rgcc-setting-row">' +
                '<label>Position</label>' +
                '<select name="formula_symbol_position[]" class="widefat">' +
                '<option value="left">Left with space</option>' +
                '<option value="left-no-space">Left</option>' +
                '<option value="right">Right with space</option>' +
                '<option value="right-no-space">Right</option>' +
                '</select>' +
                '</div>' +
                '<div class="rgcc-setting-row">' +
                '<label>Thousands separator</label>' +
                '<select name="formula_thousands_separator[]" class="widefat">' +
                '<option value="comma">Comma</option>' +
                '<option value="dot">Dot</option>' +
                '<option value="space">Space</option>' +
                '<option value="none">None</option>' +
                '</select>' +
                '</div>' +
                '<div class="rgcc-setting-row">' +
                '<label>Decimal separator</label>' +
                '<select name="formula_decimal_separator[]" class="widefat">' +
                '<option value="dot">Dot</option>' +
                '<option value="comma">Comma</option>' +
                '</select>' +
                '</div>' +
                '<div class="rgcc-setting-row">' +
                '<label>Number of decimals</label>' +
                '<input type="number" name="formula_decimals[]" class="small-text" value="2" min="0" max="10">' +
                '</div>' +
                '</div>'
            );

            $container.append($newFormula);

            // Make new formula input droppable
            $newFormula.find('input[name="formula_expression[]"]').droppable({
                accept: '.rgcc-field-item, .rgcc-operator-item, .rgcc-function-item',
                drop: function (event, ui) {
                    var $input = $(this);
                    var currentValue = $input.val();
                    var element = '';

                    if (ui.draggable.hasClass('rgcc-field-item')) {
                        element = '{' + ui.draggable.data('field-id') + '}';
                    } else if (ui.draggable.hasClass('rgcc-operator-item')) {
                        element = ' ' + ui.draggable.data('operator') + ' ';
                    } else if (ui.draggable.hasClass('rgcc-function-item')) {
                        element = ui.draggable.data('function') + '()';
                    }

                    // Add element to formula
                    $input.val(currentValue + element);
                }
            });

            // Add delete handler
            $newFormula.find('.rgcc-delete-formula').on('click', function () {
                if (confirm('<?php _e("Are you sure you want to delete this formula?", "recruitgo-calculator"); ?>')) {
                    $newFormula.remove();
                }
            });
        });

        // Delete formula
        $(document).on('click', '.rgcc-delete-formula', function () {
            if (confirm('<?php _e("Are you sure you want to delete this formula?", "recruitgo-calculator"); ?>')) {
                $(this).closest('.rgcc-formula-item').remove();
            }
        });

        // Add new condition
        // $('.rgcc-add-condition').on('click', function() {
        //     var conditionCount = $('.rgcc-condition-item').length + 1;
        //     var $container = $('.rgcc-conditions-container');

        //     var $newCondition = $('<div class="rgcc-condition-item"></div>');
        //     $newCondition.html(
        //         '<div class="rgcc-condition-item-header">' +
        //         '<input type="text" class="rgcc-condition-name-input" value="<?php _e("Condition", "recruitgo-calculator"); ?> ' + conditionCount + '" />' +
        //         '<div class="rgcc-condition-actions">' +
        //         '<button type="button" class="rgcc-condition-test" title="Test Condition"><i class="fas fa-play"></i></button>' +
        //         '<button type="button" class="rgcc-condition-delete" title="Delete Condition"><i class="fas fa-trash"></i></button>' +
        //         '</div>' +
        //         '</div>' +
        //         '<div class="rgcc-condition-expression">' +
        //         '<textarea class="rgcc-condition-code" placeholder="// Enter your condition here using if-else statements\n// Example:\nif (field_1 > 100) {\n    show(field_2);\n} else {\n    hide(field_2);\n}"></textarea>' +
        //         '</div>'
        //     );

        //     $container.append($newCondition);
        // });
        
        // Delete condition
        $(document).on('click', '.rgcc-condition-delete', function () {
            $(this).closest('.rgcc-condition-item').remove();
        });
        
        // Test condition
        $(document).on('click', '.rgcc-condition-test', function () {
            var conditionCode = $(this).closest('.rgcc-condition-item').find('.rgcc-condition-code').val();
            try {
                // Save the code to be executed during preview
                $(this).closest('.rgcc-condition-item').attr('data-condition-active', 'true');
                
                // Switch to preview tab to see results
                $('.rgcc-formula-tab[data-tab="preview"]').click();
                
                // Show success message
                alert('Condition activated! Check the preview tab to see the results.');
            } catch (e) {
                alert('Error in condition: ' + e.message);
            }
        });
        
        // Help modal
        $('.rgcc-condition-help').on('click', function () {
            $('.rgcc-condition-help-modal').show();
        });
        
        $('.rgcc-condition-help-close').on('click', function () {
            $('.rgcc-condition-help-modal').hide();
        });
        
        // Close help modal when clicking outside
        $(window).on('click', function (e) {
            if ($(e.target).hasClass('rgcc-condition-help-modal')) {
                $('.rgcc-condition-help-modal').hide();
            }
        });

        // Function to evaluate and apply conditions
        function evaluateConditions() {
            $('.rgcc-condition-item[data-condition-active="true"]').each(function () {
                var conditionCode = $(this).find('.rgcc-condition-code').val();
                if (!conditionCode) return;
                
                try {
                    // Create a sandbox environment with available functions and fields
                    var sandbox = {
                        // Field values from the preview
                        getFieldValue: function (fieldId) {
                            var $field = $('#preview-' + fieldId);
                            if ($field.length === 0) return null;
                            
                            // Handle different field types
                            if ($field.is('input[type="checkbox"]')) {
                                return $field.prop('checked');
                            } else if ($field.is('input[type="radio"]')) {
                                return $('input[name="preview-' + fieldId + '"]:checked').val();
                            } else {
                                return $field.val();
                            }
                        },
                        
                        // Actions that can be performed
                        show: function (fieldId) {
                            $('#preview-' + fieldId).closest('.rgcc-preview-item').show();
                        },
                        
                        hide: function (fieldId) {
                            $('#preview-' + fieldId).closest('.rgcc-preview-item').hide();
                        },
                        
                        setValue: function (fieldId, value) {
                            var $field = $('#preview-' + fieldId);
                            if ($field.length === 0) return;
                            
                            if ($field.is('input[type="checkbox"]')) {
                                $field.prop('checked', Boolean(value)).trigger('change');
                            } else if ($field.is('input[type="radio"]')) {
                                $('input[name="preview-' + fieldId + '"][value="' + value + '"]').prop('checked', true).trigger('change');
                            } else {
                                $field.val(value).trigger('change');
                            }
                        },
                        
                        discount: function (formulaName, percentage) {
                            var formulaId = formulaName.replace(/\s+/g, '-').toLowerCase();
                            var $formulaValue = $('.rgcc-formula-result[data-formula-id="' + formulaId + '"] .rgcc-formula-result-value');
                            if ($formulaValue.length) {
                                var value = parseFloat($formulaValue.text().replace(/[^0-9.-]+/g, ''));
                                var discountedValue = value * (1 - (percentage / 100));
                                
                                // Format and display the discounted value
                                var unitSymbol = $('.rgcc-formula-item:first').find('input[name="formula_unit_symbol[]"]').val() || '$';
                                $formulaValue.text(unitSymbol + discountedValue.toFixed(2));
                                
                                // Update the total if necessary
                                updateTotal();
                            }
                        }
                    };
                    
                    // Create field variables dynamically
                    $('.rgcc-field').each(function () {
                        var fieldId = $(this).attr('id');
                        // Create a dynamic property for each field
                        Object.defineProperty(sandbox, 'field_' + fieldId, {
                            get: function () {
                                return sandbox.getFieldValue(fieldId);
                            },
                            set: function (value) {
                                sandbox.setValue(fieldId, value);
                            }
                        });
                    });
                    
                    // Replace direct field references with getFieldValue calls
                    var processedCode = conditionCode.replace(/field_(\d+)(?!\s*=)/g, 'getFieldValue("$1")');
                    processedCode = processedCode.replace(/field_(\d+)\s*=\s*([^;]+);/g, 'setValue("$1", $2);');
                    
                    // Execute the condition code in the sandbox
                    new Function('show', 'hide', 'setValue', 'getFieldValue', 'discount', processedCode)
                        .call(sandbox, sandbox.show, sandbox.hide, sandbox.setValue, sandbox.getFieldValue, sandbox.discount);
                    
                } catch (e) {
                    console.error('Error evaluating condition:', e);
                }
            });
        }
        
        // Update total when formula values change
        function updateTotal() {
            var total = 0;
            $('.rgcc-formula-result .rgcc-formula-result-value').each(function () {
                var value = parseFloat($(this).text().replace(/[^0-9.-]+/g, ''));
                if (!isNaN(value)) {
                    total += value;
                }
            });
            
            var unitSymbol = $('.rgcc-formula-item:first').find('input[name="formula_unit_symbol[]"]').val() || '$';
            $('.rgcc-formula-total-value').text(unitSymbol + total.toFixed(2));
        }
        
        // Execute conditions when switching to preview tab
        $('.rgcc-formula-tab[data-tab="preview"]').on('click', function () {
            // Wait for the preview to be populated
            setTimeout(function () {
                // Try both the old-style conditions and new structured conditions
                if (typeof evaluateConditions === 'function') {
                evaluateConditions();
                }

                // Run our structured conditions if available
                if (typeof evaluateStructuredConditions === 'function') {
                    evaluateStructuredConditions();
                }
            }, 500);
        });
        
        // Execute conditions after preview update
        var originalPopulatePreview = populatePreview;
        populatePreview = function () {
            originalPopulatePreview();
            // Wait for the DOM to be updated
            setTimeout(function () {
                evaluateConditions();
            }, 200);
        };

        // Handle formula name editing
        $(document).on('focus', '.rgcc-formula-name-input', function () {
            $(this).data('original-value', $(this).val());
        }).on('blur', '.rgcc-formula-name-input', function () {
            var $input = $(this);
            var newValue = $input.val().trim();
            if (newValue === '') {
                alert('<?php _e('Formula name cannot be empty.', 'recruitgo-calculator'); ?>');
                $input.val($input.data('original-value'));
                } else {
                // Update the formula name in the data structure if needed
                console.log('Formula name updated to:', newValue);
            }
        });

        // Event listener for view toggle buttons
        $('.rgcc-view-toggle').on('click', function () {
            $('.rgcc-view-toggle').removeClass('active');
            $(this).addClass('active');
            
            var view = $(this).data('view');
            $('.rgcc-preview-wrapper').removeClass('desktop-view mobile-view');
            $('.rgcc-preview-wrapper').addClass(view + '-view');
        });

        // Function to populate the preview tab
        function populatePreview() {
            var $previewContainer = $('.rgcc-preview-left-column .rgcc-preview-container');
            var $summaryTableBody = $('.rgcc-summary-table-body');
            var $formulaResults = $('.rgcc-formula-results');
            
            $previewContainer.empty();
            $summaryTableBody.empty();
            $formulaResults.empty();
            
            // Add calculator title
            var calculatorName = $('#calculator_name').val() || 'Untitled';
            $previewContainer.append('<h2 class="rgcc-preview-title">' + calculatorName + '</h2>');
            console.log("Addingg fields")
            // Add fields to the preview
            $('.rgcc-field').each(function () {
                var fieldType = $(this).data('type');
                // Use the user-entered label instead of the field type label
                var fieldLabel = $(this).find('input[name="fields[' + $(this).attr('id') + '][label]"]').val() || $(this).find('.rgcc-field-label').text();
                var fieldId = $(this).attr('id');
                var fieldDesc = $(this).find('textarea[name="fields[' + fieldId + '][description]"]').val() || '';
                var required = true; // Assume all fields are required for the preview
                var requiredMark = required ? ' <span class="rgcc-required-mark">*</span>' : '';
                var $fieldItem = $('<div class="rgcc-preview-item"></div>');
                var $fieldElement;
                
                // Add label with required mark if needed
                $fieldItem.append('<label for="preview-' + fieldId + '">' + fieldLabel + requiredMark + '</label>');
                
                // Add description if exists
                if (fieldDesc) {
                    $fieldItem.append('<div class="rgcc-preview-field-desc">' + fieldDesc + '</div>');
                }
                
                switch (fieldType) {
                    case 'text':
                        $fieldElement = $('<input type="text" class="rgcc-preview-field" id="preview-' + fieldId + '" placeholder="' + fieldLabel + '" ' + (required ? 'required' : '') + ' data-field-id="' + fieldId + '">');
                        break;
                    case 'number':
                        var min = $(this).find('input[name="fields[' + fieldId + '][min]"]').val() || '';
                        var max = $(this).find('input[name="fields[' + fieldId + '][max]"]').val() || '';
                        $fieldElement = $('<input type="number" class="rgcc-preview-field" id="preview-' + fieldId + '" placeholder="' + fieldLabel + '" ' + 
                            (min ? 'min="' + min + '"' : '') + ' ' + 
                            (max ? 'max="' + max + '"' : '') + ' ' + 
                            (required ? 'required' : '') + ' data-field-id="' + fieldId + '">');
                        break;
                    case 'dropdown':
                        $fieldElement = $('<select class="rgcc-preview-field" id="preview-' + fieldId + '" ' + (required ? 'required' : '') + ' data-field-id="' + fieldId + '"></select>');
                        // Add placeholder option
                        $fieldElement.append('<option value="" disabled selected>Select ' + fieldLabel + '</option>');
                        // Add options from the field settings
                        var options = $(this).find('textarea[name="fields[' + fieldId + '][options]"]').val() || $(this).find('input[name="fields[' + fieldId + '][options]"]').val() || '';
                        console.log("Preview options for dropdown " + fieldId + ":", options);
                        if (options) {
                            options.split('\n').forEach(function (option) {
                                if (option.trim()) {
                                    // Parse label and value from format "Label|Value"
                                    var parts = option.split('|');
                                    var label = parts[0] || '';
                                    var value = parts.length > 1 ? parts[1] : parts[0];
                                    if (label && value) {
                                        $fieldElement.append('<option value="' + value + '">' + label + '</option>');
                                    }
                                }
                            });
                        }
                        break;
                    case 'radio':
                        $fieldElement = $('<div class="rgcc-radio-group" data-field-id="' + fieldId + '"></div>');
                        // Add options from the field settings
                        var options = $(this).find('textarea[name="fields[' + fieldId + '][options]"]').val() || $(this).find('input[name="fields[' + fieldId + '][options]"]').val() || '';
                        console.log("Preview options for radio " + fieldId + ":", options);
                        if (options) {
                            options.split('\n').forEach(function (option, index) {
                                if (option.trim()) {
                                    // Parse label and value from format "Label|Value"
                                    var parts = option.split('|');
                                    var label = parts[0] || '';
                                    var value = parts.length > 1 ? parts[1] : parts[0];
                                    if (label && value) {
                                        $fieldElement.append(
                                            '<div class="rgcc-radio-option">' +
                                            '<input type="radio" id="preview-' + fieldId + '-' + index + '" name="preview-' + fieldId + '" value="' + value + '" ' + (index === 0 && required ? 'checked' : '') + ' data-field-id="' + fieldId + '">' +
                                            '<label for="preview-' + fieldId + '-' + index + '">' + label + '</label>' +
                                            '</div>'
                                        );
                                    }
                                }
                            });
                        }
                        break;
                    case 'checkbox':
                        $fieldElement = $('<div class="rgcc-checkbox-group" data-field-id="' + fieldId + '"></div>');
                        // Add options from the field settings
                        var options = $(this).find('textarea[name="fields[' + fieldId + '][options]"]').val() || $(this).find('input[name="fields[' + fieldId + '][options]"]').val() || '';
                        console.log("Preview options for checkbox " + fieldId + ":", options);
                        if (options) {
                            options.split('\n').forEach(function (option, index) {
                                if (option.trim()) {
                                    // Parse label and value from format "Label|Value"
                                    var parts = option.split('|');
                                    var label = parts[0] || '';
                                    var value = parts.length > 1 ? parts[1] : parts[0];
                                    if (label && value) {
                                        $fieldElement.append(
                                            '<div class="rgcc-checkbox-option">' +
                                            '<input type="checkbox" id="preview-' + fieldId + '-' + index + '" name="preview-' + fieldId + '[]" value="' + value + '" data-field-id="' + fieldId + '">' +
                                            '<label for="preview-' + fieldId + '-' + index + '">' + label + '</label>' +
                                            '</div>'
                                        );
                                    }
                                }
                            });
                        }
                        break;
                    case 'switch':
                        $fieldElement = $('<div class="rgcc-switch"><label class="rgcc-switch-toggle"><input type="checkbox" class="rgcc-preview-field" id="preview-' + fieldId + '" data-field-id="' + fieldId + '"><span class="rgcc-switch-slider"></span></label></div>');
                        break;
                    case 'range':
                        var min = $(this).find('input[name="fields[' + fieldId + '][min]"]').val() || 0;
                        var max = $(this).find('input[name="fields[' + fieldId + '][max]"]').val() || 100;
                        var step = $(this).find('input[name="fields[' + fieldId + '][step]"]').val() || 1;
                        var defaultVal = $(this).find('input[name="fields[' + fieldId + '][default]"]').val() || 50;
                        
                        $fieldElement = $('<div class="rgcc-range-slider-container"><input type="range" class="rgcc-preview-field rgcc-range-slider" id="preview-' + fieldId + '" min="' + min + '" max="' + max + '" step="' + step + '" value="' + defaultVal + '" data-field-id="' + fieldId + '"><span class="rgcc-range-value">' + defaultVal + '</span></div>');
                        break;
                    // Add more cases for other field types
                }
                
                $fieldItem.append($fieldElement);
                $previewContainer.append($fieldItem);
                
                // Add field to summary table
                var $summaryRow = $('<div class="rgcc-summary-row" data-field-id="' + fieldId + '"></div>');
                $summaryRow.append('<div class="rgcc-summary-label">' + fieldLabel + '</div>');

                // Add description column for additional info (like selected checkboxes)
                $summaryRow.append('<div class="rgcc-summary-description"></div>');

                if (fieldType === 'checkbox') {
                    // For checkbox groups, prepare to show selected options
                $summaryRow.append('<div class="rgcc-summary-total">-</div>');
                }
                else {
                    // For other field types, just show the value
                    $summaryRow.append('<div class="rgcc-summary-total">-</div>');
                }

                $('.rgcc-summary-table-body').append($summaryRow);
            });
            
            // Add formulas to the formula results section
            $('.rgcc-formula-item').each(function () {
                var formulaName = $(this).find('.rgcc-formula-name-input').val() || 'Formula';
                var $formulaResult = $('<div class="rgcc-formula-result" data-formula-id="' + formulaName.replace(/\s+/g, '-').toLowerCase() + '"></div>');
                $formulaResult.append('<div class="rgcc-formula-result-name">' + formulaName + '</div>');
                $formulaResult.append('<div class="rgcc-formula-result-value">$0.00</div>');
                $formulaResults.append($formulaResult);
            });
            
            // Add total calculation if there are formulas
            // if ($('.rgcc-formula-item').length > 0) {
            //     $formulaResults.append(
            //         '<div class="rgcc-formula-total">' +
            //         '<div class="rgcc-formula-total-name">Total</div>' +
            //         '<div class="rgcc-formula-total-value">$0.00</div>' +
            //         '</div>'
            //     );
            // }
            
            // Add event listeners for summary table toggle
            $('.rgcc-summary-toggle').on('click', function () {
                $('.rgcc-summary-table').slideToggle(200);
                $(this).find('i').toggleClass('fa-chevron-up fa-chevron-down');
            });
            
            // Add event listeners for real-time updating
            setupRealTimeUpdates();
        }

        // Function to set up real-time updates for the summary table
        function setupRealTimeUpdates() {
            // Listen for changes on all input elements
            $(document).on('input change', '.rgcc-preview-field, .rgcc-radio-group input, .rgcc-checkbox-group input', function () {
                var fieldId = $(this).data('field-id');
                var value = 0;
                
                // Get field value based on type
                if ($(this).hasClass('rgcc-range-slider')) {
                    value = $(this).val();
                    $(this).siblings('.rgcc-range-value').text(value);
                } else if ($(this).attr('type') === 'checkbox') {
                    // For checkboxes, handle based on whether it's in a group or standalone
                    if ($(this).closest('.rgcc-checkbox-group').length) {
                    var $checkboxGroup = $(this).closest('.rgcc-checkbox-group');

                        // Get all checked checkboxes
                        var $checkedBoxes = $checkboxGroup.find('input:checked');

                        // Display a formatted list of selected options
                        if ($checkedBoxes.length > 0) {
                            // Sum up values for calculation
                            var totalValue = 0;
                            var selectedLabels = [];

                            $checkedBoxes.each(function () {
                                var boxValue = parseFloat($(this).val()) || 1;
                                totalValue += boxValue;

                                // Get label for display
                                var labelText = $(this).next('label').text();
                                selectedLabels.push(labelText + ' (' + boxValue + ')');
                            });

                            // Update the summary row with selected options and total value
                            var $summaryRow = $('.rgcc-summary-row[data-field-id="' + fieldId + '"]');

                            if ($summaryRow.length) {
                                // Display selected options in summary description
                                $summaryRow.find('.rgcc-summary-description').html(selectedLabels.join('<br>'));

                                // Show total in summary total
                                $summaryRow.find('.rgcc-summary-total').text(totalValue);
                            }

                            value = totalValue;
                        } else {
                            // No checkboxes selected
                            $('.rgcc-summary-row[data-field-id="' + fieldId + '"] .rgcc-summary-description').html('None selected');
                            $('.rgcc-summary-row[data-field-id="' + fieldId + '"] .rgcc-summary-total').text('-');
                            value = 0;
                        }
                    } else {
                        // Individual checkbox
                        value = $(this).prop('checked') ? (parseFloat($(this).val()) || 1) : 0;
                        $('.rgcc-summary-row[data-field-id="' + fieldId + '"] .rgcc-summary-total').text(value);
                    }
                } else if ($(this).attr('type') === 'radio') {
                    // For radio buttons, use the value of the selected option
                    value = $('input[name="' + $(this).attr('name') + '"]:checked').val() || 0;
                } else if ($(this).attr('type') === 'number') {
                    value = $(this).val() || 0;
                } else if ($(this).is('select')) {
                    // Special handling for dropdown selects
                    value = $(this).find("option:selected").text() || "N/A";
                    console.log('Dropdown changed. Field:', fieldId, 'Value:', value);
                } else {
                    value = $(this).val() || 0;
                }

                console.log('Field updated:', fieldId, 'New value:', value);
                
                // Update the summary row
                $('.rgcc-summary-row[data-field-id="' + fieldId + '"] .rgcc-summary-total').text(value);
                
                // Recalculate formulas with a slight delay to ensure all values are updated
                setTimeout(function () {
                calculateResults();

                    // Also trigger the FormulaCondition evaluator if available
                    if (window.formulaTools && typeof window.formulaTools.evaluateFormulas === 'function') {
                        window.formulaTools.evaluateFormulas();
                    }
                }, 50);
            });
        }

        // Calculate results based on input values
        function calculateResults() {
            var fieldValues = {};
            var formulaResults = {}; // Store formula results for references
            
            // Get field values
            $('.rgcc-preview-field').each(function () {
                var fieldId = $(this).data('field-id');
                
                // Handle different field types
                if (fieldId) {
                    var value = 0;
                    
                    if ($(this).is(':checkbox')) {
                        // Checkbox field
                        value = $(this).is(':checked') ? 1 : 0;
                    } else if ($(this).is('select')) {
                        // Dropdown field
                        var option = $(this).find('option:selected');
                        value = parseFloat(option.data('option-value')) || 0;
                    } else {
                        // For other fields, try to parse as number or use 0
                        value = parseFloat($(this).val()) || 0;
                    }
                    
                    fieldValues[fieldId] = value;
                }
            });
            
            // Process each formula in order
            $('.rgcc-formula-item').each(function (index) {
                var $formulaItem = $(this);
                var formulaName = $formulaItem.find('.rgcc-formula-name-input').val() || 'Formula';
                // Look for the actual formula expression in the text input
                var formulaExpression = $formulaItem.find('input[name="formula_expression[]"]').val() || '';
                var formulaResult = 0;
                
                // Generate a unique formula identifier based on index
                var formulaIdentifier = 'formula_' + (index + 1);
                
                // Save formula identifier for future reference
                $formulaItem.attr('data-formula-identifier', formulaIdentifier);
                
                console.log('Processing formula:', formulaName, '('+formulaIdentifier+')', 'Expression:', formulaExpression);
                console.log('Field values:', fieldValues);
                console.log('Previously calculated formulas:', formulaResults);
                
                // Check if this is an if-else condition
                if (formulaExpression.includes('if') && formulaExpression.match(/if\s*\(/i)) {
                    // We have a conditional formula - use the FormulaCondition handler
                    if (window.formulaTools && typeof window.formulaTools.evaluateFormula === 'function') {
                        try {
                            formulaResult = window.formulaTools.evaluateFormula(formulaExpression);
                            console.log(`If-else expression evaluated by formulaTools: ${formulaResult}`);
                        } catch (e) {
                            console.error('Error evaluating if-else with formulaTools:', e);
                            formulaResult = 0;
                        }
                    } else {
                        console.error('formulaTools not available for if-else evaluation');
                        // Fallback to basic evaluation without if-else support
                        formulaResult = 0;
                    }
                } else {
                    // Regular arithmetic expression - replace field references in the formula with actual values
                var evaluatableExpression = formulaExpression;
                
                // Replace {field_id} with actual values
                for (var fieldId in fieldValues) {
                    var fieldPattern = new RegExp('{' + fieldId + '}', 'g');
                    evaluatableExpression = evaluatableExpression.replace(fieldPattern, fieldValues[fieldId]);
                }
                    
                    // Replace {formula_n} references with calculated values
                    for (var formulaId in formulaResults) {
                        var formulaPattern = new RegExp('{' + formulaId + '}', 'g');
                        evaluatableExpression = evaluatableExpression.replace(formulaPattern, formulaResults[formulaId]);
                }
                
                // Handle basic arithmetic operations
                try {
                    // Add safety check to prevent unsafe code execution
                    // Allow math functions and basic arithmetic
                    if (evaluatableExpression && /^[0-9\s\+\-\*\/\(\)\.\,\^\w]*$/.test(evaluatableExpression)) {
                        // Replace ^ with ** for exponentiation
                        evaluatableExpression = evaluatableExpression.replace(/\^/g, '**');
                        
                        // Handle math functions if present
                        evaluatableExpression = evaluatableExpression.replace(/sqrt\(([^)]+)\)/g, 'Math.sqrt($1)');
                        evaluatableExpression = evaluatableExpression.replace(/pow\(([^,]+),([^)]+)\)/g, 'Math.pow($1,$2)');
                        evaluatableExpression = evaluatableExpression.replace(/ceil\(([^)]+)\)/g, 'Math.ceil($1)');
                        evaluatableExpression = evaluatableExpression.replace(/floor\(([^)]+)\)/g, 'Math.floor($1)');
                        evaluatableExpression = evaluatableExpression.replace(/round\(([^)]+)\)/g, 'Math.round($1)');
                        evaluatableExpression = evaluatableExpression.replace(/abs\(([^)]+)\)/g, 'Math.abs($1)');
                        
                        console.log('Final expression to evaluate:', evaluatableExpression);
                        
                        formulaResult = eval(evaluatableExpression);
                    } else {
                        console.log('Formula contains unsafe characters:', evaluatableExpression);
                    }
        } catch (e) {
                    console.error('Error evaluating formula:', e);
                    formulaResult = 0;
                    }
                }
                
                // Store the calculated result for future formula references
                formulaResults[formulaIdentifier] = formulaResult;
                
                // Update the formula result display
                var formulaId = formulaName.replace(/\s+/g, '-').toLowerCase();
                $('.rgcc-formula-result[data-formula-id="' + formulaId + '"] .rgcc-formula-result-value').text('$' + formulaResult.toFixed(2));
                
                // Add a small note indicating the formula's reference ID
                var $formulaHeader = $formulaItem.find('.rgcc-formula-header');
                if ($formulaHeader.find('.rgcc-formula-reference-id').length === 0) {
                    $formulaHeader.append('<span class="rgcc-formula-reference-id" style="margin-left: 10px; font-size: 0.8em; color: #666;">Reference: {' + formulaIdentifier + '}</span>');
                }
            });
            
            // Calculate total of all formula values
            var total = 0;
            $('.rgcc-formula-result .rgcc-formula-result-value').each(function () {
                total += parseFloat($(this).text().replace('$', '')) || 0;
            });
            
            // Update total
            $('.rgcc-formula-total-value').text('$' + total.toFixed(2));
        }

        // Event listener for input changes
        $(document).on('input', '.rgcc-preview-field', function () {
            // For the preview, we don't auto-calculate on input change
            // Results are only shown when the Calculate button is clicked
        });

        // Event listener specifically for range sliders to update displayed value
        $(document).on('input', '.rgcc-range-slider', function () {
            var value = $(this).val();
            $(this).siblings('.rgcc-range-value').text(value);
        });

        // Handle formula settings button click
        $(document).on('click', '.rgcc-formula-settings', function (e) {
            e.preventDefault();
            var $settingsPanel = $(this).closest('.rgcc-formula-item').find('.rgcc-formula-settings-panel');
            $settingsPanel.slideToggle(200);
        });

        // Function to format number according to settings
        function formatNumber(number, settings) {
            // Get settings or use defaults
            var decimals = settings.decimals || 2;
            var thousandsSep = settings.thousandsSeparator || 'comma';
            var decimalSep = settings.decimalSeparator || 'dot';
            var symbol = settings.unitSymbol || '$';
            var position = settings.symbolPosition || 'left';

            // Convert number to string with fixed decimals
            var numStr = Number(number).toFixed(decimals);

            // Split number into integer and decimal parts
            var parts = numStr.split('.');
            var integerPart = parts[0];
            var decimalPart = parts[1];

            // Add thousands separator
            if (thousandsSep !== 'none') {
                var sepChar = thousandsSep === 'comma' ? ',' : (thousandsSep === 'dot' ? '.' : ' ');
                integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, sepChar);
            }

            // Set decimal separator
            var decSep = decimalSep === 'comma' ? ',' : '.';
            var formattedNumber = integerPart + (decimalPart ? decSep + decimalPart : '');

            // Add symbol according to position
            switch (position) {
                case 'left':
                    return symbol + ' ' + formattedNumber;
                case 'left-no-space':
                    return symbol + formattedNumber;
                case 'right':
                    return formattedNumber + ' ' + symbol;
                case 'right-no-space':
                    return formattedNumber + symbol;
                default:
                    return symbol + ' ' + formattedNumber;
            }
        }

        // Update the calculateResults function to use formatting settings
        function calculateResults() {
            // Get all field values first
            var fieldValues = {};
            $('.rgcc-preview-field, .rgcc-radio-group input:checked, .rgcc-checkbox-group input:checked').each(function () {
                var fieldId = $(this).data('field-id');
                var value = 0;
                
                if (fieldId) {
                    if ($(this).attr('type') === 'number' || $(this).hasClass('rgcc-range-slider')) {
                        value = parseFloat($(this).val()) || 0;
                    } else if ($(this).attr('type') === 'checkbox') {
                        value = $(this).prop('checked') ? 1 : 0;
                    } else if ($(this).attr('type') === 'radio') {
                        value = parseFloat($(this).val()) || 0;
                    } else {
                        value = parseFloat($(this).val()) || 0;
                    }
                    
                    fieldValues[fieldId] = value;
                }
            });
            
            var total = 0;
            
            // Process each formula
            $('.rgcc-formula-item').each(function () {
                var $formula = $(this);
                var formulaName = $formula.find('.rgcc-formula-name-input').val() || 'Formula';
                var formulaExpression = $formula.find('input[name="formula_expression[]"]').val() || '';
                var formulaResult = 0;
                
                // Get formula settings
                var settings = {
                    unitSymbol: $formula.find('input[name="formula_unit_symbol[]"]').val(),
                    symbolPosition: $formula.find('select[name="formula_symbol_position[]"]').val(),
                    thousandsSeparator: $formula.find('select[name="formula_thousands_separator[]"]').val(),
                    decimalSeparator: $formula.find('select[name="formula_decimal_separator[]"]').val(),
                    decimals: parseInt($formula.find('input[name="formula_decimals[]"]').val()) || 2
                };
                
                // Replace field references in the formula with actual values
                var evaluatableExpression = formulaExpression;
                
                // Replace {field_id} with actual values
                for (var fieldId in fieldValues) {
                    var fieldPattern = new RegExp('{' + fieldId + '}', 'g');
                    evaluatableExpression = evaluatableExpression.replace(fieldPattern, fieldValues[fieldId]);
                }
                
                try {
                    // Add safety check to prevent unsafe code execution
                    if (evaluatableExpression && /^[0-9\s\+\-\*\/\(\)\.\,\^\w]*$/.test(evaluatableExpression)) {
                        // Replace ^ with ** for exponentiation
                        evaluatableExpression = evaluatableExpression.replace(/\^/g, '**');
                        
                        // Handle math functions
                        evaluatableExpression = evaluatableExpression.replace(/sqrt\(([^)]+)\)/g, 'Math.sqrt($1)');
                        evaluatableExpression = evaluatableExpression.replace(/pow\(([^,]+),([^)]+)\)/g, 'Math.pow($1,$2)');
                        evaluatableExpression = evaluatableExpression.replace(/ceil\(([^)]+)\)/g, 'Math.ceil($1)');
                        evaluatableExpression = evaluatableExpression.replace(/floor\(([^)]+)\)/g, 'Math.floor($1)');
                        evaluatableExpression = evaluatableExpression.replace(/round\(([^)]+)\)/g, 'Math.round($1)');
                        evaluatableExpression = evaluatableExpression.replace(/abs\(([^)]+)\)/g, 'Math.abs($1)');
                        
                        formulaResult = eval(evaluatableExpression);
                    }
                } catch (e) {
                    console.error('Error evaluating formula:', e);
                    formulaResult = 0;
                }
                
                // Format the result according to settings
                var formattedResult = formatNumber(formulaResult, settings);
                
                // Update the formula result display
                var formulaId = formulaName.replace(/\s+/g, '-').toLowerCase();
                $('.rgcc-formula-result[data-formula-id="' + formulaId + '"] .rgcc-formula-result-value')
                    .text(formattedResult)
                    .attr('data-raw-value', formulaResult); // Store raw value for total calculation
                
                total += formulaResult;
            });
            
            // Format and update the total using the first formula's settings (or defaults if no formulas)
            var totalSettings = $('.rgcc-formula-item').first().length ? {
                unitSymbol: $('.rgcc-formula-item').first().find('input[name="formula_unit_symbol[]"]').val(),
                symbolPosition: $('.rgcc-formula-item').first().find('select[name="formula_symbol_position[]"]').val(),
                thousandsSeparator: $('.rgcc-formula-item').first().find('select[name="formula_thousands_separator[]"]').val(),
                decimalSeparator: $('.rgcc-formula-item').first().find('select[name="formula_decimal_separator[]"]').val(),
                decimals: parseInt($('.rgcc-formula-item').first().find('input[name="formula_decimals[]"]').val()) || 2
            } : {
                unitSymbol: '$',
                symbolPosition: 'left',
                thousandsSeparator: 'comma',
                decimalSeparator: 'dot',
                decimals: 2
            };
            
            $('.rgcc-formula-total-value').text(formatNumber(total, totalSettings));
    }


        function showEmailCaptureModal($calculator) {
            console.log('Showing email capture modal'); // Debug

            // Remove any existing modal first to prevent duplicates
            $('#rgcc-email-modal').remove();

            // Create modal
            const $modal = $(`
            <div id="rgcc-email-modal" class="rgcc-modal">
                <div class="rgcc-modal-content">
                    <span class="rgcc-modal-close">&times;</span>
                    <h3>${$calculator.find('.cost-calculator-title').text() || 'Cost Calculator'} - Download PDF</h3>
                    <p>Enter your email to receive a copy of the PDF:</p>
                    <div class="rgcc-form-group">
                        <input type="email" id="rgcc-email-input" class="rgcc-email-input" placeholder="Your Email Address" required>
                    </div>
                    <div class="rgcc-checkbox-group">
                        <label>
                            <input type="checkbox" id="rgcc-download-checkbox" checked> 
                            Also download the PDF to my device
                        </label>
                    </div>
                    <div class="rgcc-modal-actions">
                        <button type="button" class="rgcc-modal-cancel">Cancel</button>
                        <button type="button" class="rgcc-modal-submit">Send PDF</button>
                    </div>
                </div>
            </div>
        `);

            $('body').append($modal);

            // Add modal close handlers
            $modal.find('.rgcc-modal-close, .rgcc-modal-cancel').on('click', function () {
                $modal.fadeOut(300, function () {
                    $modal.remove(); // Remove from DOM when closed
                });
            });

            // Add submit handler
            $modal.find('.rgcc-modal-submit').on('click', function () {
                const email = $('#rgcc-email-input').val();
                const shouldDownload = $('#rgcc-download-checkbox').is(':checked');

                // Validate email
                if (!validateEmail(email)) {
                    alert('Please enter a valid email address');
                    return;
                }

                // Show processing message
                $(this).text('Processing...').prop('disabled', true);

                // Create the PDF
                createAndSendPDF($calculator, email, shouldDownload);

                // Close modal after a delay
                setTimeout(function () {
                    $modal.fadeOut(300, function () {
                        $modal.remove(); // Remove from DOM when closed
                    });
                    $modal.find('.rgcc-modal-submit').text('Send PDF').prop('disabled', false);
                }, 2000);
            });

            // Add modal styles
            if ($('#rgcc-modal-styles').length === 0) {
                $('<style id="rgcc-modal-styles">')
                    .prop('type', 'text/css')
                    .html(`
                    .rgcc-modal {
                        display: none;
                        position: fixed;
                        z-index: 9999;
                        left: 0;
                        top: 0;
                        width: 100%;
                        height: 100%;
                        background-color: rgba(0,0,0,0.4);
                    }
                    .rgcc-modal-content {
                        position: relative;
                        background-color: #fff;
                        margin: 10% auto;
                        padding: 25px;
                        border-radius: 8px;
                        box-shadow: 0 4px 20px rgba(0,0,0,0.2);
                        width: 90%;
                        max-width: 500px;
                        animation: modalSlideIn 0.3s ease;
                    }
                    @keyframes modalSlideIn {
                        0% { transform: translateY(-30px); opacity: 0; }
                        100% { transform: translateY(0); opacity: 1; }
                    }
                    .rgcc-modal-close {
                        position: absolute;
                        top: 15px;
                        right: 15px;
                        font-size: 24px;
                        font-weight: bold;
                        color: #888;
                        cursor: pointer;
                        transition: color 0.2s ease;
                    }
                    .rgcc-modal-close:hover {
                        color: #555;
                    }
                    .rgcc-form-group {
                        margin-bottom: 15px;
                    }
                    .rgcc-email-input {
                        width: 100%;
                        padding: 12px;
                        border: 1px solid #ddd;
                        border-radius: 4px;
                        font-size: 16px;
                        transition: border-color 0.2s ease, box-shadow 0.2s ease;
                    }
                    .rgcc-email-input:focus {
                        border-color: #4CAF50;
                        box-shadow: 0 0 0 2px rgba(76, 175, 80, 0.2);
                        outline: none;
                    }
                    .rgcc-modal-actions {
                        display: flex;
                        justify-content: flex-end;
                        margin-top: 20px;
                        gap: 10px;
                    }
                    .rgcc-modal-cancel {
                        background-color: #f1f1f1;
                        color: #666;
                        border: none;
                        padding: 10px 20px;
                        border-radius: 4px;
                        cursor: pointer;
                        transition: background-color 0.2s ease;
                    }
                    .rgcc-modal-cancel:hover {
                        background-color: #e5e5e5;
                    }
                    .rgcc-modal-submit {
                        background-color: #4CAF50;
                        color: white;
                        border: none;
                        padding: 10px 20px;
                        border-radius: 4px;
                        cursor: pointer;
                        transition: background-color 0.2s ease;
                    }
                    .rgcc-modal-submit:hover {
                        background-color: #45a049;
                    }
                    .rgcc-checkbox-group {
                        margin: 15px 0;
                    }
                `)
                    .appendTo('head');
            }

            // Show the modal
            $modal.fadeIn(300);

            // Focus the email input
            setTimeout(function () {
                $('#rgcc-email-input').focus();
            }, 300);
        }


        function generatePDF($calculator) {
            // Show email capture modal first
            showEmailCaptureModal($calculator);
        }
        // Function to generate and download PDF
        // function generatePDF() {
        //     const { jsPDF } = window.jspdf;
        //     const summaryContainer = document.querySelector('.rgcc-summary-container');

        //     // Create a clone of the summary container
        //     const summaryClone = summaryContainer.cloneNode(true);

        //     // Remove the download button from the clone
        //     const actionsSection = summaryClone.querySelector('.rgcc-summary-actions');
        //     if (actionsSection) {
        //         actionsSection.remove();
        //     }

        //     // Create a temporary container for the clone
        //     const tempContainer = document.createElement('div');
        //     tempContainer.style.position = 'absolute';
        //     tempContainer.style.left = '-9999px';
        //     tempContainer.appendChild(summaryClone);
        //     document.body.appendChild(tempContainer);

        //     // Create PDF instance
        //     const pdf = new jsPDF('p', 'pt', 'a4');

        //     // Get calculator name
        //     const calculatorName = document.querySelector('.rgcc-preview-title').textContent || 'Calculator Summary';

        //     // Add title
        //     pdf.setFontSize(20);
        //     pdf.text(calculatorName, 40, 40);

        //     // Add current date
        //     const currentDate = new Date().toLocaleDateString();
        //     pdf.setFontSize(12);
        //     pdf.text(`Date: ${currentDate}`, 40, 60);

        //     // Convert cloned summary container to canvas
        //     html2canvas(summaryClone, {
        //         scale: 2,
        //         useCORS: true,
        //         logging: false
        //     }).then(canvas => {
        //         // Add the canvas as image to PDF
        //         const imgData = canvas.toDataURL('image/png');
        //         const imgWidth = 520;
        //         const pageHeight = 842;
        //         const imgHeight = canvas.height * imgWidth / canvas.width;
        //         let heightLeft = imgHeight;
        //         let position = 100; // Start after the title

        //         // Add first page
        //         pdf.addImage(imgData, 'PNG', 40, position, imgWidth, imgHeight);
        //         heightLeft -= pageHeight - position;

        //         // Add new pages if content overflows
        //         while (heightLeft >= 0) {
        //             position = 0;
        //             pdf.addPage();
        //             pdf.addImage(imgData, 'PNG', 40, position, imgWidth, imgHeight);
        //             heightLeft -= pageHeight;
        //         }

        //         // Download PDF
        //         pdf.save(calculatorName.toLowerCase().replace(/\s+/g, '-') + '-summary.pdf');

        //         // Clean up: remove the temporary container
        //         document.body.removeChild(tempContainer);
        //     });
        // }

        // Add click handler for PDF download button
        $(document).on('click', '.rgcc-pdf-download', function () {
            alert('PDF download is only available on the frontend. This button will work for your visitors on the public calculator page.');
            // Note: The generatePDF() function call has been removed to prevent errors
        });

        // Function to create a new option row
        function createOptionRow() {
            return $('<div class="rgcc-option-row">' +
                '<div class="rgcc-option-drag"><i class="fas fa-grip-vertical"></i></div>' +
                '<div class="rgcc-option-inputs">' +
                    '<input type="text" class="rgcc-option-label-input" placeholder="Option label">' +
                    '<input type="text" class="rgcc-option-value-input" placeholder="Option value">' +
                '</div>' +
                '<div class="rgcc-option-actions">' +
                    '<button type="button" class="rgcc-delete-option"><i class="fas fa-times"></i></button>' +
                '</div>' +
            '</div>');
        }

        // Add new option
        $(document).on('click', '.rgcc-add-option', function () {
            console.log("addddddingggggggggggg")
            const field = $(this).closest('.rgcc-field');
            const optionsBody = field.find('.rgcc-options-body');
            optionsBody.append(createOptionRow());
            updateFieldOptions(field);
        });

        // Delete option
        $(document).on('click', '.rgcc-delete-option', function () {
            const field = $(this).closest('.rgcc-field');
            $(this).closest('.rgcc-option-row').remove();
            updateFieldOptions(field);
        });

        // Initialize sorting for options
        function initOptionsSorting() {
            $('.rgcc-options-body').sortable({
                handle: '.rgcc-option-drag',
                axis: 'y',
                update: function (event, ui) {
                    updateFieldOptions($(this).closest('.rgcc-field'));
                }
            });
        }

        // Event listener for option changes
        $(document).on('input', '.rgcc-option-label-input, .rgcc-option-value-input', function () {
            updateFieldOptions($(this).closest('.rgcc-field'));
        });

        // Function to update the hidden input with all options
        function updateFieldOptions(field) {
            const fieldId = field.attr('id');
            const options = [];
            
            field.find('.rgcc-option-row').each(function () {
                const label = $(this).find('.rgcc-option-label-input').val();
                const value = $(this).find('.rgcc-option-value-input').val();
                if (label && value) {
                    options.push(label + '|' + value);
                }
            });

            // Create or update hidden input for options
            let hiddenInput = field.find('input[name="fields[' + fieldId + '][options]"]');
            if (!hiddenInput.length) {
                hiddenInput = $('<input type="hidden" name="fields[' + fieldId + '][options]">');
                field.append(hiddenInput);
            }
            hiddenInput.val(options.join('\n'));
            
            // Update preview when options change
            if ($('#preview-tab').is(':visible')) {
                populatePreview();
            }
        }

        // Initialize options sorting when a field is added
        // Only override createCalculatorFieldHtml if it exists
        if (typeof window.createCalculatorFieldHtml === 'function') {
        const originalCreateCalculatorFieldHtml = window.createCalculatorFieldHtml;
            window.createCalculatorFieldHtml = function (fieldType, fieldId, fieldLabel, fieldIcon) {
            const html = originalCreateCalculatorFieldHtml(fieldType, fieldId, fieldLabel, fieldIcon);
            const $field = $(html);
            
            if (['dropdown', 'radio', 'checkbox'].includes(fieldType)) {
                    setTimeout(function () {
                    initOptionsSorting();
                }, 0);
            }
            
                return html;
            };
        } else {
            // Provide a fallback implementation if the function doesn't exist
            window.createCalculatorFieldHtml = function (fieldType, fieldId, fieldLabel, fieldIcon) {
                return '<div id="' + fieldId + '" class="rgcc-field" data-type="' + fieldType + '">' +
                    '<div class="rgcc-field-header">' +
                    '<span class="rgcc-field-grip"><i class="fas fa-grip-vertical"></i></span>' +
                    '<span class="rgcc-field-icon"><i class="' + fieldIcon + '"></i></span>' +
                    '<span class="rgcc-field-label">' + fieldLabel + '</span>' +
                    '<div class="rgcc-field-actions">' +
                    '<button type="button" class="rgcc-edit-field"><i class="fas fa-cog"></i></button>' +
                    '<button type="button" class="rgcc-delete-field"><i class="fas fa-trash"></i></button>' +
                    '</div>' +
                    '</div>' +
                    '<div class="rgcc-field-settings">' +
                    createFieldSettings(fieldType, fieldId) +
                    '</div>' +
                    '</div>';
            };
        }

        // Initialize sorting for existing fields
        initOptionsSorting();

        // Document ready function
        $(document).ready(function () {
            // Populate preview on load
            populatePreview();
            
            // Refresh preview when any setting changes
            $(document).on('input change', '#calculator_name, textarea[name^="fields"], input[name^="fields"], select[name^="fields"]', function () {
                // Add a small delay to allow for multiple rapid changes
                clearTimeout(window.previewUpdateTimeout);
                window.previewUpdateTimeout = setTimeout(function () {
                    populatePreview();
                }, 300);
            });
        });

        // Initialize the formula condition handler
        const formulaCondition = new FormulaCondition();

        // Make formula tools available globally
        window.formulaTools = {
            evaluateFormulas: function () {
                if (typeof FormulaCondition === 'undefined') {
                    console.error('FormulaCondition class not loaded yet. Cannot evaluate formulas.');
                    return;
                }

                // Initialize formula condition if not already done
                if (!window.formulaCondition) {
                    try {
                        window.formulaCondition = new FormulaCondition();
                    } catch (e) {
                        console.error('Error initializing FormulaCondition:', e);
                        return;
                    }
                }

                window.formulaCondition.evaluateAllFormulas();
            },
            evaluateFormula: function (expression) {
                if (typeof FormulaCondition === 'undefined') {
                    console.error('FormulaCondition class not loaded yet. Cannot evaluate formula.');
                    return 0;
                }

                // Initialize formula condition if not already done
                if (!window.formulaCondition) {
                    try {
                        window.formulaCondition = new FormulaCondition();
                    } catch (e) {
                        console.error('Error initializing FormulaCondition:', e);
                        return 0;
                    }
                }

                return window.formulaCondition.evaluateFormula(expression);
            },
            getFieldValues: function () {
                if (typeof FormulaCondition === 'undefined') {
                    console.error('FormulaCondition class not loaded yet. Cannot get field values.');
                    return {};
                }

                // Initialize formula condition if not already done
                if (!window.formulaCondition) {
                    try {
                        window.formulaCondition = new FormulaCondition();
                    } catch (e) {
                        console.error('Error initializing FormulaCondition:', e);
                        return {};
                    }
                }

                return window.formulaCondition.getFieldValues();
            }
        };

        // Add event listener for the debug button
        $('#rgcc-debug-formulas').on('click', function (e) {
            e.preventDefault();
            console.log('Debug button clicked - evaluating formulas');

            // Switch to preview tab if not already active
            if (!$('.rgcc-formula-tab[data-tab="preview"]').hasClass('active')) {
                alert('Switching to preview tab to debug formulas');
                $('.rgcc-formula-tab[data-tab="preview"]').click();
            } else {
                // If already on preview tab, just evaluate formulas
                if (window.formulaTools) {
                    console.log('Debugging all formulas...');
                    window.formulaTools.evaluateFormulas();

                    // Use our new debug helper
                    if (formulaCondition && typeof formulaCondition.logAllFormulas === 'function') {
                        formulaCondition.logAllFormulas();
                    }

                    // alert('Formulas evaluated! Check the browser console for detailed results.');
                } else {
                    console.error('Formula tools not available');
                    // alert('Error: Formula evaluation tools not available. Please refresh the page and try again.');
                }
            }
        });

        // Initialize saved formulas if editing an existing calculator
        <?php if (!empty($formulas)): ?>
            // Initialize saved formulas
            $(document).ready(function () {
                console.log('=============================================');
                console.log('FORMULA INITIALIZATION DEBUGGING');
                console.log('=============================================');
                console.log('Initializing saved formulas...');
                console.log('Found formulas:', <?php echo json_encode($formulas); ?>);

                var $container = $('.rgcc-formulas-container');
                console.log('Formula container found:', $container.length > 0);

                <?php foreach ($formulas as $index => $formula):
                    // Decode settings if available
                    $formula_settings = !empty($formula->settings) ? json_decode($formula->settings, true) : array();

                    // Set default values if settings are missing
                    $unit_symbol = isset($formula_settings['unit_symbol']) ? $formula_settings['unit_symbol'] : '$';
                    $symbol_position = isset($formula_settings['symbol_position']) ? $formula_settings['symbol_position'] : 'left';
                    $thousands_separator = isset($formula_settings['thousands_separator']) ? $formula_settings['thousands_separator'] : ',';
                    $decimal_separator = isset($formula_settings['decimal_separator']) ? $formula_settings['decimal_separator'] : '.';
                    $decimals = isset($formula_settings['decimals']) ? $formula_settings['decimals'] : '2';
                    $hidden = isset($formula->hidden) ? (bool)$formula->hidden : false;
                    ?>

                    console.log('Creating formula <?php echo $index + 1; ?>: <?php echo esc_js($formula->name); ?>, Hidden: <?php echo $hidden ? 'true' : 'false'; ?>');

                    // Create formula element
                    var $formula = $('<div class="rgcc-formula-item"></div>');
                    $formula.append(
                        '<div class="rgcc-formula-item-header">' +
                        '<input type="text" class="rgcc-formula-name-input" value="<?php echo esc_attr($formula->name); ?>" />' +
                        // '<div style="color: rgb(25, 123, 255); border: 2px solid rgb(25, 123, 255); border-radius: 20px; background-color: white; padding: 10px; font-weight: bold;">{formula_'+formulaCount+'}</div>' +
                        '<div class="rgcc-formula-actions">' +
                        '<button type="button" class="rgcc-formula-settings" title="Formula Settings"><i class="fas fa-cog"></i></button>' +
                        '<button type="button" class="rgcc-delete-formula" title="Delete Formula"><i class="fas fa-trash"></i></button>' +
                        '</div>' +
                        '</div>' +
                        '<div class="rgcc-formula-expression">' +
                        '<input type="text" name="formula_expression[]" class="widefat" value="<?php echo esc_attr($formula->formula); ?>" placeholder="<?php _e("Build your formula here...", "recruitgo-calculator"); ?>">' +
                        '</div>' +
                        '<div class="rgcc-formula-settings-panel" style="display: none;">' +
                        '<div class="rgcc-setting-row">' +
                        '<label>Unit Symbol</label>' +
                        '<input type="text" name="formula_unit_symbol[]" class="widefat" value="<?php echo esc_attr($unit_symbol); ?>">' +
                        '</div>' +
                        '<div class="rgcc-setting-row">' +
                        '<label>Position</label>' +
                        '<select name="formula_symbol_position[]" class="widefat">' +
                        '<option value="left" <?php echo $symbol_position === 'left' ? 'selected' : ''; ?>>Left with space</option>' +
                        '<option value="left_no_space" <?php echo $symbol_position === 'left_no_space' ? 'selected' : ''; ?>>Left without space</option>' +
                        '<option value="right" <?php echo $symbol_position === 'right' ? 'selected' : ''; ?>>Right with space</option>' +
                        '<option value="right_no_space" <?php echo $symbol_position === 'right_no_space' ? 'selected' : ''; ?>>Right without space</option>' +
                        '</select>' +
                        '</div>' +
                        '<div class="rgcc-setting-row">' +
                        '<label>Thousands Separator</label>' +
                        '<select name="formula_thousands_separator[]" class="widefat">' +
                        '<option value="," <?php echo $thousands_separator === ',' ? 'selected' : ''; ?>>Comma (,)</option>' +
                        '<option value="." <?php echo $thousands_separator === '.' ? 'selected' : ''; ?>>Dot (.)</option>' +
                        '<option value="space" <?php echo $thousands_separator === 'space' ? 'selected' : ''; ?>>Space ( )</option>' +
                        '<option value="none" <?php echo $thousands_separator === 'none' ? 'selected' : ''; ?>>None</option>' +
                        '</select>' +
                        '</div>' +
                        '<div class="rgcc-setting-row">' +
                        '<label>Decimal Separator</label>' +
                        '<select name="formula_decimal_separator[]" class="widefat">' +
                        '<option value="." <?php echo $decimal_separator === '.' ? 'selected' : ''; ?>>Dot (.)</option>' +
                        '<option value="," <?php echo $decimal_separator === ',' ? 'selected' : ''; ?>>Comma (,)</option>' +
                        '</select>' +
                        '</div>' +
                        '<div class="rgcc-setting-row">' +
                        '<label>Decimal Places</label>' +
                        '<input type="number" name="formula_decimals[]" class="small-text" value="<?php echo esc_attr($decimals); ?>" min="0" max="10">' +
                        '</div>' +
                        '</div>'
                    );

                    // Add to container
                    $container.append($formula);
                    console.log('Formula element created and appended to container');

                    // Make formula input droppable
                    $formula.find('input[name="formula_expression[]"]').droppable({
                        accept: '.rgcc-field-list-item',
                        hoverClass: 'rgcc-droppable-hover',
                        drop: function (event, ui) {
                            var fieldId = ui.draggable.data('field-id');
                            var fieldLabel = ui.draggable.find('.rgcc-field-label').text();

                            // Add field to formula
                            addElementToFormula($(this), fieldId, fieldLabel);
                        }
                    });

                    // Set up formula settings toggle
                    $formula.find('.rgcc-formula-settings').on('click', function () {
                        $formula.find('.rgcc-formula-settings-panel').slideToggle();
                    });

                    // Set up delete formula
                    $formula.find('.rgcc-delete-formula').on('click', function () {
                        if (confirm('<?php _e("Are you sure you want to delete this formula?", "recruitgo-calculator"); ?>')) {
                            $formula.remove();
                        }
                    });

                <?php endforeach; ?>

                console.log('Formulas initialized: ' + <?php echo count($formulas); ?>);
                console.log('=============================================');
            });
        <?php endif; ?>

        // Add console debugging for field loading
        <?php if (!empty($fields)): ?>
            $(document).ready(function () {
                console.log('=============================================');
                console.log('FIELDS INITIALIZATION DEBUGGING');
                console.log('=============================================');
                console.log('Fields count: <?php echo count($fields); ?>');
                console.log('Field template file exists: <?php echo file_exists(__DIR__ . '/field-template.php') ? 'Yes' : 'No'; ?>');

                // Check the field container
                const $fieldsContainer = $('#calculator-fields');
                console.log('Fields container found:', $fieldsContainer.length > 0);
                console.log('Fields container HTML:', $fieldsContainer.html().substring(0, 200) + '...');

                // Check each field item
                const $fieldItems = $('.rgcc-field-item');
                console.log('Field items found:', $fieldItems.length);
                $fieldItems.each(function (index) {
                    console.log(`Field ${index + 1}:`, {
                        'type': $(this).data('type'),
                        'id': $(this).data('field-id'),
                        'label': $(this).find('.rgcc-field-header-label').text()
                    });
                });
                console.log('=============================================');
            });
        <?php endif; ?>

        // ... Then add after the jQuery(document).ready() section for the manual load button
        <?php if (!empty($formulas)): ?>
            // Handle manual formula loading button
            $('#rgcc-load-formulas').on('click', function () {
                console.log('Manual formula loading triggered');
                initializeFormulas();
                $(this).html('<i class="fas fa-check"></i> <?php _e("Formulas Loaded", "recruitgo-calculator"); ?>');
                setTimeout(function () {
                    $('#rgcc-load-formulas').html('<i class="fas fa-sync"></i> <?php _e("Load Saved Formulas", "recruitgo-calculator"); ?> (<?php echo count($formulas); ?>)');
                }, 3000);
            });
        <?php endif; ?>

        // Initialize the formula editor
        function initFormulaEditor() {
            // Make formula items sortable
            $('.rgcc-formulas-container').sortable({
                handle: '.rgcc-formula-drag-handle',
                placeholder: 'rgcc-formula-item-placeholder',
                update: function () {
                    // After reordering, update formula references
                    updateFormulaReferences();
                }
            });

            setupFormulaItems();

            // Add formula button event
            $('#add_formula').on('click', function (e) {
                e.preventDefault();
                addNewFormula();
            });
            
            // Update formula references on page load
            updateFormulaReferences();
        }
        
        // Update formula reference IDs when formulas are added, removed, or reordered
        function updateFormulaReferences() {
            // Assign references to each formula (formula_1, formula_2, etc.)
            $('.rgcc-formula-item').each(function(index) {
                var $formulaItem = $(this);
                var formulaIdentifier = 'formula_' + (index + 1);
                
                // Update the formula's data attribute
                $formulaItem.attr('data-formula-identifier', formulaIdentifier);
                
                // Update the reference display
                var $formulaHeader = $formulaItem.find('.rgcc-formula-header');
                var $referenceId = $formulaHeader.find('.rgcc-formula-reference-id');
                
                if ($referenceId.length === 0) {
                    $formulaHeader.append('<span class="rgcc-formula-reference-id" style="margin-left: 10px; font-size: 0.8em; color: #666;">Reference: {' + formulaIdentifier + '}</span>');
                } else {
                    $referenceId.text('Reference: {' + formulaIdentifier + '}');
                }
            });
            
            // Update the formula reference helper to show all available formulas
            updateFormulaReferenceHelper();
        }
        
        // Update the formula reference helper that shows available formulas
        function updateFormulaReferenceHelper() {
            // Clear existing formula reference helper
            var $formulaReferenceHelper = $('.rgcc-formula-references');
            
            if ($formulaReferenceHelper.length === 0) {
                // Create the helper if it doesn't exist yet
                var helperHtml = `
                <div class="rgcc-formula-references-container">
                    <h4>Available Formula References</h4>
                    <p class="description">Drag and drop these references into your formula expressions to use previously calculated values.</p>
                    <div class="rgcc-formula-references"></div>
                </div>
                `;
                
                $('.rgcc-formula-editor-container').prepend(helperHtml);
                $formulaReferenceHelper = $('.rgcc-formula-references');
            } else {
                $formulaReferenceHelper.empty();
            }
            
            // Add available formula references
            $('.rgcc-formula-item').each(function(index) {
                var $formulaItem = $(this);
                var formulaName = $formulaItem.find('.rgcc-formula-name-input').val() || 'Formula';
                var formulaIdentifier = $formulaItem.attr('data-formula-identifier') || 'formula_' + (index + 1);
                
                // Create a draggable reference element
                var $referenceItem = $('<div class="rgcc-formula-reference-item" data-formula-ref="' + formulaIdentifier + '">' + 
                                      '<span class="rgcc-formula-ref-name">' + formulaName + '</span>' +
                                      '<span class="rgcc-formula-ref-id">{' + formulaIdentifier + '}</span>' +
                                      '</div>');
                
                $formulaReferenceHelper.append($referenceItem);
            });
            
            // Make reference items draggable
            $('.rgcc-formula-reference-item').draggable({
                helper: 'clone',
                opacity: 0.7,
                cursor: 'move',
                revert: 'invalid',
                start: function(event, ui) {
                    $(ui.helper).addClass('rgcc-dragging');
                }
            });
        }
        
        // Setup each formula item with its events and functionality
        function setupFormulaItems() {
            // Make formula expression inputs droppable
            $('input[name="formula_expression[]"]').droppable({
                accept: '.rgcc-field-item, .rgcc-operator-item, .rgcc-function-item, .rgcc-formula-reference-item',
                drop: function (event, ui) {
                    var $input = $(this);
                    var currentValue = $input.val();
                    var element = '';

                    if (ui.draggable.hasClass('rgcc-field-item')) {
                        element = '{' + ui.draggable.data('field-id') + '}';
                    } else if (ui.draggable.hasClass('rgcc-operator-item')) {
                        element = ' ' + ui.draggable.data('operator') + ' ';
                    } else if (ui.draggable.hasClass('rgcc-function-item')) {
                        element = ui.draggable.data('function') + '()';
                    } else if (ui.draggable.hasClass('rgcc-formula-reference-item')) {
                        element = '{' + ui.draggable.data('formula-ref') + '}';
                    }

                    // Add element to formula
                    $input.val(currentValue + element);
                }
            });
            
            // Add formula delete button functionality
            $('.rgcc-delete-formula').on('click', function (e) {
                e.preventDefault();
                $(this).closest('.rgcc-formula-item').remove();
                updateFormulaReferences();
            });
            
            // Add settings toggle functionality
            $('.rgcc-formula-settings').on('click', function (e) {
                e.preventDefault();
                var $settingsPanel = $(this).closest('.rgcc-formula-item').find('.rgcc-formula-settings-panel');
                $settingsPanel.slideToggle(200);
            });
            
            // Add hide formula toggle functionality
            $('.rgcc-hide-formula-toggle').off('change').on('change', function() {
                var $hidden = $(this).siblings('.rgcc-hidden-state');
                $hidden.val($(this).prop('checked') ? '1' : '0');
                console.log('Formula hidden state changed to: ' + $hidden.val());
            });
            
            // Update formula references when name changes
            $('.rgcc-formula-name-input').on('input', function() {
                updateFormulaReferences();
            });
        }

        // Function to add a new formula to the editor
        function addNewFormula() {
            var formulaCount = $('.rgcc-formula-item').length;
            var newFormulaId = 'formula_' + (formulaCount + 1);
            var newFormulaHtml = `
                <div class="rgcc-formula-item" data-formula-identifier="${newFormulaId}">
                    <div class="rgcc-formula-header">
                        <span class="rgcc-formula-drag-handle"><span class="dashicons dashicons-menu"></span></span>
                        <input type="text" class="rgcc-formula-name-input" name="formula_name[]" placeholder="Formula Name" value="Formula ${formulaCount + 1}">
                        <span class="rgcc-formula-reference-id" style="margin-left: 10px; font-size: 0.8em; color: #666;">Reference: {${newFormulaId}}</span>
                        <div class="rgcc-formula-actions">
                            <button class="rgcc-formula-settings button button-small">
                                <span class="dashicons dashicons-admin-generic"></span>
                            </button>
                            <button class="rgcc-delete-formula button button-small">
                                <span class="dashicons dashicons-trash"></span>
                            </button>
                        </div>
                    </div>
                    <div class="rgcc-formula-body">
                        <div class="rgcc-formula-expression-container">
                            <input type="text" name="formula_expression[]" class="rgcc-formula-expression" placeholder="Drag fields, operators and functions here">
                        </div>
                        <div class="rgcc-formula-settings-panel" style="display: none;">
                            <div class="rgcc-formula-settings-row">
                                <div class="rgcc-formula-settings-field">
                                    <label>Unit Symbol</label>
                                    <input type="text" name="formula_unit_symbol[]" placeholder="$" value="$">
                                </div>
                                <div class="rgcc-formula-settings-field">
                                    <label>Symbol Position</label>
                                    <select name="formula_symbol_position[]">
                                        <option value="left" selected>Left</option>
                                        <option value="left-no-space">Left (no space)</option>
                                        <option value="right">Right</option>
                                        <option value="right-no-space">Right (no space)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="rgcc-formula-settings-row">
                                <div class="rgcc-formula-settings-field">
                                    <label>Thousands Separator</label>
                                    <select name="formula_thousands_separator[]">
                                        <option value="comma" selected>Comma (,)</option>
                                        <option value="dot">Dot (.)</option>
                                        <option value="space">Space</option>
                                        <option value="none">None</option>
                                    </select>
                                </div>
                                <div class="rgcc-formula-settings-field">
                                    <label>Decimal Separator</label>
                                    <select name="formula_decimal_separator[]">
                                        <option value="dot" selected>Dot (.)</option>
                                        <option value="comma">Comma (,)</option>
                                    </select>
                                </div>
                                <div class="rgcc-formula-settings-field">
                                    <label>Decimal Places</label>
                                    <input type="number" name="formula_decimals[]" min="0" max="10" value="2">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            // Append the new formula
            $('.rgcc-formulas-container').append(newFormulaHtml);
            
            // Initialize the new formula's functionality
            setupFormulaItems();
            
            // Update formula references
            updateFormulaReferences();
        }

        // Add some CSS styles for formula references
        document.head.insertAdjacentHTML('beforeend', `
            <style>
                .rgcc-formula-references-container {
                    margin-bottom: 20px;
                    padding: 15px;
                    background: #f9f9f9;
                    border: 1px solid #e0e0e0;
                    border-radius: 5px;
                }
                
                .rgcc-formula-references {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 10px;
                    margin-top: 10px;
                }
                
                .rgcc-formula-reference-item {
                    display: flex;
                    align-items: center;
                    padding: 8px 12px;
                    background: #fff;
                    border: 1px solid #ddd;
                    border-radius: 4px;
                    cursor: move;
                    transition: all 0.2s;
                }
                
                .rgcc-formula-reference-item:hover {
                    background: #f0f0f0;
                    border-color: #bbb;
                }
                
                .rgcc-formula-ref-name {
                    font-weight: bold;
                    margin-right: 8px;
                }
                
                .rgcc-formula-ref-id {
                    color: #666;
                    font-family: monospace;
                }
                
                .rgcc-dragging {
                    z-index: 1000;
                    opacity: 0.8;
                }
                    
            </style>
        `);

        // ... existing code ...

        // Initialize the formula editor
        initFormulaEditor();
        
        // Debug helper to log formula evaluation issues
        window.debugFormulaEvaluation = function() {
            console.group('Formula Evaluation Debug');
            console.log('Formula items found:', $('.rgcc-formula-item').length);
            
            $('.rgcc-formula-item').each(function(index) {
                const $formula = $(this);
                const name = $formula.find('.rgcc-formula-name-input').val() || `Formula ${index+1}`;
                const expression = $formula.find('input[name="formula_expression[]"]').val() || '';
                const identifier = $formula.attr('data-formula-identifier') || `formula_${index+1}`;
                
                console.log(`Formula #${index+1}:`, {
                    name: name,
                    expression: expression,
                    identifier: identifier
                });
            });
            
            console.log('FormulaCondition available:', typeof FormulaCondition !== 'undefined');
            console.log('formulaTools available:', typeof window.formulaTools !== 'undefined');
            console.log('formulaCondition instance:', window.formulaCondition);
            console.groupEnd();
        };
        
        // Enhanced window.formulaTools to handle formula references
        window.formulaTools = {
            // Store calculated formula results for reference
            formulaResults: {},
            
            // Evaluate all formulas
            evaluateFormulas: function() {
                if (typeof FormulaCondition === 'undefined') {
                    console.error('FormulaCondition class not loaded yet. Cannot evaluate formulas.');
                    return;
                }

                // Initialize formula condition if not already done
                if (!window.formulaCondition) {
                    try {
                        window.formulaCondition = new FormulaCondition();
                    } catch (e) {
                        console.error('Error initializing FormulaCondition:', e);
                        return;
                    }
                }
                
                // Clear previous results
                this.formulaResults = {};
                
                // First, collect all formulas to process them in order
                const formulas = [];
                $('.rgcc-formula-item').each(function(index) {
                    const $formula = $(this);
                    const name = $formula.find('.rgcc-formula-name-input').val() || `Formula ${index+1}`;
                    const expression = $formula.find('input[name="formula_expression[]"]').val() || '';
                    const identifier = $formula.attr('data-formula-identifier') || `formula_${index+1}`;
                    
                    formulas.push({
                        name: name,
                        expression: expression,
                        identifier: identifier,
                        index: index
                    });
                });
                
                console.log('Processing formulas in order:', formulas);
                
                // Process each formula in order, allowing references to earlier formulas
                formulas.forEach(formula => {
                    try {
                        // First, try to process formula references in the expression
                        let processedExpression = formula.expression;
                        
                        // Replace all previous {formula_n} references with their calculated values
                        // Use a more flexible regex that allows for spaces in formula references
                        const formulaRefPattern = /\{\s*formula\s*[_\s]?\s*(\d+)\s*\}/gi;
                        let match;
                        
                        while ((match = formulaRefPattern.exec(formula.expression)) !== null) {
                            const fullRef = match[0]; // e.g., "{formula_1}" or "{formula 1}"
                            const refNum = match[1]; // just the number, e.g., "1"
                            const refId = 'formula_' + refNum; // Standard format: "formula_1"
                            
                            console.log(`Found formula reference: "${fullRef}" → standardized to "${refId}"`);
                            
                            if (this.formulaResults[refId] !== undefined) {
                                const refValue = this.formulaResults[refId];
                                // Only replace if it's a numeric value
                                if (typeof refValue === 'number') {
                                    console.log(`Replacing formula reference "${fullRef}" with value ${refValue}`);
                                    processedExpression = processedExpression.replace(fullRef, refValue);
                                } else if (typeof refValue === 'object' && refValue !== null && typeof refValue.value === 'number') {
                                    // Handle the case where refValue is an object with a value property
                                    console.log(`Replacing formula reference "${fullRef}" with value ${refValue.value}`);
                                    processedExpression = processedExpression.replace(fullRef, refValue.value);
                                } else {
                                    console.warn(`Invalid formula reference value for "${refId}", using 0 instead`);
                                    processedExpression = processedExpression.replace(fullRef, '0');
                                }
                            } else {
                                console.warn(`Formula reference "${refId}" not found in results, replacing with 0`);
                                processedExpression = processedExpression.replace(fullRef, '0');
                            }
                        }
                        
                        console.log(`Evaluating formula: ${formula.name} (${formula.identifier})`);
                        console.log('Original expression:', formula.expression);
                        if (processedExpression !== formula.expression) {
                            console.log('Processed expression with references:', processedExpression);
                        }
                        
                        // Now evaluate using the FormulaCondition handler with the processed expression
                        const result = window.formulaCondition.evaluateFormula(processedExpression);
                        console.log(`Formula result: ${result}`);
                        
                        // Store the result for future references - use a number to avoid object references
                        this.formulaResults[formula.identifier] = parseFloat(result) || 0;
                        
                        // Update the formula result display
                        const formulaId = formula.name.replace(/\s+/g, '-').toLowerCase();
                        $('.rgcc-formula-result[data-formula-id="' + formulaId + '"] .rgcc-formula-result-value').text('$' + result.toFixed(2));
                    } catch (e) {
                        console.error(`Error evaluating formula ${formula.name}:`, e);
                        // Store a fallback value
                        this.formulaResults[formula.identifier] = 0;
                    }
                });
                
                // Ensure the UI is updated with all formula results
                setTimeout(() => {
                    // Calculate total of all formula values
                    var total = 0;
                    $('.rgcc-formula-result .rgcc-formula-result-value').each(function() {
                        total += parseFloat($(this).text().replace('$', '')) || 0;
                    });
                    
                    // Update total
                    $('.rgcc-formula-total-value').text('$' + total.toFixed(2));
                    
                    console.log('Final formula results:', this.formulaResults);
                }, 100);
                
                return this.formulaResults;
            },
            
            // Evaluate a single formula expression
            evaluateFormula: function(expression) {
                if (typeof FormulaCondition === 'undefined') {
                    console.error('FormulaCondition class not loaded yet. Cannot evaluate formula.');
                    return 0;
                }

                // Initialize formula condition if not already done
                if (!window.formulaCondition) {
                    try {
                        window.formulaCondition = new FormulaCondition();
                    } catch (e) {
                        console.error('Error initializing FormulaCondition:', e);
                        return 0;
                    }
                }
                
                // Process formula references first - handle all instances of each reference
                let processedExpression = expression;
                
                // Use a more flexible regex pattern that allows spaces between "formula" and the number
                const formulaRefPattern = /\{\s*formula\s*[_\s]?\s*(\d+)\s*\}/gi;
                let match;
                
                while ((match = formulaRefPattern.exec(expression)) !== null) {
                    const fullRef = match[0]; // e.g., "{formula_1}" or "{formula 1}"
                    const refNum = match[1]; // just the number, e.g., "1"
                    const refId = 'formula_' + refNum; // Standard format: "formula_1"
                    
                    console.log(`Found formula reference: "${fullRef}" → standardized to "${refId}"`);
                    
                    if (this.formulaResults[refId] !== undefined) {
                        const refValue = this.formulaResults[refId];
                        // Only replace if it's a numeric value
                        if (typeof refValue === 'number') {
                            console.log(`Replacing formula reference "${fullRef}" with value ${refValue}`);
                            processedExpression = processedExpression.replace(fullRef, refValue);
                        } else if (typeof refValue === 'object' && refValue !== null && typeof refValue.value === 'number') {
                            // Handle the case where refValue is an object with a value property
                            console.log(`Replacing formula reference "${fullRef}" with value ${refValue.value}`);
                            processedExpression = processedExpression.replace(fullRef, refValue.value);
                        } else {
                            console.warn(`Invalid formula reference value for "${refId}", using 0 instead`);
                            processedExpression = processedExpression.replace(fullRef, '0');
                        }
                    } else {
                        console.warn(`Formula reference "${refId}" not found in results, replacing with 0`);
                        processedExpression = processedExpression.replace(fullRef, '0');
                    }
                }
                
                if (processedExpression !== expression) {
                    console.log('Expression after formula reference replacement:', processedExpression);
                }
                
                // Now evaluate the processed expression
                return window.formulaCondition.evaluateFormula(processedExpression);
            },
            
            // Get field values 
            getFieldValues: function() {
                if (typeof FormulaCondition === 'undefined') {
                    console.error('FormulaCondition class not loaded yet. Cannot get field values.');
                    return {};
                }

                // Initialize formula condition if not already done
                if (!window.formulaCondition) {
                    try {
                        window.formulaCondition = new FormulaCondition();
                    } catch (e) {
                        console.error('Error initializing FormulaCondition:', e);
                        return {};
                    }
                }

                return window.formulaCondition.getFieldValues();
            }
        };
        
        // Update the populatePreview function to properly initialize formula evaluation
        var originalPopulatePreview = populatePreview;
        populatePreview = function() {
            // Call the original function
            originalPopulatePreview();
            
            // Force re-evaluate all formulas
            setTimeout(function() {
                console.log('Re-evaluating formulas after preview update');
                window.formulaTools.evaluateFormulas();
                calculateResults();
            }, 500);
        };

        // Add a debug button to the toolbar
        $('.rgcc-formula-tab-content#tools-tab').append(`
            <div class="rgcc-debug-tools-container" style="margin-top: 20px;">
                <h3>Formula Reference Debug Tools</h3>
                <p>Use these tools to debug formula references.</p>
                <button type="button" id="rgcc-debug-formula-refs" class="button button-primary">Debug Formula References</button>
                <button type="button" id="rgcc-test-all-formulas" class="button">Test Evaluate All Formulas</button>
                <div id="rgcc-formula-debug-output" style="
                    margin-top: 15px;
                    padding: 10px;
                    background: #f9f9f9;
                    border: 1px solid #ddd;
                    max-height: 300px;
                    overflow-y: auto;
                    display: none;
                "></div>
            </div>
        `);
        
        // Handle debug formula references button click
        $('#rgcc-debug-formula-refs').on('click', function() {
            const $output = $('#rgcc-formula-debug-output');
            $output.empty().show();
            
            // Collect all formulas
            const formulaData = [];
            $('.rgcc-formula-item').each(function(index) {
                const $formula = $(this);
                const name = $formula.find('.rgcc-formula-name-input').val() || `Formula ${index+1}`;
                const expression = $formula.find('input[name="formula_expression[]"]').val() || '';
                const identifier = $formula.attr('data-formula-identifier') || `formula_${index+1}`;
                
                formulaData.push({
                    name,
                    expression,
                    identifier,
                    hasReferences: expression.includes('{formula_')
                });
            });
            
            // Output the debug information
            $output.append(`<h4>Found ${formulaData.length} formulas</h4>`);
            
            formulaData.forEach((formula, index) => {
                const refClass = formula.hasReferences ? 'color: red;' : '';
                $output.append(`
                    <div style="margin-bottom: 10px; padding: 5px; border-bottom: 1px solid #eee;">
                        <strong>${index+1}. ${formula.name}</strong> (${formula.identifier})<br>
                        <span style="font-family: monospace; ${refClass}">${formula.expression}</span><br>
                        ${formula.hasReferences ? 
                            '<span style="color:red;">Contains formula references</span>' : 
                            '<span style="color:green;">No formula references</span>'}
                    </div>
                `);
            });
            
            // Check dependencies between formulas
            $output.append(`<h4>Formula Dependencies</h4>`);
            
            // Build dependency graph
            const dependencies = {};
            formulaData.forEach(formula => {
                dependencies[formula.identifier] = [];
                
                // Find all formula references in this formula
                const references = formula.expression.match(/\{formula_\d+\}/g) || [];
                
                references.forEach(ref => {
                    // Extract the formula identifier from the reference {formula_X}
                    const refId = ref.substring(1, ref.length - 1);
                    dependencies[formula.identifier].push(refId);
                    
                    // Add dependency info to the output
                    $output.append(`
                        <div style="color: blue;">
                            ${formula.name} (${formula.identifier}) depends on ${refId}
                        </div>
                    `);
                });
                
                if (references.length === 0) {
                    $output.append(`
                        <div>
                            ${formula.name} (${formula.identifier}) has no dependencies
                        </div>
                    `);
                }
            });
            
            // Add a check for circular dependencies
            let hasCyclicDependency = false;
            const visited = {};
            const recursionStack = {};
            
            function checkCyclicUtil(formulaId) {
                visited[formulaId] = true;
                recursionStack[formulaId] = true;
                
                const deps = dependencies[formulaId] || [];
                for (let i = 0; i < deps.length; i++) {
                    const depId = deps[i];
                    
                    // Skip if this is not a valid formula ID
                    if (!dependencies[depId]) continue;
                    
                    // If not visited, recursively check
                    if (!visited[depId] && checkCyclicUtil(depId)) {
                        return true;
                    } else if (recursionStack[depId]) {
                        // If already in recursion stack, we have a cycle
                        $output.append(`
                            <div style="color: red; font-weight: bold;">
                                Circular dependency detected: ${formulaId} ➔ ${depId}
                            </div>
                        `);
                        return true;
                    }
                }
                
                recursionStack[formulaId] = false;
                return false;
            }
            
            for (const formulaId in dependencies) {
                if (!visited[formulaId]) {
                    if (checkCyclicUtil(formulaId)) {
                        hasCyclicDependency = true;
                    }
                }
            }
            
            if (!hasCyclicDependency) {
                $output.append(`
                    <div style="color: green; font-weight: bold;">
                        No circular dependencies detected - formulas can be calculated in correct order
                    </div>
                `);
            }
        });
        
        // Handle test all formulas button click
        $('#rgcc-test-all-formulas').on('click', function() {
            const $output = $('#rgcc-formula-debug-output');
            $output.empty().show();
            
            $output.append(`<h4>Testing formula evaluation...</h4>`);
            
            try {
                // Evaluate all formulas
                const results = window.formulaTools.evaluateFormulas();
                
                // Display the results
                $output.append(`<h4>Formula Results</h4>`);
                
                for (const key in results) {
                    if (key.startsWith('formula_')) {
                        $output.append(`
                            <div>
                                ${key}: ${results[key]}
                            </div>
                        `);
                    }
                }
                
                $output.append(`
                    <div style="margin-top: 10px; color: green; font-weight: bold;">
                        All formulas evaluated successfully!
                    </div>
                `);
                
            } catch (e) {
                $output.append(`
                    <div style="color: red; font-weight: bold;">
                        Error evaluating formulas: ${e.message}
                    </div>
                    <div style="font-family: monospace; margin-top: 10px;">
                        ${e.stack}
                    </div>
                `);
            }
        });

        // Setup preview tab functionality
        $('.rgcc-formula-tab[data-tab="preview"]').on('click', function() {
            console.log('Preview tab selected, generating preview');
            
            // Clear existing preview
            $('.rgcc-preview-container').empty();
            
            // Generate preview from field settings
            generatePreview();
            
            // Fix options display in the preview
            refreshOptionsInPreview();
        });
        
        // Function to refresh options in preview fields
        function refreshOptionsInPreview() {
            console.log('Refreshing options in preview fields...');
            
            // Process all field settings for dropdown, radio, and checkbox fields
            $('.rgcc-field-settings').each(function() {
                var fieldId = $(this).data('field-id');
                if (!fieldId) return;
                
                var fieldType = $(this).data('field-type');
                if (fieldType !== 'dropdown' && fieldType !== 'radio' && fieldType !== 'checkbox') return;
                
                console.log('Refreshing options for ' + fieldType + ' field: ' + fieldId);
                
                // Get the options from the textarea
                var $optionsTextarea = $(this).find('textarea[name="fields[' + fieldId + '][options]"]');
                if (!$optionsTextarea.length) {
                    console.warn('No options textarea found for field: ' + fieldId);
                    return;
                }
                
                var options = $optionsTextarea.val();
                if (!options) {
                    console.warn('No options found for field: ' + fieldId);
                    return;
                }
                
                // Update the preview based on field type
                if (fieldType === 'dropdown') {
                    var $select = $('#preview-' + fieldId);
                    if (!$select.length) {
                        console.warn('Preview element not found for field: ' + fieldId);
                        return;
                    }
                    
                    // Keep the placeholder option
                    var $placeholder = $select.find('option[disabled][selected]');
                    $select.empty();
                    if ($placeholder.length) {
                        $select.append($placeholder);
                    }
                    
                    // Add options from text
                    options.split('\n').forEach(function(option) {
                        if (!option.trim()) return;
                        
                        var parts = option.split('|');
                        var label = parts[0] || '';
                        var value = parts.length > 1 ? parts[1] : parts[0];
                        
                        if (label && value) {
                            $select.append('<option value="' + value + '">' + label + '</option>');
                        }
                    });
                    
                    console.log('Updated dropdown preview for field: ' + fieldId);
                }
                // Similar logic for radio and checkbox could be added here
            });
            
            console.log('Options refresh complete');
        }
    });

// ... existing code ...
</script>

<!-- Special script to initialize saved formulas and fields after page load -->
<script type="text/javascript">
    jQuery(document).ready(function ($) {
        console.log('%c INITIALIZING SAVED DATA ', 'background:#4CAF50; color:white; padding:5px;');

        // Initialize saved formulas
        function initializeFormulas() {
            <?php if (!empty($formulas)): ?>
                console.log('Found <?php echo count($formulas); ?> formulas to initialize');

                // Check for the formula container
                var $container = $('.rgcc-formulas-container');
                if ($container.length === 0) {
                    console.warn('Formula container not found! Creating it now...');

                    // Find the formulas tab content
                    var $formulasTabContent = $('#formulas-tab');
                    if ($formulasTabContent.length === 0) {
                        console.error('Formulas tab content not found! Cannot create container.');

                        // Show all elements with formulas tab in the class or ID for debugging
                        console.log('Elements with "formulas" in ID or class:');
                        $('[id*="formula"], [class*="formula"]').each(function () {
                            console.log(this.tagName + ' ' + (this.id ? '#' + this.id : '') + ' ' + (this.className ? '.' + this.className.replace(/ /g, '.') : ''));
                        });
                        return;
                    }

                    // Create the container and add it to the DOM
                    $container = $('<div class="rgcc-formulas-container"></div>');
                    $formulasTabContent.append($container);
                    console.log('Created formulas container and added to DOM');
                }

                // Clear any existing formulas
                $container.empty();
                console.log('Cleared existing formulas from container');

                <?php foreach ($formulas as $index => $formula):
                    // Decode settings if available
                    $formula_settings = !empty($formula->settings) ? json_decode($formula->settings, true) : array();

                    // Set default values if settings are missing
                    $unit_symbol = isset($formula_settings['unit_symbol']) ? $formula_settings['unit_symbol'] : '$';
                    $symbol_position = isset($formula_settings['symbol_position']) ? $formula_settings['symbol_position'] : 'left';
                    $thousands_separator = isset($formula_settings['thousands_separator']) ? $formula_settings['thousands_separator'] : ',';
                    $decimal_separator = isset($formula_settings['decimal_separator']) ? $formula_settings['decimal_separator'] : '.';
                    $decimals = isset($formula_settings['decimals']) ? $formula_settings['decimals'] : '2';
                    ?>
                    console.log('Creating formula <?php echo $index + 1; ?>: <?php echo esc_js($formula->name); ?>');

                    // Create formula element
                    var $formula = $('<div class="rgcc-formula-item"></div>');
                    $formula.append(
                        '<div class="rgcc-formula-item-header">' +
                        '<input type="text" class="rgcc-formula-name-input" value="<?php echo esc_attr($formula->name); ?>" />' +
                        // '<div style="color: rgb(25, 123, 255); border: 2px solid rgb(25, 123, 255); border-radius: 20px; background-color: white; padding: 10px; font-weight: bold;">{formula_'+formulaCount+'}</div>' +
                        '<div class="rgcc-formula-actions">' +
                        '<button type="button" class="rgcc-formula-settings" title="Formula Settings"><i class="fas fa-cog"></i></button>' +
                        '<button type="button" class="rgcc-delete-formula" title="Delete Formula"><i class="fas fa-trash"></i></button>' +
                        '</div>' +
                        '</div>' +
                        '<div class="rgcc-formula-expression">' +
                        '<input type="text" name="formula_expression[]" class="widefat" value="<?php echo esc_attr($formula->formula); ?>" placeholder="<?php _e("Build your formula here...", "recruitgo-calculator"); ?>">' +
                        '</div>' +
                        '<div class="rgcc-formula-settings-panel" style="display: none;">' +
                        '<div class="rgcc-setting-row">' +
                        '<label>Unit Symbol</label>' +
                        '<input type="text" name="formula_unit_symbol[]" class="widefat" value="<?php echo esc_attr($unit_symbol); ?>">' +
                        '</div>' +
                        '<div class="rgcc-setting-row">' +
                        '<label>Position</label>' +
                        '<select name="formula_symbol_position[]" class="widefat">' +
                        '<option value="left" <?php echo $symbol_position === 'left' ? 'selected' : ''; ?>>Left with space</option>' +
                        '<option value="left_no_space" <?php echo $symbol_position === 'left_no_space' ? 'selected' : ''; ?>>Left without space</option>' +
                        '<option value="right" <?php echo $symbol_position === 'right' ? 'selected' : ''; ?>>Right with space</option>' +
                        '<option value="right_no_space" <?php echo $symbol_position === 'right_no_space' ? 'selected' : ''; ?>>Right without space</option>' +
                        '</select>' +
                        '</div>' +
                        '<div class="rgcc-setting-row">' +
                        '<label>Thousands Separator</label>' +
                        '<select name="formula_thousands_separator[]" class="widefat">' +
                        '<option value="," <?php echo $thousands_separator === ',' ? 'selected' : ''; ?>>Comma (,)</option>' +
                        '<option value="." <?php echo $thousands_separator === '.' ? 'selected' : ''; ?>>Dot (.)</option>' +
                        '<option value="space" <?php echo $thousands_separator === 'space' ? 'selected' : ''; ?>>Space ( )</option>' +
                        '<option value="none" <?php echo $thousands_separator === 'none' ? 'selected' : ''; ?>>None</option>' +
                        '</select>' +
                        '</div>' +
                        '<div class="rgcc-setting-row">' +
                        '<label>Decimal Separator</label>' +
                        '<select name="formula_decimal_separator[]" class="widefat">' +
                        '<option value="." <?php echo $decimal_separator === '.' ? 'selected' : ''; ?>>Dot (.)</option>' +
                        '<option value="," <?php echo $decimal_separator === ',' ? 'selected' : ''; ?>>Comma (,)</option>' +
                        '</select>' +
                        '</div>' +
                        '<div class="rgcc-setting-row">' +
                        '<label>Decimal Places</label>' +
                        '<input type="number" name="formula_decimals[]" class="small-text" value="<?php echo esc_attr($decimals); ?>" min="0" max="10">' +
                        '</div>' +
                        '</div>'
                    );

                    // Add to container
                    $container.append($formula);

                    // Make formula input droppable
                    $formula.find('input[name="formula_expression[]"]').droppable({
                        accept: '.rgcc-field-list-item',
                        hoverClass: 'rgcc-droppable-hover',
                        drop: function (event, ui) {
                            var fieldId = ui.draggable.data('field-id');
                            var fieldLabel = ui.draggable.find('.rgcc-field-label').text();

                            // Add field to formula
                            addElementToFormula($(this), fieldId, fieldLabel);
                        }
                    });

                    // Set up formula settings toggle
                    $formula.find('.rgcc-formula-settings').on('click', function () {
                        $formula.find('.rgcc-formula-settings-panel').slideToggle();
                    });

                    // Set up delete formula
                    $formula.find('.rgcc-delete-formula').on('click', function () {
                        if (confirm('<?php _e("Are you sure you want to delete this formula?", "recruitgo-calculator"); ?>')) {
                            $formula.remove();
                        }
                    });
                <?php endforeach; ?>

                console.log('Successfully initialized <?php echo count($formulas); ?> formulas');
            <?php else: ?>
                console.log('No formulas found to initialize');
            <?php endif; ?>
        }

        // Run initialization after page DOM is fully loaded and all scripts are ready
        $(window).on('load', function () {
            console.log('Window loaded, starting initialization...');
            initializeFormulas();

            // If no formulas were loaded on first try, retry after a delay
            if ($('.rgcc-formula-item').length === 0) {
                console.log('No formulas rendered on first attempt, retrying in 500ms...');
                setTimeout(function () {
                    console.log('Retrying formula initialization...');
                    initializeFormulas();

                    // Try a final time if still no success
                    if ($('.rgcc-formula-item').length === 0) {
                        console.log('Second attempt failed, final retry in 1000ms...');
                        setTimeout(function () {
                            console.log('Final formula initialization attempt...');
                            initializeFormulas();

                            // Switch to formulas tab to show the loaded formulas
                            if ($('.rgcc-formula-tab').length > 0) {
                                $('.rgcc-formula-tab[data-tab="formulas"]').trigger('click');
                            }
                        }, 1000);
                    } else {
                        // Switch to formulas tab to show the loaded formulas
                        if ($('.rgcc-formula-tab').length > 0) {
                            $('.rgcc-formula-tab[data-tab="formulas"]').trigger('click');
                        }
                    }
                }, 500);
            } else {
                // Switch to formulas tab to show the loaded formulas
                if ($('.rgcc-formula-tab').length > 0) {
                    $('.rgcc-formula-tab[data-tab="formulas"]').trigger('click');
                }
            }
        });

        // Also try initializing immediately for browsers that might already have loaded
        console.log('Attempting immediate initialization...');
        initializeFormulas();
    });
</script>

<!-- Add this near the end, before closing </body> tag -->
<script>
    // Pass PHP fields data to JavaScript
    var savedCalculatorFields = <?php echo json_encode($fields); ?>;

    // Debug information
    console.log('Saved fields from PHP:', savedCalculatorFields);
    console.log('Field count:', <?php echo count($fields); ?>);

    // Function to check if required functions are available
    function areRequiredFunctionsAvailable() {
        return typeof createCalculatorFieldHtml === 'function' &&
            typeof createFieldSettings === 'function' &&
            typeof initializeCalculatorField === 'function';
    }

    // Enhanced field initialization
    jQuery(document).ready(function ($) {
        console.log('Document ready - initializing saved fields');

        // First attempt - wait for DOM to be ready
        if (areRequiredFunctionsAvailable()) {
            initializeSavedFields();
        } else {
            console.log('Required functions not available yet, will try again soon...');
            setTimeout(checkAndInitialize, 500);
        }

        // Function to check if functions are available and initialize if they are
        function checkAndInitialize() {
            if (areRequiredFunctionsAvailable()) {
                console.log('Required functions now available, initializing...');
                initializeSavedFields();
            } else {
                console.log('Still waiting for required functions...');
                setTimeout(checkAndInitialize, 500);
            }
        }

        // Second attempt - wait a bit longer for everything to load
        setTimeout(function () {
            console.log('Delayed initialization check');
            if ($('.rgcc-field').length === 0 && savedCalculatorFields && savedCalculatorFields.length > 0) {
                console.log('No fields found yet, trying again...');
                if (areRequiredFunctionsAvailable()) {
                    initializeSavedFields();
                } else {
                    console.warn('Required functions still not available after delay');
                }
            } else {
                console.log('Fields already initialized or no saved fields available');
            }
        }, 1000);

        // Initialize saved fields
        function initializeSavedFields() {
            // Debug logging
            if (typeof savedCalculatorFields !== 'undefined' && savedCalculatorFields.length > 0) {
                console.log('savedCalculatorFields is defined with', savedCalculatorFields.length, 'fields');

                // Check if fields container exists
                var $container = $('#calculator-fields');
                if ($container.length === 0) {
                    console.error('Field container #calculator-fields not found!');
                    return;
                }

                // Check if fields are already populated
                if ($container.find('.rgcc-field').length > 0) {
                    console.log('Fields are already populated, skipping initialization');
                    return;
                }

                // Clear out any placeholder messages
                $container.empty();

                // Log field container state
                console.log('Field container found:', $container);

                // Ensure fieldCounter is initialized to match our existing fields
                if (typeof fieldCounter === 'undefined') {
                    fieldCounter = 0;
                }

                // Create fields - with fallback in case createCalculatorFieldHtml is not available
                try {
                    // Add each field directly to the container
                    savedCalculatorFields.forEach(function (field) {
                        console.log('Creating field:', field);

                        // Skip invalid fields
                        if (!field.type) {
                            console.warn('Skipping field without type:', field);
                            return;
                        }

                        // Ensure field has an ID that contains a number for formula reference
                        fieldCounter++;
                        var fieldId;

                        // Use existing ID if it exists, or extract field number from saved data
                        if (field.id) {
                            fieldId = field.id;
                        } else if (field.field_number) {
                            // Use the stored field number if available
                            fieldId = 'field_' + field.type + '_' + field.field_number;
                        } else {
                            // As a last resort, create a new ID
                            fieldId = 'field_' + field.type + '_' + fieldCounter;
                        }

                        var fieldLabel = field.label || 'Field ' + fieldCounter;
                        var fieldIcon = '';

                        // Determine field icon
                        switch (field.type) {
                            case 'text': fieldIcon = 'fas fa-font'; break;
                            case 'number': fieldIcon = 'fas fa-hashtag'; break;
                            case 'select': fieldIcon = 'fas fa-caret-square-down'; break;
                            case 'radio': fieldIcon = 'fas fa-dot-circle'; break;
                            case 'checkbox': fieldIcon = 'fas fa-check-square'; break;
                            case 'switch': fieldIcon = 'fas fa-toggle-on'; break;
                            case 'range': fieldIcon = 'fas fa-sliders-h'; break;
                            default: fieldIcon = 'fas fa-cube';
                        }

                        // Create field - try using createCalculatorFieldHtml if available, otherwise create directly
                        var $newField;

                        if (typeof createCalculatorFieldHtml === 'function') {
                            // Use the standard function if available
                            try {
                                $newField = $(createCalculatorFieldHtml(field.type, fieldId, fieldLabel, fieldIcon));
                            } catch (e) {
                                console.error('Error using createCalculatorFieldHtml:', e);
                                // Fall back to direct HTML creation
                                $newField = createSimpleField(field.type, fieldId, fieldLabel, fieldIcon);
                            }
                        } else {
                            // Fall back to direct HTML creation
                            $newField = createSimpleField(field.type, fieldId, fieldLabel, fieldIcon);
                        }

                        // Add field to container
                        $container.append($newField);

                        // Simplified direct field creation without dependencies
                        function createSimpleField(type, id, label, icon) {
                            console.log('Using simplified field creation for', type, id);
                            return $(
                                '<div id="' + id + '" class="rgcc-field" data-type="' + type + '">' +
                                '<div class="rgcc-field-header">' +
                                '<span class="rgcc-field-grip"><i class="fas fa-grip-vertical"></i></span>' +
                                '<span class="rgcc-field-icon"><i class="' + icon + '"></i></span>' +
                                '<span class="rgcc-field-label">' + label + '</span>' +
                                '<div class="rgcc-field-actions">' +
                                '<button type="button" class="rgcc-edit-field"><i class="fas fa-cog"></i></button>' +
                                '<button type="button" class="rgcc-delete-field"><i class="fas fa-trash"></i></button>' +
                                '</div>' +
                                '</div>' +
                                '<div class="rgcc-field-settings">' +
                                createSimpleFieldSettings(type, id, field) +
                                '</div>' +
                                '</div>'
                            );
                        }

                        // Simplified field settings creation
                        function createSimpleFieldSettings(type, id, field) {
                            // Basic settings HTML that all field types have
                            var html = '<div class="rgcc-settings-group">' +
                                '<div class="rgcc-setting">' +
                                '<label for="field-' + id + '-label">Label</label>' +
                                '<input type="text" id="field-' + id + '-label" name="fields[' + id + '][label]" value="' + (field.label || '') + '">' +
                                '</div>' +
                                '<input type="hidden" name="fields[' + id + '][type]" value="' + type + '">' +
                                '<input type="hidden" name="fields[' + id + '][id]" value="' + id + '">' +
                                '</div>';

                            // Add type-specific settings
                            switch (type) {
                                case 'select':
                                case 'radio':
                                case 'checkbox':
                                    html += '<div class="rgcc-settings-group">' +
                                        '<div class="rgcc-setting">' +
                                        '<label for="field-' + id + '-options">Options (one per line, format: Label|Value)</label>' +
                                        '<textarea id="field-' + id + '-options" name="fields[' + id + '][options]" rows="5"></textarea>' +
                                        '</div>' +
                                        '</div>';
                                    break;

                                case 'number':
                                    html += '<div class="rgcc-settings-group">' +
                                        '<div class="rgcc-setting">' +
                                        '<label for="field-' + id + '-default">Default Value</label>' +
                                        '<input type="number" id="field-' + id + '-default" name="fields[' + id + '][default]" value="0">' +
                                        '</div>' +
                                        '<div class="rgcc-setting">' +
                                        '<label for="field-' + id + '-min">Minimum Value</label>' +
                                        '<input type="number" id="field-' + id + '-min" name="fields[' + id + '][min]" value="">' +
                                        '</div>' +
                                        '<div class="rgcc-setting">' +
                                        '<label for="field-' + id + '-max">Maximum Value</label>' +
                                        '<input type="number" id="field-' + id + '-max" name="fields[' + id + '][max]" value="">' +
                                        '</div>' +
                                        '<div class="rgcc-setting">' +
                                        '<label for="field-' + id + '-step">Step</label>' +
                                        '<input type="number" id="field-' + id + '-step" name="fields[' + id + '][step]" value="1">' +
                                        '</div>' +
                                        '<div class="rgcc-setting">' +
                                        '<label for="field-' + id + '-unit">Unit</label>' +
                                        '<input type="text" id="field-' + id + '-unit" name="fields[' + id + '][unit]" value="">' +
                                        '</div>' +
                                        '<div class="rgcc-setting">' +
                                        '<label><input type="checkbox" name="fields[' + id + '][required]"> Required</label>' +
                                        '</div>' +
                                        '</div>';
                                    break;

                                case 'range':
                                    html += '<div class="rgcc-settings-group">' +
                                        '<div class="rgcc-setting">' +
                                        '<label for="field-' + id + '-min">Minimum Value</label>' +
                                        '<input type="number" id="field-' + id + '-min" name="fields[' + id + '][min]" value="0">' +
                                        '</div>' +
                                        '<div class="rgcc-setting">' +
                                        '<label for="field-' + id + '-max">Maximum Value</label>' +
                                        '<input type="number" id="field-' + id + '-max" name="fields[' + id + '][max]" value="100">' +
                                        '</div>' +
                                        '<div class="rgcc-setting">' +
                                        '<label for="field-' + id + '-step">Step</label>' +
                                        '<input type="number" id="field-' + id + '-step" name="fields[' + id + '][step]" value="1">' +
                                        '</div>' +
                                        '<div class="rgcc-setting">' +
                                        '<label for="field-' + id + '-default">Default Value</label>' +
                                        '<input type="number" id="field-' + id + '-default" name="fields[' + id + '][default]" value="50">' +
                                        '</div>' +
                                        '</div>';
                                    break;
                            }

                            // Add description setting for all field types
                            html += '<div class="rgcc-settings-group">' +
                                '<div class="rgcc-setting">' +
                                '<label for="field-' + id + '-desc">Description</label>' +
                                '<textarea id="field-' + id + '-desc" name="fields[' + id + '][desc]" rows="2">' + (field.desc || field.description || '') + '</textarea>' +
                                '</div>' +
                                '</div>';

                            return html;
                        }

                        // Apply saved field settings if available
                        var $settings = $newField.find('.rgcc-field-settings');

                        // Apply field-specific settings from saved data
                        try {
                            // Set label value
                            $settings.find('input[name="fields[' + fieldId + '][label]"]').val(field.label || '');

                            // Set description
                            $settings.find('textarea[name="fields[' + fieldId + '][desc]"]').val(field.desc || field.description || '');

                            // Apply type-specific settings
                            var settings = {};
                            if (field.settings) {
                                settings = typeof field.settings === 'string' ? JSON.parse(field.settings) : field.settings;

                                switch (field.type) {
                                    case 'select':
                                    case 'radio':
                                    case 'checkbox':
                                        // Convert options array to text format if needed
                                        if (Array.isArray(settings.options)) {
                                            let optionsText = '';
                                            settings.options.forEach(function (option) {
                                                if (typeof option === 'object' && option.label) {
                                                    optionsText += option.label + (option.value ? '|' + option.value : '') + '\n';
                                                } else if (typeof option === 'string') {
                                                    optionsText += option + '\n';
                                                }
                                            });
                                            $settings.find('textarea[name="fields[' + fieldId + '][options]"]').val(optionsText);
                                        } else {
                                            $settings.find('textarea[name="fields[' + fieldId + '][options]"]').val(settings.options || '');
                                        }
                                        break;

                                    case 'number':
                                        // Set number field settings
                                        $settings.find('input[name="fields[' + fieldId + '][default]"]').val(settings.default || '0');
                                        $settings.find('input[name="fields[' + fieldId + '][min]"]').val(settings.min || '');
                                        $settings.find('input[name="fields[' + fieldId + '][max]"]').val(settings.max || '');
                                        $settings.find('input[name="fields[' + fieldId + '][step]"]').val(settings.step || '1');
                                        $settings.find('input[name="fields[' + fieldId + '][unit]"]').val(settings.unit || '');
                                        $settings.find('input[name="fields[' + fieldId + '][required]"]').prop('checked', settings.required === true);
                                        break;

                                    case 'range':
                                        // Set range slider settings
                                        $settings.find('input[name="fields[' + fieldId + '][min]"]').val(settings.min || 0);
                                        $settings.find('input[name="fields[' + fieldId + '][max]"]').val(settings.max || 100);
                                        $settings.find('input[name="fields[' + fieldId + '][step]"]').val(settings.step || 1);
                                        $settings.find('input[name="fields[' + fieldId + '][default]"]').val(settings.default || 50);
                                        break;
                                }
                            }
                        } catch (e) {
                            console.error('Error applying settings to field', fieldId, e);
                        }
                    });
                } catch (e) {
                    console.error('Error during field initialization:', e);
                    alert('Error loading fields. Check console for details.');
                }

                console.log('Successfully loaded ' + savedCalculatorFields.length + ' fields');

                // Debug log for field IDs
                console.log('Field IDs for formulas:');
                $container.find('.rgcc-field').each(function () {
                    var fieldId = $(this).attr('id');
                    var fieldLabel = $(this).find('.rgcc-field-label').text();
                    console.log('- ' + fieldLabel + ': ' + fieldId + ' (Use as {' + fieldId + '} in formulas)');
                });

                // Apply event handlers and make fields draggable/sortable
                // This ensures the fields behave like newly added ones
                $container.find('.rgcc-field').each(function () {
                    var $field = $(this);

                    // Toggle settings panel
                    $field.find('.rgcc-edit-field').on('click', function (e) {
                        e.preventDefault();
                        $field.find('.rgcc-field-settings').slideToggle();
                    });

                    // Remove field
                    $field.find('.rgcc-delete-field').on('click', function (e) {
                        e.preventDefault();
                        if (confirm('Are you sure you want to delete this field?')) {
                            $field.remove();
                        }
                    });
                });

                // Make sure the fields are sortable
                if (typeof $container.sortable === 'function') {
                    try {
                        // Refresh sortable if already initialized
                        if ($container.hasClass('ui-sortable')) {
                            $container.sortable('refresh');
                        } else {
                            // Initialize sortable for the container
                            $container.sortable({
                                placeholder: 'rgcc-field-placeholder',
                                handle: '.rgcc-field-grip, .rgcc-field-header',
                                items: '.rgcc-field',
                                tolerance: 'pointer',
                                update: function (event, ui) {
                                    // Update field positions when sorting
                                    console.log('Sortable update triggered');
                                    if (typeof updateFieldPositions === 'function') {
                                        updateFieldPositions();
                                    }
                                }
                            });
                        }

                        // Make sure it's also droppable
                        if (!$container.hasClass('ui-droppable') && typeof $container.droppable === 'function') {
                            $container.droppable({
                                accept: '.rgcc-field-item',
                                activeClass: 'rgcc-dropzone-active',
                                hoverClass: 'rgcc-dropzone-hover',
                                drop: function (event, ui) {
                                    console.log('Drop event triggered');
                                    // Handle field dropping logic
                                    $('.rgcc-empty-fields-message').remove();

                                    if (typeof createCalculatorFieldHtml === 'function' &&
                                        typeof initializeCalculatorField === 'function') {
                                        var fieldType = $(ui.draggable).data('type');
                                        if (typeof fieldCounter === 'undefined') fieldCounter = 0;
                                        fieldCounter++;
                                        var fieldId = 'field_' + fieldType + '_' + fieldCounter;
                                        var fieldLabel = $(ui.draggable).find('.rgcc-field-label').text();
                                        var fieldIcon = $(ui.draggable).find('.rgcc-field-icon i').attr('class');

                                        var $newField = $(createCalculatorFieldHtml(fieldType, fieldId, fieldLabel, fieldIcon));
                                        $(this).append($newField);
                                        initializeCalculatorField($newField);

                                        if (typeof updateFieldPositions === 'function') {
                                            updateFieldPositions();
                                        }
                                    }
                                }
                            });
                        }

                        // Force the container to be visible
                        $container.show();
                    } catch (e) {
                        console.warn('Could not initialize sortable/droppable:', e);
                    }
                }

                // Make sure fields added to the container have all the necessary initialization
                $container.find('.rgcc-field').each(function () {
                    var $field = $(this);

                    // Make sure fields have click and event handlers
                    if (typeof initializeCalculatorField === 'function') {
                        try {
                            initializeCalculatorField($field);
                        } catch (e) {
                            console.warn('Could not initialize field:', e);
                        }
                    } else {
                        // Add basic event handlers if the full initialization isn't available
                        $field.find('.rgcc-edit-field').off('click').on('click', function (e) {
                            e.preventDefault();
                            $field.find('.rgcc-field-settings').slideToggle();
                        });

                        $field.find('.rgcc-delete-field').off('click').on('click', function (e) {
                            e.preventDefault();
                            if (confirm('Are you sure you want to delete this field?')) {
                                $field.remove();
                            }
                        });
                    }
                });

                // Remove empty message if it exists
                $('.rgcc-empty-fields-message').remove();

                // Populate the calculator fields list for formulas
                if (typeof populateCalculatorFields === 'function') {
                    setTimeout(function () {
                        populateCalculatorFields();
                        console.log('Calculator fields populated for formulas');
                    }, 100);
                }

                return true;
            } else {
                console.warn('No saved fields found');
                return false;
            }
        }

        // Helper function to get field icon HTML
        function getFieldIcon(type) {
            var iconClass = 'fas fa-cube'; // Default

            switch (type) {
                case 'text':
                    iconClass = 'fas fa-font';
                    break;
                case 'number':
                    iconClass = 'fas fa-hashtag';
                    break;
                case 'select':
                    iconClass = 'fas fa-caret-square-down';
                    break;
                case 'radio':
                    iconClass = 'fas fa-dot-circle';
                    break;
                case 'checkbox':
                    iconClass = 'fas fa-check-square';
                    break;
                case 'switch':
                    iconClass = 'fas fa-toggle-on';
                    break;
                case 'range':
                    iconClass = 'fas fa-sliders-h';
                    break;
            }

            return '<i class="' + iconClass + '"></i>';
        }

        // Helper function to create field settings
        function createFieldSettings($field, fieldData) {
            var fieldId = $field.data('field-id');
            var fieldType = fieldData.type;
            var settings = fieldData.settings || {};

            // Get the settings container
            var $settingsContainer = $field.find('.rgcc-field-settings');

            // Basic settings for all field types
            var settingsHtml = '<div class="rgcc-settings-group">' +
                '<div class="rgcc-setting">' +
                '<label for="field-' + fieldId + '-label">Label</label>' +
                '<input type="text" id="field-' + fieldId + '-label" name="fields[' + fieldId + '][label]" value="' + (fieldData.label || '') + '">' +
                '</div>' +
                '<input type="hidden" name="fields[' + fieldId + '][type]" value="' + fieldType + '">' +
                '<input type="hidden" name="fields[' + fieldId + '][id]" value="' + fieldId + '">' +
                '</div>';

            // Add type-specific settings
            switch (fieldType) {
                case 'select':
                case 'radio':
                case 'checkbox':
                    settingsHtml += '<div class="rgcc-settings-group">' +
                        '<div class="rgcc-setting">' +
                        '<label for="field-' + fieldId + '-options">Options (one per line, format: Label|Value)</label>' +
                        '<textarea id="field-' + fieldId + '-options" name="fields[' + fieldId + '][options]" rows="5">' + (settings.options || '') + '</textarea>' +
                        '</div>' +
                        '</div>';
                    break;

                case 'range':
                    settingsHtml += '<div class="rgcc-settings-group">' +
                        '<div class="rgcc-setting">' +
                        '<label for="field-' + fieldId + '-min">Minimum Value</label>' +
                        '<input type="number" id="field-' + fieldId + '-min" name="fields[' + fieldId + '][min]" value="' + (settings.min || 0) + '">' +
                        '</div>' +
                        '<div class="rgcc-setting">' +
                        '<label for="field-' + fieldId + '-max">Maximum Value</label>' +
                        '<input type="number" id="field-' + fieldId + '-max" name="fields[' + fieldId + '][max]" value="' + (settings.max || 100) + '">' +
                        '</div>' +
                        '<div class="rgcc-setting">' +
                        '<label for="field-' + fieldId + '-step">Step</label>' +
                        '<input type="number" id="field-' + fieldId + '-step" name="fields[' + fieldId + '][step]" value="' + (settings.step || 1) + '">' +
                        '</div>' +
                        '<div class="rgcc-setting">' +
                        '<label for="field-' + fieldId + '-default">Default Value</label>' +
                        '<input type="number" id="field-' + fieldId + '-default" name="fields[' + fieldId + '][default]" value="' + (settings.default || 50) + '">' +
                        '</div>' +
                        '</div>';
                    break;
            }

            // Add description setting for all field types
            settingsHtml += '<div class="rgcc-settings-group">' +
                '<div class="rgcc-setting">' +
                '<label for="field-' + fieldId + '-desc">Description</label>' +
                '<textarea id="field-' + fieldId + '-desc" name="fields[' + fieldId + '][desc]" rows="2">' + (fieldData.desc || '') + '</textarea>' +
                '</div>' +
                '</div>';

            // Add the settings HTML to the container
            $settingsContainer.html(settingsHtml);
        }

        // Function to update field count
        function updateFieldCount() {
            var count = $('.rgcc-field').length;
            console.log('Field count updated:', count);
            // Add field counter if needed
        }

        // Add edit functionality to loaded fields
        $(document).on('click', '.rgcc-field-edit', function () {
            var $field = $(this).closest('.rgcc-field');
            $field.find('.rgcc-field-settings').slideToggle();
        });

        // Add delete functionality to loaded fields
        $(document).on('click', '.rgcc-field-delete', function () {
            var $field = $(this).closest('.rgcc-field');
            if (confirm('Are you sure you want to delete this field?')) {
                $field.remove();
                updateFieldCount();
            }
        });
    });

    // Add window load event as a final initialization attempt
    jQuery(window).on('load', function () {
        console.log('Window loaded - final check for field initialization');

        // Check if fields still need to be initialized
        if (jQuery('.rgcc-field').length === 0 &&
            typeof savedCalculatorFields !== 'undefined' &&
            savedCalculatorFields.length > 0) {

            console.log('Fields still not initialized after window load, making final attempt');

            // Try to initialize fields one more time
            if (typeof initializeSavedFields === 'function') {
                initializeSavedFields();

                // Force refresh of the container
                var $container = jQuery('#calculator-fields');
                if ($container.length > 0) {
                    // Re-initialize jQuery UI functionality if needed
                    if (typeof $container.sortable === 'function') {
                        if ($container.hasClass('ui-sortable')) {
                            $container.sortable('refresh');
                        } else {
                            $container.sortable({
                                placeholder: 'rgcc-field-placeholder',
                                handle: '.rgcc-field-grip, .rgcc-field-header',
                                items: '.rgcc-field',
                                tolerance: 'pointer'
                            });
                        }
                    }

                    // Make sure the container is visible
                    $container.show();
                }
            }
        }
    });
</script>

<!-- Add CSS for PDF button and field counter -->
<style>
    .rgcc-formula-reference-id {
    color: #197bff;
    font-weight: bold;
    display: inline-block;
    margin: 0 10px;
    border: 1px dashed #197bff;
    padding: 5px 10px;
    border-radius: 4px;
    background-color: rgba(25, 123, 255, 0.05);
    font-family: monospace;
    font-size: 14px;
} 
    .cost-calculator-pdf-download {
        background-color: #4CAF50;
        color: white;
        padding: 10px 15px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 14px;
        margin-top: 15px;
        display: inline-block;
        text-decoration: none;
    }

    .cost-calculator-pdf-download:hover {
        background-color: #45a049;
    }

    .cost-calculator-pdf-download i,
    .cost-calculator-pdf-download .dashicons {
        margin-right: 5px;
    }

    .rgcc-pdf-download {
        background: #2271b1;
        color: white;
        border: none;
        border-radius: 4px;
        padding: 8px 12px;
        font-size: 14px;
        font-weight: 500;
        cursor: pointer;
        transition: background 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .rgcc-pdf-download:hover {
        background: #135e96;
    }

    .rgcc-pdf-download i {
        font-size: 16px;
    }

    .rgcc-options-table {
        border: 1px solid #ddd;
        border-radius: 4px;
        overflow: hidden;
        margin-bottom: 15px;
    }

    .rgcc-options-header {
        display: grid;
        grid-template-columns: 1fr 1fr 40px;
        gap: 10px;
        background: #f8f9fa;
        padding: 10px 15px;
        border-bottom: 1px solid #ddd;
        font-weight: 500;
    }

    .rgcc-options-body {
        padding: 10px;
    }

    .rgcc-option-row {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 5px;
        border: 1px solid #ddd;
        border-radius: 4px;
        margin-bottom: 8px;
        background: #fff;
    }

    .rgcc-option-drag {
        color: #999;
        cursor: move;
        padding: 5px;
    }

    .rgcc-option-inputs {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        flex-grow: 1;
    }

    .rgcc-option-label-input,
    .rgcc-option-value-input {
        width: 100%;
        padding: 6px 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
    }

    .rgcc-option-actions {
        display: flex;
        gap: 5px;
    }

    .rgcc-delete-option {
        background: none;
        border: none;
        color: #dc3232;
        cursor: pointer;
        padding: 5px;
    }

    .rgcc-delete-option:hover {
        color: #b32d2e;
    }

    .rgcc-options-footer {
        padding: 10px;
        background: #f8f9fa;
        border-top: 1px solid #ddd;
        text-align: right;
    }

    .rgcc-add-option {
        background: #2271b1;
        color: white;
        border: none;
        padding: 8px 12px;
        border-radius: 4px;
        cursor: pointer;
    }

    .rgcc-add-option:hover {
        background: #135e96;
    }

    .fa-info-circle {
        color: #666;
        font-size: 14px;
        cursor: help;
}

    .rgcc-setting-actions {
        text-align: right;
        /* Aligns content inside to the right */
        padding: 10px;
    }

    .rgcc-back-to-fields {
        float: right;
        /* Moves the button to the right */
    }

    .rgcc-setting-row {
        margin-bottom: 15px;
    }

    .rgcc-setting-row:last-child {
        margin-bottom: 0;
    }

    .rgcc-setting-row label {
        display: block;
        margin-bottom: 5px;
        font-weight: 500;
        color: #1d2327;
    }

    .rgcc-setting-row input[type="text"],
    .rgcc-setting-row input[type="number"],
    .rgcc-setting-row select,
    .rgcc-setting-row textarea {
        width: 100%;
        max-width: none;
        margin: 0;
    }

    .rgcc-setting-row.rgcc-setting-inline {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        align-items: flex-start;
    }


    /* Field counter styling */
    /* .field-counter {
        background-color: #f0f0f0;
    padding: 5px 10px;
    border-radius: 4px;
    display: inline-block;
    margin-left: 15px;
    font-size: 14px;
} */
</style>

<!-- Shortcode Modal -->
<!-- <div id="rgcc-shortcode-modal" class="rgcc-shortcode-modal">
    <div class="rgcc-shortcode-modal-content">
        <span class="rgcc-shortcode-modal-close">&times;</span>
        <h3><?php _e('Calculator Shortcode', 'recruitgo-calculator'); ?></h3>
        <p><?php _e('Use this shortcode to add the calculator to any post or page:', 'recruitgo-calculator'); ?></p>
        <input type="text" id="rgcc-shortcode-input" class="rgcc-shortcode-input" readonly>
        <div class="rgcc-shortcode-actions">
            <button type="button" class="rgcc-shortcode-copy"
                id="rgcc-copy-shortcode"><?php _e('Copy to Clipboard', 'recruitgo-calculator'); ?></button>
        </div>
    </div>
</div> -->

<script>
    // Shortcode Button Functionality
    jQuery(document).ready(function ($) {
        const $shortcodeBtn = $('#rgcc-generate-shortcode');
        const $shortcodeModal = $('#rgcc-shortcode-modal');
        const $shortcodeInput = $('#rgcc-shortcode-input');
        const $copyBtn = $('#rgcc-copy-shortcode');

        // Show modal when the shortcode button is clicked
        $shortcodeBtn.on('click', function () {
            // Get calculator ID - if saving a new calculator, use temporary ID
            const calculatorId = <?php echo isset($calculator_id) ? $calculator_id : 0; ?>;

            if (calculatorId > 0) {
                // Existing calculator - use its ID
                const shortcode = '[cost_calculator id="' + calculatorId + '"]';
                $shortcodeInput.val(shortcode);
            } else {
                // New calculator - need to save first
                $shortcodeInput.val('<?php _e('Please save the calculator first to get a shortcode.', 'recruitgo-calculator'); ?>');
            }

            // Show modal
            $shortcodeModal.fadeIn(300);
        });

        // Close modal
        $('.rgcc-shortcode-modal-close').on('click', function () {
            $shortcodeModal.fadeOut(300);
        });

        // Close modal when clicking outside
        $(window).on('click', function (event) {
            if ($(event.target).is($shortcodeModal)) {
                $shortcodeModal.fadeOut(300);
            }
        });

        // Copy shortcode to clipboard
        $copyBtn.on('click', function () {
            $shortcodeInput.select();
            document.execCommand('copy');

            // Show success message
            const originalText = $copyBtn.text();
            $copyBtn.text('<?php _e('Copied!', 'recruitgo-calculator'); ?>');

            // Reset button text after 2 seconds
            setTimeout(function () {
                $copyBtn.text(originalText);
            }, 2000);
        });
    });
</script>

<!-- Direct field initialization for edit mode -->
<script>
    jQuery(document).ready(function ($) {
        console.log("Initializing direct field mapping for edit mode");

        // Check if we're in edit mode with existing fields
        if (typeof savedCalculatorFields !== 'undefined' && savedCalculatorFields.length > 0) {
            // Wait for the DOM to be fully loaded
            $(window).on('load', function () {
                setTimeout(function () {
                    // Check if fields were already loaded by other methods
                    if ($('#calculator-fields .rgcc-field').length === 0) {
                        console.log("No fields found in container, performing direct mapping...");
                        directlyMapFields();
                    } else {
                        console.log("Fields already loaded, skipping direct mapping");
                    }
                }, 1000);
            });
        }

        // Function to directly map fields to the container without relying on other functions
        function directlyMapFields() {
            const $container = $('#calculator-fields');

            if ($container.length === 0) {
                console.error("Field container not found");
                return;
            }

            // Clear container and remove placeholder
            $container.empty();
            $('.rgcc-empty-fields-message').remove();

            console.log("Mapping " + savedCalculatorFields.length + " fields directly to container");
            console.log(savedCalculatorFields);

            // Loop through saved fields and create HTML directly
            $.each(savedCalculatorFields, function (index, field) {
                // Skip invalid fields
                if (!field || !field.type) {
                    console.warn("Skipping invalid field", field);
                    return;
                }

                // Create field ID that follows the same pattern as new fields
                // Format: field_type_number (e.g., field_number_1, field_text_2)
                let fieldId;
                let fieldNumber = index + 1; // Default numbering

                // Try to extract field number from existing ID or name
                if (field.id && field.id.match(/\d+$/)) {
                    // Extract number from the end of existing ID
                    const matches = field.id.match(/\d+$/);
                    if (matches) {
                        fieldNumber = matches[0];
                    }
                } else if (field.name && field.name.match(/\d+$/)) {
                    // Extract number from the name
                    const matches = field.name.match(/\d+$/);
                    if (matches) {
                        fieldNumber = matches[0];
                    }
                }

                // Create consistent field ID format: field_type_number
                // fieldId = 'field_' + field.type + '_' + fieldNumber;
                fieldId = field.name;


                // Ensure we have a proper label
                // Check various possible label sources in order of preference
                let fieldLabel = field.label || field.name || ('Field ' + fieldNumber);

                // Sanitize the field label to prevent HTML issues
                fieldLabel = fieldLabel.replace(/</g, '&lt;').replace(/>/g, '&gt;');

                console.log(`Creating field ${fieldId} with label "${fieldLabel}"`);

                // Create icon class based on field type
                let iconClass = 'fas fa-cube';
                switch (field.type) {
                    case 'text': iconClass = 'fas fa-font'; break;
                    case 'number': iconClass = 'fas fa-hashtag'; break;
                    case 'select': iconClass = 'fas fa-caret-square-down'; break;
                    case 'radio': iconClass = 'fas fa-dot-circle'; break;
                    case 'checkbox': iconClass = 'fas fa-check-square'; break;
                    case 'switch': iconClass = 'fas fa-toggle-on'; break;
                    case 'range': iconClass = 'fas fa-sliders-h'; break;
                }

                // Create settings HTML
                console.log("fieldfieldfieldfieldfieldfieldfield", field)
                const settingsHtml = createFieldSettingsHtml(field, fieldId);

                // Create the field HTML - use proper escaping for all values
                const fieldHtml = `
                    <div id="${fieldId}" class="rgcc-field" data-type="${field.type}">
                        <div class="rgcc-field-header">
                            <span class="rgcc-field-grip"><i class="fas fa-grip-vertical"></i></span>
                            <span class="rgcc-field-icon"><i class="${iconClass}"></i></span>
                            <span class="rgcc-field-label">${fieldLabel}</span>
                            <div class="rgcc-field-actions">
                                <button type="button" class="rgcc-edit-field"><i class="fas fa-cog"></i></button>
                                <button type="button" class="rgcc-delete-field"><i class="fas fa-trash"></i></button>
                            </div>
                        </div>
                        <div class="rgcc-field-settings">
                            ${settingsHtml}
                        </div>
                    </div>
                `;
                
                // Add field to container
                $container.append(fieldHtml);
                
                // Update the field label input to ensure it matches the displayed label
                $container.find(`#field-${fieldId}-label`).val(fieldLabel);

                // Store data attribute for field number to help with formulas
                $container.find(`#${fieldId}`).attr('data-field-number', fieldNumber);

                
            });

            // Add event handlers
            $container.find('.rgcc-edit-field').on('click', function () {
                $(this).closest('.rgcc-field').find('.rgcc-field-settings').slideToggle();
            });

            $container.find('.rgcc-delete-field').on('click', function () {
                if (confirm('Are you sure you want to delete this field?')) {
                    $(this).closest('.rgcc-field').remove();
                }
            });

            // Make the container sortable
            try {
                if (typeof $container.sortable === 'function') {
                    $container.sortable({
                        placeholder: 'rgcc-field-placeholder',
                        handle: '.rgcc-field-grip, .rgcc-field-header',
                        items: '.rgcc-field',
                        tolerance: 'pointer',
                        update: function (event, ui) {
                            // When fields are reordered, update the field list for formulas
                            if (typeof populateCalculatorFields === 'function') {
                                setTimeout(populateCalculatorFields, 100);
                            }
                        }
                    });
                }
            } catch (e) {
                console.warn("Could not initialize sortable", e);
            }

            // Call populateCalculatorFields after all fields are mapped
            if (typeof populateCalculatorFields === 'function') {
                const originalPopulateCalculatorFields = populateCalculatorFields;
                populateCalculatorFields = function () {
                    try {
                        // Call the original function
                        originalPopulateCalculatorFields();

                        // Add extra debugging info
                        console.log("Field IDs in formula field list:");
                        $('#available-calculator-fields .rgcc-field-item').each(function () {
                            const fieldId = $(this).data('field-id');
                            const label = $(this).find('.rgcc-field-label').text();
                            console.log(`${label} - ID: ${fieldId}`);
                        });
                    } catch (e) {
                        console.error("Error in enhanced populateCalculatorFields:", e);
                    }
                };

                // Ensure we populate initially and also set up a MutationObserver to watch for field changes
                setTimeout(function () {
                    populateCalculatorFields();

                    // Set up a MutationObserver to watch for field changes
                    try {
                        const fieldContainer = document.querySelector('.rgcc-fields-container');
                        if (fieldContainer && typeof MutationObserver === 'function') {
                            const observer = new MutationObserver(function (mutations) {
                                let shouldUpdate = false;
                                mutations.forEach(function (mutation) {
                                    if (mutation.type === 'childList' ||
                                        (mutation.type === 'attributes' &&
                                            mutation.attributeName === 'data-field-id')) {
                                        shouldUpdate = true;
                                    }
                                });

                                if (shouldUpdate) {
                                    console.log("Fields changed, updating formula field list");
                                    populateCalculatorFields();
                                }
                            });

                            observer.observe(fieldContainer, {
                                childList: true,
                                subtree: true,
                                attributes: true,
                                attributeFilter: ['data-field-id']
                            });
                            console.log("Field change observer set up");
                        }
                    } catch (e) {
                        console.warn("Could not set up field change observer:", e);
                    }
                }, 500);
            }
        }

        // Helper function to create field settings HTML
        function createFieldSettingsHtml(field, fieldId) {
            console.log(field)
            field.settings = JSON.parse(field.settings)
            // Extract field settings
            var fieldType = field.type || '';
            var fieldLabel = field.settings.label || '';
            var fieldDesc = field.description || '';
            var fieldSettings = field.settings || {};

            // Map placeholder, required, etc.
            var placeholder = field.placeholder || '';
            var required = field.settings.required ? 'checked' : '';

            // Min, max, step for number and range fields
            var minValue = typeof field.settings.min !== 'undefined' ? field.settings.min : '';
            var maxValue = typeof field.settings.max !== 'undefined' ? field.settings.max : '';
            var stepValue = typeof field.settings.step !== 'undefined' ? field.settings.step : '1';
            var defaultValue = typeof field.settings.default !== 'undefined' ? field.settings.default : '';


            // Switch toggle settings
            var onText = field.on_text || 'Yes';
            var offText = field.off_text || 'No';
            var onValue = typeof field.on_value !== 'undefined' ? field.on_value : '1';
            var offValue = typeof field.off_value !== 'undefined' ? field.off_value : '0';
            var defaultOn = field.default_on ? 'checked' : '';
            console.log(field)
            // Debug the field data to help with troubleshooting
            console.log('Creating settings HTML for field:', fieldId, 'Type:', fieldType, 'Data:', field);

            // Build the HTML
            var html = '<div class="rgcc-settings-content">' +
                '<div class="rgcc-setting-group">' +
                '<div class="rgcc-setting-row">' +
                '<label for="' + fieldId + '_label">Field Label <span class="required">*</span></label>' +
                '<input type="text" id="' + fieldId + '_label" name="fields[' + fieldId + '][label]" class="widefat" value="' + fieldLabel + '" required>' +
                '</div>' +
                '<div class="rgcc-setting-row">' +
                '<label for="' + fieldId + '_desc">Field Description</label>' +
                '<textarea id="' + fieldId + '_desc" name="fields[' + fieldId + '][description]" class="widefat" rows="2">' + fieldDesc + '</textarea>' +
                '</div>' +
                '</div>';

            // Add field-specific settings
            switch (fieldType) {
                case 'text':
                    html += '<div class="rgcc-setting-group">' +
                        '<h4>Text Field Settings</h4>' +
                        '<div class="rgcc-setting-row">' +
                        '<label for="' + fieldId + '_placeholder">Placeholder Text</label>' +
                        '<input type="text" id="' + fieldId + '_placeholder" name="fields[' + fieldId + '][placeholder]" class="widefat" value="' + placeholder + '">' +
                        '</div>' +
                        '<div class="rgcc-setting-row rgcc-setting-inline">' +
                        '<label class="rgcc-checkbox-label">' +
                        '<input type="checkbox" name="fields[' + fieldId + '][required]" value="1" ' + required + '>' +
                        'Required Field' +
                        '</label>' +
                        '</div>' +
                        '</div>';
                    break;

                case 'number':
                    html += '<div class="rgcc-setting-group">' +
                        '<h4>Number Field Settings</h4>' +
                        '<div class="rgcc-setting-row rgcc-setting-inline">' +
                        '<div class="rgcc-setting-col">' +
                        '<label for="' + fieldId + '_min">Min Value</label>' +
                        '<input type="number" id="' + fieldId + '_min" name="fields[' + fieldId + '][min]" class="small-text" value="' + minValue + '">' +
                        '</div>' +
                        '<div class="rgcc-setting-col">' +
                        '<label for="' + fieldId + '_max">Max Value</label>' +
                        '<input type="number" id="' + fieldId + '_max" name="fields[' + fieldId + '][max]" class="small-text" value="' + maxValue + '">' +
                        '</div>' +
                        '<div class="rgcc-setting-col">' +
                        '<label for="' + fieldId + '_step">Step</label>' +
                        '<input type="number" id="' + fieldId + '_step" name="fields[' + fieldId + '][step]" class="small-text" value="' + stepValue + '" min="0.01" step="0.01">' +
                        '</div>' +
                        '</div>' +
                        '<div class="rgcc-setting-row">' +
                        '<label for="' + fieldId + '_placeholder">Placeholder Text</label>' +
                        '<input type="text" id="' + fieldId + '_placeholder" name="fields[' + fieldId + '][placeholder]" class="widefat" value="' + placeholder + '">' +
                        '</div>' +
                        '<div class="rgcc-setting-row rgcc-setting-inline">' +
                        '<label class="rgcc-checkbox-label">' +
                        '<input type="checkbox" name="fields[' + fieldId + '][required]" value="1" ' + required + '>' +
                        'Required Field' +
                        '</label>' +
                        '</div>' +
                        '</div>';
                    break;

                case 'range':
                    html += '<div class="rgcc-setting-group">' +
                        '<h4>Range Slider Settings</h4>' +
                        '<div class="rgcc-setting-row rgcc-setting-inline">' +
                        '<div class="rgcc-setting-col">' +
                        '<label for="' + fieldId + '_min">Min Value</label>' +
                        '<input type="number" id="' + fieldId + '_min" name="fields[' + fieldId + '][min]" class="small-text" value="' + (minValue !== '' ? minValue : '0') + '">' +
                        '</div>' +
                        '<div class="rgcc-setting-col">' +
                        '<label for="' + fieldId + '_max">Max Value</label>' +
                        '<input type="number" id="' + fieldId + '_max" name="fields[' + fieldId + '][max]" class="small-text" value="' + (maxValue !== '' ? maxValue : '100') + '">' +
                        '</div>' +
                        '</div>' +
                        '<div class="rgcc-setting-row rgcc-setting-inline">' +
                        '<div class="rgcc-setting-col">' +
                        '<label for="' + fieldId + '_step">Step</label>' +
                        '<input type="number" id="' + fieldId + '_step" name="fields[' + fieldId + '][step]" class="small-text" value="' + stepValue + '" min="0.01" step="0.01">' +
                        '</div>' +
                        '<div class="rgcc-setting-col">' +
                        '<label for="' + fieldId + '_default">Default Value</label>' +
                        '<input type="number" id="' + fieldId + '_default" name="fields[' + fieldId + '][default]" class="small-text" value="' + (defaultValue !== '' ? defaultValue : '50') + '">' +
                        '</div>' +
                        '</div>' +
                        '</div>';
                    break;

                case 'dropdown':
                case 'radio':
                case 'checkbox':
                    // Get options for the field
                    var optionsText = '';
                    var options = [];
                    field.options = field.settings;
                    console.log('Processing options for field ' + fieldId + ':', field);

                    // First try to get options from field.options 
                    if (field.options) {
                        console.log('Field has options property:', field.options);
                        console.log('Type of field.options:', typeof field.options);

                        // Handle the case where field.options is a string that contains JSON
                        if (typeof field.options === 'string' && field.options.includes('"options":')) {
                            try {
                                var parsedOptions = JSON.parse(field.options);
                                console.log('Parsed JSON from options string:', parsedOptions);

                                if (parsedOptions.options && Array.isArray(parsedOptions.options)) {
                                    // Use the nested options array
                                    var optionsArray = parsedOptions.options;

                                    // Convert array of options to text format
                                    optionsText = optionsArray.map(function (opt) {
                                        if (typeof opt === 'object') {
                                            // Make sure label and value properties exist and are not null/undefined
                                            var label = opt.label || '';
                                            var value = opt.value || '';

                                            return label + '|' + value;
                                        }
                                        return opt || '';
                                    }).join('\n');

                                    // Also build options array for UI
                                    options = optionsArray.map(function (opt) {
                                        var label, value;
                                        if (typeof opt === 'object') {
                                            label = opt.label || '';
                                            value = opt.value || label;
                                        } else {
                                            label = opt || '';
                                            value = opt || '';
                                        }
                                        return { label: label, value: value };
                                    });

                                    // If we also have optionsText in the parsed data, use that for the textarea
                                    if (parsedOptions.optionsText) {
                                        optionsText = parsedOptions.optionsText;
                                    }
                                }
                            } catch (e) {
                                console.error('Error parsing options JSON:', e);
                                // Continue with regular string processing
                            }
                        }
                        // Check if field.options is an object that has a nested options array
                        else if (typeof field.options === 'object' && !Array.isArray(field.options) && field.options.options) {
                            console.log('Found nested options array:', field.options.options);

                            if (Array.isArray(field.options.options)) {
                                var optionsArray = field.options.options;

                                // Convert array of options to text format
                                optionsText = optionsArray.map(function (opt) {
                                    if (typeof opt === 'object') {
                                        // Make sure label and value properties exist and are not null/undefined
                                        var label = opt.label || '';
                                        var value = opt.value || '';

                                        return label + '|' + value;
                                    }
                                    return opt || '';
                                }).join('\n');

                                // Also build options array for UI
                                options = optionsArray.map(function (opt) {
                                    var label, value;
                                    if (typeof opt === 'object') {
                                        label = opt.label || '';
                                        value = opt.value || label;
                                    } else {
                                        label = opt || '';
                                        value = opt || '';
                                    }
                                    return { label: label, value: value };
                                });

                                // If we also have optionsText in the parsed data, use that for the textarea
                                if (field.options.optionsText) {
                                    optionsText = field.options.optionsText;
                                }
                            }
                        }
                        // Handle normal array of options
                        else if (Array.isArray(field.options)) {
                            // Convert array of options to text format
                            optionsText = field.options.map(function (opt) {
                                if (typeof opt === 'object') {
                                    // Make sure label and value properties exist and are not null/undefined
                                    var label = opt.label || '';
                                    var value = opt.value || '';

                                    // Format for the text representation
                                    if (label && value && label !== value) {
                                        return label + '|' + value;
                                    }
                                    return label || value || '';
                                }
                                return opt || '';
                            }).join('\n');

                            // Also build options array for UI
                            options = field.options.map(function (opt) {
                                var label, value;
                                if (typeof opt === 'object') {
                                    label = opt.label || '';
                                    value = opt.value || label;
                                } else {
                                    label = opt || '';
                                    value = opt || '';
                                }
                                return { label: label, value: value };
                            });
                        }
                        // Handle string format
                        else if (typeof field.options === 'string') {
                            // Simple string without JSON structure
                            if (!field.options.includes('"options":')) {
                                optionsText = field.options;

                                // Parse into array for UI
                                options = field.options.split('\n').map(function (line) {
                                    if (!line || typeof line !== 'string') return { label: '', value: '' };

                                    var parts = line.trim().split('|');
                                    var label = parts[0] || '';
                                    var value = parts.length > 1 ? parts[1] : label;
                                    return { label: label, value: value };
                                });
                            }
                        }
                    }
                    // If we have optionsText directly, use that (this is common in the database format)
                    else if (field.optionsText) {
                        console.log('Field has optionsText property:', field.optionsText);
                        optionsText = field.optionsText;

                        // Parse into array for UI
                        options = field.optionsText.split('\n').map(function (line) {
                            if (!line || typeof line !== 'string') return { label: '', value: '' };

                            var parts = line.trim().split('|');
                            var label = parts[0] || '';
                            var value = parts.length > 1 ? parts[1] : label;
                            return { label: label, value: value };
                        });
                    }
                    // Try to get from settings.options
                    else if (field.settings && field.settings.options) {
                        console.log('Field has settings.options property:', field.settings.options);
                        var settingsOptions = field.settings.options;

                        if (Array.isArray(settingsOptions)) {
                            // Convert array of options to text format
                            optionsText = settingsOptions.map(function (opt) {
                                if (typeof opt === 'object') {
                                    // Make sure label and value properties exist and are not null/undefined
                                    var label = opt.label || '';
                                    var value = opt.value || '';

                                    // Format for the text representation
                                    if (label && value && label !== value) {
                                        return label + '|' + value;
                                    }
                                    return label || value || '';
                                }
                                return opt || '';
                            }).join('\n');

                            // Also build options array for UI
                            options = settingsOptions.map(function (opt) {
                                var label, value;
                                if (typeof opt === 'object') {
                                    label = opt.label || '';
                                    value = opt.value || label;
                                } else {
                                    label = opt || '';
                                    value = opt || '';
                                }
                                return { label: label, value: value };
                            });
                        } else if (typeof settingsOptions === 'string') {
                            // Options already in text format
                            optionsText = settingsOptions;

                            // Parse into array for UI
                            options = settingsOptions.split('\n').map(function (line) {
                                if (!line || typeof line !== 'string') return { label: '', value: '' };

                                var parts = line.trim().split('|');
                                var label = parts[0] || '';
                                var value = parts.length > 1 ? parts[1] : label;
                                return { label: label, value: value };
                            });
                        }
                    }

                    // Ensure we have at least one option
                    if (!optionsText || options.length === 0) {
                        console.log('No options found for field ' + fieldId + ', using default');
                        optionsText = 'Option 1';
                        options = [{ label: 'Option 1', value: 'Option 1' }];
                    }

                    console.log('Parsed options for field ' + fieldId + ':', options);
                    console.log('Options text for field ' + fieldId + ':', optionsText);

                    // Create field type label (first letter capitalized)
                    var fieldTypeLabel = fieldType.charAt(0).toUpperCase() + fieldType.slice(1);

                    html += '<div class="rgcc-setting-group">' +
                        '<h4>' + fieldTypeLabel + ' Options</h4>' +
                        '<div class="rgcc-setting-row">' +
                        '<div class="rgcc-options-table">' +
                        '<div class="rgcc-options-header">' +
                        '<div class="rgcc-option-label">Label</div>' +
                        '<div class="rgcc-option-value">Value</div>' +
                        '<div class="rgcc-option-actions"></div>' +
                        '</div>' +
                        '<div class="rgcc-options-body">';

                    // Generate option rows based on the parsed options
                    for (var i = 0; i < options.length; i++) {
                        var optionLabel = options[i].label || '';
                        var optionValue = options[i].value || '';

                        // html += '<div class="rgcc-option-row">' +
                        //     '<div class="rgcc-option-handle"><i class="fas fa-grip-vertical"></i></div>' +
                        //     '<div class="rgcc-option-label">' +
                        //     '<input type="text" placeholder="Option Label" value="' + optionLabel + '">' +
                        //     '</div>' +
                        //     '<div class="rgcc-option-value">' +
                        //     '<input type="text" placeholder="Option Value" value="' + optionValue + '">' +
                        //     '</div>' +
                        //     '<div class="rgcc-option-actions">' +
                        //     '<button type="button" class="rgcc-remove-option"><i class="fas fa-times"></i></button>' +
                        //     '</div>' +
                        //     '</div>';

                        html += '<div class="rgcc-option-row">' +
                            '<div class="rgcc-option-drag"><i class="fas fa-grip-vertical"></i></div>' +
                            '<div class="rgcc-option-inputs">' +
                            '<input type="text" class="rgcc-option-label-input" placeholder="Option label" value="' + optionLabel + '">' +
                            '<input type="text" class="rgcc-option-value-input" placeholder="Option value" value="' + optionValue + '">' +
                            '</div>' +
                            '<div class="rgcc-option-actions">' +
                            '<button type="button" class="rgcc-delete-option"><i class="fas fa-times"></i></button>' +
                            '</div>' +
                            '</div>';
                    }

                    html += '</div>' +
                        '<div class="rgcc-options-footer">' +
                        '<button type="button" class="button rgcc-add-option">Add Option</button>' +
                        '</div>' +
                        '</div>' +
                        '</div>' +
                        // Hidden textarea to store the options for form submission
                        '<textarea name="fields[' + fieldId + '][options]" style="display:none;">' + optionsText + '</textarea>' +
                        '<div class="rgcc-setting-row rgcc-setting-inline">' +
                        '<label class="rgcc-checkbox-label">' +
                        '<input type="checkbox" name="fields[' + fieldId + '][required]" value="1" ' + required + '>' +
                        'Required Field' +
                        '</label>' +
                        '</div>' +
                        '</div>';
                    break;

                case 'switch':
                    html += '<div class="rgcc-setting-group">' +
                        '<h4>Switch Toggle Settings</h4>' +
                        '<div class="rgcc-setting-row rgcc-setting-inline">' +
                        '<div class="rgcc-setting-col">' +
                        '<label for="' + fieldId + '_on_text">ON Text</label>' +
                        '<input type="text" id="' + fieldId + '_on_text" name="fields[' + fieldId + '][on_text]" class="medium-text" value="' + onText + '">' +
                        '</div>' +
                        '<div class="rgcc-setting-col">' +
                        '<label for="' + fieldId + '_off_text">OFF Text</label>' +
                        '<input type="text" id="' + fieldId + '_off_text" name="fields[' + fieldId + '][off_text]" class="medium-text" value="' + offText + '">' +
                        '</div>' +
                        '</div>' +
                        '<div class="rgcc-setting-row rgcc-setting-inline">' +
                        '<div class="rgcc-setting-col">' +
                        '<label for="' + fieldId + '_on_value">ON Value</label>' +
                        '<input type="number" id="' + fieldId + '_on_value" name="fields[' + fieldId + '][on_value]" class="small-text" value="' + onValue + '">' +
                        '</div>' +
                        '<div class="rgcc-setting-col">' +
                        '<label for="' + fieldId + '_off_value">OFF Value</label>' +
                        '<input type="number" id="' + fieldId + '_off_value" name="fields[' + fieldId + '][off_value]" class="small-text" value="' + offValue + '">' +
                        '</div>' +
                        '</div>' +
                        '<div class="rgcc-setting-row rgcc-setting-inline">' +
                        '<label class="rgcc-checkbox-label">' +
                        '<input type="checkbox" name="fields[' + fieldId + '][default_on]" value="1" ' + defaultOn + '>' +
                        'Default to ON position' +
                        '</label>' +
                        '</div>' +
                        '</div>';
                    break;
            }

            html += '<div class="rgcc-setting-actions">' +
                '<button type="button" class="button rgcc-back-to-fields">Done</button>' +
                '</div></div>';

            return html;
        }
    });
</script>

<script type="text/javascript">
    jQuery(document).ready(function ($) {
        // Load the field ID diagnostic script
        $.getScript('<?php echo plugin_dir_url(dirname(__FILE__)) . 'js/field-id-diagnostic.js'; ?>?ver=<?php echo time(); ?>', function () {
            console.log('Field ID diagnostic script loaded');
        });

        // Initialize tabs
        // ... existing code ...
    });
</script>

<script type="text/javascript">
    jQuery(document).ready(function ($) {
        // Field ID Diagnostic Tool
        setTimeout(function () {
            $('.rgcc-tab[data-tab="formulas"] .rgcc-tab-title').after(
                '<button type="button" id="diagnose-field-ids" class="button button-secondary" style="margin-bottom: 10px;">' +
                '<span class="dashicons dashicons-search" style="margin-top: 3px;"></span> ' +
                'Diagnose Field IDs</button>'
            );

            console.log("Field ID diagnostic tool initialized");
        }, 1000);

        // Handle debug button click
        // $(document).on('click', '#diagnose-field-ids', function () {
        //     // console.clear();
        //     console.log('FIELD ID DIAGNOSTIC RUNNING...');

        //     var fields = $('.rgcc-fields-container .rgcc-field');
        //     console.log("Found " + fields.length + " fields in


