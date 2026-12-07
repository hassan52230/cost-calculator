<?php
/**
 * Template Editor View
 * 
 * @package Cost Calculator
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Check if editing an existing template
$template_id = isset($_GET['template_id']) ? intval($_GET['template_id']) : 0;
$template = null;
$template_data = null;

if ($template_id > 0) {
    global $wpdb;
    $templates_table = $wpdb->prefix . 'rgcc_templates';
    $template = $wpdb->get_row($wpdb->prepare("SELECT * FROM $templates_table WHERE id = %d", $template_id));

    if ($template) {
        $template_data = json_decode($template->settings, true);
    }
}

// Get all calculators for the dropdown
global $wpdb;
$calculators_table = $wpdb->prefix . 'rgcc_calculators';
$calculators = $wpdb->get_results("SELECT id, name FROM $calculators_table ORDER BY name ASC");

// Get available fonts
$fonts = array(
    'Arial, sans-serif' => 'Arial',
    'Helvetica, sans-serif' => 'Helvetica',
    'Georgia, serif' => 'Georgia',
    'Times New Roman, serif' => 'Times New Roman',
    'Courier New, monospace' => 'Courier New',
    'Verdana, sans-serif' => 'Verdana',
    'Tahoma, sans-serif' => 'Tahoma',
    'Trebuchet MS, sans-serif' => 'Trebuchet MS',
    'Impact, sans-serif' => 'Impact',
    'Open Sans, sans-serif' => 'Open Sans',
    'Roboto, sans-serif' => 'Roboto',
    'Lato, sans-serif' => 'Lato',
    'Montserrat, sans-serif' => 'Montserrat',
    'Poppins, sans-serif' => 'Poppins'
);

// Set default values or use template values if editing
$template_name = $template ? $template->name : '';
$template_description = $template ? $template->description : '';
$main_bg_color = isset($template_data['main_bg_color']) ? $template_data['main_bg_color'] : '#ffffff';
$header_bg_color = isset($template_data['header_bg_color']) ? $template_data['header_bg_color'] : '#f5f5f5';
$fields_container_bg_color = isset($template_data['fields_container_bg_color']) ? $template_data['fields_container_bg_color'] : '#f9f9f9';
$formula_container_bg_color = isset($template_data['formula_container_bg_color']) ? $template_data['formula_container_bg_color'] : '#f0f7fc';
$selected_fields_container_bg_color = isset($template_data['selected_fields_container_bg_color']) ? $template_data['selected_fields_container_bg_color'] : '#f0f7fc';
$selected_field_label_color = isset($template_data['selected_field_label_color']) ? $template_data['selected_field_label_color'] : '#f0f7fc';
$button_bg_color = isset($template_data['button_bg_color']) ? $template_data['button_bg_color'] : '#0073aa';
$button_text_color = isset($template_data['button_text_color']) ? $template_data['button_text_color'] : '#ffffff';
$title_font_size = isset($template_data['title_font_size']) ? $template_data['title_font_size'] : '24';
$field_label_font_size = isset($template_data['field_label_font_size']) ? $template_data['field_label_font_size'] : '16';
$field_input_font_size = isset($template_data['field_input_font_size']) ? $template_data['field_input_font_size'] : '14';
$formula_label_font_size = isset($template_data['formula_label_font_size']) ? $template_data['formula_label_font_size'] : '16';
$formula_result_font_size = isset($template_data['formula_result_font_size']) ? $template_data['formula_result_font_size'] : '18';
$font_family = isset($template_data['font_family']) ? $template_data['font_family'] : 'Arial, sans-serif';
$layout_style = isset($template_data['layout_style']) ? $template_data['layout_style'] : 'columns';
$custom_css = isset($template_data['custom_css']) ? $template_data['custom_css'] : '';

// Extract associated calculator ID for the template
$associated_calculator_id = 0;
if ($template && isset($template_data['calculator_id'])) {
    $associated_calculator_id = intval($template_data['calculator_id']);
}
?>

<div class="wrap">
    <h1><?php echo $template_id ? __('Edit Template', 'recruitgo-calculator') : __('Template Editor', 'recruitgo-calculator'); ?>
    </h1>

    <!-- <div class="notice notice-info">
        <p><?php _e('Templates are now calculator-specific. Each template you create will be associated with the calculator you select below, and will only be available for that calculator.', 'recruitgo-calculator'); ?></p>
    </div> -->

    <div class="rgcc-template-editor-header">
        <div class="rgcc-template-editor-title">
            <?php echo $template_id ? sprintf(__('Edit Template: %s', 'recruitgo-calculator'), esc_html($template_name)) : __('Create Custom Calculator Template', 'recruitgo-calculator'); ?>
        </div>
        <div class="rgcc-template-editor-actions">
            <a href="<?php echo admin_url('admin.php?page=cost-calculator-templates'); ?>"
                class="button"><?php _e('Cancel', 'recruitgo-calculator'); ?></a>
            <button id="save_template_btn" class="button button-primary">
                <?php _e('Save Template', 'recruitgo-calculator'); ?>
            </button>
        </div>
    </div>

    <div class="rgcc-template-editor-container">
        <!-- Left column: Controls -->
        <div class="rgcc-template-editor-controls">
            <div class="rgcc-template-tabs">
                <div class="rgcc-tab-nav-wrapper">
                    <a href="#" class="rgcc-tab-nav nav-tab-active"
                        data-tab="tab-general"><?php _e('General', 'recruitgo-calculator'); ?></a>
                    <a href="#" class="rgcc-tab-nav"
                        data-tab="tab-colors"><?php _e('Colors', 'recruitgo-calculator'); ?></a>
                    <a href="#" class="rgcc-tab-nav"
                        data-tab="tab-formulas"><?php _e('Formulas', 'recruitgo-calculator'); ?></a>
                    <a href="#" class="rgcc-tab-nav"
                        data-tab="tab-typography"><?php _e('Typography', 'recruitgo-calculator'); ?></a>
                    <a href="#" class="rgcc-tab-nav"
                        data-tab="tab-layout"><?php _e('Layout', 'recruitgo-calculator'); ?></a>
                    <a href="#" class="rgcc-tab-nav"
                        data-tab="tab-elements"><?php _e('Elements', 'recruitgo-calculator'); ?></a>
                    <!-- <a href="#" class="rgcc-tab-nav" data-tab="tab-preview"><?php _e('Preview', 'recruitgo-calculator'); ?></a> -->
                </div>

                <div class="rgcc-tab-content-wrapper">
                    <!-- General Tab -->
                    <div id="tab-general" class="rgcc-tab-content active">
                        <div class="rgcc-form-row">
                            <label for="template_name"><?php _e('Template Name', 'recruitgo-calculator'); ?></label>
                            <input type="text" id="template_name" name="template_name"
                                value="<?php echo esc_attr($template_name); ?>"
                                placeholder="<?php _e('Enter template name', 'recruitgo-calculator'); ?>" required>
                        </div>

                        <div class="rgcc-form-row">
                            <label
                                for="template_description"><?php _e('Description', 'recruitgo-calculator'); ?></label>
                            <textarea id="template_description" name="template_description"
                                placeholder="<?php _e('Enter template description', 'recruitgo-calculator'); ?>"><?php echo esc_textarea($template_description); ?></textarea>
                        </div>

                        <div class="rgcc-form-row">
                            <label
                                for="calculator_selector"><?php _e('Select Calculator for Preview', 'recruitgo-calculator'); ?></label>
                            <select id="calculator_selector" name="calculator_selector" <?php echo $template_id ? 'required' : ''; ?> <?php echo $template_id ? 'disabled' : ''; ?>>
                                <option value=""><?php _e('Select a calculator', 'recruitgo-calculator'); ?></option>
                                <?php
                                foreach ($calculators as $calculator):
                                    ?>
                                    <option value="<?php echo esc_attr($calculator->id); ?>" <?php selected($associated_calculator_id, $calculator->id); ?>>
                                        <?php echo esc_html($calculator->name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">
                                <?php echo $template_id ? __('This template is associated with the selected calculator and cannot be changed.', 'recruitgo-calculator') : __('This template will be associated with the selected calculator.', 'recruitgo-calculator'); ?>
                            </p>
                        </div>

                        <?php if ($template_id): ?>
                            <input type="hidden" id="template_id" name="template_id"
                                value="<?php echo esc_attr($template_id); ?>">
                            <input type="hidden" id="calculator_id" name="calculator_id"
                                value="<?php echo esc_attr($associated_calculator_id); ?>">
                        <?php endif; ?>
                    </div>

                    <!-- Colors Tab -->
                    <div id="tab-colors" class="rgcc-tab-content">
                        <h3><?php _e('Color Settings', 'recruitgo-calculator'); ?></h3>
                        <p><?php _e('Customize the colors used in your calculator template.', 'recruitgo-calculator'); ?>
                        </p>

                        <div class="rgcc-setting-group">
                            <h4><?php _e('Container Colors', 'recruitgo-calculator'); ?></h4>

                            <div class="rgcc-color-setting">
                                <span
                                    class="rgcc-color-picker-label"><?php _e('Main Background Color', 'recruitgo-calculator'); ?></span>
                                <input type="text" id="main_bg_color" name="main_bg_color" class="rgcc-color-picker"
                                    value="<?php echo esc_attr($main_bg_color); ?>">
                            </div>
<!-- 
                            <div class="rgcc-color-setting">
                                <span
                                    class="rgcc-color-picker-label"><?php _e('Calculator Background Color', 'recruitgo-calculator'); ?></span>
                                <input type="text" id="calculator_bg_color" name="calculator_bg_color"
                                    class="rgcc-color-picker" value="<?php echo esc_attr($calculator_bg_color); ?>">
                            </div> -->

                            <div class="rgcc-color-setting">
                                <span
                                    class="rgcc-color-picker-label"><?php _e('Fields Container Background', 'recruitgo-calculator'); ?></span>
                                <input type="text" id="fields_container_bg_color" name="fields_container_bg_color" class="rgcc-color-picker"
                                    value="<?php echo esc_attr($fields_container_bg_color); ?>">
                            </div>

                            <div class="rgcc-color-setting">
                                <span
                                    class="rgcc-color-picker-label"><?php _e('Formula Container Background', 'recruitgo-calculator'); ?></span>
                                <input type="text" id="formula_container_bg_color" name="formula_container_bg_color"
                                    class="rgcc-color-picker"
                                    value="<?php echo esc_attr($formula_container_bg_color); ?>">
                            </div>

                            <div class="rgcc-color-setting">
                                <span
                                    class="rgcc-color-picker-label"><?php _e('Selected Fields Container Background Color', 'recruitgo-calculator'); ?></span>
                                <input type="text" id="selected_fields_container_bg_color" name="selected_fields_container_bg_color"
                                    class="rgcc-color-picker"
                                    value="<?php echo esc_attr($selected_fields_container_bg_color); ?>">
                            </div>

                            
                        </div>

                        <div class="rgcc-form-row">
                            <div class="rgcc-color-picker-wrapper">
                                <span
                                    class="rgcc-color-picker-label"><?php _e('Header Background', 'recruitgo-calculator'); ?></span>
                                <input type="text" id="header_bg_color" name="header_bg_color" class="rgcc-color-picker"
                                    value="<?php echo esc_attr($header_bg_color); ?>">
                            </div>
                        </div>

                        <div class="rgcc-form-row">
                            <div class="rgcc-color-picker-wrapper">
                                <span
                                    class="rgcc-color-picker-label"><?php _e('Button Background', 'recruitgo-calculator'); ?></span>
                                <input type="text" id="button_bg_color" name="button_bg_color" class="rgcc-color-picker"
                                    value="<?php echo esc_attr($button_bg_color); ?>">
                            </div>
                        </div>

                        <div class="rgcc-form-row">
                            <div class="rgcc-color-picker-wrapper">
                                <span
                                    class="rgcc-color-picker-label"><?php _e('Button Text', 'recruitgo-calculator'); ?></span>
                                <input type="text" id="button_text_color" name="button_text_color"
                                    class="rgcc-color-picker" value="<?php echo esc_attr($button_text_color); ?>">
                            </div>
                        </div>
                        <div class="rgcc-form-row">
                            <div class="rgcc-color-picker-wrapper">
                                <span
                                    class="rgcc-color-picker-label"><?php _e('Summary Background Color', 'recruitgo-calculator'); ?></span>
                                <input type="text" id="summary_bg_color" name="summary_bg_color"
                                    class="rgcc-color-picker"
                                    value="<?php echo esc_attr(isset($template_data['summary_bg_color']) ? $template_data['summary_bg_color'] : '#333333'); ?>">
                            </div>
                        </div>
                        <hr>
                        <h3><?php _e('Text Colors', 'recruitgo-calculator'); ?></h3>

                        <div class="rgcc-form-row">
                            <div class="rgcc-color-picker-wrapper">
                                <span
                                    class="rgcc-color-picker-label"><?php _e('Title Text Color', 'recruitgo-calculator'); ?></span>
                                <input type="text" id="title_text_color" name="title_text_color"
                                    class="rgcc-color-picker"
                                    value="<?php echo esc_attr(isset($template_data['title_text_color']) ? $template_data['title_text_color'] : '#333333'); ?>">
                            </div>
                        </div>

                        <!-- <div class="rgcc-form-row">
                            <div class="rgcc-color-picker-wrapper">
                                <span
                                    class="rgcc-color-picker-label"><?php _e('Field Label Color', 'recruitgo-calculator'); ?></span>
                                <input type="text" id="field_label_color" name="field_label_color"
                                    class="rgcc-color-picker"
                                    value="<?php echo esc_attr(isset($template_data['field_label_color']) ? $template_data['field_label_color'] : '#333333'); ?>">
                            </div>
                        </div> -->


                        <div class="rgcc-form-row">
                            <div class="rgcc-color-picker-wrapper">
                                <span
                                    class="rgcc-color-picker-label"><?php _e('Selected Field Label Color', 'recruitgo-calculator'); ?></span>
                                <input type="text" id="selected_field_label_color" name="selected_field_label_color"
                                    class="rgcc-color-picker"
                                    value="<?php echo esc_attr(isset($template_data['selected_field_label_color']) ? $template_data['selected_field_label_color'] : '#333333'); ?>">
                            </div>
                        </div>
                
                        <div class="rgcc-form-row">
                            <div class="rgcc-color-picker-wrapper">
                                <span
                                    class="rgcc-color-picker-label"><?php _e('Field Input Text Color', 'recruitgo-calculator'); ?></span>
                                <input type="text" id="field_input_text_color" name="field_input_text_color"
                                    class="rgcc-color-picker"
                                    value="<?php echo esc_attr(isset($template_data['field_input_text_color']) ? $template_data['field_input_text_color'] : '#333333'); ?>">
                            </div>
                        </div>

                        <div class="rgcc-form-row">
                            <div class="rgcc-color-picker-wrapper">
                                <span
                                    class="rgcc-color-picker-label"><?php _e('Summary Header Color', 'recruitgo-calculator'); ?></span>
                                <input type="text" id="summary_header_color" name="summary_header_color"
                                    class="rgcc-color-picker"
                                    value="<?php echo esc_attr(isset($template_data['summary_header_color']) ? $template_data['summary_header_color'] : '#333333'); ?>">
                            </div>
                        </div>

                        <div class="rgcc-form-row">
                            <div class="rgcc-color-picker-wrapper">
                                <span
                                    class="rgcc-color-picker-label"><?php _e('Summary Text Color', 'recruitgo-calculator'); ?></span>
                                <input type="text" id="summary_text_color" name="summary_text_color"
                                    class="rgcc-color-picker"
                                    value="<?php echo esc_attr(isset($template_data['summary_text_color']) ? $template_data['summary_text_color'] : '#333333'); ?>">
                            </div>
                        </div>



                        <!-- <div class="rgcc-form-row">
                            <div class="rgcc-color-picker-wrapper">
                                <span class="rgcc-color-picker-label"><?php _e('Formula Label Color', 'recruitgo-calculator'); ?></span>
                                <input type="text" id="formula_label_color" name="formula_label_color" class="rgcc-color-picker" value="<?php echo esc_attr(isset($template_data['formula_label_color']) ? $template_data['formula_label_color'] : '#333333'); ?>">
                            </div>
                        </div> -->

                        <!-- <div class="rgcc-form-row">
                            <div class="rgcc-color-picker-wrapper">
                                <span class="rgcc-color-picker-label"><?php _e('Formula Result Color', 'recruitgo-calculator'); ?></span>
                                <input type="text" id="formula_result_color" name="formula_result_color" class="rgcc-color-picker" value="<?php echo esc_attr(isset($template_data['formula_result_color']) ? $template_data['formula_result_color'] : '#333333'); ?>">
                            </div>
                        </div> -->
                    </div>

                    <!-- Formulas Tab -->
                    <div id="tab-formulas" class="rgcc-tab-content">
                        <h3><?php _e('Formula Settings', 'recruitgo-calculator'); ?></h3>
                        <p><?php _e('Customize the appearance and behavior of individual formulas.', 'recruitgo-calculator'); ?>
                        </p>

                        <div class="rgcc-setting-group">
                            <h4><?php _e('Formula Display', 'recruitgo-calculator'); ?></h4>
                            <p><?php _e('Select which formulas to display and customize their appearance.', 'recruitgo-calculator'); ?>
                            </p>

                            <div class="rgcc-formulas-container">
                                <div class="rgcc-loading-message">
                                    <?php _e('Loading formulas...', 'recruitgo-calculator'); ?></div>
                                <div id="formula_settings_list" class="rgcc-formula-settings-list"></div>
                            </div>
                        </div>

                        <div class="rgcc-setting-group">
                            <h4><?php _e('Default Formula Styles', 'recruitgo-calculator'); ?></h4>

                            <div class="rgcc-setting-row">
                                <div class="rgcc-setting-label">
                                    <?php _e('Label Font Size (px)', 'recruitgo-calculator'); ?></div>
                                <div class="rgcc-setting-control">
                                    <input type="number" id="formula_label_font_size" name="formula_label_font_size"
                                        value="<?php echo esc_attr($formula_label_font_size); ?>" min="10" max="24">
                                </div>
                            </div>

                            <div class="rgcc-setting-row">
                                <div class="rgcc-setting-label">
                                    <?php _e('Result Font Size (px)', 'recruitgo-calculator'); ?></div>
                                <div class="rgcc-setting-control">
                                    <input type="number" id="formula_result_font_size" name="formula_result_font_size"
                                        value="<?php echo esc_attr($formula_result_font_size); ?>" min="12" max="30">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Typography Tab -->
                    <div id="tab-typography" class="rgcc-tab-content">
                        <div class="rgcc-form-row">
                            <label for="font_family"><?php _e('Font Family', 'recruitgo-calculator'); ?></label>
                            <select id="font_family" name="font_family">
                                <?php foreach ($fonts as $value => $label): ?>
                                    <option value="<?php echo esc_attr($value); ?>" <?php selected($font_family, $value); ?>>
                                        <?php echo esc_html($label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="rgcc-font-settings">
                            <div class="rgcc-form-row">
                                <label
                                    for="title_font_size"><?php _e('Title Font Size (px)', 'recruitgo-calculator'); ?></label>
                                <input type="number" id="title_font_size" name="title_font_size"
                                    value="<?php echo esc_attr($title_font_size); ?>" min="12" max="48">
                            </div>

                            <div class="rgcc-form-row">
                                <label
                                    for="field_label_font_size"><?php _e('Field Label Font Size (px)', 'recruitgo-calculator'); ?></label>
                                <input type="number" id="field_label_font_size" name="field_label_font_size"
                                    value="<?php echo esc_attr($field_label_font_size); ?>" min="10" max="24">
                            </div>

                            <div class="rgcc-form-row">
                                <label
                                    for="field_input_font_size"><?php _e('Field Input Font Size (px)', 'recruitgo-calculator'); ?></label>
                                <input type="number" id="field_input_font_size" name="field_input_font_size"
                                    value="<?php echo esc_attr($field_input_font_size); ?>" min="10" max="20">
                            </div>
                        </div>
                    </div>

                    <!-- Layout Tab -->
                    <div id="tab-layout" class="rgcc-tab-content">
                        <h3><?php _e('Layout Style', 'recruitgo-calculator'); ?></h3>

                        <div class="rgcc-layout-options">
                            <div class="rgcc-layout-option <?php echo $layout_style === 'columns' ? 'active' : ''; ?>"
                                data-layout="columns">
                                <div class="rgcc-layout-option-icon">
                                    <span class="dashicons dashicons-columns"></span>
                                </div>
                                <div class="rgcc-layout-title"><?php _e('Two Columns', 'recruitgo-calculator'); ?></div>
                                <div class="rgcc-layout-description">
                                    <?php _e('Fields on the left, formulas on the right', 'recruitgo-calculator'); ?>
                                </div>
                            </div>

                            <div class="rgcc-layout-option <?php echo $layout_style === 'stacked' ? 'active' : ''; ?>"
                                data-layout="stacked">
                                <div class="rgcc-layout-option-icon">
                                    <span class="dashicons dashicons-schedule"></span>
                                </div>
                                <div class="rgcc-layout-title"><?php _e('Stacked', 'recruitgo-calculator'); ?></div>
                                <div class="rgcc-layout-description">
                                    <?php _e('Fields on top, formulas below', 'recruitgo-calculator'); ?>
                                </div>
                            </div>
                        </div>

                        <input type="hidden" id="layout_style" name="layout_style"
                            value="<?php echo esc_attr($layout_style); ?>">
                    </div>

                    <!-- Elements Tab -->
                    <div id="tab-elements" class="rgcc-tab-content">
                        <h3><?php _e('Custom Text Elements', 'recruitgo-calculator'); ?></h3>
                        <!-- <p class="description"><?php _e('Add custom text elements to your calculator template. These elements can be dragged and positioned anywhere in the preview.', 'recruitgo-calculator'); ?></p> -->

                        <div class="rgcc-form-row">
                            <button type="button" id="add_text_element" class="button button-primary">
                                <span class="dashicons dashicons-plus" style="vertical-align: middle;"></span>
                                <?php _e('Add Text Element', 'recruitgo-calculator'); ?>
                            </button>
                        </div>

                        <div id="text_elements_container">
                            <!-- Text elements will be added here dynamically -->
                            <?php
                            // Display existing text elements if editing a template
                            if ($template_id && isset($template_data['text_elements']) && is_array($template_data['text_elements'])) {
                                foreach ($template_data['text_elements'] as $index => $element) {
                                    ?>
                                    <div class="rgcc-text-element-item" data-index="<?php echo esc_attr($index); ?>">
                                        <div class="rgcc-text-element-header">
                                            <span
                                                class="rgcc-text-element-title"><?php echo esc_html($element['title'] ?? 'Text Element ' . ($index + 1)); ?></span>
                                            <div class="rgcc-text-element-actions">
                                                <span class="rgcc-text-element-toggle dashicons dashicons-arrow-down"></span>
                                                <span class="rgcc-text-element-delete dashicons dashicons-trash"></span>
                                            </div>
                                        </div>
                                        <div class="rgcc-text-element-content">
                                            <div class="rgcc-form-row">
                                                <label
                                                    for="text_element_title_<?php echo esc_attr($index); ?>"><?php _e('Element Title', 'recruitgo-calculator'); ?></label>
                                                <input type="text" id="text_element_title_<?php echo esc_attr($index); ?>"
                                                    name="text_element_title_<?php echo esc_attr($index); ?>"
                                                    value="<?php echo esc_attr($element['title'] ?? ''); ?>"
                                                    class="text-element-title"
                                                    placeholder="<?php _e('For admin reference only', 'recruitgo-calculator'); ?>">
                                            </div>

                                            <div class="rgcc-form-row">
                                                <label
                                                    for="text_element_content_<?php echo esc_attr($index); ?>"><?php _e('Text Content', 'recruitgo-calculator'); ?></label>
                                                <textarea id="text_element_content_<?php echo esc_attr($index); ?>"
                                                    name="text_element_content_<?php echo esc_attr($index); ?>"
                                                    class="text-element-content"
                                                    placeholder="<?php _e('Enter text content here...', 'recruitgo-calculator'); ?>"><?php echo esc_textarea($element['content'] ?? ''); ?></textarea>
                                            </div>

                                            <div class="rgcc-text-element-styling">
                                                <h4><?php _e('Text Styling', 'recruitgo-calculator'); ?></h4>

                                                <div class="rgcc-form-row rgcc-form-columns">
                                                    <div class="rgcc-form-column">
                                                        <label
                                                            for="text_element_font_size_<?php echo esc_attr($index); ?>"><?php _e('Font Size (px)', 'recruitgo-calculator'); ?></label>
                                                        <input type="number"
                                                            id="text_element_font_size_<?php echo esc_attr($index); ?>"
                                                            name="text_element_font_size_<?php echo esc_attr($index); ?>"
                                                            value="<?php echo esc_attr($element['font_size'] ?? '16'); ?>"
                                                            class="text-element-font-size" min="10" max="36">
                                                    </div>

                                                    <div class="rgcc-form-column">
                                                        <label
                                                            for="text_element_color_<?php echo esc_attr($index); ?>"><?php _e('Text Color', 'recruitgo-calculator'); ?></label>
                                                        <input type="text"
                                                            id="text_element_color_<?php echo esc_attr($index); ?>"
                                                            name="text_element_color_<?php echo esc_attr($index); ?>"
                                                            value="<?php echo esc_attr($element['color'] ?? '#333333'); ?>"
                                                            class="rgcc-color-picker text-element-color">
                                                    </div>
                                                </div>

                                                <div class="rgcc-form-row rgcc-form-columns">
                                                    <div class="rgcc-form-column">
                                                        <label
                                                            for="text_element_align_<?php echo esc_attr($index); ?>"><?php _e('Text Alignment', 'recruitgo-calculator'); ?></label>
                                                        <select id="text_element_align_<?php echo esc_attr($index); ?>"
                                                            name="text_element_align_<?php echo esc_attr($index); ?>"
                                                            class="text-element-align">
                                                            <option value="left" <?php selected(($element['align'] ?? 'left'), 'left'); ?>><?php _e('Left', 'recruitgo-calculator'); ?>
                                                            </option>
                                                            <option value="center" <?php selected(($element['align'] ?? 'left'), 'center'); ?>><?php _e('Center', 'recruitgo-calculator'); ?>
                                                            </option>
                                                            <option value="right" <?php selected(($element['align'] ?? 'left'), 'right'); ?>><?php _e('Right', 'recruitgo-calculator'); ?>
                                                            </option>
                                                        </select>
                                                    </div>

                                                    <div class="rgcc-form-column">
                                                        <label
                                                            for="text_element_weight_<?php echo esc_attr($index); ?>"><?php _e('Font Weight', 'recruitgo-calculator'); ?></label>
                                                        <select id="text_element_weight_<?php echo esc_attr($index); ?>"
                                                            name="text_element_weight_<?php echo esc_attr($index); ?>"
                                                            class="text-element-weight">
                                                            <option value="normal" <?php selected(($element['weight'] ?? 'normal'), 'normal'); ?>>
                                                                <?php _e('Normal', 'recruitgo-calculator'); ?></option>
                                                            <option value="bold" <?php selected(($element['weight'] ?? 'normal'), 'bold'); ?>>
                                                                <?php _e('Bold', 'recruitgo-calculator'); ?></option>
                                                            <option value="lighter" <?php selected(($element['weight'] ?? 'normal'), 'lighter'); ?>>
                                                                <?php _e('Lighter', 'recruitgo-calculator'); ?></option>
                                                        </select>
                                                    </div>
                                                </div>

                                                <h4><?php _e('Position & Container', 'recruitgo-calculator'); ?></h4>

                                                <div class="rgcc-form-row">
                                                    <label><?php _e('Position in Preview', 'recruitgo-calculator'); ?></label>
                                                    <select id="text_element_position_<?php echo esc_attr($index); ?>"
                                                        name="text_element_position_<?php echo esc_attr($index); ?>"
                                                        class="text-element-position">
                                                        <option value="above_calculator" <?php selected(($element['position'] ?? 'above_calculator'), 'above_calculator'); ?>>
                                                            <?php _e('Above Calculator', 'recruitgo-calculator'); ?></option>
                                                        <option value="below_title" <?php selected(($element['position'] ?? 'above_calculator'), 'below_title'); ?>>
                                                            <?php _e('Below Title', 'recruitgo-calculator'); ?></option>
                                                        <option value="above_fields" <?php selected(($element['position'] ?? 'above_calculator'), 'above_fields'); ?>>
                                                            <?php _e('Above Fields', 'recruitgo-calculator'); ?></option>
                                                        <option value="below_fields" <?php selected(($element['position'] ?? 'above_calculator'), 'below_fields'); ?>>
                                                            <?php _e('Below Fields', 'recruitgo-calculator'); ?></option>
                                                        <option value="above_formulas" <?php selected(($element['position'] ?? 'above_calculator'), 'above_formulas'); ?>>
                                                            <?php _e('Above Formulas', 'recruitgo-calculator'); ?></option>
                                                        <option value="between_formulas" <?php selected(($element['position'] ?? 'above_calculator'), 'between_formulas'); ?>>
                                                            <?php _e('Between Formula Results', 'recruitgo-calculator'); ?>
                                                        </option>
                                                        <option value="below_formulas" <?php selected(($element['position'] ?? 'above_calculator'), 'below_formulas'); ?>>
                                                            <?php _e('Below Formulas', 'recruitgo-calculator'); ?></option>
                                                        <option value="below_calculator" <?php selected(($element['position'] ?? 'above_calculator'), 'below_calculator'); ?>>
                                                            <?php _e('Below Calculator', 'recruitgo-calculator'); ?></option>
                                                        <!-- <option value="custom" <?php selected(($element['position'] ?? 'above_calculator'), 'custom'); ?>><?php _e('Custom Position (Drag & Drop)', 'recruitgo-calculator'); ?></option> -->
                                                    </select>
                                                    <p class="description">
                                                        <?php _e('Select where this text element should appear. "Between Formula Results" option will insert the text after each formula item. Custom position allows drag and drop in preview.', 'recruitgo-calculator'); ?>
                                                    </p>
                                                </div>

                                                <div class="rgcc-form-row rgcc-form-columns">
                                                    <div class="rgcc-form-column">
                                                        <label
                                                            for="text_element_bg_color_<?php echo esc_attr($index); ?>"><?php _e('Background Color', 'recruitgo-calculator'); ?></label>
                                                        <input type="text"
                                                            id="text_element_bg_color_<?php echo esc_attr($index); ?>"
                                                            name="text_element_bg_color_<?php echo esc_attr($index); ?>"
                                                            value="<?php echo esc_attr($element['bg_color'] ?? 'transparent'); ?>"
                                                            class="rgcc-color-picker text-element-bg-color">
                                                    </div>

                                                    <div class="rgcc-form-column">
                                                        <label
                                                            for="text_element_padding_<?php echo esc_attr($index); ?>"><?php _e('Padding (px)', 'recruitgo-calculator'); ?></label>
                                                        <input type="number"
                                                            id="text_element_padding_<?php echo esc_attr($index); ?>"
                                                            name="text_element_padding_<?php echo esc_attr($index); ?>"
                                                            value="<?php echo esc_attr($element['padding'] ?? '0'); ?>"
                                                            class="text-element-padding" min="0" max="50">
                                                    </div>
                                                </div>

                                                <div class="rgcc-form-row">
                                                    <label
                                                        for="text_element_border_<?php echo esc_attr($index); ?>"><?php _e('Border Style', 'recruitgo-calculator'); ?></label>
                                                    <select id="text_element_border_<?php echo esc_attr($index); ?>"
                                                        name="text_element_border_<?php echo esc_attr($index); ?>"
                                                        class="text-element-border">
                                                        <option value="none" <?php selected(($element['border'] ?? 'none'), 'none'); ?>><?php _e('None', 'recruitgo-calculator'); ?></option>
                                                        <option value="solid" <?php selected(($element['border'] ?? 'none'), 'solid'); ?>><?php _e('Solid', 'recruitgo-calculator'); ?></option>
                                                        <option value="dashed" <?php selected(($element['border'] ?? 'none'), 'dashed'); ?>><?php _e('Dashed', 'recruitgo-calculator'); ?>
                                                        </option>
                                                        <option value="dotted" <?php selected(($element['border'] ?? 'none'), 'dotted'); ?>><?php _e('Dotted', 'recruitgo-calculator'); ?>
                                                        </option>
                                                    </select>
                                                </div>

                                                <div class="rgcc-form-row rgcc-border-settings"
                                                    style="<?php echo ($element['border'] ?? 'none') === 'none' ? 'display: none;' : ''; ?>">
                                                    <div class="rgcc-form-columns">
                                                        <div class="rgcc-form-column">
                                                            <label
                                                                for="text_element_border_color_<?php echo esc_attr($index); ?>"><?php _e('Border Color', 'recruitgo-calculator'); ?></label>
                                                            <input type="text"
                                                                id="text_element_border_color_<?php echo esc_attr($index); ?>"
                                                                name="text_element_border_color_<?php echo esc_attr($index); ?>"
                                                                value="<?php echo esc_attr($element['border_color'] ?? '#dddddd'); ?>"
                                                                class="rgcc-color-picker text-element-border-color">
                                                        </div>

                                                        <div class="rgcc-form-column">
                                                            <label
                                                                for="text_element_border_width_<?php echo esc_attr($index); ?>"><?php _e('Border Width (px)', 'recruitgo-calculator'); ?></label>
                                                            <input type="number"
                                                                id="text_element_border_width_<?php echo esc_attr($index); ?>"
                                                                name="text_element_border_width_<?php echo esc_attr($index); ?>"
                                                                value="<?php echo esc_attr($element['border_width'] ?? '1'); ?>"
                                                                class="text-element-border-width" min="1" max="10">
                                                        </div>
                                                    </div>

                                                    <div class="rgcc-form-row">
                                                        <label
                                                            for="text_element_border_radius_<?php echo esc_attr($index); ?>"><?php _e('Border Radius (px)', 'recruitgo-calculator'); ?></label>
                                                        <input type="number"
                                                            id="text_element_border_radius_<?php echo esc_attr($index); ?>"
                                                            name="text_element_border_radius_<?php echo esc_attr($index); ?>"
                                                            value="<?php echo esc_attr($element['border_radius'] ?? '0'); ?>"
                                                            class="text-element-border-radius" min="0" max="50">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php
                                }
                            }
                            ?>
                        </div>

                        <!-- <div class="rgcc-text-elements-help">
                            <h4><?php _e('How to use custom text elements', 'recruitgo-calculator'); ?></h4>
                            <ol>
                                <li><?php _e('Click "Add Text Element" button to create a new text element', 'recruitgo-calculator'); ?></li>
                                <li><?php _e('Enter the content text and customize the styling', 'recruitgo-calculator'); ?></li>
                                <li><?php _e('Choose where to position the element or select "Custom Position" to enable drag and drop', 'recruitgo-calculator'); ?></li>
                                <li><?php _e('If using Custom Position, you can drag and drop the element in the preview area', 'recruitgo-calculator'); ?></li>
                                <li><?php _e('Save the template to preserve your text elements', 'recruitgo-calculator'); ?></li>
                            </ol>
                        </div> -->
                    </div>

                    <!-- Custom CSS Tab -->
                    <div id="custom_css_tab" class="rgcc-tab-content rgcc-custom-css-section">
                        <div class="rgcc-form-row">
                            <label for="custom_css"><?php _e('Custom CSS', 'recruitgo-calculator'); ?></label>
                            <textarea id="custom_css" name="custom_css"
                                placeholder="<?php _e('Enter custom CSS here...', 'recruitgo-calculator'); ?>"><?php echo esc_textarea($custom_css); ?></textarea>
                        </div>

                        <div class="rgcc-form-row">
                            <p class="description">
                                <?php _e('You can add custom CSS rules to further customize your template. These styles will be applied to the preview and saved with your template.', 'recruitgo-calculator'); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right column: Live Preview -->
        <div class="rgcc-template-editor-preview">
            <div class="rgcc-preview-header">
                <?php _e('Live Preview', 'recruitgo-calculator'); ?>
            </div>
            <div id="preview_container" class="rgcc-preview-container">
                <div class="rgcc-preview-message">
                    <?php _e('Please select a calculator from the General tab to preview', 'recruitgo-calculator'); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Text Element Modal -->
<div id="text_element_modal" class="rgcc-modal" style="display: none;">
    <div class="rgcc-modal-content">
        <div class="rgcc-modal-header">
            <h3 id="text_element_modal_title"><?php _e('Add Text Element', 'recruitgo-calculator'); ?></h3>
            <span class="rgcc-modal-close">&times;</span>
        </div>
        <div class="rgcc-modal-body">
            <input type="hidden" id="text_element_index" value="">

            <div class="rgcc-form-row">
                <label for="text_element_title"><?php _e('Element Title', 'recruitgo-calculator'); ?></label>
                <input type="text" id="text_element_title"
                    placeholder="<?php _e('For admin reference only', 'recruitgo-calculator'); ?>">
            </div>

            <div class="rgcc-form-row">
                <label for="text_element_content"><?php _e('Text Content', 'recruitgo-calculator'); ?></label>
                <textarea id="text_element_content"
                    placeholder="<?php _e('Enter text content here...', 'recruitgo-calculator'); ?>"></textarea>
            </div>

            <div class="rgcc-form-row">
                <label for="text_element_position"><?php _e('Position', 'recruitgo-calculator'); ?></label>
                <select id="text_element_position">
                    <option value="above_calculator"><?php _e('Above Calculator', 'recruitgo-calculator'); ?></option>
                    <option value="below_title"><?php _e('Below Title', 'recruitgo-calculator'); ?></option>
                    <option value="above_fields"><?php _e('Above Fields', 'recruitgo-calculator'); ?></option>
                    <option value="below_fields"><?php _e('Below Fields', 'recruitgo-calculator'); ?></option>
                    <option value="above_formulas"><?php _e('Above Formulas', 'recruitgo-calculator'); ?></option>
                    <option value="between_formulas"><?php _e('Between Formulas', 'recruitgo-calculator'); ?></option>
                    <option value="below_formulas"><?php _e('Below Formulas', 'recruitgo-calculator'); ?></option>
                    <option value="custom"><?php _e('Custom Position (Draggable)', 'recruitgo-calculator'); ?></option>
                </select>
            </div>

            <div class="rgcc-form-row custom-position-field" style="display: none;">
                <label for="text_element_top"><?php _e('Top Position (px)', 'recruitgo-calculator'); ?></label>
                <input type="number" id="text_element_top" value="0">
            </div>

            <div class="rgcc-form-row custom-position-field" style="display: none;">
                <label for="text_element_left"><?php _e('Left Position (px)', 'recruitgo-calculator'); ?></label>
                <input type="number" id="text_element_left" value="0">
            </div>

            <div class="rgcc-form-row">
                <label for="text_element_font_size"><?php _e('Font Size (px)', 'recruitgo-calculator'); ?></label>
                <input type="number" id="text_element_font_size" value="16" min="8" max="48">
            </div>

            <div class="rgcc-form-row">
                <label for="text_element_color"><?php _e('Text Color', 'recruitgo-calculator'); ?></label>
                <input type="text" id="text_element_color" class="rgcc-color-picker" value="#333333">
            </div>

            <div class="rgcc-form-row">
                <label for="text_element_align"><?php _e('Text Alignment', 'recruitgo-calculator'); ?></label>
                <select id="text_element_align">
                    <option value="left"><?php _e('Left', 'recruitgo-calculator'); ?></option>
                    <option value="center"><?php _e('Center', 'recruitgo-calculator'); ?></option>
                    <option value="right"><?php _e('Right', 'recruitgo-calculator'); ?></option>
                </select>
            </div>

            <div class="rgcc-form-row">
                <label for="text_element_weight"><?php _e('Font Weight', 'recruitgo-calculator'); ?></label>
                <select id="text_element_weight">
                    <option value="normal"><?php _e('Normal', 'recruitgo-calculator'); ?></option>
                    <option value="bold"><?php _e('Bold', 'recruitgo-calculator'); ?></option>
                </select>
            </div>

            <div class="rgcc-form-row">
                <label for="text_element_bg_color"><?php _e('Background Color', 'recruitgo-calculator'); ?></label>
                <input type="text" id="text_element_bg_color" class="rgcc-color-picker" value="transparent">
            </div>

            <div class="rgcc-form-row">
                <label for="text_element_padding"><?php _e('Padding (px)', 'recruitgo-calculator'); ?></label>
                <input type="number" id="text_element_padding" value="10" min="0" max="50">
            </div>

            <div class="rgcc-form-row">
                <label for="text_element_border"><?php _e('Border Style', 'recruitgo-calculator'); ?></label>
                <select id="text_element_border">
                    <option value="none"><?php _e('None', 'recruitgo-calculator'); ?></option>
                    <option value="solid"><?php _e('Solid', 'recruitgo-calculator'); ?></option>
                    <option value="dashed"><?php _e('Dashed', 'recruitgo-calculator'); ?></option>
                    <option value="dotted"><?php _e('Dotted', 'recruitgo-calculator'); ?></option>
                </select>
            </div>

            <div class="rgcc-form-row">
                <label for="text_element_border_color"><?php _e('Border Color', 'recruitgo-calculator'); ?></label>
                <input type="text" id="text_element_border_color" class="rgcc-color-picker" value="#dddddd">
            </div>

            <div class="rgcc-form-row">
                <label for="text_element_border_width"><?php _e('Border Width (px)', 'recruitgo-calculator'); ?></label>
                <input type="number" id="text_element_border_width" value="1" min="0" max="10">
            </div>

            <div class="rgcc-form-row">
                <label
                    for="text_element_border_radius"><?php _e('Border Radius (px)', 'recruitgo-calculator'); ?></label>
                <input type="number" id="text_element_border_radius" value="0" min="0" max="50">
            </div>
        </div>
        <div class="rgcc-modal-footer">
            <button type="button"
                class="button button-secondary rgcc-modal-cancel"><?php _e('Cancel', 'recruitgo-calculator'); ?></button>
            <button type="button" class="button button-primary rgcc-modal-save"
                id="save_text_element_btn"><?php _e('Save Element', 'recruitgo-calculator'); ?></button>
        </div>
    </div>
</div>
<!-- End Text Element Modal -->

<style>
    /* New Template Editor Layout Styles */
    .rgcc-template-editor-container {
        display: flex;
        gap: 20px;
        margin-top: 20px;
    }

    .rgcc-template-editor-controls {
        flex: 0 0 45%;
        max-width: 45%;
    }

    .rgcc-template-editor-preview {
        flex: 0 0 55%;
        max-width: 55%;
        position: sticky;
        top: 32px;
        /* WP Admin bar height */
        height: calc(100vh - 120px);
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }

    .rgcc-preview-header {
        background-color: #f5f5f5;
        padding: 10px 15px;
        font-weight: 600;
        border: 1px solid #ddd;
        border-bottom: none;
    }

    .rgcc-preview-container {
        border: 1px solid #ddd;
        background-color: #fff;
        padding: 20px;
        flex: 1;
        overflow: auto;
    }

    .rgcc-tab-nav-wrapper {
        display: flex;
        flex-wrap: wrap;
        border-bottom: 1px solid #ddd;
        margin-bottom: 15px;
    }

    .rgcc-tab-nav {
        display: inline-block;
        margin-bottom: -1px;
        padding: 8px 12px;
        text-decoration: none;
        border: 1px solid transparent;
        border-bottom: none;
        color: #555;
        font-weight: 500;
    }

    .rgcc-tab-nav:hover {
        background-color: #f5f5f5;
        color: #333;
    }

    .rgcc-tab-nav.nav-tab-active {
        border-color: #ddd;
        border-bottom-color: #fff;
        background-color: #fff;
        color: #0073aa;
    }

    .rgcc-tab-content {
        display: none;
        padding: 15px;
        background-color: #fff;
        border: 1px solid #ddd;
        border-top: none;
    }

    .rgcc-tab-content.active {
        display: block;
    }

    .rgcc-form-row {
        margin-bottom: 15px;
    }

    .rgcc-form-row label {
        display: block;
        margin-bottom: 5px;
        font-weight: 500;
    }

    .rgcc-form-row input[type="text"],
    .rgcc-form-row input[type="number"],
    .rgcc-form-row select,
    .rgcc-form-row textarea {
        width: 100%;
    }

    .rgcc-layout-options {
        display: flex;
        gap: 15px;
        margin-bottom: 20px;
    }

    .rgcc-layout-option {
        flex: 1;
        border: 1px solid #ddd;
        padding: 10px;
        border-radius: 4px;
        cursor: pointer;
        background-color: #f9f9f9;
        transition: all 0.2s ease;
    }

    .rgcc-layout-option:hover {
        border-color: #bbb;
        background-color: #f5f5f5;
    }

    .rgcc-layout-option.active {
        border-color: #0073aa;
        background-color: #f0f7fc;
    }

    .rgcc-layout-option-icon {
        text-align: center;
        margin-bottom: 10px;
    }

    .rgcc-layout-option-icon .dashicons {
        font-size: 30px;
        width: 30px;
        height: 30px;
        color: #0073aa;
    }

    .rgcc-layout-title {
        font-weight: 600;
        text-align: center;
        margin-bottom: 5px;
    }

    .rgcc-layout-description {
        font-size: 12px;
        color: #666;
        text-align: center;
    }

    .rgcc-color-picker-wrapper {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .rgcc-color-picker-label {
        flex: 0 0 150px;
        font-weight: 500;
    }

    #custom_css {
        min-height: 200px;
        font-family: monospace;
    }

    /* Responsive adjustments */
    @media screen and (max-width: 1200px) {
        .rgcc-template-editor-container {
            flex-direction: column;
        }

        .rgcc-template-editor-controls,
        .rgcc-template-editor-preview {
            flex: 0 0 100%;
            max-width: 100%;
        }

        .rgcc-template-editor-preview {
            position: relative;
            top: 0;
            height: 500px;
            margin-top: 20px;
        }
    }

    /* Text Elements Styles */
    .rgcc-text-element-item {
        border: 1px solid #ddd;
        margin-bottom: 15px;
        border-radius: 4px;
        background-color: #f9f9f9;
    }

    .rgcc-text-element-header {
        padding: 10px 15px;
        background-color: #f0f0f0;
        border-bottom: 1px solid #ddd;
        display: flex;
        justify-content: space-between;
        align-items: center;
        cursor: pointer;
    }

    .rgcc-text-element-title {
        font-weight: 600;
    }

    .rgcc-text-element-actions {
        display: flex;
        gap: 5px;
    }

    .rgcc-text-element-toggle,
    .rgcc-text-element-delete {
        cursor: pointer;
        color: #666;
    }

    .rgcc-text-element-toggle:hover,
    .rgcc-text-element-delete:hover {
        color: #0073aa;
    }

    .rgcc-text-element-delete:hover {
        color: #dc3232;
    }

    .rgcc-text-element-content {
        padding: 15px;
        display: none;
    }

    .rgcc-text-element-item.active .rgcc-text-element-content {
        display: block;
    }

    .rgcc-form-columns {
        display: flex;
        gap: 15px;
    }

    .rgcc-form-column {
        flex: 1;
    }

    .rgcc-text-element-styling h4 {
        margin: 20px 0 10px;
        padding-bottom: 5px;
        border-bottom: 1px solid #eee;
    }

    .rgcc-text-elements-help {
        margin-top: 20px;
        padding: 15px;
        background-color: #f9f9f9;
        border: 1px solid #ddd;
        border-left: 4px solid #0073aa;
        border-radius: 2px;
    }

    .rgcc-text-elements-help h4 {
        margin-top: 0;
    }

    .rgcc-text-elements-help ol {
        padding-left: 20px;
    }

    /* Draggable text elements in preview */
    .rgcc-preview-text-element {
        position: relative;
        z-index: 100;
        cursor: move;
        margin: 5px 0;
    }

    .rgcc-preview-text-element.draggable {
        position: absolute;
    }

    .rgcc-preview-text-element.draggable::before {
        content: "⇄";
        position: absolute;
        right: 5px;
        top: 5px;
        background-color: rgba(0, 0, 0, 0.1);
        color: #fff;
        width: 20px;
        height: 20px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        opacity: 0;
        transition: opacity 0.2s ease;
    }

    .rgcc-preview-text-element.draggable:hover::before {
        opacity: 1;
    }

    .rgcc-preview-text-element.ui-draggable-dragging {
        box-shadow: 0 0 10px rgba(0, 115, 170, 0.5);
    }

    .rgcc-color-setting {
        display: flex;
        align-items: center;
        gap: 10px;

    }

    /* Modal Styles */
    .rgcc-modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0, 0, 0, 0.4);
    }

    .rgcc-modal-content {
        position: relative;
        background-color: #fff;
        margin: 50px auto;
        padding: 20px;
        border: 1px solid #ccc;
        width: 80%;
        max-width: 600px;
        box-shadow: 0 4px 8px 0 rgba(0, 0, 0, 0.2);
        animation: modalFadeIn 0.3s;
        border-radius: 4px;
    }

    .rgcc-modal-header {
        padding: 10px 0 20px;
        border-bottom: 1px solid #e5e5e5;
        position: relative;
    }

    .rgcc-modal-header h3 {
        margin: 0;
        padding: 0;
        font-size: 1.3em;
    }

    .rgcc-modal-close {
        position: absolute;
        top: 10px;
        right: 10px;
        font-size: 24px;
        font-weight: bold;
        color: #777;
        cursor: pointer;
    }

    .rgcc-modal-close:hover {
        color: #000;
    }

    .rgcc-modal-body {
        padding: 20px 0;
        max-height: 500px;
        overflow-y: auto;
    }

    .rgcc-modal-footer {
        padding: 20px 0 0;
        border-top: 1px solid #e5e5e5;
        text-align: right;
    }

    .rgcc-modal-cancel {
        margin-right: 10px;
    }

    /* Modal animation */
    @keyframes modalFadeIn {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Form styles */
    .rgcc-form-row {
        margin-bottom: 15px;
    }

    .rgcc-form-row label {
        display: block;
        margin-bottom: 5px;
        font-weight: 600;
    }

    .rgcc-form-row input[type="text"],
    .rgcc-form-row input[type="number"],
    .rgcc-form-row select,
    .rgcc-form-row textarea {
        width: 100%;
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
    }

    .rgcc-form-row textarea {
        min-height: 100px;
    }

    /* Text element item styles */
    .text-element-item {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 4px;
        margin-bottom: 15px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
    }

    .text-element-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 15px;
        background: #f9f9f9;
        border-bottom: 1px solid #eee;
    }

    .text-element-title {
        font-weight: 600;
    }

    .text-element-actions {
        display: flex;
        gap: 5px;
    }

    .text-element-preview {
        padding: 15px;
        border-top: 1px solid #eee;
    }

    .text-element-position {
        font-size: 12px;
        color: #666;
        margin-top: 10px;
    }
</style>

<?php
// Add script to handle AJAX requests for getting calculator data
add_action('admin_footer', function () use ($template_id, $associated_calculator_id, $template_data) {
    ?>
    <script type="text/javascript">
        // Add handler for getting calculator data
        jQuery(document).ready(function ($) {
            console.log('Template editor initializing...');

            // Initialize the template editor
            if (typeof window.TemplateEditor !== 'undefined') {
                console.log('TemplateEditor object exists');

                <?php if ($template_id && $template_data): ?>
                    // Pass template data to JS in edit mode
                    if (typeof rgccTemplateEditorData !== 'undefined') {
                        rgccTemplateEditorData.templateData = <?php echo json_encode($template_data); ?>;
                        console.log('Template data loaded for edit mode:', rgccTemplateEditorData.templateData);
                    }
                <?php endif; ?>

                // Update getTemplateData method to include the description and template ID
                var originalGetTemplateData = window.TemplateEditor.getTemplateData;
                window.TemplateEditor.getTemplateData = function () {
                    var data = originalGetTemplateData.call(this);
                    data.description = $('#template_description').val();
                    <?php if ($template_id): ?>
                        data.template_id = <?php echo esc_js($template_id); ?>;
                    <?php endif; ?>
                    return data;
                };
                console.log("window.TemplateEditor 1", window.TemplateEditor)

                <?php if ($associated_calculator_id > 0): ?>
                    // If we're in edit mode and have an associated calculator, load its data immediately
                    console.log('Edit mode detected with calculator ID: <?php echo esc_js($associated_calculator_id); ?>');
                    setTimeout(function () {
                        $('#calculator_selector').val('<?php echo esc_js($associated_calculator_id); ?>');
                        console.log("window.TemplateEditor 2", window.TemplateEditor)
                        window.TemplateEditor.loadCalculatorData('<?php echo esc_js($associated_calculator_id); ?>');
                    }, 500);
                <?php endif; ?>
            } else {
                console.error('TemplateEditor object is not defined. Template editor functionality may not work.');
            }

            // Add AJAX action for getting calculator data
            $(document).on('change', '#calculator_selector', function () {
                const calculatorId = $(this).val();
                if (!calculatorId) {
                    console.log('No calculator selected');
                    $('#formula_settings_list').html('<p class="no-formulas-message">Please select a calculator to view formula settings.</p>');
                    return;
                }

                console.log('Calculator selected: ' + calculatorId);

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'rgcc_get_calculator_data',
                        nonce: rgccTemplateEditorData.nonce,
                        calculator_id: calculatorId
                    },
                    success: function (response) {
                        if (response.success) {
                            // Debug output
                            console.log('AJAX response received:', response);
                            console.log('Formulas in response:', response.data.formulas);
                            console.log(window.TemplateEditor)

                            // Store the calculator data in the global TemplateEditor object
                            if (typeof window.TemplateEditor !== 'undefined') {
                                window.TemplateEditor.calculatorData = response.data;

                                // Populate formula settings after loading data
                                window.TemplateEditor.populateFormulaSettings();

                                window.TemplateEditor.updatePreview();
                            } else {
                                console.error('TemplateEditor is not available');
                            }
                        } else {
                            console.error('AJAX error:', response);
                            alert(response.data.message || 'Error loading calculator data');
                        }
                    },
                    error: function (xhr, status, error) {
                        console.error('AJAX request failed:', status, error);
                        alert('Server error. Please try again.');
                    }
                });
            });
        });
    </script>
    <?php
});
?>