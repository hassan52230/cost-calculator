/**
 * Field Options UI
 * Handles the dynamic options UI for dropdown, radio, and checkbox fields
 */
jQuery(document).ready(function($) {
    console.log('Field Options UI: Initialized');
    
    // Function to update the options textarea based on the dynamic UI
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
    
    // Function to update all option textareas for all fields
    function updateAllOptionsTextareas() {
        console.log('Field Options UI: Updating all options textareas before save');
        
        // Process each field with dropdown, radio, or checkbox type
        $('.rgcc-field').each(function() {
            var $field = $(this);
            var fieldId = $field.attr('id');
            if (!fieldId) return;
            
            fieldId = fieldId.replace('field-', '');
            var fieldType = $field.data('field-type');
            
            if (fieldType === 'dropdown' || fieldType === 'radio' || fieldType === 'checkbox') {
                // Find the options body for this field
                var $optionsBody = $('.rgcc-field-settings[data-field-id="' + fieldId + '"] .rgcc-options-body');
                
                if ($optionsBody.length) {
                    // Collect options from the UI
                    var optionsArray = [];
                    $optionsBody.find('.rgcc-option-row').each(function() {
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
                    
                    // Update the textarea
                    var $textarea = $('textarea[name="fields[' + fieldId + '][options]"]');
                    if ($textarea.length && optionsArray.length > 0) {
                        $textarea.val(optionsArray.join('\n'));
                        console.log('Field Options UI: Pre-save update for field ' + fieldId + ':', optionsArray);
                    }
                }
            }
        });
    }
    
    // Function to populate option rows from the textarea
    function populateOptionRowsFromTextarea(fieldId) {
        var $textarea = $('textarea[name="fields[' + fieldId + '][options]"]');
        var $optionsBody = $('.rgcc-field-settings[data-field-id="' + fieldId + '"] .rgcc-options-body');
        
        if ($textarea.length && $optionsBody.length) {
            var optionsText = $textarea.val();
            
            if (optionsText && typeof optionsText === 'string') {
                optionsText = optionsText.trim();
                if (optionsText) {
                    console.log('Field Options UI: Populating options from textarea for field ' + fieldId + ':', optionsText);
                    
                    // Clear existing option rows
                    $optionsBody.empty();
                    
                    // Create option rows from textarea content
                    var options = optionsText.split('\n');
                    options.forEach(function(option) {
                        if (!option || typeof option !== 'string') return;
                        
                        var optionTrimmed = option.trim();
                        if (!optionTrimmed) return;
                        
                        var parts = optionTrimmed.split('|');
                        var label = parts[0];
                        label = label && typeof label === 'string' ? label.trim() : '';
                        
                        var value = parts.length > 1 ? parts[1] : label;
                        value = value && typeof value === 'string' ? value.trim() : label;
                        
                        if (!label) return; // Skip if no label
                        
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
                    
                    console.log('Field Options UI: Successfully populated ' + options.length + ' options for field ' + fieldId);
                    
                    // Update the preview with the loaded options
                    updatePreviewOptions(fieldId, optionsText);
                } else {
                    console.log('Field Options UI: No options found in textarea for field ' + fieldId);
                }
            } else {
                console.log('Field Options UI: Invalid options text for field ' + fieldId);
            }
        } else {
            console.error('Field Options UI: Could not find textarea or options body for field ' + fieldId);
        }
        
        // Also update the preview to reflect these options
        var textareaValue = $textarea.val();
        if (typeof textareaValue === 'string') {
            updatePreviewOptions(fieldId, textareaValue);
        }
    }
    
    // Initialize options UI when field settings are opened
    $(document).on('click', '.rgcc-field, .rgcc-edit-field', function() {
        setTimeout(function() {
            $('.rgcc-field-settings').each(function() {
                var $fieldSettings = $(this);
                var fieldId = $fieldSettings.data('field-id');
                var $field = $('#field-' + fieldId);
                
                if (!$field.length) return;
                
                var fieldType = $field.data('field-type');
                
                // Only process dropdown, radio, and checkbox fields
                if (fieldType !== 'dropdown' && fieldType !== 'radio' && fieldType !== 'checkbox') return;
                
                console.log('Field Options UI: Initializing options UI for field:', fieldId);
                
                // Get the options body
                var $optionsBody = $fieldSettings.find('.rgcc-options-body');
                
                // Check if options body exists and is empty
                if ($optionsBody.length && $optionsBody.children().length === 0) {
                    // Try to populate from textarea
                    populateOptionRowsFromTextarea(fieldId);
                } else {
                    // If options already exist, still update the preview
                    var $textarea = $('textarea[name="fields[' + fieldId + '][options]"]');
                    if ($textarea.length) {
                        var textareaValue = $textarea.val();
                        if (typeof textareaValue === 'string') {
                            updatePreviewOptions(fieldId, textareaValue);
                        }
                    }
                }
                
                // Enable options sorting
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
            });
        }, 500);
    });
    
    // Also handle the custom event if it's being used
    $(document).on('rgcc:field-settings-opened', function(e, fieldId) {
        setTimeout(function() {
            var $fieldSettings = $('.rgcc-field-settings[data-field-id="' + fieldId + '"]');
            if (!$fieldSettings.length) return;
            
            var $field = $('#' + fieldId);
            if (!$field.length) return;
            
            var fieldType = $field.data('field-type');
            
            // Only process dropdown, radio, and checkbox fields
            if (fieldType !== 'dropdown' && fieldType !== 'radio' && fieldType !== 'checkbox') return;
            
            console.log('Field Options UI: Field settings opened event for field:', fieldId);
            
            // Get the options body
            var $optionsBody = $fieldSettings.find('.rgcc-options-body');
            
            // Update preview from textarea
            var $textarea = $('textarea[name="fields[' + fieldId + '][options]"]');
            if ($textarea.length) {
                var textareaValue = $textarea.val();
                if (typeof textareaValue === 'string') {
                    updatePreviewOptions(fieldId, textareaValue);
                }
            }
        }, 100);
    });
    
    // Additional event listener for when the edit calculator page loads
    $(window).on('load', function() {
        setTimeout(function() {
            // Update preview for all fields with options
            $('.rgcc-field').each(function() {
                var $field = $(this);
                var fieldId = $field.attr('id');
                if (!fieldId) return;
                
                fieldId = fieldId.replace('field-', '');
                var fieldType = $field.data('field-type');
                
                // Only process fields with options
                if (fieldType !== 'dropdown' && fieldType !== 'radio' && fieldType !== 'checkbox') return;
                
                console.log('Field Options UI: Initializing preview for field on page load:', fieldId);
                
                // Update preview from textarea
                var $textarea = $('textarea[name="fields[' + fieldId + '][options]"]');
                if ($textarea.length) {
                    var textareaValue = $textarea.val();
                    if (typeof textareaValue === 'string') {
                        updatePreviewOptions(fieldId, textareaValue);
                        console.log('Field Options UI: Updated preview for field ' + fieldId + ' on page load');
                    }
                }
            });
        }, 1000); // Longer timeout to ensure all data is loaded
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
    
    // Option input change handler
    $(document).on('input', '.rgcc-option-row input', function() {
        var $fieldSettings = $(this).closest('.rgcc-field-settings');
        var fieldId = $fieldSettings.data('field-id');
        
        // When the label input changes, update the value if it's empty
        if ($(this).closest('.rgcc-option-label').length) {
            var $row = $(this).closest('.rgcc-option-row');
            var $valueInput = $row.find('.rgcc-option-value input');
            
            if (!$valueInput.val().trim()) {
                $valueInput.val($(this).val());
            }
        }
        
        updateFieldOptionsTextarea(fieldId);
    });
    
    // Close settings panel when Done button is clicked
    $(document).on('click', '.rgcc-back-to-fields', function() {
        var $fieldSettings = $(this).closest('.rgcc-field-settings');
        
        // Update the hidden textarea before closing
        var fieldId = $fieldSettings.data('field-id');
        if (fieldId) {
            updateFieldOptionsTextarea(fieldId);
        }
        
        // Hide the settings panel
        $fieldSettings.hide();
        
        // Show all fields and the main editor area
        $('.rgcc-field').show();
        $('.rgcc-sidebar, .rgcc-fields-container').show();
        
        console.log('Field Options UI: Closed settings panel for field:', fieldId);
    });
    
    // Add a form submit handler to update all option textareas before saving
    $('#calculator-form').on('submit', function() {
        // Update all options textareas before form submission
        updateAllOptionsTextareas();
    });
    
    // Also hook into the save button click
    $(document).on('click', '#save-calculator', function() {
        // Update all options textareas before saving
        updateAllOptionsTextareas();
    });
    
    // Debug helper to check field data
    function logFieldData() {
        $('.rgcc-field').each(function() {
            var fieldId = $(this).attr('id');
            if (!fieldId) return;
            
            fieldId = fieldId.replace('field-', '');
            var fieldType = $(this).data('field-type');
            
            if (fieldType === 'dropdown' || fieldType === 'radio' || fieldType === 'checkbox') {
                console.log('Field Data Check - Field:', fieldId, 'Type:', fieldType);
                
                // Check if field has options data attribute
                var fieldOptions = $(this).data('options');
                if (fieldOptions) {
                    console.log('Field Options Data:', fieldOptions);
                }
                
                // Check if field has a JSON data field
                var jsonField = $('#field-' + fieldId + '-data');
                if (jsonField.length) {
                    try {
                        var fieldData = JSON.parse(jsonField.val());
                        console.log('Field JSON Data:', fieldData);
                    } catch(e) {
                        console.error('Error parsing field data:', e);
                    }
                }
                
                // Check the options textarea
                var $textarea = $('textarea[name="fields[' + fieldId + '][options]"]');
                if ($textarea.length) {
                    console.log('Field Options Textarea:', $textarea.val());
                }
            }
        });
    }
    
    // Run initial data check after page load
    setTimeout(logFieldData, 2000);
}); 