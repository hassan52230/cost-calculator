/**
 * Formula Conditions Handler
 * Handles if/else conditions in calculator formulas
 */
jQuery(document).ready(function($) {
    
    // Helper class for formula conditions
    class FormulaCondition {
        constructor() {
            console.log('Creating new CalculatorFormulaConditions instance');
            
            // Call init to setup everything
            this.init();
        }
        
        setupEventListeners() {
            // Listen for function items being clicked
            $(document).on('click', '.rgcc-function-item', function() {
                const functionType = $(this).data('function');
                if (this.isConditionalFunction(functionType)) {
                    console.log(`Conditional function ${functionType} selected`);
                    
                    // Find the active formula expression
                    const $activeFormulaInput = $('.rgcc-formula-expression input:focus');
                    if ($activeFormulaInput.length) {
                        this.handleConditionalFunction(functionType, $activeFormulaInput);
                    } else {
                        console.log('No active formula input found');
                        alert('Please click in a formula field first before selecting a condition');
                    }
                }
            }.bind(this));
            
            // Setup preview tab to evaluate formulas
            $('.rgcc-formula-tab[data-tab="preview"]').on('click', function() {
                console.log('Preview tab clicked - evaluating formulas with direct evaluation');
                setTimeout(function() {
                    this.evaluateAllFormulas();
                }.bind(this), 500);
            }.bind(this));
            
            // Listen for field changes in the preview to update formulas
            $(document).on('change keyup', '.rgcc-preview-container input, .rgcc-preview-container select', (event) => {
                console.log('Field changed in preview:', event.target);
                // Apply any visibility conditions based on updated values
                this.applyVisibilityConditions();
                
                // Evaluate all formulas with the updated values
                this.evaluateAllFormulas();
            });
            
            // Add specialized listeners for radio buttons and checkboxes
            $(document).on('change', '.rgcc-radio-group input[type="radio"], .rgcc-checkbox-group input[type="checkbox"]', (event) => {
                console.log('Radio/checkbox changed in preview:', event.target);
                
                // Apply any visibility conditions based on updated values
                this.applyVisibilityConditions();
                
                // Evaluate all formulas with the updated values
                setTimeout(() => {
                    this.evaluateAllFormulas();
                }, 10);
            });
            
            // Listen for dropdown changes
            $(document).on('change', '.rgcc-preview-container select', (event) => {
                console.log('Dropdown changed in preview:', event.target);
                
                // Apply any visibility conditions based on updated values
                this.applyVisibilityConditions();
                
                // Evaluate all formulas with the updated values
                setTimeout(() => {
                    this.evaluateAllFormulas();
                }, 10);
            });
        }
        
        isConditionalFunction(functionType) {
            const conditionalFunctions = [
                'if', 'else', 'and', 'or', 'show', 'hide', 
                'equals', 'not_equals', 'greater_than', 'less_than',
                'greater_equals', 'less_equals'
            ];
            
            return conditionalFunctions.includes(functionType);
        }
        
        handleConditionalFunction(functionType, $target) {
            // Add simplified JavaScript-like syntax - use curly braces for field IDs since that's what the UI shows
            let insertValue = '';
            
            switch (functionType) {
                case 'if':
                    insertValue = 'if ({field_id} > value) { result1 } else { result2 }';
                    break;
                case 'else':
                    insertValue = 'else { value }';
                    break;
                case 'and':
                    insertValue = '(condition1 && condition2)';
                    break;
                case 'or':
                    insertValue = '(condition1 || condition2)';
                    break;
                case 'show':
                    insertValue = 'show("fieldID")';
                    break;
                case 'hide':
                    insertValue = 'hide("fieldID")';
                    break;
                case 'equals':
                    insertValue = '{field_id} == value';
                    break;
                case 'not_equals':
                    insertValue = '{field_id} != value';
                    break;
                case 'greater_than':
                    insertValue = '{field_id} > value';
                    break;
                case 'less_than':
                    insertValue = '{field_id} < value';
                    break;
                case 'greater_equals':
                    insertValue = '{field_id} >= value';
                    break;
                case 'less_equals':
                    insertValue = '{field_id} <= value';
                    break;
            }
            
            // Insert the value into the target input at cursor position
            this.insertAtCursor($target, insertValue);
        }
        
        insertAtCursor($input, text) {
            const input = $input.get(0);
            if (input.selectionStart || input.selectionStart === 0) {
                const startPos = input.selectionStart;
                const endPos = input.selectionEnd;
                const scrollTop = input.scrollTop;
                
                input.value = input.value.substring(0, startPos) + text + 
                              input.value.substring(endPos, input.value.length);
                
                input.selectionStart = startPos + text.length;
                input.selectionEnd = startPos + text.length;
                input.scrollTop = scrollTop;
            } else {
                input.value += text;
            }
            
            // Trigger change event
            $input.trigger('change');
        }
        
        evaluateAllFormulas() {
            console.log('Evaluating all formulas...');
            
            // Reset formula results storage
            this.formulaResults = {};
            
            // Create a mapping from formula position to their names
            // This helps maintain the formula_1, formula_2 references even if names change
            const formulaMapping = {};
            
            // First pass: build the formula mapping
            $('.rgcc-formula-item').each(function(index) {
                const position = index + 1;
                const formulaName = $(this).find('.rgcc-formula-name-input').val();
                const formulaId = 'formula_' + position;
                
                // Store mapping both ways for easier lookup
                formulaMapping[formulaId] = formulaName;
                formulaMapping[formulaName] = formulaId;
                
                console.log(`Mapped formula position ${position} to name "${formulaName}" (${formulaId})`);
            });
            
            // Store this mapping for later use
            window.formulaTools.formulaMapping = formulaMapping;
            
            // Now collect and evaluate formulas
            let formulaData = [];
            
            // Clear previous results first
            $('.rgcc-formula-results').html('');
            
            // Make sure any total element is removed
            this.removeTotalElement();
            
            // Initialize or clear the formulaTools.formulaResults object
            if (window.formulaTools) {
                window.formulaTools.formulaResults = {};
                console.log('Initialized formulaTools.formulaResults for storing formula results');
            }
            
            // AGGRESSIVE FORMULA DETECTION
            // APPROACH 1: First scan for dedicated formula items
            $('.rgcc-formula-item').each(function(i) {
                const $formula = $(this);
                const name = $formula.find('.rgcc-formula-name-input').val() || `Formula ${i+1}`;
                
                console.log(`Scanning formula item: ${name}`);
                
                // Find all non-name inputs that could contain formulas
                const $inputs = $formula.find('input[type="text"], textarea, input.widefat').not('.rgcc-formula-name-input');
                
                // Filter inputs to avoid currency symbols and settings
                $inputs.each(function(j) {
                    const value = $(this).val();
                    // Skip currency symbols, empty values, or inputs that are likely unit symbols
                    if (value && value.length > 1 && value !== name && !$(this).attr('name')?.includes('unit_symbol')) {
                        console.log(`Found potential formula in ${name}, input ${j}:`, value);
                        formulaData.push({
                            name: name,
                            expression: value,
                            source: 'formula-item-input'
                        });
                    }
                });
            });
            
            // APPROACH 2: If no formulas found, scan more aggressively
            if (formulaData.length === 0) {
                console.log('No formulas found in formula items, scanning wider...');
                
                // Look for any likely formula inputs or textareas 
                $('input[name*="formula"], textarea[name*="formula"], input[placeholder*="formula"], textarea[placeholder*="formula"]').each(function(i) {
                    const $input = $(this);
                    const value = $input.val();
                    const name = `Formula ${i+1}`;
                    const ref = `Formula ${i+1}`;
                    
                    if (value && value.length > 0) {
                        console.log(`Found potential formula in generic input ${i}:`, value);
                        formulaData.push({
                            name: name,
                            expression: value,
                            source: 'generic-input',
                            ref: ref,
                        });
                    }
                });
            }
            
            // APPROACH 3: If still no formulas, check for table rows
            if (formulaData.length === 0) {
                console.log('No formulas found in inputs, checking table rows...');
                
                // Look for table rows that might contain formulas
                $('table tr').each(function(i) {
                    const $row = $(this);
                    const $cells = $row.find('td');
                    
                    if ($cells.length >= 2) {
                        const name = $cells.eq(0).text().trim();
                        let expression = '';
                        
                        // Check for inputs in second cell
                        const $input = $cells.eq(1).find('input, textarea');
                        if ($input.length) {
                            expression = $input.val();
                        } else {
                            expression = $cells.eq(1).text().trim();
                        }
                        
                        if (name && expression && expression.length > 0 && expression !== name) {
                            console.log(`Found potential formula in table row ${i}:`, { name, expression });
                            formulaData.push({
                                name: name,
                                expression: expression,
                                source: 'table-row',
                                ref: 'formula_'+i,
                            });
                        }
                    }
                });
            }
            
            // APPROACH 4: Last resort - if STILL no formulas, create fake test formula
            // if (formulaData.length === 0) {
            //     console.warn('No formulas found anywhere! Creating a test formula...');
            //     formulaData.push({
            //         name: 'Test Formula',
            //         expression: 'if (10 > 5) { 100 } else { 50 }',
            //         source: 'test-formula'
            //     });
            // }
            
            // Now evaluate all the formulas we found
            console.log(`Found ${formulaData.length} formulas to evaluate:`, formulaData);
            
            // Filter out duplicate formulas or currency symbols
            const uniqueFormulas = [];
            const processedNames = new Set();
            
            formulaData.forEach(formula => {
                // Skip currency symbols, simple values, or duplicates
                if (formula.expression === '$' || 
                    formula.expression === '€' || 
                    formula.expression.match(/^[\$\€\£\¥\₹]$/) ||
                    processedNames.has(formula.name)) {
                    return;
                }
                
                // Add this formula name to processed set
                processedNames.add(formula.name);
                uniqueFormulas.push(formula);
            });
            
            console.log(`Processing ${uniqueFormulas.length} unique formulas:`, uniqueFormulas);
            
            // Process each unique formula

            uniqueFormulas.forEach((formula, index) => {
                console.log(`Evaluating formula: ${formula.name} - Expression: ${formula.expression}`);
                
                try {
                    const result = this.evaluateFormula(formula.expression,index,formula.name,formula);
                    console.log(`Formula '${formula.name}' evaluated to: ${result}`);
                    
                    // Update the result in the preview
                    this.updateFormulaResult(formula.name, result);
                } catch (error) {
                    console.error(`Error evaluating formula ${formula.name}:`, error);
                    // Show a basic result anyway to avoid breaking the UI
                    this.updateFormulaResult(formula.name, 0);
                }
            });
            
            // Apply visibility conditions
            this.applyVisibilityConditions();
        }
        
        updateFormulaResult(formulaName, result) {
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
            console.log(window.formulaTools)
            // Store the result in window.formulaTools.formulaResults for formula references
            if (window.formulaTools && typeof window.formulaTools.formulaResults === 'object') {
                // Store by actual formula name
                window.formulaTools.formulaResults[formulaName] = numericResult;
                
                // Extract the formula number if this is a numbered formula (e.g., "Formula 1" -> "formula_1")
                const formulaNumMatch = formulaName.match(/Formula\s+(\d+)/i);
                if (formulaNumMatch && formulaNumMatch[1]) {
                    const formulaNum = formulaNumMatch[1];
                    const formulaRefId = 'formula_' + formulaNum;
                    console.log(`Storing formula result for reference: ${formulaRefId} = ${numericResult}`);
                    window.formulaTools.formulaResults[formulaRefId] = numericResult;
                }
                
                // Use the formula mapping if available
                if (window.formulaTools.formulaMapping) {
                    const mappedId = window.formulaTools.formulaMapping[formulaName];
                    if (mappedId) {
                        window.formulaTools.formulaResults[mappedId] = numericResult;
                        console.log(`Storing formula result via mapping: ${mappedId} = ${numericResult}`);
                    }
                }
            } else {
                console.warn('window.formulaTools.formulaResults not available for storing formula results');
            }
            
            // Skip creating/updating visual element if formula is hidden in preview
            if (isHidden) {
                console.log(`Formula '${formulaName}' is hidden in preview`);
                return numericResult;
            }
            
            // Highlight the value with a brief animation
            const highlightClass = 'rgcc-highlight-value';
            
            if ($resultElement.length === 0) {
                // Create a completely new result element
                $resultElement = $('<div class="rgcc-formula-result"></div>');
                $resultElement.attr('data-formula-id', formulaId);
                $resultElement.attr('data-formula-value', numericResult);
                $resultElement.append(`<div class="rgcc-formula-result-name">${formulaName}</div>`);
                $resultElement.append(`<div class="rgcc-formula-result-value ${highlightClass}">${formattedResult}</div>`);
                
                // Add to the results container in both locations (preview and admin)
                $('.rgcc-formula-results').append($resultElement);
            } else {
                // Update the existing result element
                $resultElement.attr('data-formula-value', numericResult);
                const $valueElement = $resultElement.find('.rgcc-formula-result-value');
                $valueElement.text(formattedResult);
                
                // Add highlight class and remove it after animation completes
                $valueElement.addClass(highlightClass);
            }
            
            // Remove the highlight class after animation completes
            setTimeout(() => {
                $(`.rgcc-formula-result[data-formula-id="${formulaId}"] .rgcc-formula-result-value`).removeClass(highlightClass);
            }, 1000);
            
            // Update any formula with this name in the admin table as well
            const $adminResultRow = $(`.rgcc-formula-item input[value="${formulaName}"]`).closest('.rgcc-formula-item');
            if ($adminResultRow.length > 0) {
                $adminResultRow.find('.rgcc-formula-result-display').text(formattedResult);
            }
            
            // Also update the formula result in the standalone formula results section
            $(`.rgcc-formula-result[data-formula-id="${formulaId}"] .rgcc-formula-result-value`).text(formattedResult);
            
            return numericResult;
        }
        
        removeTotalElement() {
            // Remove the total element if it exists
            $('.rgcc-formula-total').remove();
        }
        
        hasConditionalFunction(expression) {
            if (!expression) return false;
            
            // Check for both formats and JS syntax
            return expression.includes('if ') || 
                   expression.includes('else ') || 
                   expression.includes('&&') || 
                   expression.includes('||') || 
                   expression.includes('==') ||
                   expression.includes('!=') ||
                   expression.includes('>=') ||
                   expression.includes('<=') ||
                   expression.includes('show(') ||
                   expression.includes('hide(');
        }
        
        evaluateFormula(expression, index, name, formula) {
            console.log(`Evaluating formula: ${expression}`);
            
            // Get current field values
            const fieldValues = this.getFieldValues();
            
            try {
                // Process the expression by replacing variables with actual values
                let processedExpression = expression;
                
                // First pass: Replace formula references with their values
                // Use a more flexible regex that handles spaces between "formula" and the number
                const formulaRefRegex = /\{\s*formula\s*[_\s]?\s*(\d+)\s*\}/gi;
                
                let formulaMatch;
                while ((formulaMatch = formulaRefRegex.exec(processedExpression)) !== null) {
                    const fullRef = formulaMatch[0]; // e.g. "{formula_1}" or "{formula 1}"
                    const formulaId = "formula_" + formulaMatch[1]; // Convert to standard format: formula_1
                    
                    console.log(`Found formula reference: "${fullRef}" (standardized to "${formulaId}")`);
                    console.log(window.formulaTools);
                    console.log(window.formulaTools.formulaResults);
                    console.log("index", index);
                    console.log("Name", name);
                    console.log(window.formulaTools.formulaResults[formulaId]);
                    console.log(formula);
                    
                    // Check if we have this formula's result using the formula mapping
                    let formulaValue = undefined;
                    
                    // First try direct lookup in results
                    if (window.formulaTools && window.formulaTools.formulaResults && 
                        window.formulaTools.formulaResults[formulaId] !== undefined) {
                        formulaValue = window.formulaTools.formulaResults[formulaId];
                    } 
                    // Next, try using the formula mapping
                    else if (window.formulaTools && window.formulaTools.formulaMapping) {
                        const mappedName = window.formulaTools.formulaMapping[formulaId];
                        if (mappedName && window.formulaTools.formulaResults[mappedName] !== undefined) {
                            formulaValue = window.formulaTools.formulaResults[mappedName];
                        }
                    }
                    
                    if (formulaValue !== undefined) {
                        console.log(`Replacing formula reference "${fullRef}" with value:`, formulaValue);
                        // Replace all instances of this reference with the value
                        processedExpression = processedExpression.replace(new RegExp(fullRef.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g'), formulaValue);
                } else {
                        console.warn(`Formula reference "${formulaId}" not found, replacing with 0`);
                        processedExpression = processedExpression.replace(new RegExp(fullRef.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g'), '0');
                    }
                }
                
                // Next pass: Replace field references
                processedExpression = this.replaceFieldReferences(processedExpression, fieldValues);
                console.log('Expression after field reference replacement:', processedExpression);

                // Evaluate the processed expression
                let result;
                if (processedExpression.includes('if') && processedExpression.includes('else')) {
                    // The expression contains if-else after all replacements
                    result = this.evaluateIfElseExpression(processedExpression, fieldValues);
                } else {
                    // Regular expression without if-else
                    result = this.evaluateSimpleExpression(processedExpression, fieldValues);
                }

                console.log('Formula evaluated to:', result);
                return result;
            } catch (error) {
                console.error('Error evaluating formula:', error);
                console.error('Trying alternative evaluation approach...');
                
                try {
                    // Fallback to direct evaluation
                    // First replace any remaining field references with 0
                    let fallbackExpression = processedExpression.replace(/\{[^}]*\}/g, '0');
                    
                    // Try to evaluate as a JavaScript expression
                    // We create a secure evaluation function
                    if (fallbackExpression.includes('if') && fallbackExpression.includes('else')) {
                        console.log("Trying direct if-else evaluation with:", fallbackExpression);
                        // Create a safe function that executes the if-else
                        const evalFn = new Function(fallbackExpression);
                        const result = evalFn();
                        console.log("Fallback evaluation result:", result);
                        return parseFloat(result) || 0;
                    } else {
                        console.log("Trying direct math evaluation with:", fallbackExpression);
                        const evalFn = new Function('return ' + fallbackExpression);
                        const result = evalFn();
                        console.log("Fallback evaluation result:", result);
                        return parseFloat(result) || 0;
                    }
                } catch (fallbackError) {
                    console.error('Fallback evaluation also failed:', fallbackError);
                    
                    // Last resort: Parse manually and evaluate directly
                    try {
                        if (expression.includes('if') && expression.includes('else')) {
                            // Try to manually extract and evaluate the components
                            const ifMatch = /if\s*\(\s*\{([^}]+)\}\s*==\s*(\d+)\s*\)\s*\{(.*?)\}\s*else\s*\{(.*?)\}/s.exec(expression);
                            if (ifMatch) {
                                const condField = ifMatch[1];
                                const condValue = parseInt(ifMatch[2]);
                                const trueExpr = ifMatch[3].trim();
                                const falseExpr = ifMatch[4].trim();
                                
                                // Get the condition field value
                                const condFieldValue = fieldValues[condField] !== undefined ? fieldValues[condField] : 0;
                                
                                // Manual evaluation
                                if (condFieldValue == condValue) {
                                    console.log('Manual evaluation: condition true, evaluating:', trueExpr);
                                    return this.evaluateManualExpression(trueExpr, fieldValues);
                                } else {
                                    console.log('Manual evaluation: condition false, evaluating:', falseExpr);
                                    return this.evaluateManualExpression(falseExpr, fieldValues);
                                }
                            }
                        }
                    } catch (manualError) {
                        console.error('Manual evaluation failed:', manualError);
                    }
                    
                return 0;
                }
            }
        }
        
        // Helper method for manual expression evaluation
        evaluateManualExpression(expr, fieldValues) {
            try {
                // Replace all field references
                const fieldRefRegex = /\{([^}]+)\}/g;
                let processedExpr = expr;
                let match;
                
                while ((match = fieldRefRegex.exec(expr)) !== null) {
                    const fieldId = match[1];
                    const fieldValue = fieldValues[fieldId] !== undefined ? fieldValues[fieldId] : 0;
                    // Use global replace to replace all instances
                    const fullRef = `{${fieldId}}`;
                    processedExpr = processedExpr.replace(new RegExp(fullRef.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g'), fieldValue);
                }
                
                console.log('Manual expression after replacements:', processedExpr);
                
                // For simple numerical values
                if (/^\s*\d+\s*$/.test(processedExpr)) {
                    return parseFloat(processedExpr);
                }
                
                // For expressions with parentheses and calculations
                // Sanitize the expression to make it safer for eval
                processedExpr = processedExpr.replace(/[a-zA-Z]/g, ''); // Remove any alphabetic characters
                
                // Only allow safe mathematical operators and digits
                if (/^[\d\s\(\)\+\-\*\/\.]+$/.test(processedExpr)) {
                    const result = eval(processedExpr);
                    console.log('Manual evaluation result:', result);
                    return parseFloat(result) || 0;
                }
                
                return 0;
            } catch (e) {
                console.error('Error in manual expression evaluation:', e);
                return 0;
            }
        }
        
        evaluateNestedIfElseExpression(expression, fieldValues) {
            console.log('Evaluating nested if-else expression:', expression);
            
            try {
                // First, replace all field and formula references without disturbing the if-else structure
                let processedExp = expression;
                
                // Handle formula references
                if (window.formulaTools && window.formulaTools.formulaResults) {
                    const formulaRefPattern = /\{\s*formula\s*[_\s]?\s*(\d+)\s*\}/gi;
                    let match;
                    
                    // Create a copy of expression to search for matches while keeping processedExp separate for replacements
                    const searchExp = expression;
                    
                    // Use exec with a copy to find all matches
                    while ((match = formulaRefPattern.exec(searchExp)) !== null) {
                        const fullRef = match[0]; // e.g., "{formula_1}"
                        const refNum = match[1]; // just the number, e.g., "1"
                        const refId = 'formula_' + refNum; // standardized format
                        
                        if (window.formulaTools.formulaResults[refId] !== undefined) {
                            const refValue = window.formulaTools.formulaResults[refId];
                            console.log(`Replacing formula reference ${fullRef} with value ${refValue}`);
                            // Use global replace to replace all instances
                            processedExp = processedExp.replace(new RegExp(fullRef.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g'), refValue);
                        } else {
                            console.warn(`Formula reference ${refId} not found, replacing with 0`);
                            processedExp = processedExp.replace(new RegExp(fullRef.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g'), '0');
                        }
                    }
                }
                
                // Handle field references
                const fieldRefPattern = /\{([^}]+)\}/g;
                let fieldMatch;
                while ((fieldMatch = fieldRefPattern.exec(expression)) !== null) {
                    const fullRef = fieldMatch[0]; // e.g., {field_123}
                    const fieldId = fieldMatch[1]; // e.g., field_123
                    
                    // Skip if it's already a formula reference (should have been handled already)
                    if (fieldId.startsWith('formula') || fieldId.includes('formula_')) {
                        continue;
                    }
                    
                    if (fieldValues && fieldValues[fieldId] !== undefined) {
                        const fieldValue = fieldValues[fieldId];
                        console.log(`Replacing field reference ${fullRef} with value ${fieldValue}`);
                        processedExp = processedExp.replace(new RegExp(fullRef.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g'), fieldValue);
                    } else {
                        console.warn(`Field reference ${fieldId} not found, replacing with 0`);
                        processedExp = processedExp.replace(new RegExp(fullRef.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g'), '0');
                    }
                }
                
                console.log('Processed if-else expression:', processedExp);
                
                // Now parse the if-else structure manually
                // Extract the condition, true block, and false block
                const ifElseRegex = /if\s*\(([^()]*(?:\([^()]*\)[^()]*)*)\)\s*\{([^{}]*(?:\{[^{}]*\}[^{}]*)*)\}\s*else\s*\{([^{}]*(?:\{[^{}]*\}[^{}]*)*)\}/;
                const matches = processedExp.match(ifElseRegex);
                
                if (!matches || matches.length < 4) {
                    // Try a different approach - parse manually
                    console.log('Standard regex failed, trying manual parsing for:', processedExp);
                    
                    // Parse condition
                    const conditionStart = processedExp.indexOf('if(') + 3;
                    const conditionEnd = processedExp.indexOf(')', conditionStart);
                    if (conditionStart === -1 || conditionEnd === -1) {
                        throw new Error('Cannot parse condition in if-else expression');
                    }
                    
                    const condition = processedExp.substring(conditionStart, conditionEnd).trim();
                    console.log('Extracted condition:', condition);
                    
                    // Parse true block
                    const trueBlockStart = processedExp.indexOf('{', conditionEnd) + 1;
                    const trueBlockEnd = this.findMatchingBrace(processedExp, trueBlockStart);
                    if (trueBlockStart === 0 || trueBlockEnd === -1) {
                        throw new Error('Cannot parse true block in if-else expression');
                    }
                    
                    const trueBlock = processedExp.substring(trueBlockStart, trueBlockEnd).trim();
                    console.log('Extracted true block:', trueBlock);
                    
                    // Parse false block
                    const elsePos = processedExp.indexOf('else', trueBlockEnd);
                    if (elsePos === -1) {
                        // No else block, just evaluate the condition and true block
                        const conditionResult = this.evaluateSimpleExpression(condition, fieldValues);
                        if (conditionResult) {
                            return this.evaluateSimpleExpression(trueBlock, fieldValues);
                        } else {
                            return 0; // Default when no else block
                        }
                    }
                    
                    const falseBlockStart = processedExp.indexOf('{', elsePos) + 1;
                    const falseBlockEnd = this.findMatchingBrace(processedExp, falseBlockStart);
                    if (falseBlockStart === 0 || falseBlockEnd === -1) {
                        throw new Error('Cannot parse false block in if-else expression');
                    }
                    
                    const falseBlock = processedExp.substring(falseBlockStart, falseBlockEnd).trim();
                    console.log('Extracted false block:', falseBlock);
                    
                    // Evaluate condition to determine which block to evaluate
                    const conditionResult = this.evaluateSimpleExpression(condition, fieldValues);
                    console.log('Condition evaluated to:', conditionResult);
                    
                    if (conditionResult) {
                        // Evaluate true block
                        return this.evaluateSimpleExpression(trueBlock, fieldValues);
                    } else {
                        // Evaluate false block
                        return this.evaluateSimpleExpression(falseBlock, fieldValues);
                    }
                } else {
                    // Standard regex worked
                    const condition = matches[1].trim();
                    const trueBlock = matches[2].trim();
                    const falseBlock = matches[3].trim();
                    
                    console.log('Extracted via regex:');
                    console.log('- Condition:', condition);
                    console.log('- True block:', trueBlock);
                    console.log('- False block:', falseBlock);
                    
                    // Evaluate condition to determine which block to evaluate
                    const conditionResult = this.evaluateSimpleExpression(condition, fieldValues);
                    console.log('Condition evaluated to:', conditionResult);
                    
                    if (conditionResult) {
                        // Evaluate true block
                        return this.evaluateSimpleExpression(trueBlock, fieldValues);
                    } else {
                        // Evaluate false block
                        return this.evaluateSimpleExpression(falseBlock, fieldValues);
                    }
                }
            } catch (error) {
                console.error('Error evaluating nested if-else expression:', error);
                return 0;
            }
        }
        
        // Helper method to find matching closing brace
        findMatchingBrace(str, startPos) {
            let depth = 1;
            
            for (let i = startPos; i < str.length; i++) {
                if (str[i] === '{') {
                    depth++;
                } else if (str[i] === '}') {
                    depth--;
                    if (depth === 0) {
                        return i;
                    }
                }
            }
            
            return -1; // No matching brace found
        }
        
        evaluateIfElseExpression(expression, fieldValues) {
            console.log('Evaluating if-else expression:', expression);
            
            try {
                // First, clean up any issues with extra or missing spaces around parentheses
                expression = expression.replace(/\(\s+/g, '(').replace(/\s+\)/g, ')');
                
                // Make sure there's proper spacing for conditions
                expression = expression.replace(/if\(/g, 'if (').replace(/\)\{/g, ') {');
                
                // Remove any double spaces
                expression = expression.replace(/\s+/g, ' ').trim();
                
                // Enhanced support for else-if chains
                // First check for else if pattern
                if (expression.includes('else if')) {
                    return this.evaluateElseIfChain(expression, fieldValues);
                }
                
                // Process standard if-else
                let condition;
                let trueBlock;
                let falseBlock = "0"; // Default false block if not found
                
                // Pattern for complete if-else statement
                const ifElseRegex = /if\s*\(([^()]*(?:\([^()]*\)[^()]*)*)\)\s*\{([^{}]*(?:\{[^{}]*\}[^{}]*)*)\}\s*else\s*\{([^{}]*(?:\{[^{}]*\}[^{}]*)*)\}/;
                let matches = expression.match(ifElseRegex);
                
                if (matches && matches.length >= 4) {
                    condition = matches[1].trim();
                    trueBlock = matches[2].trim();
                    falseBlock = matches[3].trim();
                } else {
                    // Try simpler if-else pattern with more lenient brackets
                    const simpleIfElseRegex = /if\s*\((.*?)\)\s*\{(.*?)\}\s*else\s*\{(.*?)\}/s;
                    matches = expression.match(simpleIfElseRegex);
                    
                    if (matches && matches.length >= 4) {
                            condition = matches[1].trim();
                            trueBlock = matches[2].trim();
                        falseBlock = matches[3].trim();
                        } else {
                        // Try if without else
                        const ifOnlyRegex = /if\s*\((.*?)\)\s*\{(.*?)\}/s;
                        matches = expression.match(ifOnlyRegex);
                            
                            if (matches && matches.length >= 3) {
                                condition = matches[1].trim();
                                trueBlock = matches[2].trim();
                            } else {
                            // If we can't match, log the error and return 0
                                console.error('Invalid if-else syntax. Could not parse:', expression);
                                return 0;
                        }
                    }
                }
                
                // Evaluate the condition
                const conditionResult = this.evaluateSimpleExpression(condition, fieldValues);
                
                // Based on condition result, evaluate the appropriate block
                if (conditionResult) {
                    return this.evaluateSimpleExpression(trueBlock, fieldValues);
                } else {
                    return this.evaluateSimpleExpression(falseBlock, fieldValues);
                }
            } catch (error) {
                console.error('Error evaluating if-else expression:', error);
                return 0;
            }
        }
        
        // New function to handle else-if chains
        evaluateElseIfChain(expression, fieldValues) {
            console.log('Evaluating else-if chain:', expression);
            
            try {
                // Split the expression into segments: if, else if, else parts
                const segments = [];
                let remaining = expression;
                let startPos = 0;
                
                // First extract the initial 'if' part
                const ifMatch = /if\s*\(([^()]*(?:\([^()]*\)[^()]*)*)\)\s*\{([^{}]*(?:\{[^{}]*\}[^{}]*)*)\}/.exec(remaining);
                if (ifMatch) {
                    segments.push({
                        type: 'if',
                        condition: ifMatch[1].trim(),
                        block: ifMatch[2].trim()
                    });
                    
                    startPos = ifMatch.index + ifMatch[0].length;
                    remaining = remaining.substring(startPos);
                    } else {
                    console.error('Could not find initial if statement in:', expression);
                    return 0;
                }
                
                // Then extract all 'else if' parts
                const elseIfRegex = /else\s+if\s*\(([^()]*(?:\([^()]*\)[^()]*)*)\)\s*\{([^{}]*(?:\{[^{}]*\}[^{}]*)*)\}/g;
                let elseIfMatch;
                
                while ((elseIfMatch = elseIfRegex.exec(remaining)) !== null) {
                    segments.push({
                        type: 'else if',
                        condition: elseIfMatch[1].trim(),
                        block: elseIfMatch[2].trim()
                    });
                }
                
                // Finally extract the 'else' part if it exists
                const elseMatch = /else\s*\{([^{}]*(?:\{[^{}]*\}[^{}]*)*)\}/.exec(remaining);
                if (elseMatch) {
                    segments.push({
                        type: 'else',
                        block: elseMatch[1].trim()
                    });
                }
                
                console.log('Parsed segments:', segments);
                
                // Evaluate each segment in order
                for (const segment of segments) {
                    if (segment.type === 'else') {
                        // No condition to evaluate for 'else'
                        return this.evaluateSimpleExpression(segment.block, fieldValues);
                } else {
                        // Evaluate condition for 'if' or 'else if'
                        const conditionResult = this.evaluateSimpleExpression(segment.condition, fieldValues);
                        if (conditionResult) {
                            return this.evaluateSimpleExpression(segment.block, fieldValues);
                        }
                        // If condition is false, continue to next segment
                    }
                }
                
                // If no conditions were true and there was no else block
                return 0;
            } catch (error) {
                console.error('Error evaluating else-if chain:', error);
                return 0;
            }
        }
        
        evaluateSimpleExpression(expression, fieldValues) {
            // Reduced logging to improve performance
                if (!expression || expression.trim() === '') {
                    return 0;
            }
            
            try {
                // Store original expression for error reporting if needed
                const originalExpression = expression;
                
                // Clean up the expression - normalize spaces and parentheses
                // First, replace compound operators with temporary placeholders
                expression = expression.replace(/==/g, '__DOUBLE_EQUALS__')
                                    .replace(/>=/g, '__GREATER_EQUALS__')
                                    .replace(/<=/g, '__LESS_EQUALS__')
                                    .replace(/!=/g, '__NOT_EQUALS__');
                
                // Clean up spaces
                expression = expression.replace(/\s+/g, ' ').trim()
                                     .replace(/\(\s+/g, '(')
                                     .replace(/\s+\)/g, ')')
                                     .replace(/\s*\*\s*/g, '*')
                                     .replace(/\s*\/\s*/g, '/')
                                     .replace(/\s*\+\s*/g, '+')
                                     .replace(/\s*\-\s*/g, '-');
                                     
                // Restore compound operators
                expression = expression.replace(/__DOUBLE_EQUALS__/g, '==')
                                   .replace(/__GREATER_EQUALS__/g, '>=')
                                   .replace(/__LESS_EQUALS__/g, '<=')
                                   .replace(/__NOT_EQUALS__/g, '!=');
                
                // Improved parenthesis balancing with better stack-based approach
                const stack = [];
                let balancedExpression = '';
                
                // First scan for mismatched parentheses
                for (let i = 0; i < expression.length; i++) {
                    const char = expression[i];
                    if (char === '(') {
                        stack.push(i);
                        balancedExpression += char;
                    } else if (char === ')') {
                        if (stack.length > 0) {
                            stack.pop();
                            balancedExpression += char;
                        } else {
                            // Skip extra closing parenthesis
                            console.warn('Skipping extra closing parenthesis');
                        }
                    } else {
                        balancedExpression += char;
                    }
                }
                
                // Add any missing closing parentheses
                while (stack.length > 0) {
                    stack.pop();
                    balancedExpression += ')';
                }
                
                expression = balancedExpression;
                
                // Replace formula and field references
                // Check for formula references like {formula_1} or {formula 1} and replace them
                const formulaRefPattern = /\{\s*formula\s*[_\s]?\s*(\d+)\s*\}/gi;
                let match;
                
                // Check if we have formula results from window.formulaTools
                if (window.formulaTools && window.formulaTools.formulaResults) {
                    // Replace all formula references with their values
                    while ((match = formulaRefPattern.exec(expression)) !== null) {
                        const fullRef = match[0]; // e.g., "{formula_1}" or "{formula 1}" or even "{formula _ 1}"
                        const refNum = match[1]; // just the number part, e.g., "1"
                        const refId = 'formula_' + refNum; // standard format: "formula_1"
                        
                        if (window.formulaTools.formulaResults[refId] !== undefined) {
                            const refValue = window.formulaTools.formulaResults[refId];
                            // Use a properly escaped replace to avoid regex issues
                            const escapedRef = fullRef.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                            expression = expression.replace(new RegExp(escapedRef, 'g'), refValue);
                        } else {
                            const escapedRef = fullRef.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                            expression = expression.replace(new RegExp(escapedRef, 'g'), '0');
                        }
                    }
                }
                
                // Check for field references like {field_123} and replace them
                const fieldRefPattern = /\{([^}]+)\}/g;
                while ((match = fieldRefPattern.exec(expression)) !== null) {
                    const fullRef = match[0]; // e.g., {field_123}
                    const fieldId = match[1]; // e.g., field_123
                    
                    // IMPORTANT FIX: Skip numeric expressions and basic math operations
                    if (/^[\d\s\+\-\*\/\(\)\.]+$/.test(fieldId)) {
                        continue; // Skip this match and continue to the next one
                    }
                    
                    if (fieldValues && fieldValues[fieldId] !== undefined) {
                        const fieldValue = fieldValues[fieldId];
                        // Use a properly escaped replace to avoid regex issues
                        const escapedRef = fullRef.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                        expression = expression.replace(new RegExp(escapedRef, 'g'), fieldValue);
                    } else {
                        // Use a properly escaped replace to avoid regex issues
                        const escapedRef = fullRef.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                        expression = expression.replace(new RegExp(escapedRef, 'g'), '0');
                    }
                }
                
                // Check if this is an if-else expression after all replacements
                if (expression.includes('if') && expression.includes('else')) {
                    try {
                        return this.evaluateIfElseExpression(expression);
                    } catch (e) {
                        console.error('Error evaluating if-else after replacements:', e);
                        // Continue with normal evaluation if if-else parsing fails
                    }
                }
                
                // Check for single values (no operators)
                if (!expression.match(/[\+\-\*\/\>\<\=\!\&\|]/)) {
                    // Try parsing as a number first
                    const numberValue = parseFloat(expression);
                    if (!isNaN(numberValue)) {
                        return numberValue;
                    }
                    
                    // If it's just a string like "$", return 0
                    if (expression.match(/^[\$\€\£\¥\₹]$/)) {
                        return 0;
                    }
                }
                
                // Handle comparison expressions directly
                if (expression.includes('>') || expression.includes('<') || 
                    expression.includes('==') || expression.includes('!=')) {
                    try {
                    const evalFn = new Function('return ' + expression);
                    const result = evalFn();
                    return result ? 1 : 0; // Convert boolean to number
                    } catch (e) {
                        // Try to fix common issues and retry
                        try {
                            const sanitized = expression
                                .replace(/(\d+)(\()/g, '$1*$2') // Add multiplication between number and opening parenthesis
                                .replace(/(\))(\d+)/g, '$1*$2'); // Add multiplication between closing parenthesis and number
                            const evalFn = new Function('return ' + sanitized);
                            const result = evalFn();
                            return result ? 1 : 0;
                        } catch (e2) {
                            console.error('Error evaluating expression:', originalExpression);
                            return 0;
                        }
                    }
                }
                
                // For regular math expressions
                try {
                const fn = new Function('return ' + expression);
                const result = fn();
                    return parseFloat(result) || 0;
                } catch (error) {
                    // Try to fix common syntax issues
                    try {
                        // Fix common issues like missing parentheses
                        const sanitized = expression
                            .replace(/(\d+)(\()/g, '$1*$2') // Add multiplication between number and opening parenthesis
                            .replace(/(\))(\d+)/g, '$1*$2') // Add multiplication between closing parenthesis and number
                            .replace(/\)\s*\{/g, '){'); // Fix issues with curly braces after parentheses
                        
                        const fn = new Function('return ' + sanitized);
                        const result = fn();
                        return parseFloat(result) || 0;
                    } catch (e2) {
                        console.error('Failed to evaluate expression:', originalExpression);
                    return 0;
                }
                }
            } catch (e) {
                console.error('Unexpected error in evaluateSimpleExpression:', e);
                return 0;
            }
        }
        
        getFieldValues() {
            const fieldValues = {};
            
            // Check all field types in the preview
            $('.rgcc-preview-container [data-field-id]').each((index, element) => {
                const $element = $(element);
                const fieldId = $element.data('field-id');
                let value = 0;
                
                // Skip if no field ID
                if (!fieldId) return;
                
                // Get the appropriate value based on element type
                if ($element.is('select')) {
                    // Get value from dropdown select
                    value = parseFloat($element.val()) || 0;
                    console.log(`Dropdown field ${fieldId} value:`, value);
                } else if ($element.attr('type') === 'checkbox') {
                    // For individual checkboxes 
                    if ($element.closest('.rgcc-checkbox-group').length) {
                        // Part of a checkbox group - collect values of checked boxes
                        const $group = $element.closest('.rgcc-checkbox-group');
                        
                        // Only process each checkbox group once
                        if (!fieldValues[fieldId]) {
                            // Get all checked checkboxes in this group
                            const $checkedBoxes = $group.find('input[type="checkbox"]:checked');
                            
                            if ($checkedBoxes.length > 0) {
                                // Sum up the values of checked checkboxes
                                let totalValue = 0;
                                $checkedBoxes.each(function() {
                                    // Parse value as number or use 1 as fallback
                                    const boxValue = parseFloat($(this).val()) || 1;
                                    totalValue += boxValue;
                                });
                                
                                value = totalValue;
                                console.log(`Checkbox group ${fieldId} total value:`, value);
                            } else {
                                value = 0;
                                console.log(`Checkbox group ${fieldId} - none checked`);
                            }
                        } else {
                            // Skip if we already processed this group
                            return;
                        }
                    } else {
                        // Individual checkbox - use its value if checked
                        if ($element.prop('checked')) {
                            value = parseFloat($element.val()) || 1;
                        } else {
                            value = 0;
                        }
                        console.log(`Individual checkbox ${fieldId}:`, value);
                    }
                } else if ($element.attr('type') === 'radio') {
                    // For radio buttons, check if this is the selected one
                    if ($element.prop('checked')) {
                        value = parseFloat($element.val()) || 0;
                        console.log(`Radio button ${fieldId} selected value:`, value);
                    } else {
                        // Skip unselected radio buttons
                        return;
                    }
                } else if ($element.attr('type') === 'number' || $element.hasClass('rgcc-range-slider')) {
                    // Number input or range slider
                    value = parseFloat($element.val()) || 0;
                    console.log(`Number/Range field ${fieldId} value:`, value);
                } else {
                    // Other input types
                    value = parseFloat($element.val()) || 0;
                    console.log(`Other field ${fieldId} value:`, value);
                }
                
                // Store the field value
                fieldValues[fieldId] = value;
            });
            
            console.log('Collected field values:', fieldValues);
            return fieldValues;
        }
        
        applyVisibilityConditions() {
            $('.rgcc-formula-item').each(function() {
                const $formula = $(this);
                const expression = $formula.find('input[name="formula_expression[]"]').val();
                
                if (!expression) return;
                
                // Find show/hide conditions in the formula
                const showRegex = /show\s*\(\s*["']([^"']+)["']\s*\)/g;
                const hideRegex = /hide\s*\(\s*["']([^"']+)["']\s*\)/g;
                
                let showMatch;
                while ((showMatch = showRegex.exec(expression)) !== null) {
                    const fieldId = showMatch[1];
                    const $field = this.findFieldInPreview(fieldId);
                    
                    if ($field) {
                        $field.closest('.rgcc-field-wrapper').show();
                        console.log(`Showing field ${fieldId}`);
                    }
                }
                
                let hideMatch;
                while ((hideMatch = hideRegex.exec(expression)) !== null) {
                    const fieldId = hideMatch[1];
                    const $field = this.findFieldInPreview(fieldId);
                    
                    if ($field) {
                        $field.closest('.rgcc-field-wrapper').hide();
                        console.log(`Hiding field ${fieldId}`);
                    }
                }
            }.bind(this));
        }
        
        findFieldInPreview(fieldId) {
            // Try different ways to find the field
            let $field = $('#' + fieldId);
            
            // If not found directly, try by name
            if ($field.length === 0) {
                $field = $('[name="' + fieldId + '"]');
            }
            
            // If still not found, try with field_ prefix
            if ($field.length === 0 && !fieldId.startsWith('field_')) {
                $field = $('#field_' + fieldId);
            }
            
            // If still not found, try without field_ prefix
            if ($field.length === 0 && fieldId.startsWith('field_')) {
                $field = $('#' + fieldId.substring(6));
            }
            
            // Last resort, try data attribute
            if ($field.length === 0) {
                $field = $('[data-field-id="' + fieldId + '"]');
            }
            
            return $field.length > 0 ? $field : null;
        }
        
        // Add debug helper methods
        logAllFormulas() {
            console.group('🧮 All Calculator Formulas');
            
            // Get all formulas and their current expressions
            const formulas = [];
            $('.rgcc-formula-item').each(function() {
                const name = $(this).find('.rgcc-formula-name-input').val() || 'Unnamed Formula';
                const expression = $(this).find('input[name="formula_expression[]"]').val() || '';
                formulas.push({ name, expression });
            });
            
            // Get current field values
            const fieldValues = this.getFieldValues();
            console.log('📊 Current Field Values:', fieldValues);
            
            // Evaluate and log each formula
            formulas.forEach((formula, index) => {
                try {
                    const result = this.evaluateFormula(formula.expression,index,formula.name,formula);
                    console.log(`Formula: "${formula.name}" Expression: "${formula.expression}" = ${result}`);
                } catch (e) {
                    console.error(`Error evaluating formula "${formula.name}":`, e);
                }
            });
            
            console.groupEnd();
        }
        
        // Add missing normalizeExpression method
        normalizeExpression(expression, fieldValues) {
            return this.replaceFieldReferences(expression, fieldValues);
        }
        
        // Helper method to replace field references with their values
        replaceFieldReferences(expression, fieldValues) {
            if (!expression || typeof expression !== 'string') {
                return expression;
            }
            
            console.log('Replacing field references in:', expression);
            
            // First, check if the input expression contains potential syntax errors
            // by looking for misplaced semicolons or other indicators
            if (expression.includes(';') && 
                !expression.includes('return') && 
                !expression.includes('function')) {
                console.warn('Expression contains suspicious semicolons, may indicate syntax issues:', expression);
                // Try to clean up the expression
                expression = expression.replace(/;\s*}/g, '}').replace(/;\s*else/g, ' else');
                console.log('Cleaned expression:', expression);
            }
            
            // Check for if-else with field reference in else branch
            const ifElseWithFieldInElse = /if\s*\(\s*\{([^}]+)\}\s*==\s*(\d+)\s*\)\s*\{.*?\}\s*else\s*\{\s*\{([^}]+)\}\s*\}/;
            if (ifElseWithFieldInElse.test(expression)) {
                console.log('Detected if-else with field reference in else branch - using special handling');
                return this.handleSpecificPattern(expression, fieldValues);
            }
            
            // Pre-process to normalize the expression
            let processedExpression = expression;
            
            // First, remove any internal return statements that might cause issues
            processedExpression = processedExpression.replace(/return\s+(?!\{)/g, '');
            
            // For your specific pattern, process it separately
            const specificPattern = /if\s*\(\s*\{([^}]+)\}\s*==\s*(\d+)\s*\)\s*\{\s*\(\s*\{([^}]+)\}(.*?)\)\s*\}\s*else\s*\{\s*(\d+)\s*\}/;
            if (specificPattern.test(processedExpression)) {
                console.log('Detected specific pattern, handling field references carefully');
                // Extract and process each part separately
                return this.handleSpecificPattern(processedExpression, fieldValues);
            }
            
            // For expressions with field references in else blocks that aren't caught by the above patterns
            // Temporarily replace all field references with unique tokens
            const fieldRefTokens = {};
            let tokenCounter = 0;
            
            // Find all field references and replace with unique tokens
            processedExpression = processedExpression.replace(/\{([^}]+)\}/g, (match, fieldId) => {
                // IMPORTANT FIX: Skip numeric expressions and basic math operations
                // Check if the content is just a number or a math expression
                if (/^[\d\s\+\-\*\/\(\)\.]+$/.test(fieldId)) {
                    console.log(`Preserving numeric expression: ${match}`);
                    return match; // Keep the original expression with curly braces
                }
                
                const token = `__FIELD_TOKEN_${tokenCounter++}__`;
                fieldRefTokens[token] = { match, fieldId };
                return token;
            });
            
            // For other expressions, use standard processing
            // IMPORTANT FIX: We need to preserve compound operators like ==, >=, <= etc.
            // First, replace compound operators with temporary placeholders
            processedExpression = processedExpression
                .replace(/==/g, '__DOUBLE_EQUALS__')
                .replace(/>=/g, '__GREATER_EQUALS__')
                .replace(/<=/g, '__LESS_EQUALS__')
                .replace(/!=/g, '__NOT_EQUALS__');
                
            // Add spaces around operators and parentheses
            processedExpression = processedExpression
                .replace(/\(/g, ' ( ')
                .replace(/\)/g, ' ) ')
                .replace(/\+/g, ' + ')
                .replace(/\-/g, ' - ')
                .replace(/\*/g, ' * ')
                .replace(/\//g, ' / ')
                .replace(/\=/g, ' = ')
                .replace(/\s+/g, ' ')
                .trim();
                
            // Restore compound operators
            processedExpression = processedExpression
                .replace(/__DOUBLE_EQUALS__/g, '==')
                .replace(/__GREATER_EQUALS__/g, '>=')
                .replace(/__LESS_EQUALS__/g, '<=')
                .replace(/__NOT_EQUALS__/g, '!=');
            
            console.log('Normalized with spaces:', processedExpression);
            
            // Now restore and replace all field tokens with their values
            for (const [token, fieldData] of Object.entries(fieldRefTokens)) {
                const fieldId = fieldData.fieldId;
                
                // Skip formula references - they should be handled separately
                if (fieldId.startsWith('formula') || fieldId.includes('formula_')) {
                    processedExpression = processedExpression.replace(token, fieldData.match);
                    continue;
                }
                
                if (fieldValues && fieldValues[fieldId] !== undefined) {
                    const fieldValue = fieldValues[fieldId];
                    console.log(`Replacing field reference ${fieldData.match} with value ${fieldValue}`);
                    processedExpression = processedExpression.replace(token, fieldValue);
                } else {
                    // Try to trim any surrounding text that might be part of the field ID
                    // This handles cases where spaces or other characters get included in the field reference
                    const trimmedFieldId = fieldId.trim().replace(/[^\w_]/g, '');
                    
                    if (trimmedFieldId !== fieldId && fieldValues && fieldValues[trimmedFieldId] !== undefined) {
                        // We found a match after trimming
                        const fieldValue = fieldValues[trimmedFieldId];
                        console.log(`Replacing field reference ${fieldData.match} with value ${fieldValue} (after trimming)`);
                        processedExpression = processedExpression.replace(token, fieldValue);
                    } else {
                        console.warn(`Field reference ${fieldId} not found in values, replacing with 0`);
                        processedExpression = processedExpression.replace(token, '0');
                    }
                }
            }
            
            // Clean up any remaining spaces around operators
            processedExpression = processedExpression
                .replace(/\s*\+\s*/g, '+')
                .replace(/\s*\-\s*/g, '-')
                .replace(/\s*\*\s*/g, '*')
                .replace(/\s*\/\s*/g, '/')
                .replace(/\s*\(\s*/g, '(')
                .replace(/\s*\)\s*/g, ')');
                
            // Don't clean up ==, >=, <= operators as that would break them
            
            console.log('Expression after field reference replacement:', processedExpression);
            return processedExpression;
        }
        
        // Helper method to handle specific formula patterns
        handleSpecificPattern(expression, fieldValues) {
            // First, let's check for the pattern with else {field_reference}
            const elseFieldPattern = /if\s*\(\s*\{([^}]+)\}\s*==\s*(\d+)\s*\)\s*\{\s*(.*?)\s*\}\s*else\s*\{\s*\{([^}]+)\}\s*\}/;
            const elseFieldMatch = elseFieldPattern.exec(expression);
            
            if (elseFieldMatch) {
                const conditionField = elseFieldMatch[1];
                const conditionValue = elseFieldMatch[2];
                const trueBlock = elseFieldMatch[3];
                const elseFieldId = elseFieldMatch[4];
                
                console.log(`Detected if-else with field reference in else branch:`);
                console.log(`- Condition field: ${conditionField}, value: ${conditionValue}`);
                console.log(`- True block: ${trueBlock}`);
                console.log(`- Else field: ${elseFieldId}`);
                
                // Get field values
                const condFieldValue = fieldValues[conditionField] !== undefined ? fieldValues[conditionField] : 0;
                const elseFieldValue = fieldValues[elseFieldId] !== undefined ? fieldValues[elseFieldId] : 0;
                
                // Process the true block with field replacements
                let processedTrueBlock = trueBlock;
                const fieldRefPattern = /\{([^}]+)\}/g;
                let match;
                
                while ((match = fieldRefPattern.exec(trueBlock)) !== null) {
                    const fieldId = match[1];
                    const fieldValue = fieldValues[fieldId] !== undefined ? fieldValues[fieldId] : 0;
                    processedTrueBlock = processedTrueBlock.replace(`{${fieldId}}`, fieldValue);
                }
                
                // Reconstruct the expression with replaced values
                const reconstructed = `if(${condFieldValue} == ${conditionValue}){${processedTrueBlock}}else{${elseFieldValue}}`;
                console.log('Reconstructed expression with field in else branch:', reconstructed);
                return reconstructed;
            }
            
            // Handle the original specific pattern if the above doesn't match
            const pattern = /if\s*\(\s*\{([^}]+)\}\s*==\s*(\d+)\s*\)\s*\{\s*\(\s*\{([^}]+)\}(.*?)\)\s*\}\s*else\s*\{\s*(\d+)\s*\}/;
            const match = pattern.exec(expression);
            
            if (match) {
                const conditionField = match[1];
                const conditionValue = match[2];
                const calcField = match[3];
                const calcRest = match[4];
                const elseValue = match[5];
                
                // Get field values
                const condFieldValue = fieldValues[conditionField] !== undefined ? fieldValues[conditionField] : 0;
                const calcFieldValue = fieldValues[calcField] !== undefined ? fieldValues[calcField] : 0;
                
                // Replace fields in calcRest part
                let processedCalcRest = calcRest;
                const fieldRefPattern = /\{([^}]+)\}/g;
                let fieldMatch;
                
                while ((fieldMatch = fieldRefPattern.exec(calcRest)) !== null) {
                    const fieldId = fieldMatch[1];
                    const fieldValue = fieldValues[fieldId] !== undefined ? fieldValues[fieldId] : 0;
                    const fullRef = fieldMatch[0];
                    const escapedRef = fullRef.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                    processedCalcRest = processedCalcRest.replace(new RegExp(escapedRef, 'g'), fieldValue);
                }
                
                // Reconstruct the expression with replaced values
                const reconstructed = `if(${condFieldValue} == ${conditionValue}){(${calcFieldValue}${processedCalcRest})}else{${elseValue}}`;
                console.log('Reconstructed expression:', reconstructed);
                return reconstructed;
            }
            
            // If pattern doesn't match, return the original expression
            return expression;
        }
        
        // Add a method to fix common formula syntax issues
        fixFormulaIfElseSyntax(formula) {
            if (!formula || typeof formula !== 'string') {
                return formula;
            }
            
            console.log('Fixing formula syntax:', formula);
            
            // Before attempting any transformations, check if the formula already has correct JavaScript syntax
            if (formula.includes('return')) {
                console.log('Formula already contains return statements, keeping as is');
                return formula;
            }
            
            // First, normalize spaces
            let fixed = formula.replace(/\s+/g, ' ').trim();
            
            // Identify if this is a formula with a specific pattern like our test case
            const basicIfElsePattern = /if\s*\(\s*\{[^}]+\}\s*==\s*\d+\s*\)\s*\{\s*\(\s*\{[^}]+\}[^}]*\)\s*\}\s*else\s*\{\s*\d+\s*\}/;
            if (basicIfElsePattern.test(fixed)) {
                console.log('Detected typical calculator pattern, preserving structure');
                // For formulas matching our specific pattern, preserve the original structure
                // but standardize the spacing
                fixed = fixed.replace(/\(\s+/g, '(')
                          .replace(/\s+\)/g, ')')
                          .replace(/\{\s+/g, '{')
                          .replace(/\s+\}/g, '}');
                console.log('Preserved formula structure:', fixed);
                return fixed;
            }
            
            // Try to match standard if-else structure
            // Extract the condition, true part, and false part carefully
            const ifElseRegex = /if\s*\(\s*([^(){}]*(?:\([^(){}]*\)[^(){}]*)*)\s*\)\s*\{\s*([^{}]*(?:\{[^{}]*\}[^{}]*)*)\s*\}\s*else\s*\{\s*([^{}]*(?:\{[^{}]*\}[^{}]*)*)\s*\}/;
            const matches = ifElseRegex.exec(fixed);
            
            if (matches && matches.length >= 4) {
                const condition = matches[1].trim();
                let trueBlock = matches[2].trim();
                let falseBlock = matches[3].trim();
                
                // Don't add "return" if the blocks already have proper structure
                // (e.g., mathematical expressions that shouldn't be modified)
                if (trueBlock.startsWith('(') && trueBlock.endsWith(')')) {
                    // This is likely a mathematical expression, don't modify it
                    console.log('True block appears to be a mathematical expression, preserving structure');
                } else if (!trueBlock.includes('return')) {
                    trueBlock = 'return ' + trueBlock + (trueBlock.endsWith(';') ? '' : ';');
                }
                
                if (falseBlock.startsWith('(') && falseBlock.endsWith(')')) {
                    // This is likely a mathematical expression, don't modify it
                    console.log('False block appears to be a mathematical expression, preserving structure');
                } else if (!falseBlock.includes('return')) {
                    falseBlock = 'return ' + falseBlock + (falseBlock.endsWith(';') ? '' : ';');
                }
                
                fixed = `if (${condition}) { ${trueBlock} } else { ${falseBlock} }`;
                console.log('Structured formula with standard if-else:', fixed);
            } else {
                // Handle more complex cases or single expressions
                console.log('Could not parse as standard if-else, preserving original formula');
            }
            
            console.log('Fixed formula syntax:', fixed);
            return fixed;
        }

        /**
         * Initialize the formula tools and event handlers
         */
        init() {
            console.log('Initializing CalculatorFormulaConditions...');
            
            // Store reference to this instance in window for global access
            window.formulaTools = this;
            
            // Initialize formula results storage
            this.formulaResults = {};
            
            // Bind event handlers
            this.bindEvents();
            
            // Initial evaluation of all formulas
            this.evaluateAllFormulas();
        }

        /**
         * Bind event handlers for formula interactions
         */
        bindEvents() {
            // Handle formula name changes to update mapping
            $(document).on('input', '.rgcc-formula-name-input', (e) => {
                const $input = $(e.target);
                const oldName = $input.data('previous-name');
                const newName = $input.val();
                
                // Store the current name for next change
                $input.data('previous-name', newName);
                
                if (oldName && oldName !== newName) {
                    console.log(`Formula name changed from "${oldName}" to "${newName}"`);
                    this.handleFormulaNameChange(oldName, newName);
                }
            });
            
            // Store initial formula names
            $('.rgcc-formula-name-input').each(function() {
                $(this).data('previous-name', $(this).val());
            });
            
            // ... existing event bindings ...
        }

        /**
         * Handle formula name changes to maintain proper references
         */
        handleFormulaNameChange(oldName, newName) {
            // Update the formula mapping
            if (window.formulaTools && window.formulaTools.formulaMapping) {
                const mapping = window.formulaTools.formulaMapping;
                
                // Find the formula ID associated with the old name
                const formulaId = mapping[oldName];
                if (formulaId) {
                    // Update the mapping
                    mapping[formulaId] = newName;
                    mapping[newName] = formulaId;
                    delete mapping[oldName];
                    
                    console.log(`Updated formula mapping: ${formulaId} now maps to "${newName}"`);
                    
                    // If there's a result stored with the old name, transfer it to the new name
                    if (window.formulaTools.formulaResults && window.formulaTools.formulaResults[oldName] !== undefined) {
                        window.formulaTools.formulaResults[newName] = window.formulaTools.formulaResults[oldName];
                        delete window.formulaTools.formulaResults[oldName];
                        console.log(`Transferred formula result from "${oldName}" to "${newName}"`);
                    }
                    
                    // Re-evaluate formulas to update references
                    this.evaluateAllFormulas();
                }
            }
        }
    }
    
    // Create instance
    const formulaCondition = new FormulaCondition();
    
    // Add global debugging tools for formulas
    window.formulaTools = {
        formulaResults: {}, // Make sure we initialize the results object
        
        evaluateFormulas: function() {
            // console.clear();
            console.log('%c FORMULA EVALUATION DEBUGGING ', 'background: #4CAF50; color: white; font-size: 12px; padding: 5px;');
            console.log('Field values available:', formulaCondition.getFieldValues());
            
            // Clear previous results
            this.formulaResults = {};
            
            // Evaluate all formulas in order
            formulaCondition.evaluateAllFormulas();
            
            console.log('Formula evaluation complete. Results:', this.formulaResults);
        },
        
        testFormula: function(expression) {
            // console.clear();
            console.log('%c TESTING FORMULA EXPRESSION ', 'background: #2196F3; color: white; font-size: 12px; padding: 5px;');
            console.log('Expression to test:', expression);
            const fieldValues = formulaCondition.getFieldValues();
            console.log('Available field values:', fieldValues);
            
            try {
                const normalized = formulaCondition.normalizeExpression(expression, fieldValues);
                console.log('Normalized expression:', normalized);
                
                let result;
                if (normalized.includes('if') && normalized.includes('else')) {
                    result = formulaCondition.evaluateIfElseExpression(normalized, fieldValues);
                } else {
                    result = formulaCondition.evaluateSimpleExpression(normalized, fieldValues);
                }
                
                console.log('%c RESULT: ' + result, 'background: #4CAF50; color: white; font-size: 14px; padding: 5px;');
                return result;
            } catch (error) {
                console.error('Formula test failed:', error);
                return 'ERROR: ' + error.message;
            }
        },
        
        getFieldValues: function() {
            return formulaCondition.getFieldValues();
        },
        
        // Add a test formula function that will manually add a formula for testing
        addTestFormula: function(expression) {
            console.log('Adding test formula with expression:', expression);
            
            // Create a new formula element
            const $container = $('.rgcc-formulas-container');
            const formulaCount = $container.children().length + 1;
            const formulaName = `Test Formula ${formulaCount}`;
            
            // Create the formula HTML structure
            const $newFormula = $('<div class="rgcc-formula-item"></div>');
            $newFormula.append(`
                <div class="rgcc-formula-item-header">
                    <input type="text" class="rgcc-formula-name-input" value="${formulaName}" />
                    <span class="rgcc-formula-reference-id">{formula_${formulaCount}}</span>
                    <div class="rgcc-formula-actions">
                        <button type="button" class="rgcc-formula-settings" title="Formula Settings"><i class="fas fa-cog"></i></button>
                        <button type="button" class="rgcc-delete-formula" title="Delete Formula"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
                <div class="rgcc-formula-expression">
                    <input type="text" name="formula_expression[]" class="widefat" value="${expression}" placeholder="Build your formula here...">
                </div>
                <div class="rgcc-formula-settings-panel" style="display: none;">
                    <div class="rgcc-setting-row">
                        <label>Unit Symbol</label>
                        <input type="text" name="formula_unit_symbol[]" class="widefat" value="$">
                    </div>
                </div>
            `);
            
            // Initialize toggle functionality
            $newFormula.find('.rgcc-hide-formula-toggle').on('change', function() {
                const $hidden = $(this).siblings('.rgcc-hidden-state');
                $hidden.val($(this).prop('checked') ? '1' : '0');
            });
            
            // Add the formula to the container
            $container.append($newFormula);
            console.log('Test formula added successfully!');
            
            // Return the new formula for reference
            return {
                element: $newFormula,
                name: formulaName,
                expression: expression
            };
        }
    };
    
    // Listen for debug button
    $('#rgcc-debug-formulas').on('click', function() {
        // console.clear();
        console.log('%c FORMULA DEBUGGING ', 'background: #FF5722; color: white; font-size: 14px; padding: 5px;');
        console.table(formulaCondition.getFieldValues());
        formulaCondition.evaluateAllFormulas();
        alert('Debug info logged to console (press F12 to view)');
    });
    
    // Add formula item setup
    $(document).on('click', '.rgcc-add-formula', function() {
        const $formulasContainer = $('.rgcc-formulas-container');
        const formulaCount = $formulasContainer.children().length + 1;
        const formulaName = `Formula ${formulaCount}`;
        
        // Create new formula item
        const $newFormula = $('<div class="rgcc-formula-item"></div>');
        $newFormula.append(`
            <div class="rgcc-formula-item-header">
                <input type="text" class="rgcc-formula-name-input" name="formula_name[]" value="${formulaName}" />
                <span class="rgcc-formula-reference-id">{formula_${formulaCount}}</span>
                <div class="rgcc-formula-actions">
                    <button type="button" class="rgcc-formula-settings" title="Formula Settings"><i class="fas fa-cog"></i></button>
                    <button type="button" class="rgcc-delete-formula" title="Delete Formula"><i class="fas fa-trash"></i></button>
                </div>
            </div>
            <div class="rgcc-formula-expression">
                <input type="text" name="formula_expression[]" class="widefat" placeholder="Build your formula here...">
            </div>
            <div class="rgcc-formula-settings-panel" style="display: none;">
                <div class="rgcc-setting-row">
                    <label>Unit Symbol</label>
                    <input type="text" name="formula_unit_symbol[]" class="widefat" value="$">
                </div>
            </div>
        `);
        
        // Add to DOM
        $formulasContainer.append($newFormula);
        
        // Initialize toggle functionality
        $newFormula.find('.rgcc-hide-formula-toggle').on('change', function() {
            const $hidden = $(this).siblings('.rgcc-hidden-state');
            $hidden.val($(this).prop('checked') ? '1' : '0');
        });
    });
    
    // Setup toggle switches for all formula items (for existing formulas)
    $(document).on('ready', function() {
        // Initialize toggle functionality for existing formulas
        $('.rgcc-hide-formula-toggle').on('change', function() {
            const $hidden = $(this).siblings('.rgcc-hidden-state');
            $hidden.val($(this).prop('checked') ? '1' : '0');
        });
        
        // Set initial toggle state based on hidden input value for existing formulas
        $('.rgcc-hidden-state').each(function() {
            const $toggle = $(this).siblings('.rgcc-hide-formula-toggle');
            $toggle.prop('checked', $(this).val() === '1');
        });
        
        // Update formula reference displays for existing formulas
        updateExistingFormulaReferences();
    });
    
    // Function to update the reference ID display for existing formulas
    function updateExistingFormulaReferences() {
        $('.rgcc-formula-item').each(function(index) {
            const $formulaItem = $(this);
            const position = index + 1;
            const $formulaHeader = $formulaItem.find('.rgcc-formula-item-header');
            
            // Check if there's an old reference display (div with inline styles)
            const $oldReference = $formulaHeader.find('div[style*="color: rgb(25, 123, 255)"]');
            
            if ($oldReference.length > 0) {
                // Replace old reference with new styled span
                $oldReference.replaceWith(`<span class="rgcc-formula-reference-id">{formula_${position}}</span>`);
                console.log(`Updated reference display for formula at position ${position}`);
            } else {
                // Check if there's no reference display at all
                const $existingRef = $formulaHeader.find('.rgcc-formula-reference-id');
                if ($existingRef.length === 0) {
                    // Add the reference display before the actions div
                    $formulaHeader.find('.rgcc-formula-actions').before(`<span class="rgcc-formula-reference-id">{formula_${position}}</span>`);
                    console.log(`Added reference display for formula at position ${position}`);
                }
            }
        });
    }
    
    // Also run the update when the page fully loads
    $(window).on('load', function() {
        setTimeout(updateExistingFormulaReferences, 500);
    });
    
    // Auto-create a test formula if none exist (fires after page is fully loaded)
    setTimeout(function() {
        const $formulas = $('.rgcc-formula-item');
        // if ($formulas.length === 0) {
        //     console.log('No formulas found, creating a sample formula for testing');
        //     window.formulaTools.addTestFormula('if (10 > 5) { 100 } else { 50 }');
        // } else
         {
            console.log(`Found ${$formulas.length} existing formula(s)`);
            
            // Check if formulas have expressions
            let hasValidFormula = false;
            $formulas.each(function() {
                const $inputs = $(this).find('input').not('.rgcc-formula-name-input');
                $inputs.each(function() {
                    const val = $(this).val();
                    if (val && val.includes('{') && val.includes('}')) {
                        console.log('Found valid formula expression:', val);
                        hasValidFormula = true;
                    }
                });
            });
            
            // If no valid formulas found, create a sample one
            // if (!hasValidFormula) {
            //     console.log('No valid formula expressions found, creating a sample one');
            //     window.formulaTools.addTestFormula('if (10 > 5) { 100 } else { 50 }');
            // }
        }
    }, 1000);
}); 