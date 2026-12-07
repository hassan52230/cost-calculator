/**
 * Dynamic Options Fix
 * This script handles dynamic option creation for dropdown, radio, and checkbox fields
 * in the calculator editor, ensuring proper display when editing existing fields.
 */
jQuery(document).ready(function($) {
    console.log('Dynamic Options Fix: Started');
    
    // Helper function to create an option row for the dynamic UI
    function createDynamicOptionRow(optionData) {
        const option = optionData || {};
        const label = option.label || '';
        const value = option.value || '';
        
        // Create the option row HTML (this should match the structure in edit-calculator.php)
        const $optionRow = $('<div class="rgcc-option-row"></div>');
        
        // Add handle for drag-drop
        $optionRow.append('<div class="rgcc-option-handle"><i class="fas fa-grip-vertical"></i></div>');
        
        // Add label input
        $optionRow.append(
            '<div class="rgcc-option-label">' +
            '<input type="text" placeholder="Option Label" value="' + label + '">' +
            '</div>'
        );
        
        // Add value input
        $optionRow.append(
            '<div class="rgcc-option-value">' +
            '<input type="text" placeholder="Option Value" value="' + value + '">' +
            '</div>'
        );
        
        // Add delete button
        $optionRow.append(
            '<div class="rgcc-option-actions">' +
            '<button type="button" class="rgcc-remove-option"><i class="fas fa-trash-alt"></i></button>' +
            '</div>'
        );
        
        return $optionRow;
    }
    
    // Function to populate options into the dynamic UI
    function populateDynamicOptions(field, options) {
        if (!field || !options || !options.length) return;
        
        console.log('Dynamic Options Fix: Populating options for field:', field.attr('id'));
        
        const optionsBody = field.find('.rgcc-options-body');
        if (!optionsBody.length) {
            console.log('Dynamic Options Fix: Options container not found');
            return;
        }
        
        // Clear existing options
        optionsBody.empty();
        
        // Add each option as a row
        options.forEach(function(option) {
            optionsBody.append(createDynamicOptionRow(option));
        });
        
        // Update the hidden textarea with options
        updateOptionsTextarea(field);
        
        console.log('Dynamic Options Fix: Options populated successfully');
    }
    
    // Function to parse options string to array of option objects
    function parseOptionsText(optionsText) {
        if (!optionsText) return [];
        
        return optionsText.split('\n').map(function(line) {
            const parts = line.trim().split('|');
            const label = parts[0].trim();
            const value = parts.length > 1 ? parts[1].trim() : label;
            
            return {
                label: label,
                value: value
            };
        }).filter(function(option) {
            return option.label; // Filter out empty options
        });
    }
    
    // Function to update the hidden textarea with current options
    function updateOptionsTextarea(field) {
        const fieldId = field.attr('id').replace('field-', '');
        const optionsTextarea = field.find('textarea[name="fields[' + fieldId + '][options]"]');
        const optionRows = field.find('.rgcc-options-body .rgcc-option-row');
        
        if (!optionsTextarea.length || !optionRows.length) return;
        
        // Build options text from rows
        const optionsArray = [];
        
        optionRows.each(function() {
            const $row = $(this);
            const label = $row.find('.rgcc-option-label input').val().trim();
            const value = $row.find('.rgcc-option-value input').val().trim();
            
            if (label) {
                if (value && label !== value) {
                    optionsArray.push(label + '|' + value);
                } else {
                    optionsArray.push(label);
                }
            }
        });
        
        // Update textarea
        optionsTextarea.val(optionsArray.join('\n'));
        console.log('Dynamic Options Fix: Updated options textarea for field ' + fieldId + ':', optionsArray);
    }
    
    // Handle opening field settings
    $(document).on('click', '.rgcc-field, .rgcc-edit-field', function() {
        setTimeout(function() {
            $('.rgcc-field-settings').each(function() {
                const $fieldSettings = $(this);
                const fieldId = $fieldSettings.data('field-id');
                const $field = $('#field-' + fieldId);
                
                if (!$field.length) return;
                
                const fieldType = $field.data('field-type');
                
                // Only process dropdown, radio, and checkbox fields
                if (fieldType !== 'dropdown' && fieldType !== 'radio' && fieldType !== 'checkbox') return;
                
                console.log('Dynamic Options Fix: Processing field settings for field:', fieldId);
                
                // Find the options textarea
                const $optionsTextarea = $fieldSettings.find('textarea[name="fields[' + fieldId + '][options]"]');
                if (!$optionsTextarea.length) return;
                
                const optionsText = $optionsTextarea.val();
                
                // Find the options container
                const $optionsBody = $fieldSettings.find('.rgcc-options-body');
                
                // Only populate if we have options text but the options body is empty
                if (optionsText && $optionsBody.length && $optionsBody.children().length === 0) {
                    console.log('Dynamic Options Fix: Found options text but empty UI:', optionsText);
                    
                    // Parse options and populate
                    const options = parseOptionsText(optionsText);
                    if (options.length > 0) {
                        populateDynamicOptions($fieldSettings, options);
                    }
                }
            });
        }, 500);
    });
    
    // Fix for adding new option button
    $(document).on('click', '.rgcc-add-option', function() {
        const $button = $(this);
        const $field = $button.closest('.rgcc-field-settings');
        const $optionsBody = $field.find('.rgcc-options-body');
        
        if ($optionsBody.length) {
            // Add a blank option row
            $optionsBody.append(createDynamicOptionRow());
            
            // Update the textarea
            updateOptionsTextarea($field);
        }
    });
    
    // Fix for removing option
    $(document).on('click', '.rgcc-remove-option', function() {
        const $button = $(this);
        const $field = $button.closest('.rgcc-field-settings');
        const $optionRow = $button.closest('.rgcc-option-row');
        
        if ($optionRow.length) {
            $optionRow.remove();
            
            // Update the textarea
            updateOptionsTextarea($field);
        }
    });
    
    // Fix for updating options when inputs change
    $(document).on('input', '.rgcc-option-row input', function() {
        const $input = $(this);
        const $field = $input.closest('.rgcc-field-settings');
        
        // Update the textarea
        updateOptionsTextarea($field);
    });
    
    // Run initial check on page load
    setTimeout(function() {
        $('.rgcc-field').each(function() {
            const $field = $(this);
            const fieldId = $field.attr('id');
            if (!fieldId) return;
            
            const fieldType = $field.data('field-type');
            
            // Only process dropdown, radio, and checkbox fields
            if (fieldType !== 'dropdown' && fieldType !== 'radio' && fieldType !== 'checkbox') return;
            
            // Check if this field has a JSON data store
            const $jsonData = $('#' + fieldId + '-data');
            if ($jsonData.length) {
                try {
                    const fieldData = JSON.parse($jsonData.val());
                    if (fieldData.options && Array.isArray(fieldData.options) && fieldData.options.length > 0) {
                        // This field has options data, but we'll populate it when it's opened
                        console.log('Dynamic Options Fix: Found stored options for field', fieldId);
                    }
                } catch (e) {
                    console.error('Dynamic Options Fix: Error parsing field data:', e);
                }
            }
        });
    }, 1000);
}); 