{"code":"rate-limited","message":"You have hit the rate limit. Please <a class=\"__boltUpgradePlan__\">Upgrade</a> to keep chatting, or you can continue coding for free in the editor.","providerLimitHit":false,"isRetryable":true}

// Field Settings Modal Functionality
let currentEditingField = null;

// Handle edit button click
$(document).on('click', '.cost-calculator-field-edit', function() {
    const fieldItem = $(this).closest('.cost-calculator-field-item');
    currentEditingField = fieldItem;
    
    // Get field data
    const fieldType = fieldItem.data('type');
    const fieldId = fieldItem.data('id');
    const fieldData = fieldItem.data('settings') || {};
    
    // Populate modal with field data
    $('#edit-field-name').val(fieldData.name || '');
    $('#edit-field-description').val(fieldData.description || '');
    
    // Hide all type-specific settings
    $('.field-settings-dropdown, .field-settings-number').hide();
    
    // Show settings specific to this field type
    $(`.field-settings-${fieldType}`).show();
    
    // Populate type-specific settings
    switch(fieldType) {
        case 'dropdown':
            populateDropdownSettings(fieldData);
            break;
        case 'number':
            populateNumberSettings(fieldData);
            break;
        // Add cases for other field types
    }
    
    // Show modal
    $('#field-settings-modal').fadeIn(300);
});

// Handle modal close
$('.cost-calculator-modal-close, .cancel-field-settings').on('click', function() {
    $('#field-settings-modal').fadeOut(300);
    currentEditingField = null;
});

// Handle settings save
$('.save-field-settings').on('click', function() {
    if (!currentEditingField) return;
    
    // Collect field settings
    const settings = {
        name: $('#edit-field-name').val(),
        description: $('#edit-field-description').val()
    };
    
    // Collect type-specific settings
    const fieldType = currentEditingField.data('type');
    switch(fieldType) {
        case 'dropdown':
            settings.options = collectDropdownOptions();
            settings.default = $('#edit-field-default').val();
            break;
        case 'number':
            settings.min = $('#edit-field-min').val();
            settings.max = $('#edit-field-max').val();
            settings.step = $('#edit-field-step').val();
            break;
        // Add cases for other field types
    }
    
    // Update field data
    currentEditingField.data('settings', settings);
    currentEditingField.find('.cost-calculator-field-title').text(settings.name);
    
    // Close modal
    $('#field-settings-modal').fadeOut(300);
    currentEditingField = null;
    
    // Update formula if needed
    updateFormulaFieldNames();
});

// Dropdown specific functions
function populateDropdownOptions(options = []) {
    const container = $('#dropdown-options').empty();
    const defaultSelect = $('#edit-field-default').empty();
    
    defaultSelect.append('<option value="">-- Select Default --</option>');
    
    options.forEach((option, index) => {
        addDropdownOption(container, option);
        defaultSelect.append(`<option value="${option.value}">${option.label}</option>`);
    });
}

function addDropdownOption(container, option = {}) {
    const optionRow = $(`
        <div class="cost-calculator-option">
            <input type="text" class="option-label" value="${option.label || ''}" placeholder="Option Label">
            <input type="text" class="option-value" value="${option.value || ''}" placeholder="Option Value">
            <span class="remove-option dashicons dashicons-trash"></span>
        </div>
    `);
    container.append(optionRow);
}

$('.add-option').on('click', function() {
    addDropdownOption($('#dropdown-options'));
});

$(document).on('click', '.remove-option', function() {
    $(this).closest('.cost-calculator-option').remove();
});

// Number field specific functions
function populateNumberSettings(settings = {}) {
    $('#edit-field-min').val(settings.min || '');
    $('#edit-field-max').val(settings.max || '');
    $('#edit-field-step').val(settings.step || '1');
}

function collectDropdownOptions() {
    const options = [];
    $('#dropdown-options .cost-calculator-option').each(function() {
        options.push({
            label: $(this).find('.option-label').val(),
            value: $(this).find('.option-value').val()
        });
    });
    return options;
}

// Check if we have any syntax errors in existing code
;(function($) {
    'use strict';
    
    // Handle delete calculator button
    $('.cost-calculator-delete').on('click', function(e) {
        e.preventDefault();
        
        if (!confirm('Are you sure you want to delete this calculator? This action cannot be undone.')) {
            return;
        }
        
        var $button = $(this);
        var calculatorId = $button.data('id');
        var $row = $button.closest('tr');
        
        $button.prop('disabled', true).text('Deleting...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'rgcc_delete_calculator',
                calculator_id: calculatorId,
                nonce: rgccAdminData.nonce
            },
            success: function(response) {
                if (response.success) {
                    // Remove row with animation
                    $row.fadeOut(300, function() {
                        $(this).remove();
                        
                        // If no more calculators, refresh the page to show empty state
                        if ($('.cost-calculator-table tbody tr').length === 0) {
                            location.reload();
                        }
                    });
                    
                    // Show success message
                    showNotice('success', 'Calculator deleted successfully.');
                } else {
                    // Show error message
                    showNotice('error', response.data.message || 'Error deleting calculator.');
                    $button.prop('disabled', false).html('<span class="dashicons dashicons-trash"></span> Delete');
                }
            },
            error: function() {
                // Show error message
                showNotice('error', 'Server error. Please try again.');
                $button.prop('disabled', false).html('<span class="dashicons dashicons-trash"></span> Delete');
            }
        });
    });
    
    // Copy shortcode button
    $('.cost-calculator-copy-shortcode').on('click', function() {
        var $button = $(this);
        var shortcode = $button.data('clipboard-text');
        var $temp = $('<input>');
        
        $('body').append($temp);
        $temp.val(shortcode).select();
        document.execCommand('copy');
        $temp.remove();
        
        var $originalHtml = $button.html();
        $button.html('<span class="dashicons dashicons-yes"></span>');
        
        setTimeout(function() {
            $button.html($originalHtml);
        }, 1000);
    });
    
    // Helper function to show WordPress-style notices
    function showNotice(type, message) {
        var $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
        var $heading = $('.wp-heading-inline').first();
        
        // Remove any existing notices
        $('.notice').remove();
        
        // Add the notice after the heading
        $notice.insertAfter($heading);
        
        // Make the notice dismissible
        $notice.append('<button type="button" class="notice-dismiss"><span class="screen-reader-text">Dismiss this notice.</span></button>');
        
        // Handle the dismiss button
        $notice.find('.notice-dismiss').on('click', function() {
            $(this).closest('.notice').fadeOut(300, function() {
                $(this).remove();
            });
        });
    }
})(jQuery);