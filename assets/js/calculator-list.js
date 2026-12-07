(function($) {
    'use strict';
    
    $(document).ready(function() {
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
    });
    
})(jQuery); 