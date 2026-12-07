/**
 * Options Fix - Ensures dropdown/radio/checkbox options are displayed correctly
 * in the calculator editor
 */
jQuery(document).ready(function($) {
    console.log('Options Fix: Started');
    
    // Helper to format options from array to newline-delimited text
    function formatOptionsToText(options) {
        if (!options || !Array.isArray(options)) return '';
        
        return options.map(function(opt) {
            if (typeof opt === 'object') {
                if (opt.label && opt.value && opt.label !== opt.value) {
                    return opt.label + '|' + opt.value;
                }
                return opt.label || opt.value || '';
            }
            return opt;
        }).join('\n');
    }
    
    // Function to fix options display when field settings are opened
    function fixOptionsDisplay() {
        // Process all option fields when field settings are opened
        $('.rgcc-field-settings').each(function() {
            var fieldId = $(this).data('field-id');
            if (!fieldId) return;
            
            console.log('Options Fix: Processing opened field settings for:', fieldId);
            
            // Get the options textarea within this field settings panel
            var optionsTextarea = $(this).find('textarea[name^="fields["][name$="][options]"]');
            if (optionsTextarea.length && !optionsTextarea.val().trim()) {
                console.log('Options Fix: Found empty options textarea for field:', fieldId);
                
                // Look for hidden field with JSON data
                var jsonField = $('#field-' + fieldId + '-data');
                if (jsonField.length) {
                    try {
                        var fieldData = JSON.parse(jsonField.val());
                        console.log('Options Fix: Field data found:', fieldData);
                        
                        if (fieldData.options && Array.isArray(fieldData.options)) {
                            var optionsText = formatOptionsToText(fieldData.options);
                            
                            // Update the textarea with options
                            optionsTextarea.val(optionsText);
                            console.log('Options Fix: Updated options textarea for field ' + fieldId + ' with:', optionsText);
                        }
                    } catch(e) {
                        console.error('Options Fix: Error parsing field data:', e);
                    }
                }
            }
        });
    }
    
    // Run fix immediately after page load
    setTimeout(function() {
        // Process fields that already exist in the form
        $('.rgcc-field').each(function() {
            var fieldId = $(this).attr('id');
            if (!fieldId) return;
            
            fieldId = fieldId.replace('field-', '');
            var fieldType = $(this).data('field-type');
            
            if (fieldType === 'dropdown' || fieldType === 'radio' || fieldType === 'checkbox') {
                console.log('Options Fix: Found field:', fieldId, 'of type:', fieldType);
                
                // Create a hidden data field if it doesn't exist
                if ($('#field-' + fieldId + '-data').length === 0) {
                    // Try to get options from the field's data attribute
                    var fieldOptions = $(this).data('options');
                    if (fieldOptions) {
                        $('body').append('<input type="hidden" id="field-' + fieldId + '-data" value=\'' + 
                            JSON.stringify({options: fieldOptions}) + '\'>');
                        console.log('Options Fix: Created hidden data field for:', fieldId);
                    }
                }
            }
        });
    }, 1000);
    
    // Handle the field settings being opened
    $(document).on('click', '.rgcc-field', function() {
        setTimeout(fixOptionsDisplay, 500);
    });
    
    // Also handle when the field settings form is shown via edit button
    $(document).on('click', '.rgcc-edit-field', function() {
        setTimeout(fixOptionsDisplay, 500);
    });
}); 