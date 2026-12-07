/**
 * Field Options Handler
 * This script specifically handles options for dropdown, radio, and checkbox fields
 */
jQuery(document).ready(function($) {
    console.log('Field options handler initialized');
    
    // Monitor field options display
    function monitorFieldOptions() {
        console.log('Monitoring field options');
        
        // Check all dropdown, radio, and checkbox fields
        $('.rgcc-field').each(function() {
            var $field = $(this);
            var fieldId = $field.attr('id');
            var fieldType = $field.data('type');
            
            if (fieldType === 'dropdown' || fieldType === 'radio' || fieldType === 'checkbox') {
                var $optionsTextarea = $field.find('textarea[name="fields[' + fieldId + '][options]"]');
                
                // Log current options
                console.log('Field ' + fieldId + ' options text:', $optionsTextarea.val());
                
                // If options are empty, try to find them in the field settings if present
                if (!$optionsTextarea.val() || $optionsTextarea.val().trim() === '') {
                    console.log('No options text found, looking for options in field settings');
                    
                    // Try to get options from field data (for edit mode)
                    if (typeof savedCalculatorFields !== 'undefined' && savedCalculatorFields[fieldId]) {
                        var fieldData = savedCalculatorFields[fieldId];
                        
                        // Check if we have options in the field data
                        if (fieldData.options) {
                            console.log('Found options in saved field data:', fieldData.options);
                            
                            var optionsText = '';
                            if (typeof fieldData.options === 'string') {
                                // Use string directly
                                optionsText = fieldData.options;
                            } else if (Array.isArray(fieldData.options)) {
                                // Convert array to string
                                optionsText = fieldData.options.map(function(opt) {
                                    if (typeof opt === 'object' && opt.label) {
                                        if (opt.value && opt.label !== opt.value) {
                                            return opt.label + '|' + opt.value;
                                        }
                                        return opt.label;
                                    }
                                    return opt;
                                }).join('\n');
                            }
                            
                            if (optionsText) {
                                console.log('Setting textarea value to:', optionsText);
                                $optionsTextarea.val(optionsText);
                            }
                        }
                    }
                    
                    // If still empty, set a default option
                    if (!$optionsTextarea.val() || $optionsTextarea.val().trim() === '') {
                        console.log('Setting default option for field ' + fieldId);
                        $optionsTextarea.val('Option 1');
                    }
                }
                
                // Create a structured options UI if needed
                if (!$field.hasClass('options-enhanced')) {
                    $field.addClass('options-enhanced');
                    enhanceOptionsUI($field, $optionsTextarea);
                }
            }
        });
    }
    
    // Create a better UI for managing options
    function enhanceOptionsUI($field, $textarea) {
        var fieldId = $field.attr('id');
        var optionsText = $textarea.val() || '';
        var options = [];
        
        console.log('Enhancing options UI for field ' + fieldId + ' with options:', optionsText);
        
        // Parse options text to handle label|value format
        if (optionsText) {
            options = optionsText.split('\n').map(function(line) {
                var parts = line.trim().split('|');
                return {
                    label: parts[0].trim(),
                    value: parts.length > 1 ? parts[1].trim() : parts[0].trim()
                };
            }).filter(function(option) {
                return option.label; // Filter out empty options
            });
        }
        
        // Create options container
        var $optionsContainer = $('<div class="enhanced-options-container"></div>');
        
        // Add options header
        $optionsContainer.append('<div class="enhanced-options-header">' +
            '<span>Options</span>' +
            '<button type="button" class="button add-option">Add Option</button>' +
            '</div>');
        
        // Create options list
        var $optionsList = $('<div class="enhanced-options-list"></div>');
        $optionsContainer.append($optionsList);
        
        // Add existing options
        if (options.length > 0) {
            options.forEach(function(option, index) {
                addOptionRow($optionsList, option, index);
            });
        } else {
            // Add one empty option if none exist
            addOptionRow($optionsList, { label: '', value: '' }, 0);
        }
        
        // Add the enhanced UI after the textarea
        $textarea.after($optionsContainer);
        
        // Update textarea when options change
        function updateTextarea() {
            var values = [];
            $optionsList.find('.option-row').each(function() {
                var $row = $(this);
                var label = $row.find('.option-label-input').val().trim();
                var value = $row.find('.option-value-input').val().trim();
                
                if (label) {
                    if (value && label !== value) {
                        values.push(label + '|' + value);
                    } else {
                        values.push(label);
                    }
                }
            });
            $textarea.val(values.join('\n'));
            
            // Trigger change event for form handling
            $textarea.trigger('change');
            console.log('Updated options for field ' + fieldId + ':', values);
        }
        
        // Add a new option row
        $optionsContainer.on('click', '.add-option', function() {
            var newIndex = $optionsList.find('.option-row').length;
            addOptionRow($optionsList, { label: '', value: '' }, newIndex);
        });
        
        // Remove an option
        $optionsContainer.on('click', '.remove-option', function() {
            $(this).closest('.option-row').remove();
            updateTextarea();
        });
        
        // Update textarea when option values change
        $optionsContainer.on('input', '.option-label-input, .option-value-input', function() {
            updateTextarea();
        });
        
        // Helper function to add an option row
        function addOptionRow($container, option, index) {
            var $row = $('<div class="option-row"></div>');
            
            // Add label and value fields
            $row.append('<div class="option-inputs">' +
                '<div class="option-label">' +
                    '<input type="text" class="option-label-input" value="' + (option.label || '') + '" placeholder="Label ' + (index + 1) + '">' +
                '</div>' +
                '<div class="option-value">' +
                    '<input type="text" class="option-value-input" value="' + (option.value || '') + '" placeholder="Value ' + (index + 1) + '">' +
                '</div>' +
                '</div>');
                
            $row.append('<button type="button" class="button remove-option">×</button>');
            $container.append($row);
            
            // Initialize value as label if empty
            var $labelInput = $row.find('.option-label-input');
            var $valueInput = $row.find('.option-value-input');
            
            $labelInput.on('input', function() {
                if (!$valueInput.val().trim()) {
                    $valueInput.val($labelInput.val());
                }
            });
        }
    }
    
    // Run the monitoring function after page load
    setTimeout(monitorFieldOptions, 1000);
    
    // Also run when a field is edited
    $(document).on('click', '.rgcc-edit-field', function() {
        setTimeout(monitorFieldOptions, 500);
    });
    
    // Add CSS styles for the enhanced options UI
    $('head').append('<style>' +
        '.enhanced-options-container { margin-top: 10px; border: 1px solid #ddd; border-radius: 4px; overflow: hidden; }' +
        '.enhanced-options-header { display: flex; justify-content: space-between; align-items: center; padding: 10px; background: #f5f5f5; border-bottom: 1px solid #ddd; }' +
        '.enhanced-options-list { padding: 10px; }' +
        '.option-row { display: flex; margin-bottom: 8px; align-items: center; }' +
        '.option-inputs { display: flex; flex: 1; gap: 8px; }' +
        '.option-label, .option-value { flex: 1; }' +
        '.option-label-input, .option-value-input { width: 100%; padding: 5px 8px; }' +
        '.remove-option { background: #dc3232; color: white; border: none; width: 28px; height: 28px; border-radius: 50%; cursor: pointer; font-size: 16px; line-height: 1; margin-left: 8px; }' +
        '.add-option { background: #007cba; color: white; border: none; padding: 4px 10px; border-radius: 3px; cursor: pointer; }' +
        'textarea[name*="[options]"] { display: none; }' + /* Hide the original textarea */
    '</style>');
    
    // Add form validation before submission
    $('#calculator-form').on('submit', function() {
        console.log('Form submitted, validating fields...');
        
        // Final check for options
        $('.rgcc-field').each(function() {
            var $field = $(this);
            var fieldId = $field.attr('id');
            var fieldType = $field.data('type');
            
            if (fieldType === 'dropdown' || fieldType === 'radio' || fieldType === 'checkbox') {
                var options = $field.find('textarea[name="fields[' + fieldId + '][options]"]').val();
                console.log('Submitting field ' + fieldId + ' with options:', options);
                
                // If options are undefined or empty, add a default option
                if (!options || options.trim() === '') {
                    var defaultOption = 'Option 1';
                    $field.find('textarea[name="fields[' + fieldId + '][options]"]').val(defaultOption);
                    console.log('Added default option to field ' + fieldId);
                }
            }
        });
        
        return true; // Allow form submission
    });
}); 