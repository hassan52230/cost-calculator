/**
 * Hide Formula Customizations
 * Adds the ability to hide formulas in preview while keeping calculation functionality
 */
jQuery(document).ready(function($) {
    console.log('Hide Formula Customizations loaded');
    
    // Add toggle switch to existing formulas
    // function addToggleSwitchesToExistingFormulas() {
    //     $('.rgcc-formula-item').each(function(index) {
    //         var $formulaHeader = $(this).find('.rgcc-formula-item-header');
    //         var $actions = $formulaHeader.find('.rgcc-formula-actions');
            
    //         // If there's no toggle switch yet, add it
    //         if ($actions.find('.rgcc-toggle-container').length === 0) {
    //             // Create toggle container
    //             var $toggleContainer = $('<div class="rgcc-toggle-container" title="Hide in preview"></div>');
    //             var uniqueId = 'formula_hidden_' + index + '_' + Math.floor(Math.random() * 1000);
                
    //             // Create toggle elements
    //             $toggleContainer.append('<input type="checkbox" class="rgcc-hide-formula-toggle" id="' + uniqueId + '">');
    //             $toggleContainer.append('<label for="' + uniqueId + '"></label>');
    //             $toggleContainer.append('<input type="hidden" class="rgcc-hidden-state" name="formula_hidden_state[]" value="0">');
                
    //             // Add event handler
    //             $toggleContainer.find('.rgcc-hide-formula-toggle').on('change', function() {
    //                 var $hidden = $(this).siblings('.rgcc-hidden-state');
    //                 $hidden.val($(this).prop('checked') ? '1' : '0');
    //             });
                
    //             // Insert at the beginning of the actions div
    //             $actions.prepend($toggleContainer);
    //         }
    //     });
    // }
    
    // Override the formula creation function
    var originalAddFormulaHandler = null;
    
    // Try to find and override the add formula button handler
    setTimeout(function() {
        // First add toggle switches to existing formulas
        addToggleSwitchesToExistingFormulas();
        
        // Modify the add formula button click handler
        $('.rgcc-add-formula-btn').off('click').on('click', function() {
            var $container = $('.rgcc-formulas-container');
            var formulaCount = $container.children().length + 1;
            
            var $newFormula = $('<div class="rgcc-formula-item"></div>');
            $newFormula.append(
                '<div class="rgcc-formula-item-header">' +
                '<input type="text" class="rgcc-formula-name-input" value="Formula ' + formulaCount + '" />' +
                '<div style="color: rgb(25, 123, 255); border: 2px solid rgb(25, 123, 255); border-radius: 20px; background-color: white; padding: 10px; font-weight: bold;">{formula_'+formulaCount+'}</div>' +
                '<div class="rgcc-formula-actions">' +
                '<button type="button" class="rgcc-formula-settings" title="Formula Settings"><i class="fas fa-cog"></i></button>' +
                '<button type="button" class="rgcc-delete-formula" title="Delete Formula"><i class="fas fa-trash"></i></button>' +
                '</div>' +
                '</div>' +
                '<div class="rgcc-formula-expression">' +
                '<input type="text" name="formula_expression[]" class="widefat" placeholder="Build your formula here...">' +
                '</div>' +
                '<div class="rgcc-formula-settings-panel" style="display: none;">' +
                '<div class="rgcc-setting-row">' +
                '<label>Unit Symbol</label>' +
                '<input type="text" name="formula_unit_symbol[]" class="widefat" value="$">' +
                '</div>' +
                '<div class="rgcc-setting-row">' +
                '<label>Position</label>' +
                '<select name="formula_symbol_position[]" class="widefat">' +
                '<option value="left">Left with space</option>' +
                '<option value="left-no-space">Left</option>' +
                '<option value="right">Right with space</option>' +
                '<option value="right-no-space">Right</option>' +
                '</select>' +
                '</div>' +
                '<div class="rgcc-setting-row">' +
                '<label>Thousands separator</label>' +
                '<select name="formula_thousands_separator[]" class="widefat">' +
                '<option value="comma">Comma</option>' +
                '<option value="dot">Dot</option>' +
                '<option value="space">Space</option>' +
                '<option value="none">None</option>' +
                '</select>' +
                '</div>' +
                '<div class="rgcc-setting-row">' +
                '<label>Decimal separator</label>' +
                '<select name="formula_decimal_separator[]" class="widefat">' +
                '<option value="dot">Dot</option>' +
                '<option value="comma">Comma</option>' +
                '</select>' +
                '</div>' +
                '<div class="rgcc-setting-row">' +
                '<label>Number of decimals</label>' +
                '<input type="number" name="formula_decimals[]" class="small-text" value="2" min="0" max="10">' +
                '</div>' +
                '</div>'
            );
            
            $container.append($newFormula);
            
            // Initialize toggle functionality
            $newFormula.find('.rgcc-hide-formula-toggle').on('change', function() {
                const $hidden = $(this).siblings('.rgcc-hidden-state');
                $hidden.val($(this).prop('checked') ? '1' : '0');
            });
            
            // Make formula input droppable if that functionality exists
            if ($.fn.droppable) {
                $newFormula.find('input[name="formula_expression[]"]').droppable({
                    accept: '.rgcc-field-item, .rgcc-operator-item, .rgcc-function-item',
                    drop: function(event, ui) {
                        var $input = $(this);
                        var currentValue = $input.val();
                        var element = '';
                        
                        if (ui.draggable.hasClass('rgcc-field-item')) {
                            element = '{' + ui.draggable.data('field-id') + '}';
                        } else if (ui.draggable.hasClass('rgcc-operator-item')) {
                            element = ' ' + ui.draggable.data('operator') + ' ';
                        } else if (ui.draggable.hasClass('rgcc-function-item')) {
                            element = ui.draggable.data('function');
                        }
                        
                        $input.val(currentValue + element);
                        $input.trigger('change');
                    }
                });
            }
        });
        
    }, 1000);
    
    // Monitor for dynamic formula items being added
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.type === 'childList' && mutation.addedNodes.length > 0) {
                // Check if any formula items were added
                for (let i = 0; i < mutation.addedNodes.length; i++) {
                    const node = mutation.addedNodes[i];
                    if (node.nodeType === 1 && $(node).hasClass('rgcc-formula-item')) {
                        const $actions = $(node).find('.rgcc-formula-actions');
                        if ($actions.length > 0 && $actions.find('.rgcc-toggle-container').length === 0) {
                            // Add toggle switch
                            setTimeout(function() {
                                addToggleSwitchesToExistingFormulas();
                            }, 100);
                        }
                    }
                }
            }
        });
    });
    
    // Start observing the formula container
    const formulaContainer = document.querySelector('.rgcc-formulas-container');
    if (formulaContainer) {
        observer.observe(formulaContainer, { childList: true, subtree: true });
    }
    
    // Override the updateFormulaResult method in window.formulaCondition if it exists
    const originalUpdateFormulaResult = window.formulaCondition?.updateFormulaResult;
    if (originalUpdateFormulaResult) {
        window.formulaCondition.updateFormulaResult = function(formulaName, result) {
            // Format the result as currency with proper handling for various scenarios
            const numericResult = parseFloat(result);
            const formattedResult = !isNaN(numericResult) 
                ? '$' + numericResult.toFixed(2) 
                : '$0.00';
            
            console.log(`📊 Displaying result for '${formulaName}': ${formattedResult}`);
            
            // Find or create the formula result element in the preview
            const formulaId = formulaName.replace(/\s+/g, '-').toLowerCase();
            let $resultElement = $(`.rgcc-formula-result[data-formula-id="${formulaId}"]`);
            
            // Check if this formula should be hidden in preview
            const $formula = $(`.rgcc-formula-item input[value="${formulaName}"]`).closest('.rgcc-formula-item');
            const isHidden = $formula.find('.rgcc-hide-formula-toggle').prop('checked');
            
            // Store the result in window.formulaTools.formulaResults for formula references
            if (window.formulaTools && typeof window.formulaTools.formulaResults === 'object') {
                // Extract the formula number if this is a numbered formula (e.g., "Formula 1" -> "formula_1")
                const formulaNumMatch = formulaName.match(/Formula\s+(\d+)/i);
                if (formulaNumMatch && formulaNumMatch[1]) {
                    const formulaNum = formulaNumMatch[1];
                    const formulaRefId = 'formula_' + formulaNum;
                    console.log(`Storing formula result for reference: ${formulaRefId} = ${numericResult}`);
                    window.formulaTools.formulaResults[formulaRefId] = numericResult;
                }
                
                // Also store by normalized name for cases where formulas might have different naming
                const normalizedFormula = 'formula_' + formulaName.toLowerCase().replace(/[^a-z0-9]/g, '_');
                window.formulaTools.formulaResults[normalizedFormula] = numericResult;
            } else {
                console.warn('window.formulaTools.formulaResults not available for storing formula results');
            }
            
            // Skip creating/updating visual element if formula is hidden in preview
            if (isHidden) {
                console.log(`Formula '${formulaName}' is hidden in preview`);
                return numericResult;
            }
            
            // Continue with the original function's behavior for visible formulas
            if (originalUpdateFormulaResult) {
                return originalUpdateFormulaResult.call(window.formulaCondition, formulaName, result);
            }
            
            return numericResult;
        };
    }
}); 