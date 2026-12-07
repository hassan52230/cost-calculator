<?php
/**
 * Field functionality
 */
class Cost_Calculator_Field {
    /**
     * Field data
     */
    private $data;
    
    /**
     * Field settings
     */
    private $settings;
    
    /**
     * Constructor
     */
    public function __construct($field) {
        $this->data = $field;
        $this->settings = json_decode($field->settings, true);
    }
    
    /**
     * Render field
     */
    public function render() {
        $method = 'render_' . $this->data->type;
        
        if (method_exists($this, $method)) {
            return $this->$method();
        }
        
        return '';
    }
    
    /**
     * Render text field
     */
    private function render_text() {
        $placeholder = isset($this->settings['placeholder']) ? $this->settings['placeholder'] : '';
        $default = isset($this->settings['default']) ? $this->settings['default'] : '';
        
        $output = '<div class="cost-calculator-field cost-calculator-field-text">';
        $output .= '<label for="' . esc_attr($this->data->name) . '">' . esc_html($this->data->label) . '</label>';
        $output .= '<input type="text" id="' . esc_attr($this->data->name) . '" name="' . esc_attr($this->data->name) . '" value="' . esc_attr($default) . '" placeholder="' . esc_attr($placeholder) . '" class="cost-calculator-input">';
        $output .= '</div>';
        
        return $output;
    }
    
    /**
     * Render number field
     */
    private function render_number() {
        $placeholder = isset($this->settings['placeholder']) ? $this->settings['placeholder'] : '';
        $default = isset($this->settings['default']) ? $this->settings['default'] : '';
        $min = isset($this->settings['min']) ? $this->settings['min'] : '';
        $max = isset($this->settings['max']) ? $this->settings['max'] : '';
        $step = isset($this->settings['step']) ? $this->settings['step'] : '1';
        $price = isset($this->settings['price']) ? $this->settings['price'] : '0';
        
        $output = '<div class="cost-calculator-field cost-calculator-field-number" data-price="' . esc_attr($price) . '">';
        $output .= '<label for="' . esc_attr($this->data->name) . '">' . esc_html($this->data->label) . '</label>';
        $output .= '<input type="number" id="' . esc_attr($this->data->name) . '" name="' . esc_attr($this->data->name) . '" value="' . esc_attr($default) . '" placeholder="' . esc_attr($placeholder) . '" min="' . esc_attr($min) . '" max="' . esc_attr($max) . '" step="' . esc_attr($step) . '" class="cost-calculator-input cost-calculator-number">';
        $output .= '</div>';
        
        return $output;
    }
    
    /**
     * Render select field
     */
    private function render_select() {
        $options = isset($this->settings['options']) ? $this->settings['options'] : array();
        $default = isset($this->settings['default']) ? $this->settings['default'] : '';
        
        $output = '<div class="cost-calculator-field cost-calculator-field-select">';
        $output .= '<label for="' . esc_attr($this->data->name) . '">' . esc_html($this->data->label) . '</label>';
        $output .= '<select id="' . esc_attr($this->data->name) . '" name="' . esc_attr($this->data->name) . '" class="cost-calculator-select">';
        
        foreach ($options as $option) {
            $selected = ($option['value'] == $default) ? ' selected' : '';
            $output .= '<option value="' . esc_attr($option['value']) . '" data-price="' . esc_attr($option['price']) . '"' . $selected . '>' . esc_html($option['label']) . '</option>';
        }
        
        $output .= '</select>';
        $output .= '</div>';
        
        return $output;
    }
    
    /**
     * Render radio field
     */
    private function render_radio() {
        $options = isset($this->settings['options']) ? $this->settings['options'] : array();
        $default = isset($this->settings['default']) ? $this->settings['default'] : '';
        
        $output = '<div class="cost-calculator-field cost-calculator-field-radio">';
        $output .= '<label>' . esc_html($this->data->label) . '</label>';
        $output .= '<div class="cost-calculator-radio-group">';
        
        foreach ($options as $option) {
            $checked = ($option['value'] == $default) ? ' checked' : '';
            $output .= '<div class="cost-calculator-radio-option">';
            $output .= '<input type="radio" id="' . esc_attr($this->data->name . '_' . $option['value']) . '" name="' . esc_attr($this->data->name) . '" value="' . esc_attr($option['value']) . '" data-price="' . esc_attr($option['price']) . '"' . $checked . ' class="cost-calculator-radio">';
            $output .= '<label for="' . esc_attr($this->data->name . '_' . $option['value']) . '">' . esc_html($option['label']) . '</label>';
            $output .= '</div>';
        }
        
        $output .= '</div>';
        $output .= '</div>';
        
        return $output;
    }
    
    /**
     * Render checkbox field
     */
    private function render_checkbox() {
        $options = isset($this->settings['options']) ? $this->settings['options'] : array();
        $defaults = isset($this->settings['defaults']) ? $this->settings['defaults'] : array();
        
        $output = '<div class="cost-calculator-field cost-calculator-field-checkbox">';
        $output .= '<label>' . esc_html($this->data->label) . '</label>';
        $output .= '<div class="cost-calculator-checkbox-group">';
        
        foreach ($options as $option) {
            $checked = in_array($option['value'], $defaults) ? ' checked' : '';
            $output .= '<div class="cost-calculator-checkbox-option">';
            $output .= '<input type="checkbox" id="' . esc_attr($this->data->name . '_' . $option['value']) . '" name="' . esc_attr($this->data->name) . '[]" value="' . esc_attr($option['value']) . '" data-price="' . esc_attr($option['price']) . '"' . $checked . ' class="cost-calculator-checkbox">';
            $output .= '<label for="' . esc_attr($this->data->name . '_' . $option['value']) . '">' . esc_html($option['label']) . '</label>';
            $output .= '</div>';
        }
        
        $output .= '</div>';
        $output .= '</div>';
        
        return $output;
    }
    
    /**
     * Render range field
     */
    private function render_range() {
        $min = isset($this->settings['min']) ? $this->settings['min'] : '0';
        $max = isset($this->settings['max']) ? $this->settings['max'] : '100';
        $step = isset($this->settings['step']) ? $this->settings['step'] : '1';
        $default = isset($this->settings['default']) ? $this->settings['default'] : $min;
        $price = isset($this->settings['price']) ? $this->settings['price'] : '0';
        
        $output = '<div class="cost-calculator-field cost-calculator-field-range" data-price="' . esc_attr($price) . '">';
        $output .= '<label for="' . esc_attr($this->data->name) . '">' . esc_html($this->data->label) . '</label>';
        $output .= '<div class="cost-calculator-range-container">';
        $output .= '<input type="range" id="' . esc_attr($this->data->name) . '" name="' . esc_attr($this->data->name) . '" value="' . esc_attr($default) . '" min="' . esc_attr($min) . '" max="' . esc_attr($max) . '" step="' . esc_attr($step) . '" class="cost-calculator-range">';
        $output .= '<span class="cost-calculator-range-value">' . esc_html($default) . '</span>';
        $output .= '</div>';
        $output .= '</div>';
        
        return $output;
    }
    
    /**
     * Render date field
     */
    private function render_date() {
        $placeholder = isset($this->settings['placeholder']) ? $this->settings['placeholder'] : '';
        $default = isset($this->settings['default']) ? $this->settings['default'] : '';
        
        $output = '<div class="cost-calculator-field cost-calculator-field-date">';
        $output .= '<label for="' . esc_attr($this->data->name) . '">' . esc_html($this->data->label) . '</label>';
        $output .= '<input type="date" id="' . esc_attr($this->data->name) . '" name="' . esc_attr($this->data->name) . '" value="' . esc_attr($default) . '" placeholder="' . esc_attr($placeholder) . '" class="cost-calculator-input cost-calculator-date">';
        $output .= '</div>';
        
        return $output;
    }
    
    /**
     * Render textarea field
     */
    private function render_textarea() {
        $placeholder = isset($this->settings['placeholder']) ? $this->settings['placeholder'] : '';
        $default = isset($this->settings['default']) ? $this->settings['default'] : '';
        $rows = isset($this->settings['rows']) ? $this->settings['rows'] : '4';
        
        $output = '<div class="cost-calculator-field cost-calculator-field-textarea">';
        $output .= '<label for="' . esc_attr($this->data->name) . '">' . esc_html($this->data->label) . '</label>';
        $output .= '<textarea id="' . esc_attr($this->data->name) . '" name="' . esc_attr($this->data->name) . '" placeholder="' . esc_attr($placeholder) . '" rows="' . esc_attr($rows) . '" class="cost-calculator-textarea">' . esc_textarea($default) . '</textarea>';
        $output .= '</div>';
        
        return $output;
    }
    
    /**
     * Render heading field
     */
    private function render_heading() {
        $tag = isset($this->settings['tag']) ? $this->settings['tag'] : 'h3';
        
        $output = '<div class="cost-calculator-field cost-calculator-field-heading">';
        $output .= '<' . esc_attr($tag) . ' class="cost-calculator-heading">' . esc_html($this->data->label) . '</' . esc_attr($tag) . '>';
        $output .= '</div>';
        
        return $output;
    }
    
    /**
     * Render html field
     */
    private function render_html() {
        $content = isset($this->settings['content']) ? $this->settings['content'] : '';
        
        $output = '<div class="cost-calculator-field cost-calculator-field-html">';
        $output .= wp_kses_post($content);
        $output .= '</div>';
        
        return $output;
    }
}