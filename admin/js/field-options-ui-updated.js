// Function to update options textarea based on UI
function updateFieldOptionsTextarea(fieldId) {
    if (!fieldId) {
        console.error('No fieldId provided to updateFieldOptionsTextarea');
        return;
    }
    
    var $fieldSettings = $('.rgcc-field-settings[data-field-id="' + fieldId + '"]');
    if (!$fieldSettings.length) {
        console.error('Could not find field settings for ID:', fieldId);
        return;
    }
    
    var $optionsBody = $fieldSettings.find('.rgcc-options-body');
    var $optionsTextarea = $fieldSettings.find('textarea[name^="fields[' + fieldId + '][options]"]');
    
    if (!$optionsBody.length || !$optionsTextarea.length) {
        console.error('Could not find options body or textarea for field:', fieldId);
        return;
    }
    
    // Get all option rows and build options text
    var optionsText = '';
    $optionsBody.find('.rgcc-option-row').each(function() {
        var label = $(this).find('.rgcc-option-label input').val();
        var value = $(this).find('.rgcc-option-value input').val();
        
        // Validate the values before using them
        if (typeof label !== 'string') label = '';
        if (typeof value !== 'string') value = '';
        
        label = label.trim();
        value = value.trim();
        
        // Format the option as label|value or just label if they're the same
        if (label || value) {
            if (value && label !== value) {
                optionsText += label + '|' + value + '\n';
            } else {
                optionsText += label + '\n';
            }
        }
    });
    
    // Update the textarea value
    $optionsTextarea.val(optionsText.trim());
    console.log('Updated options textarea for field ' + fieldId + ':', optionsText);
    
    // Now update the preview dropdown/radio/checkbox
    updatePreviewOptions(fieldId, optionsText);
}

// Function to update the preview options when the options change
function updatePreviewOptions(fieldId, optionsText) {
    var fieldType = $('#' + fieldId).data('field-type');
    var $previewField = $('#preview-' + fieldId);
    
    console.log('Updating preview for field ' + fieldId + ' of type ' + fieldType);
    
    if (!optionsText) {
        console.log('No options text provided for field:', fieldId);
        return;
    }
    
    var options = [];
    // Parse options text into an array
    optionsText.split('\n').forEach(function(line) {
        if (!line.trim()) return;
        
        var parts = line.trim().split('|');
        var label = parts[0] || '';
        var value = parts.length > 1 ? parts[1] : label;
        
        options.push({ label: label, value: value });
    });
    
    console.log('Parsed options for preview:', options);
    
    // Update based on field type
    if (fieldType === 'dropdown') {
        // For dropdown, update the select options
        $previewField.empty();
        
        // Add a placeholder option if needed
        $previewField.append('<option value="" disabled selected>Select an option</option>');
        
        // Add options from our parsed data
        options.forEach(function(opt) {
            $previewField.append('<option value="' + opt.value + '">' + opt.label + '</option>');
        });
        
        console.log('Updated dropdown preview with options:', options);
    } 
    else if (fieldType === 'radio') {
        // For radio buttons, recreate the radio group
        var $container = $previewField.closest('.rgcc-radio-group');
        if ($container.length) {
            $container.empty();
            
            options.forEach(function(opt, index) {
                $container.append(
                    '<label class="rgcc-radio-label">' +
                    '<input type="radio" name="preview-radio-' + fieldId + '" value="' + opt.value + '" ' +
                    (index === 0 ? 'checked' : '') + ' data-field-id="' + fieldId + '">' +
                    opt.label +
                    '</label>'
                );
            });
            
            console.log('Updated radio preview with options:', options);
        } else {
            console.error('Could not find radio container for field:', fieldId);
        }
    }
    else if (fieldType === 'checkbox') {
        // For checkboxes, recreate the checkbox group
        var $container = $previewField.closest('.rgcc-checkbox-group');
        if ($container.length) {
            $container.empty();
            
            options.forEach(function(opt) {
                $container.append(
                    '<label class="rgcc-checkbox-label">' +
                    '<input type="checkbox" name="preview-checkbox-' + fieldId + '[]" value="' + opt.value + '" data-field-id="' + fieldId + '">' +
                    opt.label +
                    '</label>'
                );
            });
            
            console.log('Updated checkbox preview with options:', options);
        } else {
            console.error('Could not find checkbox container for field:', fieldId);
        }
    }
    
    // Trigger change event to recalculate formulas if needed
    $previewField.trigger('change');
}

// Function to update all options textareas for all fields
function updateAllOptionsTextareas() {
    // Process each field with dropdown, radio, or checkbox type
    $('.rgcc-field').each(function() {
        var fieldId = $(this).attr('id');
        var fieldType = $(this).data('field-type');
        
        // Check if field type is one with options
        if (fieldType === 'dropdown' || fieldType === 'radio' || fieldType === 'checkbox') {
            updateFieldOptionsTextarea(fieldId);
        }
    });
    
    console.log('Updated all options textareas');
}

// Function to populate option rows from textarea
function populateOptionRowsFromTextarea(fieldId) {
    if (!fieldId) {
        console.error('No fieldId provided to populateOptionRowsFromTextarea');
        return;
    }
    
    var $fieldSettings = $('.rgcc-field-settings[data-field-id="' + fieldId + '"]');
    if (!$fieldSettings.length) {
        console.error('Could not find field settings for ID:', fieldId);
        return;
    }
    
    var $textarea = $fieldSettings.find('textarea[name^="fields[' + fieldId + '][options]"]');
    var $optionsBody = $fieldSettings.find('.rgcc-options-body');
    
    if (!$textarea.length || !$optionsBody.length) {
        console.log('Could not find options textarea or body for field:', fieldId);
        return;
    }
    
    var textareaValue = $textarea.val();
    if (typeof textareaValue !== 'string') {
        console.error('Invalid textarea value for field ' + fieldId + ':', textareaValue);
        return;
    }
    
    // Clear existing option rows
    $optionsBody.empty();
    
    // Process each option line
    var optionsText = textareaValue.trim();
    if (optionsText) {
        optionsText.split('\n').forEach(function(line) {
            if (!line || typeof line !== 'string') return;
            
            var parts = line.trim().split('|');
            var label = parts[0] || '';
            var value = parts.length > 1 ? parts[1] : label;
            
            // Create and append option row
            $optionsBody.append(
                '<div class="rgcc-option-row">' +
                '<div class="rgcc-option-handle"><i class="fas fa-grip-vertical"></i></div>' +
                '<div class="rgcc-option-label">' +
                '<input type="text" placeholder="Option Label" value="' + label + '">' +
                '</div>' +
                '<div class="rgcc-option-value">' +
                '<input type="text" placeholder="Option Value" value="' + value + '">' +
                '</div>' +
                '<div class="rgcc-option-actions">' +
                '<button type="button" class="rgcc-remove-option"><i class="fas fa-trash-alt"></i></button>' +
                '</div>' +
                '</div>'
            );
        });
    }
    
    console.log('Populated option rows for field ' + fieldId + ' from textarea');
    
    // Also update the preview to reflect these options
    updatePreviewOptions(fieldId, textareaValue);
}

// Document ready
$(document).ready(function() {
    console.log('Field options UI initialized');
    
    // Set up option row input change handlers
    $(document).on('input change', '.rgcc-option-row input', function() {
        var $fieldSettings = $(this).closest('.rgcc-field-settings');
        var fieldId = $fieldSettings.data('field-id');
        
        if (fieldId) {
            updateFieldOptionsTextarea(fieldId);
        }
    });
    
    // Dynamic initialization for field settings
    $(document).on('rgcc:field-settings-opened', function(e, fieldId) {
        setTimeout(function() {
            var $fieldSettings = $('.rgcc-field-settings[data-field-id="' + fieldId + '"]');
            if (!$fieldSettings.length) return;
            
            var fieldType = $('#' + fieldId).data('field-type');
            console.log('Field settings opened for', fieldId, 'type:', fieldType);
            
            // Only proceed for fields with options
            if (fieldType !== 'dropdown' && fieldType !== 'radio' && fieldType !== 'checkbox') {
                return;
            }
            
            var $optionsBody = $fieldSettings.find('.rgcc-options-body');
            if (!$optionsBody.length) return;
            
            // Initialize sortable for option rows
            $optionsBody.sortable({
                handle: '.rgcc-option-handle',
                axis: 'y',
                update: function() {
                    updateFieldOptionsTextarea(fieldId);
                }
            });
            
            // Add option button click handler
            $fieldSettings.find('.rgcc-add-option').off('click').on('click', function() {
                var $optionsBody = $(this).closest('.rgcc-options-table').find('.rgcc-options-body');
                
                // Create and append a new empty option row
                $optionsBody.append(
                    '<div class="rgcc-option-row">' +
                    '<div class="rgcc-option-handle"><i class="fas fa-grip-vertical"></i></div>' +
                    '<div class="rgcc-option-label">' +
                    '<input type="text" placeholder="Option Label" value="">' +
                    '</div>' +
                    '<div class="rgcc-option-value">' +
                    '<input type="text" placeholder="Option Value" value="">' +
                    '</div>' +
                    '<div class="rgcc-option-actions">' +
                    '<button type="button" class="rgcc-remove-option"><i class="fas fa-trash-alt"></i></button>' +
                    '</div>' +
                    '</div>'
                );
                
                // Update the textarea and preview
                updateFieldOptionsTextarea(fieldId);
            });
        }, 500);
    });
    
    // Remove option button click handler
    $(document).on('click', '.rgcc-remove-option', function() {
        var $fieldSettings = $(this).closest('.rgcc-field-settings');
        var fieldId = $fieldSettings.data('field-id');
        
        $(this).closest('.rgcc-option-row').remove();
        
        // Update the textarea and preview
        if (fieldId) {
            updateFieldOptionsTextarea(fieldId);
        }
    });
    
    // Update options on form submission
    $('#rgcc-calculator-form').on('submit', function() {
        updateAllOptionsTextareas();
    });
    
    // Update options when save button is clicked
    $('.rgcc-save-calculator-btn').on('click', function() {
        updateAllOptionsTextareas();
    });
    
    // Log field data for debugging
    function logFieldData() {
        $('.rgcc-field').each(function() {
            var fieldId = $(this).attr('id');
            var fieldType = $(this).data('field-type');
            console.log('Field:', fieldId, 'Type:', fieldType);
        });
    }
    
    // Log field data after a short delay to ensure DOM is ready
    setTimeout(logFieldData, 1000);
}); 