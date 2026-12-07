/**
 * Cost Calculator Frontend JS
 */
(function($) {
    'use strict';
    
    // Execute when document is ready
    $(document).ready(function() {
        console.log('Cost Calculator PDF script initialized');
        
        // Initialize all calculators
    $('.cost-calculator-container').each(function() {
            initCalculator($(this));
        });
        
        // Direct PDF download handler (global handler)
        $(document).on('click', '#cost-calculator-pdf-download', function(e) {
            e.preventDefault();
            console.log('PDF Download button clicked');
            
            // Check if we're in admin or frontend context
            const isAdminPage = window.location.href.indexOf('wp-admin') > -1 || $('body').hasClass('wp-admin');
            console.log('Is admin page:', isAdminPage);
            
            if (isAdminPage) {
                // In admin, show an appropriate message
                alert('PDF download is only available on the frontend. This button will work for your visitors on the public calculator page.');
                return;
            }
            
            // Find the calculator container
            const $calculator = $(this).closest('.cost-calculator-container');
            if ($calculator.length === 0) {
                console.error('Calculator container not found!');
                alert('Calculator container not found. Please make sure the button is inside a calculator container.');
                return;
            }
            
            // Show the email capture modal
            handlePdfGeneration($calculator);
        });
    });
    
    /**
     * Initialize a calculator
     */
    function initCalculator($calculator) {
        const $form = $calculator.find('form');
        const $reset = $calculator.find('.cost-calculator-reset');
        const $submit = $calculator.find('.cost-calculator-submit');
        
        // Handle form submission
        $form.on('submit', function(e) {
            e.preventDefault();
            calculateResults($calculator);
        });
        
        // Handle reset button
        $reset.on('click', function() {
            resetCalculator($calculator);
        });
        
        // Initialize range sliders
        $calculator.find('input[type="range"]').each(function() {
            const $range = $(this);
            const $value = $range.siblings('.cost-calculator-range-value');
            
            // Set initial value
            $value.text($range.val());
            
            // Update value when range changes
            $range.on('input', function() {
                $value.text($range.val());
            });
        });
    }
    
    /**
     * Reset calculator to initial state
     */
    function resetCalculator($calculator) {
        const $form = $calculator.find('form');
        const $results = $calculator.find('.cost-calculator-results');
        
        // Reset form
        $form[0].reset();
        
        // Reset range slider display values
        $calculator.find('input[type="range"]').each(function() {
            const $range = $(this);
            const $value = $range.siblings('.cost-calculator-range-value');
            $value.text($range.val());
        });
        
        // Hide results
        $results.slideUp();
    }
    
    /**
     * Calculate results and update display
     */
    function calculateResults($calculator) {
        const $form = $calculator.find('form');
        const $results = $calculator.find('.cost-calculator-results');
        const $total = $calculator.find('.cost-calculator-total-value');
        
        // Show results container
        $results.slideDown();
        
        // Get all field values
        const values = {};
        $form.find('input, select, textarea').each(function() {
            const $field = $(this);
            const name = $field.attr('name');
            
            // Skip submit buttons and hidden fields
            if (!name || name === 'submit' || $field.is(':hidden')) {
                return;
            }
            
            let value = $field.val();
            
            // Handle checkboxes and radio buttons
            if ($field.attr('type') === 'checkbox' || $field.attr('type') === 'radio') {
                if (!$field.is(':checked')) {
                    return;
                }
            }
            
            // Convert to number if possible
            if (!isNaN(value)) {
                value = parseFloat(value);
            }
            
            values[name] = value;
        });
        
        // For now, we'll just set a sample total
        const total = calculateTotal(values);
        $total.text(formatCurrency(total));
    }
    
    /**
     * Calculate total based on values
     */
    function calculateTotal(values) {
        // This is a placeholder for actual calculation logic
        // In a real calculator, this would calculate based on formulas
        let total = 0;
        
        // Add up all numeric values
        for (const key in values) {
            if (typeof values[key] === 'number') {
                total += values[key];
            }
        }
        
        return total;
    }
    
    /**
     * Comprehensive PDF generation handler - handles the entire process
     */
    function handlePdfGeneration($calculator) {
        console.log('Starting PDF generation process');
        
        // Safety check - ensure calculator container exists
        if (!$calculator || $calculator.length === 0) {
            console.error('Invalid calculator container provided to handlePdfGeneration');
            alert('Error: Could not identify the calculator to generate a PDF. Please try again.');
            return;
        }
        
        // Remove any existing modal first
        $('#rgcc-email-modal').remove();
        
        // Safely extract calculator title
        let calculatorTitle = 'Cost Calculator';
        try {
            const $titleElement = $calculator.find('.cost-calculator-title');
            if ($titleElement.length > 0) {
                calculatorTitle = $titleElement.text().trim();
            }
        } catch (e) {
            console.error('Error getting calculator title:', e);
        }
        
        // Create the email capture modal
        const $modal = $(`
            <div id="rgcc-email-modal" class="rgcc-modal">
                <div class="rgcc-modal-content">
                    <span class="rgcc-modal-close">&times;</span>
                    <h3>${calculatorTitle} - Download PDF</h3>
                    <p>Enter your email to receive a copy of the PDF:</p>
                    <div class="rgcc-form-group">
                        <input type="email" id="rgcc-email-input" class="rgcc-email-input" placeholder="Your Email Address" required>
                    </div>
                    <div class="rgcc-checkbox-group">
                        <label>
                            <input type="checkbox" id="rgcc-download-checkbox" checked> 
                            Also download the PDF to my device
                        </label>
                    </div>
                    <div class="rgcc-modal-actions">
                        <button type="button" class="rgcc-modal-cancel">Cancel</button>
                        <button type="button" class="rgcc-modal-submit">Send PDF</button>
                    </div>
                </div>
            </div>
        `);
        
        // Add modal to the page
        $('body').append($modal);
        
        // Add modal close handlers
        $modal.find('.rgcc-modal-close, .rgcc-modal-cancel').on('click', function() {
            $modal.fadeOut(300, function() {
                $modal.remove();
            });
        });
        
        // Add submit handler
        $modal.find('.rgcc-modal-submit').on('click', function() {
            const email = $('#rgcc-email-input').val();
            const shouldDownload = $('#rgcc-download-checkbox').is(':checked');
            
            // Validate email
            if (!validateEmail(email)) {
                alert('Please enter a valid email address');
                return;
            }
            
            // Show processing message
            $(this).text('Processing...').prop('disabled', true);
            
            try {
                // Generate PDF document
                const pdfDoc = generatePdfDocument($calculator);
                
                // Handle email sending and/or downloading
                if (shouldDownload) {
                    // Save PDF locally
                    pdfDoc.save(calculatorTitle.replace(/\s+/g, '-').toLowerCase() + '-' + new Date().toISOString().slice(0, 10) + '.pdf');
                }
                
                // Send via email
                sendPdfToEmail(pdfDoc.output('blob'), email, calculatorTitle);
                
                // Close modal after a delay
                setTimeout(function() {
                    $modal.fadeOut(300, function() {
                        $modal.remove();
                    });
                }, 2000);
            } catch (e) {
                console.error('Error generating PDF:', e);
                alert('Error generating PDF. Please try again.');
                $(this).text('Send PDF').prop('disabled', false);
            }
        });
        
        // Add modal styles if not already added
        if ($('#rgcc-modal-styles').length === 0) {
            $('<style id="rgcc-modal-styles">')
                .prop('type', 'text/css')
                .html(`
                    .rgcc-modal {
                        display: none;
                        position: fixed;
                        z-index: 9999;
                        left: 0;
                        top: 0;
                        width: 100%;
                        height: 100%;
                        background-color: rgba(0,0,0,0.4);
                    }
                    .rgcc-modal-content {
                        position: relative;
                        background-color: #fff;
                        margin: 10% auto;
                        padding: 25px;
                        border-radius: 8px;
                        box-shadow: 0 4px 20px rgba(0,0,0,0.2);
                        width: 90%;
                        max-width: 500px;
                        animation: modalSlideIn 0.3s ease;
                    }
                    @keyframes modalSlideIn {
                        0% { transform: translateY(-30px); opacity: 0; }
                        100% { transform: translateY(0); opacity: 1; }
                    }
                    .rgcc-modal-close {
                        position: absolute;
                        top: 15px;
                        right: 15px;
                        font-size: 24px;
                        font-weight: bold;
                        color: #888;
                        cursor: pointer;
                        transition: color 0.2s ease;
                    }
                    .rgcc-modal-close:hover {
                        color: #555;
                    }
                    .rgcc-form-group {
                        margin-bottom: 15px;
                    }
                    .rgcc-email-input {
                        width: 100%;
                        padding: 12px;
                        border: 1px solid #ddd;
                        border-radius: 4px;
                        font-size: 16px;
                        transition: border-color 0.2s ease, box-shadow 0.2s ease;
                    }
                    .rgcc-email-input:focus {
                        border-color: #4CAF50;
                        box-shadow: 0 0 0 2px rgba(76, 175, 80, 0.2);
                        outline: none;
                    }
                    .rgcc-modal-actions {
                        display: flex;
                        justify-content: flex-end;
                        margin-top: 20px;
                        gap: 10px;
                    }
                    .rgcc-modal-cancel {
                        background-color: #f1f1f1;
                        color: #666;
                        border: none;
                        padding: 10px 20px;
                        border-radius: 4px;
                        cursor: pointer;
                        transition: background-color 0.2s ease;
                    }
                    .rgcc-modal-cancel:hover {
                        background-color: #e5e5e5;
                    }
                    .rgcc-modal-submit {
                        background-color: #4CAF50;
                        color: white;
                        border: none;
                        padding: 10px 20px;
                        border-radius: 4px;
                        cursor: pointer;
                        transition: background-color 0.2s ease;
                    }
                    .rgcc-modal-submit:hover {
                        background-color: #45a049;
                    }
                    .rgcc-checkbox-group {
                        margin: 15px 0;
                    }
                `)
                .appendTo('head');
        }
        
        // Show the modal
        $modal.fadeIn(300);
        
        // Focus the email input
        setTimeout(function() {
            $('#rgcc-email-input').focus();
        }, 300);
    }
    
    /**
     * Generate the PDF document
     */
    function generatePdfDocument($calculator) {
        // Default values in case of errors
        let calculatorName = 'Cost Calculator';
        const formFields = [];
        const results = [];
        
        try {
            // Get calculator name
            const $titleElement = $calculator.find('.cost-calculator-title');
            if ($titleElement.length > 0) {
                calculatorName = $titleElement.text().trim();
            }
            
            // Get form field values safely
            $calculator.find('.cost-calculator-field').each(function() {
                try {
                    const $field = $(this);
                    const label = $field.find('label').text().replace('*', '').trim() || 'Field';
                    let value = '';
                    
                    // Get field value based on type
                    if ($field.find('input[type="text"], input[type="number"], input[type="email"]').length) {
                        value = $field.find('input').val() || '';
                    } else if ($field.find('select').length) {
                        value = $field.find('select option:selected').text() || '';
                    } else if ($field.find('input[type="radio"]').length) {
                        const $checked = $field.find('input[type="radio"]:checked');
                        if ($checked.length > 0) {
                            value = $checked.next('label').text() || '';
                        }
                    } else if ($field.find('input[type="checkbox"]').length) {
                        const checkedValues = [];
                        $field.find('input[type="checkbox"]:checked').each(function() {
                            checkedValues.push($(this).next('label').text() || '');
                        });
                        value = checkedValues.join(', ');
                    } else if ($field.find('input[type="range"]').length) {
                        value = $field.find('.cost-calculator-range-value').text() || '';
                    }
                    
                    formFields.push([label, value]);
                } catch (e) {
                    console.error('Error processing field:', e);
                }
            });
            
            // Get results safely
            try {
                const $totalLabel = $calculator.find('.cost-calculator-total-label');
                const $totalValue = $calculator.find('.cost-calculator-total-value');
                
                const totalLabel = $totalLabel.length > 0 ? $totalLabel.text().trim() : 'Total';
                const totalValue = $totalValue.length > 0 ? $totalValue.text().trim() : '$0.00';
                
                results.push([totalLabel, totalValue]);
            } catch (e) {
                console.error('Error getting total values:', e);
                results.push(['Total', '$0.00']);
            }
        } catch (e) {
            console.error('Error preparing PDF data:', e);
            // Add default field in case of error
            formFields.push(['Error', 'Could not retrieve calculator data']);
            results.push(['Total', '$0.00']);
        }
        
        try {
            // Generate PDF
            const { jsPDF } = window.jspdf;
            if (!jsPDF) {
                throw new Error('jsPDF library not found. Please reload the page and try again.');
            }
            
            const doc = new jsPDF();
            
            // Add title
            doc.setFontSize(20);
            doc.text(calculatorName, 15, 20);
            
            // Add date
            doc.setFontSize(10);
            doc.text('Generated on: ' + new Date().toLocaleString(), 15, 30);
            
            // Add form fields table
            doc.setFontSize(12);
            doc.text('Your Inputs', 15, 40);
            
            doc.autoTable({
                startY: 45,
                head: [['Field', 'Value']],
                body: formFields,
                theme: 'grid',
                headStyles: { fillColor: [66, 133, 244] }
            });
            
            // Add results table
            const resultsY = doc.autoTable.previous.finalY + 15;
            doc.setFontSize(12);
            doc.text('Results', 15, resultsY);
            
            doc.autoTable({
                startY: resultsY + 5,
                body: results,
                theme: 'grid',
                headStyles: { fillColor: [66, 133, 244] }
            });
            
            // Add footer
            const pageCount = doc.internal.getNumberOfPages();
            for (let i = 1; i <= pageCount; i++) {
                doc.setPage(i);
                doc.setFontSize(10);
                doc.text('Page ' + i + ' of ' + pageCount, doc.internal.pageSize.width / 2, doc.internal.pageSize.height - 10, { align: 'center' });
            }
            
            return doc;
        } catch (e) {
            console.error('Error generating PDF document:', e);
            throw e; // Re-throw to be caught by caller
        }
    }
    
    /**
     * Send PDF to email via AJAX
     */
    function sendPdfToEmail(pdfBlob, email, calculatorName) {
        // Create FormData for AJAX
        const formData = new FormData();
        formData.append('action', 'rgcc_send_pdf');
        formData.append('email', email);
        formData.append('calculator_name', calculatorName);
        formData.append('pdf', pdfBlob, calculatorName.replace(/\s+/g, '-').toLowerCase() + '.pdf');
        formData.append('nonce', rgccData.nonce);
        
        // Send AJAX request
        $.ajax({
            url: rgccData.ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    showNotification('success', 'PDF sent to ' + email);
                } else {
                    showNotification('error', response.data.message || 'Error sending PDF');
                }
            },
            error: function() {
                showNotification('error', 'Server error. Please try again.');
            }
        });
    }
    
    /**
     * Validate email address
     */
    function validateEmail(email) {
        const re = /^(([^<>()\[\]\\.,;:\s@"]+(\.[^<>()\[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
        return re.test(String(email).toLowerCase());
    }
    
    /**
     * Show notification
     */
    function showNotification(type, message) {
        // Create notification element
        const $notification = $('<div class="rgcc-notification rgcc-notification-' + type + '">' + message + '</div>');
        
        // Style the notification
        $notification.css({
            position: 'fixed',
            top: '20px',
            right: '20px',
            backgroundColor: type === 'success' ? '#4CAF50' : '#F44336',
            color: 'white',
            padding: '12px 20px',
            borderRadius: '4px',
            boxShadow: '0 2px 8px rgba(0,0,0,0.2)',
            zIndex: 9999,
            opacity: 0,
            transform: 'translateY(-20px)'
        });
        
        // Add to body
        $('body').append($notification);
        
        // Animate in
        $notification.animate({
            opacity: 1,
            transform: 'translateY(0)'
        }, 300);
        
        // Remove after delay
        setTimeout(function() {
            $notification.animate({
                opacity: 0,
                transform: 'translateY(-20px)'
            }, 300, function() {
                $(this).remove();
            });
        }, 5000);
    }
    
    /**
     * Format number as currency
     */
    function formatCurrency(value) {
        return '$' + value.toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
    }
    
})(jQuery);  // Pass jQuery to the function to ensure $ refers to jQuery