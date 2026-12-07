/**
 * Field ID Diagnostic Tool
 * This script helps troubleshoot issues with field IDs in the calculator admin
 */
jQuery(document).ready(function($) {
    // Add a debug button to the admin interface
    setTimeout(function() {
        $('.rgcc-tab[data-tab="formulas"] .rgcc-tab-title').after(
            '<button type="button" id="diagnose-field-ids" class="button button-secondary" style="margin-bottom: 10px;">' +
            '<span class="dashicons dashicons-search" style="margin-top: 3px;"></span> ' +
            'Diagnose Field IDs</button>'
        );
        
        console.log("Field ID diagnostic tool initialized");
    }, 1000);
    
    // Handle debug button click
    $(document).on('click', '#diagnose-field-ids', function() {
        console.clear();
        console.log('FIELD ID DIAGNOSTIC RUNNING...');
        
        var fields = $('.rgcc-fields-container .rgcc-field');
        console.log("Found " + fields.length + " fields in the calculator");
        
        fields.each(function() {
            var $field = $(this);
            var fieldId = $field.attr('id');
            var fieldType = $field.data('type');
            var fieldLabel = $field.find('.rgcc-field-label').text();
            var fieldNumber = $field.data('field-number');
            var fieldSettings = $field.find('.rgcc-field-settings').val();
            
            console.log("Field: \"" + fieldLabel + "\"");
            console.log("  ID: " + fieldId);
            console.log("  Type: " + fieldType);
            console.log("  Number: " + fieldNumber);
            
            // Parse and check settings
            try {
                var settings = JSON.parse(fieldSettings);
                console.log("  Parsed settings:", settings);
                
                if (settings.label && settings.label !== fieldLabel) {
                    console.warn("  Label mismatch! Label in settings \"" + settings.label + "\" differs from displayed label \"" + fieldLabel + "\"");
                }
            } catch(e) {
                console.error("  Could not parse settings: " + e.message);
            }
            
            console.log('-----------------------------------');
        });
        
        // Check formula fields
        var formulaFields = $('#available-calculator-fields .rgcc-field-item');
        console.log("\nFOUND " + formulaFields.length + " FIELDS IN FORMULA LIST:");
        
        formulaFields.each(function() {
            var $field = $(this);
            var fieldId = $field.data('field-id');
            var fieldLabel = $field.find('.rgcc-field-label').text();
            
            console.log("Formula Field: \"" + fieldLabel + "\" - ID: " + fieldId);
            
            // Check if this field ID exists in the calculator
            var calculatorField = $('.rgcc-fields-container .rgcc-field#' + fieldId);
            if (calculatorField.length === 0) {
                console.warn("  WARNING: Formula field \"" + fieldLabel + "\" with ID \"" + fieldId + "\" does not match any field in the calculator!");
            }
        });
        
        // Check if populateCalculatorFields function exists and analyze it
        if (typeof window.populateCalculatorFields === 'function') {
            console.log("\nAnalyzing populateCalculatorFields function:");
            try {
                var fnString = window.populateCalculatorFields.toString();
                console.log(fnString);
            } catch(e) {
                console.error("Could not analyze populateCalculatorFields: " + e);
            }
        } else {
            console.warn("populateCalculatorFields function not found in global scope");
        }
        
        return false;
    });
}); 