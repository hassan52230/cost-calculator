/**
 * Formula Reference Fix
 * 
 * This script fixes an issue with formula references not updating when formula names change.
 * It creates a robust mapping between formula positions (formula_1, formula_2) and their names,
 * and ensures formula references continue to work after formula names are changed.
 */
jQuery(document).ready(function($) {
    // Wait for the calculator to fully initialize
    setTimeout(function() {
        console.log('Initializing direct if-else formula reference fix...');
        
        // Make sure formula tools exists
        if (!window.formulaTools) {
            console.error('Formula tools not found, cannot apply formula reference fix');
            return;
        }
        
        // ===== DIRECT MATH FUNCTION ACCESS =====
        // Define Math functions directly in window for global access
        // This ensures functions like round() work without Math. prefix
        console.log('Setting up global Math function proxies...');
        const mathFunctions = [
            'abs', 'acos', 'acosh', 'asin', 'asinh', 'atan', 'atanh', 'atan2', 
            'ceil', 'cbrt', 'expm1', 'clz32', 'cos', 'cosh', 'exp', 'floor', 
            'fround', 'hypot', 'imul', 'log', 'log1p', 'log2', 'log10', 'max', 
            'min', 'pow', 'random', 'round', 'sign', 'sin', 'sinh', 'sqrt', 
            'tan', 'tanh', 'trunc'
        ];
        
        // Set up each Math function globally
        mathFunctions.forEach(fn => {
            if (typeof window[fn] === 'undefined') {
                window[fn] = function() {
                    return Math[fn].apply(Math, arguments);
                };
                console.log(`Defined global Math function proxy: ${fn}()`);
            }
        });
        
        // ===== CUSTOM FORMULA EVALUATION FUNCTION =====
        // Create a safer custom evaluate function that handles Math functions
        function safeEvaluate(expression) {
            if (!expression || typeof expression !== 'string') {
                return 0;
            }
            
            try {
                // Clean up the expression first
                expression = expression.trim();
                
                // Add Math. prefix to math functions if needed
                let processedExpr = expression;
                mathFunctions.forEach(fn => {
                    // Only add Math. prefix for standalone function calls, not within other words
                    const regex = new RegExp(`(^|[^a-zA-Z0-9_])${fn}\\(`, 'g');
                    processedExpr = processedExpr.replace(regex, `$1Math.${fn}(`);
                });
                
                console.log(`Safe evaluate of expression: ${processedExpr}`);
                
                // Use a safe evaluation approach with Function instead of eval
                const evaluator = new Function('return ' + processedExpr);
                const result = evaluator();
                
                // Ensure we have a valid number
                return isNaN(result) ? 0 : parseFloat(result);
            } catch (error) {
                console.error(`Error in safe evaluate: ${error.message}`);
                return 0;
            }
        }
        
        // Store original functions for patching
        const originalEvaluateAllFormulas = window.formulaTools.evaluateAllFormulas;
        const originalEvaluateFormula = window.formulaTools.evaluateFormula;
        const originalUpdateFormulaResult = window.formulaTools.updateFormulaResult;
        const originalEvaluateSimpleExpression = window.formulaTools.evaluateSimpleExpression;
        const originalReplaceFieldReferences = window.formulaTools.replaceFieldReferences;
        const originalEvaluateIfElseExpression = window.formulaTools.evaluateIfElseExpression;
        
        // Create formula mapping storage if it doesn't exist
        window.formulaTools.formulaMapping = window.formulaTools.formulaMapping || {};
        
        // ===== DIRECT PATCH FOR FORMULA REFERENCES =====
        // Instead of overriding everything, we'll directly patch only the formula reference handling
        // This ensures we maintain compatibility with the original code flow
        
        // Backup original methods we need to modify
        const originalReplaceFormulaReferences = window.formulaTools.replaceFormulaReferences;
        
        // Replace just the formula reference handling in the evaluateFormula method
        const originalFormulaReferencesRegex = /\{\s*formula\s*[_\s]?\s*(\d+)\s*\}/gi;
        
        // Direct patch to handle formula references before any other processing
        const patchFormulaReferences = function(expression) {
            if (!expression || typeof expression !== 'string') {
                return expression;
            }
            
            return expression.replace(originalFormulaReferencesRegex, function(fullMatch, formulaNumber) {
                const formulaId = "formula_" + formulaNumber;
                
                console.log(`Found formula reference: "${fullMatch}" (standardized to "${formulaId}")`);
                
                // First try to get the result directly by formula ID
                if (window.formulaTools.formulaResults && 
                    window.formulaTools.formulaResults[formulaId] !== undefined) {
                    const value = window.formulaTools.formulaResults[formulaId];
                    console.log(`Using formula value directly: ${value}`);
                    return value;
                }
                
                // Then try to get the result by mapped formula name
                if (window.formulaTools.formulaMapping && window.formulaTools.formulaMapping[formulaId]) {
                    const mappedName = window.formulaTools.formulaMapping[formulaId];
                    
                    if (window.formulaTools.formulaResults && 
                        window.formulaTools.formulaResults[mappedName] !== undefined) {
                        const value = window.formulaTools.formulaResults[mappedName];
                        console.log(`Using mapped formula value: ${value}`);
                        return value;
                    }
                }
                
                // If still nothing, fallback to original behavior
                return fullMatch;
            });
        };
        
        // ===== FIX FOR THE IF-ELSE TOKENIZATION ISSUE =====
        // Override the replaceFieldReferences method to properly handle if-else syntax
        window.formulaTools.replaceFieldReferences = function(expression, fieldValues) {
            console.log(`[Direct patch] replaceFieldReferences called for: ${expression}`);
            
            if (!expression || typeof expression !== 'string') {
                return expression;
            }
            
            // Check if it's an if-else expression
            if (expression.includes('if') && expression.includes('else')) {
                console.log('Detected if-else expression, using special handling');
                
                try {
                    // Pattern for if-else with proper curly braces
                    const ifElsePattern = /if\s*\(\s*([^)]+)\s*\)\s*\{\s*([^}]+)\s*\}\s*else\s*\{\s*([^}]+)\s*\}/;
                    const match = expression.match(ifElsePattern);
                    
                    if (match) {
                        const condition = match[1].trim();
                        const trueBranch = match[2].trim();
                        const falseBranch = match[3].trim();
                        
                        console.log(`If condition: ${condition}`);
                        console.log(`True branch: ${trueBranch}`);
                        console.log(`False branch: ${falseBranch}`);
                        
                        // Replace field references in each part separately
                        const processedCondition = originalReplaceFieldReferences.call(this, condition, fieldValues);
                        const processedTrueBranch = originalReplaceFieldReferences.call(this, trueBranch, fieldValues);
                        const processedFalseBranch = originalReplaceFieldReferences.call(this, falseBranch, fieldValues);
                        
                        // Reconstruct the if-else with proper syntax
                        const result = `if (${processedCondition}) { ${processedTrueBranch} } else { ${processedFalseBranch} }`;
                        console.log(`Fixed if-else syntax: ${result}`);
                        return result;
                    }
                } catch (error) {
                    console.error(`Error in if-else fix: ${error.message}`);
                    // Fall back to original method
                }
            }
            
            // For non-if-else expressions, use the original method
            return originalReplaceFieldReferences.call(this, expression, fieldValues);
        };
        
        // ===== ALSO FIX THE FIELD TOKEN REPLACEMENT ISSUE =====
        // This error happens in the original code when field references are replaced with tokens
        // and then not properly processed
        const originalNormalizeExpression = window.formulaTools.normalizeExpression;
        
        if (originalNormalizeExpression) {
            window.formulaTools.normalizeExpression = function(expression, fieldValues) {
                console.log(`[Direct patch] normalizeExpression called for: ${expression}`);
                
                if (!expression || typeof expression !== 'string') {
                    return expression;
                }
                
                // First normalize as usual
                let normalized = originalNormalizeExpression.call(this, expression, fieldValues);
                
                // Fix the token replacement issue for if-else
                if (normalized && normalized.includes('if') && normalized.includes('else') && 
                    (normalized.includes('__FIELD_TOKEN_') || normalized.includes(')0 else 0'))) {
                    
                    console.log('Fixing tokenized if-else syntax');
                    
                    // Look for the pattern if(...) token else token
                    const tokenizedIfElsePattern = /if\s*\(\s*([^)]+)\s*\)\s*(__FIELD_TOKEN_\d+|[^{]\S*)\s*else\s*(__FIELD_TOKEN_\d+|[^{]\S*)/;
                    const match = normalized.match(tokenizedIfElsePattern);
                    
                    if (match) {
                        const condition = match[1].trim();
                        const trueBranch = match[2].trim();
                        const falseBranch = match[3].trim();
                        
                        // Reconstruct with proper curly braces
                        normalized = `if (${condition}) { ${trueBranch} } else { ${falseBranch} }`;
                        console.log(`Fixed tokenized if-else: ${normalized}`);
                    }
                    
                    // Also look for the specific pattern that's failing: if (X > Y)0 else 0
                    const directPattern = /if\s*\(\s*([^)]+)\s*\)(\d+)\s*else\s*(\d+)/;
                    const directMatch = normalized.match(directPattern);
                    
                    if (directMatch) {
                        const condition = directMatch[1].trim();
                        const trueBranch = directMatch[2].trim();
                        const falseBranch = directMatch[3].trim();
                        
                        // Reconstruct with proper curly braces
                        normalized = `if (${condition}) { ${trueBranch} } else { ${falseBranch} }`;
                        console.log(`Fixed direct pattern if-else: ${normalized}`);
                    }
                }
                
                return normalized;
            };
        }
        
        // ===== ADD DIRECT IF-ELSE EVALUATION SUPPORT =====
        // This is a simplified version that works with the token approach
        
        // Override evaluateIfElseExpression to handle custom expressions
        const originalEvaluateIfElse = window.formulaTools.evaluateIfElseExpression;
        
        window.formulaTools.evaluateIfElseExpression = function(expression) {
            console.log(`[Direct patch] evaluateIfElseExpression called with: ${expression}`);
            
            try {
                // First try to directly handle the if-else pattern with proper curly braces
                const ifElsePattern = /if\s*\(\s*([^)]+)\s*\)\s*\{\s*([^}]+)\s*\}\s*else\s*\{\s*([^}]+)\s*\}/;
                const match = expression.match(ifElsePattern);
                
                if (match) {
                    console.log("Using direct if-else evaluation pattern");
                    const condition = match[1];
                    const trueBranch = match[2];
                    const falseBranch = match[3];
                    
                    console.log(`If condition: ${condition}`);
                    console.log(`True branch: ${trueBranch}`);
                    console.log(`False branch: ${falseBranch}`);
                    
                    // Get field values
                    const fieldValues = window.formulaTools.getFieldValues();
                    
                    // First evaluate the condition
                    try {
                        // Process formula references first
                        const condWithFormulaRefs = patchFormulaReferences(condition);
                        
                        // Then evaluate with originalEvaluateSimpleExpression 
                        // which will handle field references properly
                        const conditionValue = originalEvaluateSimpleExpression.call(
                            window.formulaTools, 
                            condWithFormulaRefs, 
                            fieldValues
                        );
                        
                        console.log(`Condition evaluated to: ${conditionValue}`);
                        
                        // Determine which branch to evaluate based on condition result
                        const branchToEvaluate = conditionValue ? trueBranch : falseBranch;
                        
                        // Process formula references in the branch
                        const branchWithFormulaRefs = patchFormulaReferences(branchToEvaluate);
                        
                        // Then evaluate with originalEvaluateSimpleExpression
                        const result = originalEvaluateSimpleExpression.call(
                            window.formulaTools, 
                            branchWithFormulaRefs, 
                            fieldValues
                        );
                        
                        console.log(`Branch evaluated to: ${result}`);
                        return result;
                    } catch (e) {
                        console.error(`Error evaluating if-else directly: ${e.message}`);
                    }
                }
                
                // If we get here, try one more approach for bare if-else without braces
                const bareIfElsePattern = /if\s*\(\s*([^)]+)\s*\)\s*(\S+)\s*else\s*(\S+)/;
                const bareMatch = expression.match(bareIfElsePattern);
                
                if (bareMatch) {
                    console.log("Using bare if-else evaluation pattern");
                    const condition = bareMatch[1];
                    const trueBranch = bareMatch[2];
                    const falseBranch = bareMatch[3];
                    
                    console.log(`Bare if condition: ${condition}`);
                    console.log(`Bare true branch: ${trueBranch}`);
                    console.log(`Bare false branch: ${falseBranch}`);
                    
                    // Get field values
                    const fieldValues = window.formulaTools.getFieldValues();
                    
                    // First evaluate the condition
                    try {
                        // Process formula references first
                        const condWithFormulaRefs = patchFormulaReferences(condition);
                        
                        // Then evaluate with originalEvaluateSimpleExpression
                        const conditionValue = originalEvaluateSimpleExpression.call(
                            window.formulaTools, 
                            condWithFormulaRefs, 
                            fieldValues
                        );
                        
                        console.log(`Bare condition evaluated to: ${conditionValue}`);
                        
                        // Determine which branch to evaluate based on condition result
                        const branchToEvaluate = conditionValue ? trueBranch : falseBranch;
                        
                        // Process formula references in the branch
                        const branchWithFormulaRefs = patchFormulaReferences(branchToEvaluate);
                        
                        // Then evaluate with originalEvaluateSimpleExpression
                        const result = originalEvaluateSimpleExpression.call(
                            window.formulaTools, 
                            branchWithFormulaRefs, 
                            fieldValues
                        );
                        
                        console.log(`Bare branch evaluated to: ${result}`);
                        return result;
                    } catch (e) {
                        console.error(`Error evaluating bare if-else directly: ${e.message}`);
                    }
                }
                
                // Fall back to original implementation for all other cases
                return originalEvaluateIfElse.call(this, expression);
            } catch (error) {
                console.error(`Error in direct if-else patch: ${error.message}`);
                return originalEvaluateIfElse.call(this, expression);
            }
        };
        
        // ===== PATCH FORMULA EVALUATION =====
        // We'll patch the evaluateFormula method to use our direct formula reference handling
        
        const originalEvalFormula = window.formulaTools.evaluateFormula;
        
        window.formulaTools.evaluateFormula = function(expression, index, name, formula) {
            console.log(`[Direct patch] evaluateFormula called for: ${name}`);
            
            if (!expression || typeof expression !== 'string') {
                return originalEvalFormula.call(this, expression, index, name, formula);
            }
            
            try {
                // First, patch formula references using our direct approach
                const patchedExpression = patchFormulaReferences(expression);
                
                // Then let the original evaluateFormula handle the rest
                return originalEvalFormula.call(this, patchedExpression, index, name, formula);
            } catch (error) {
                console.error(`Error in patched evaluateFormula: ${error.message}`);
                return originalEvalFormula.call(this, expression, index, name, formula);
            }
        };
        
        // ===== FORMULA MAPPING FUNCTIONS =====
        // Build formula mapping function
        function buildFormulaMapping() {
            console.log('Building formula position-to-name mapping');
            
            // Reset mapping
            window.formulaTools.formulaMapping = {};
            
            // Map each formula position to its name and vice versa
            $('.rgcc-formula-item').each(function(index) {
                const position = index + 1;
                const formulaName = $(this).find('.rgcc-formula-name-input').val();
                const formulaId = 'formula_' + position;
                
                // Store mapping both ways for easier lookup
                window.formulaTools.formulaMapping[formulaId] = formulaName;
                window.formulaTools.formulaMapping[formulaName] = formulaId;
                
                console.log(`Mapped formula position ${position} to name "${formulaName}" (${formulaId})`);
            });
        }
        
        // ===== ENHANCE updateFormulaResult =====
        window.formulaTools.updateFormulaResult = function(formulaName, result) {
            console.log(`[Direct patch] updateFormulaResult called for: ${formulaName}`);
            
            // Store result with original name
            const numericResult = parseFloat(result);
            if (!isNaN(numericResult) && window.formulaTools.formulaResults) {
                window.formulaTools.formulaResults[formulaName] = numericResult;
                
                // Also store by formula ID if we have a mapping
                const formulaId = window.formulaTools.formulaMapping[formulaName];
                if (formulaId) {
                    window.formulaTools.formulaResults[formulaId] = numericResult;
                    console.log(`Storing result by formula ID: ${formulaId} = ${numericResult}`);
                }
            }
            
            // Call original method
            return originalUpdateFormulaResult.call(this, formulaName, result);
        };
        
        // ===== EVENT HANDLERS =====
        // Add event listener for formula name changes
        $(document).on('input', '.rgcc-formula-name-input', function() {
            const $input = $(this);
            const oldName = $input.data('previous-name');
            const newName = $input.val();
            
            // Store the current name for next change
            $input.data('previous-name', newName);
            
            if (oldName && oldName !== newName) {
                console.log(`Formula name changed from "${oldName}" to "${newName}"`);
                handleFormulaNameChange(oldName, newName);
            }
        });
        
        // Initialize previous names for all formula inputs
        $('.rgcc-formula-name-input').each(function() {
            $(this).data('previous-name', $(this).val());
        });
        
        // Handle formula name changes
        function handleFormulaNameChange(oldName, newName) {
            // Update the formula mapping
            if (window.formulaTools.formulaMapping) {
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
                    
                    // Re-evaluate all formulas to update references
                    window.formulaTools.evaluateAllFormulas();
                }
            }
        }
        
        // Listen for formula reorder events
        $('.rgcc-formula-sortable').on('sortupdate', function() {
            console.log('Formulas reordered, rebuilding mapping and re-evaluating');
            buildFormulaMapping();
            window.formulaTools.evaluateAllFormulas();
        });
        
        // ===== INITIALIZATION =====
        // Build the formula mapping on initialization
        buildFormulaMapping();
        
        // Initial evaluation
        window.formulaTools.evaluateAllFormulas();
        
        console.log('Direct formula reference fix initialized with if-else syntax fix');

        // ===== SPECIFIC DIRECT FIX FOR MALFORMED IF-ELSE SYNTAX =====
        // This is the issue where expressions become 'if (X > Y)0 else 0' without proper curly braces
        
        // Create a translator function to ensure proper if-else syntax
        function ensureProperIfElseSyntax(expression) {
            if (!expression || typeof expression !== 'string') {
                return expression;
            }
            
            // Skip if it already has the proper curly braces structure
            if (expression.includes('{') && expression.includes('}')) {
                return expression;
            }
            
            // Focus on fixing the common pattern: if (X > Y)0 else 0
            const bareBonePattern = /if\s*\(\s*([^)]+)\s*\)\s*(\S+)\s*else\s*(\S+)/;
            const bareBoneMatch = expression.match(bareBonePattern);
            
            if (bareBoneMatch) {
                const condition = bareBoneMatch[1].trim();
                const trueBranch = bareBoneMatch[2].trim();
                const falseBranch = bareBoneMatch[3].trim();
                
                // Reconstruct with proper curly braces
                console.log(`Fixing bare bones if-else: if (${condition})${trueBranch} else ${falseBranch}`);
                return `if (${condition}) { ${trueBranch} } else { ${falseBranch} }`;
            }
            
            return expression;
        }
        
        // Get the original evaluateIfElseExpression implementation
        window.formulaTools.originalEvaluateIfElse = window.formulaTools.evaluateIfElseExpression;
        
        // Completely replace the if-else expression evaluator to ensure it always uses proper syntax
        window.formulaTools.evaluateIfElseExpression = function(expression) {
            console.log(`[Complete override] evaluating if-else expression: ${expression}`);
            
            // First ensure proper syntax
            const fixedExpression = ensureProperIfElseSyntax(expression);
            
            if (fixedExpression !== expression) {
                console.log(`Fixed if-else syntax from "${expression}" to "${fixedExpression}"`);
            }
            
            try {
                // Define patterns that match if-else structures with proper syntax
                const ifElsePattern = /if\s*\(\s*([^)]+)\s*\)\s*\{\s*([^}]+)\s*\}\s*else\s*\{\s*([^}]+)\s*\}/;
                const match = fixedExpression.match(ifElsePattern);
                
                if (match) {
                    const condition = match[1].trim();
                    const trueBranch = match[2].trim();
                    const falseBranch = match[3].trim();
                    
                    console.log(`Evaluating if-else with proper syntax`);
                    console.log(`  Condition: ${condition}`);
                    console.log(`  True branch: ${trueBranch}`);
                    console.log(`  False branch: ${falseBranch}`);
                    
                    // Get field values
                    const fieldValues = window.formulaTools.getFieldValues();
                    
                    // First process formula references in the condition
                    const patchedCondition = patchFormulaReferences(condition);
                    
                    // Evaluate the condition
                    let conditionValue;
                    try {
                        conditionValue = originalEvaluateSimpleExpression.call(
                            window.formulaTools,
                            patchedCondition,
                            fieldValues
                        );
                    } catch (e) {
                        console.error(`Error evaluating condition: ${e.message}`);
                        return 0;
                    }
                    
                    console.log(`Condition evaluated to: ${conditionValue}`);
                    
                    // Determine which branch to evaluate
                    const branchToEvaluate = conditionValue ? trueBranch : falseBranch;
                    console.log(`Using branch: ${branchToEvaluate}`);
                    
                    // Process formula references in the selected branch
                    const patchedBranch = patchFormulaReferences(branchToEvaluate);
                    
                    // Evaluate the selected branch
                    let result;
                    try {
                        result = originalEvaluateSimpleExpression.call(
                            window.formulaTools,
                            patchedBranch,
                            fieldValues
                        );
                    } catch (e) {
                        console.error(`Error evaluating branch: ${e.message}`);
                        return 0;
                    }
                    
                    console.log(`Branch evaluated to: ${result}`);
                    return result;
                }
                
                // If we still can't handle it, fall back to the original implementation
                console.log(`Couldn't match if-else pattern, falling back to original evaluator`);
                return window.formulaTools.originalEvaluateIfElse.call(this, expression);
            } catch (error) {
                console.error(`Error in complete if-else override: ${error.message}`);
                return window.formulaTools.originalEvaluateIfElse.call(this, expression);
            }
        };

        // ===== ALSO HOOK INTO THE EVALUATE FORMULA METHOD TO ENSURE IF-ELSE SYNTAX =====
        // Replace the previous override instead of redeclaring
        window.formulaTools.evaluateFormula = function(expression, index, name, formula) {
            console.log(`[Complete override] evaluateFormula called for: ${name}`);
            
            // Skip non-string expressions
            if (!expression || typeof expression !== 'string') {
                return originalEvalFormula.call(this, expression, index, name, formula);
            }
            
            try {
                // First, check if it's an if-else expression
                if (expression.includes('if') && expression.includes('else')) {
                    // Fix any potential syntax issues with the if-else structure
                    expression = ensureProperIfElseSyntax(expression);
                }
                
                // Then, patch formula references
                const patchedExpression = patchFormulaReferences(expression);
                
                // Let the original evaluateFormula handle the rest
                return originalEvalFormula.call(this, patchedExpression, index, name, formula);
            } catch (error) {
                console.error(`Error in patched evaluateFormula: ${error.message}`);
                return originalEvalFormula.call(this, expression, index, name, formula);
            }
        };
    }, 1000); // Wait 1 second for calculator initialization
}); 