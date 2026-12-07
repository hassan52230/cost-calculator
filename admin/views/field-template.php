<?php
/**
 * Field template used in edit-calculator.php
 */

// Get field settings
$field_settings = json_decode($field->settings, true);
$field_type = $field->type;
$field_label = $field->label;
$field_name = $field->name;
$field_desc = $field->description;
$field_id = $field->id;
$field_position = $field->position;

// Extract field-specific settings with defaults
$placeholder = isset($field_settings['placeholder']) ? $field_settings['placeholder'] : '';
$required = isset($field_settings['required']) ? $field_settings['required'] : false;
$default_value = isset($field_settings['default']) ? $field_settings['default'] : '';
$min = isset($field_settings['min']) ? $field_settings['min'] : '';
$max = isset($field_settings['max']) ? $field_settings['max'] : '';
$step = isset($field_settings['step']) ? $field_settings['step'] : '1';
$unit = isset($field_settings['unit']) ? $field_settings['unit'] : '';
$options = isset($field_settings['options']) ? $field_settings['options'] : array();
$on_value = isset($field_settings['on_value']) ? $field_settings['on_value'] : '1';
$off_value = isset($field_settings['off_value']) ? $field_settings['off_value'] : '0';
$default_state = isset($field_settings['default_state']) ? $field_settings['default_state'] : 'off';
?>

<div class="rgcc-field-item" data-field-id="<?php echo esc_attr($field_name); ?>" data-type="<?php echo esc_attr($field_type); ?>">
    <div class="rgcc-field-header">
        <div class="rgcc-field-header-icon">
            <?php
            $icon_class = 'fas fa-font'; // Default icon
            switch ($field_type) {
                case 'text':
                    $icon_class = 'fas fa-font';
                    break;
                case 'number':
                    $icon_class = 'fas fa-calculator';
                    break;
                case 'dropdown':
                    $icon_class = 'fas fa-caret-square-down';
                    break;
                case 'radio':
                    $icon_class = 'fas fa-dot-circle';
                    break;
                case 'checkbox':
                    $icon_class = 'fas fa-check-square';
                    break;
                case 'switch':
                    $icon_class = 'fas fa-toggle-on';
                    break;
                case 'range':
                    $icon_class = 'fas fa-sliders-h';
                    break;
            }
            ?>
            <i class="<?php echo esc_attr($icon_class); ?>"></i>
        </div>
        <div class="rgcc-field-header-label"><?php echo esc_html($field_label); ?></div>
        <div class="rgcc-field-header-actions">
            <button type="button" class="rgcc-field-edit" title="Edit Field"><i class="fas fa-edit"></i></button>
            <button type="button" class="rgcc-field-delete" title="Delete Field"><i class="fas fa-trash"></i></button>
            <button type="button" class="rgcc-field-move" title="Move Field"><i class="fas fa-arrows-alt"></i></button>
        </div>
    </div>
    
    <div class="rgcc-field-settings" style="display: none;">
        <div class="rgcc-field-settings-row">
            <label><?php _e('Label', 'recruitgo-calculator'); ?></label>
            <input type="text" class="rgcc-field-label-input" value="<?php echo esc_attr($field_label); ?>">
        </div>
        
        <div class="rgcc-field-settings-row">
            <label><?php _e('Description', 'recruitgo-calculator'); ?></label>
            <textarea class="rgcc-field-description"><?php echo esc_textarea($field_desc); ?></textarea>
        </div>
        
        <?php if ($field_type === 'text'): ?>
        <div class="rgcc-field-settings-row">
            <label><?php _e('Placeholder', 'recruitgo-calculator'); ?></label>
            <input type="text" class="rgcc-field-placeholder" value="<?php echo esc_attr($placeholder); ?>">
        </div>
        <div class="rgcc-field-settings-row">
            <label>
                <input type="checkbox" class="rgcc-field-required" <?php checked($required); ?>>
                <?php _e('Required Field', 'recruitgo-calculator'); ?>
            </label>
        </div>
        <?php endif; ?>
        
        <?php if ($field_type === 'number'): ?>
        <div class="rgcc-field-settings-row">
            <label><?php _e('Default Value', 'recruitgo-calculator'); ?></label>
            <input type="number" class="rgcc-field-default" value="<?php echo esc_attr($default_value); ?>">
        </div>
        <div class="rgcc-field-settings-row">
            <label><?php _e('Min Value', 'recruitgo-calculator'); ?></label>
            <input type="number" class="rgcc-field-min" value="<?php echo esc_attr($min); ?>">
        </div>
        <div class="rgcc-field-settings-row">
            <label><?php _e('Max Value', 'recruitgo-calculator'); ?></label>
            <input type="number" class="rgcc-field-max" value="<?php echo esc_attr($max); ?>">
        </div>
        <div class="rgcc-field-settings-row">
            <label><?php _e('Step', 'recruitgo-calculator'); ?></label>
            <input type="text" class="rgcc-field-step" value="<?php echo esc_attr($step); ?>">
        </div>
        <div class="rgcc-field-settings-row">
            <label><?php _e('Unit', 'recruitgo-calculator'); ?></label>
            <input type="text" class="rgcc-field-unit" value="<?php echo esc_attr($unit); ?>">
        </div>
        <div class="rgcc-field-settings-row">
            <label>
                <input type="checkbox" class="rgcc-field-required" <?php checked($required); ?>>
                <?php _e('Required Field', 'recruitgo-calculator'); ?>
            </label>
        </div>
        <?php endif; ?>
        
        <?php if (in_array($field_type, array('dropdown', 'radio', 'checkbox'))): ?>
        <div class="rgcc-field-settings-row">
            <label><?php _e('Options', 'recruitgo-calculator'); ?></label>
            <div class="rgcc-field-options">
                <?php if (!empty($options)): ?>
                    <?php foreach ($options as $index => $option): ?>
                        <div class="rgcc-field-option-item">
                            <input type="text" class="rgcc-option-label" value="<?php echo esc_attr($option['label']); ?>" placeholder="<?php _e('Label', 'recruitgo-calculator'); ?>">
                            <input type="text" class="rgcc-option-value" value="<?php echo esc_attr($option['value']); ?>" placeholder="<?php _e('Value', 'recruitgo-calculator'); ?>">
                            <button type="button" class="rgcc-remove-option"><i class="fas fa-times"></i></button>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="rgcc-field-option-item">
                        <input type="text" class="rgcc-option-label" placeholder="<?php _e('Label', 'recruitgo-calculator'); ?>">
                        <input type="text" class="rgcc-option-value" placeholder="<?php _e('Value', 'recruitgo-calculator'); ?>">
                        <button type="button" class="rgcc-remove-option"><i class="fas fa-times"></i></button>
                    </div>
                <?php endif; ?>
            </div>
            <button type="button" class="button rgcc-add-option"><?php _e('Add Option', 'recruitgo-calculator'); ?></button>
        </div>
        <div class="rgcc-field-settings-row">
            <label>
                <input type="checkbox" class="rgcc-field-required" <?php checked($required); ?>>
                <?php _e('Required Field', 'recruitgo-calculator'); ?>
            </label>
        </div>
        <?php endif; ?>
        
        <?php if ($field_type === 'switch'): ?>
        <div class="rgcc-field-settings-row">
            <label><?php _e('ON Value', 'recruitgo-calculator'); ?></label>
            <input type="text" class="rgcc-field-on-value" value="<?php echo esc_attr($on_value); ?>">
        </div>
        <div class="rgcc-field-settings-row">
            <label><?php _e('OFF Value', 'recruitgo-calculator'); ?></label>
            <input type="text" class="rgcc-field-off-value" value="<?php echo esc_attr($off_value); ?>">
        </div>
        <div class="rgcc-field-settings-row">
            <label><?php _e('Default State', 'recruitgo-calculator'); ?></label>
            <select class="rgcc-field-default-state">
                <option value="on" <?php selected($default_state, 'on'); ?>><?php _e('ON', 'recruitgo-calculator'); ?></option>
                <option value="off" <?php selected($default_state, 'off'); ?>><?php _e('OFF', 'recruitgo-calculator'); ?></option>
            </select>
        </div>
        <?php endif; ?>
        
        <div class="rgcc-field-settings-actions">
            <button type="button" class="button rgcc-field-settings-cancel"><?php _e('Cancel', 'recruitgo-calculator'); ?></button>
            <button type="button" class="button button-primary rgcc-field-settings-save"><?php _e('Save', 'recruitgo-calculator'); ?></button>
        </div>
    </div>
</div> 