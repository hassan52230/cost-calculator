jQuery(document).ready(function($) {
    console.log('Calculator conditions script loaded and initialized');
    
    // Initialize condition builder
    function initConditionBuilder() {
        // Initialize existing conditions or create a default one if none exists
        if ($('.rgcc-conditions-container .rgcc-condition-card').length === 0) {
            addNewCondition();
        } else {
            $('.rgcc-conditions-container .rgcc-condition-card').each(function() {
                initConditionCard($(this));
            });
        }
        
        // Add new condition button handler
        $('.rgcc-add-condition').on('click', function() {
            addNewCondition();
        });
        
        // Auto-validate conditions when switching to preview tab
        $('.rgcc-formula-tab[data-tab="preview"]').on('click', function() {
            validateAndSaveAllConditions();
        });
        
        // Save all conditions before form submission
        $('#calculator-form').on('submit', function() {
            validateAndSaveAllConditions();
        });
    }
    
    // Add a new condition card
    function addNewCondition() {
        // Clone the template
        const $template = $('#rgcc-condition-template');
        const $newCondition = $template.children().first().clone();
        
        // Set a default name
        const conditionCount = $('.rgcc-conditions-container .rgcc-condition-card').length + 1;
        $newCondition.find('.rgcc-condition-name').val('Condition ' + conditionCount);
        
        // Add to container
        $('.rgcc-conditions-container').append($newCondition);
        
        // Initialize the new condition card
        initConditionCard($newCondition);
    }
    
    // Initialize a condition card
    function initConditionCard($card) {
        // Populate fields and formulas in all dropdowns
        populateFieldsAndFormulas($card);
        
        // Initialize event handlers
        initConditionCardHandlers($card);
    }
    
    // Initialize event handlers for a condition card
    function initConditionCardHandlers($card) {
        // Condition active toggle
        $card.find('.rgcc-condition-active').on('change', function() {
            $card.attr('data-condition-active', $(this).is(':checked'));
        });
        
        // Duplicate condition
        $card.find('.rgcc-condition-duplicate').on('click', function() {
            const $clone = $card.clone(true);
            const newName = $card.find('.rgcc-condition-name').val() + ' (Copy)';
            $clone.find('.rgcc-condition-name').val(newName);
            $card.after($clone);
            initConditionCard($clone);
        });
        
        // Delete condition
        $card.find('.rgcc-condition-delete').on('click', function() {
            if (confirm('Are you sure you want to delete this condition?')) {
                $card.remove();
            }
        });
        
        // Add condition group
        $card.find('.rgcc-add-condition-group').on('click', function() {
            const $groups = $card.find('.rgcc-condition-groups');
            const $lastGroup = $groups.children().last();
            const $newGroup = $lastGroup.clone(true);
            
            // Clear values in the new group
            $newGroup.find('.rgcc-condition-rows').html('');
            addConditionRow($newGroup.find('.rgcc-condition-rows'));
            
            $groups.append($newGroup);
            populateFieldsAndFormulas($newGroup);
        });
        
        // Delete condition group
        $card.find('.rgcc-delete-group').on('click', function() {
            const $groups = $card.find('.rgcc-condition-groups');
            // Don't delete the last group
            if ($groups.children().length > 1) {
                $(this).closest('.rgcc-condition-group').remove();
            } else {
                alert('You cannot delete the last condition group.');
            }
        });
        
        // Add condition row
        $card.find('.rgcc-add-condition-row').on('click', function() {
            const $rows = $(this).closest('.rgcc-condition-group').find('.rgcc-condition-rows');
            addConditionRow($rows);
            populateFieldsAndFormulas($rows.children().last());
        });
        
        // Delete condition row
        $card.on('click', '.rgcc-delete-condition-row', function() {
            const $rows = $(this).closest('.rgcc-condition-rows');
            // Don't delete the last row
            if ($rows.children().length > 1) {
                $(this).closest('.rgcc-condition-row').remove();
            } else {
                alert('You cannot delete the last condition.');
            }
        });
        
        // Add then action
        $card.find('.rgcc-add-then-action').on('click', function() {
            const $actions = $card.find('.rgcc-then-actions');
            addActionRow($actions);
            populateFieldsAndFormulas($actions.children().last());
        });
        
        // Add else action
        $card.find('.rgcc-add-else-action').on('click', function() {
            const $actions = $card.find('.rgcc-else-actions');
            addActionRow($actions);
            populateFieldsAndFormulas($actions.children().last());
        });
        
        // Delete action
        $card.on('click', '.rgcc-delete-action', function() {
            const $actions = $(this).closest('.rgcc-then-actions, .rgcc-else-actions');
            // Don't delete the last action
            if ($actions.children().length > 1) {
                $(this).closest('.rgcc-action-row').remove();
            } else {
                alert('You cannot delete the last action.');
            }
        });
        
        // Toggle else section
        $card.find('.rgcc-has-else').on('change', function() {
            const $elseSection = $card.find('.rgcc-else-actions');
            const $addElseButton = $card.find('.rgcc-add-else-action');
            
            if ($(this).is(':checked')) {
                $elseSection.show();
                $addElseButton.show();
                
                // Add a default action row if none exists
                if ($elseSection.children().length === 0) {
                    addActionRow($elseSection);
                    populateFieldsAndFormulas($elseSection.children().last());
                }
            } else {
                $elseSection.hide();
                $addElseButton.hide();
            }
        });
        
        // Toggle value dropdowns based on operator
        $card.on('change', '.rgcc-operator', function() {
            const operator = $(this).val();
            const $valueWrapper = $(this).closest('.rgcc-condition-row').find('.rgcc-value-wrapper');
            const $input = $valueWrapper.find('.rgcc-condition-value');
            const $dropdown = $valueWrapper.find('.rgcc-condition-value-dropdown');
            
            // Show text input for most operators
            $input.show();
            $dropdown.hide();
            
            // For is_empty and is_not_empty, hide the value input
            if (operator === 'is_empty' || operator === 'is_not_empty') {
                $input.hide();
            }
        });
        
        // Toggle value input based on action type
        $card.on('change', '.rgcc-action-type', function() {
            const actionType = $(this).val();
            const $valueWrapper = $(this).closest('.rgcc-action-row').find('.rgcc-action-value-wrapper');
            
            // Show value input for certain actions
            if (actionType === 'set_value' || actionType === 'set_formula' || actionType === 'set_discount') {
                $valueWrapper.show();
            } else {
                $valueWrapper.hide();
            }
            
            // Adjust the input description based on action type
            let placeholder = 'Value';
            if (actionType === 'set_discount') {
                placeholder = 'Discount % (e.g. 10)';
            } else if (actionType === 'set_formula') {
                placeholder = 'Formula value';
            }
            $valueWrapper.find('.rgcc-action-value').attr('placeholder', placeholder);
        });
        
        // Update source field options when source type changes
        $card.on('change', '.rgcc-source-type', function() {
            const sourceType = $(this).val();
            const $sourceSelect = $(this).closest('.rgcc-condition-row').find('.rgcc-source');
            
            populateSourceOptions($sourceSelect, sourceType === 'field' ? getAllFields() : getAllFormulas());
        });
        
        // Update target field options when target type changes
        $card.on('change', '.rgcc-target-type', function() {
            const targetType = $(this).val();
            const $targetSelect = $(this).closest('.rgcc-action-row').find('.rgcc-target');
            
            populateSourceOptions($targetSelect, targetType === 'field' ? getAllFields() : getAllFormulas());
        });
        
        // Test condition button
        $card.find('.rgcc-test-condition').on('click', function() {
            if (validateCondition($card)) {
                // Switch to preview tab
                $('.rgcc-formula-tab[data-tab="preview"]').click();
                
                // Alert
                alert('Condition applied. Check the preview tab to see results.');
            } else {
                alert('Please complete all required fields in the condition.');
            }
        });
        
        // Validate the condition
        function validateCondition($card) {
            let isValid = true;
            
            // Check if all condition rows are valid
            $card.find('.rgcc-condition-row').each(function() {
                const $row = $(this);
                const sourceType = $row.find('.rgcc-source-type').val();
                const source = $row.find('.rgcc-source').val();
                const operator = $row.find('.rgcc-operator').val();
                
                if (!sourceType || !source || !operator) {
                    isValid = false;
                    return false; // break loop
                }
                
                // Check for value unless using is_empty or is_not_empty
                if (operator !== 'is_empty' && operator !== 'is_not_empty') {
                    const value = $row.find('.rgcc-condition-value').val();
                    if (!value && value !== '0') {
                        isValid = false;
                        return false; // break loop
                    }
                }
            });
            
            // Check if all then actions are valid
            $card.find('.rgcc-then-actions .rgcc-action-row').each(function() {
                const $row = $(this);
                const actionType = $row.find('.rgcc-action-type').val();
                const targetType = $row.find('.rgcc-target-type').val();
                const target = $row.find('.rgcc-target').val();
                
                if (!actionType || !targetType || !target) {
                    isValid = false;
                    return false; // break loop
                }
                
                // Check for value if action is set_value, set_formula, or set_discount
                if (actionType === 'set_value' || actionType === 'set_formula' || actionType === 'set_discount') {
                    const value = $row.find('.rgcc-action-value').val();
                    if (!value && value !== '0') {
                        isValid = false;
                        return false; // break loop
                    }
                }
            });
            
            // Check if all else actions are valid (if enabled)
            if ($card.find('.rgcc-has-else').is(':checked')) {
                $card.find('.rgcc-else-actions .rgcc-action-row').each(function() {
                    const $row = $(this);
                    const actionType = $row.find('.rgcc-action-type').val();
                    const targetType = $row.find('.rgcc-target-type').val();
                    const target = $row.find('.rgcc-target').val();
                    
                    if (!actionType || !targetType || !target) {
                        isValid = false;
                        return false; // break loop
                    }
                    
                    // Check for value if action is set_value, set_formula, or set_discount
                    if (actionType === 'set_value' || actionType === 'set_formula' || actionType === 'set_discount') {
                        const value = $row.find('.rgcc-action-value').val();
                        if (!value && value !== '0') {
                            isValid = false;
                            return false; // break loop
                        }
                    }
                });
            }
            
            // Update the UI based on validation result
            if (isValid) {
                $card.find('.rgcc-status-valid').show();
                $card.find('.rgcc-status-invalid').hide();
            } else {
                $card.find('.rgcc-status-valid').hide();
                $card.find('.rgcc-status-invalid').show();
            }
            
            return isValid;
        }
    }
    
    // Add a new condition row to a container
    function addConditionRow($container) {
        const rowHtml = `
            <div class="rgcc-condition-row">
                <select class="rgcc-source-type">
                    <option value="field">${'Field'}</option>
                    <option value="formula">${'Formula'}</option>
                </select>
                
                <select class="rgcc-source">
                    <option value="">${'Select...'}</option>
                    <!-- Will be populated via JS -->
                </select>
                
                <select class="rgcc-operator">
                    <option value="equals">${'equals'}</option>
                    <option value="not_equals">${'does not equal'}</option>
                    <option value="greater_than">${'is greater than'}</option>
                    <option value="less_than">${'is less than'}</option>
                    <option value="greater_equals">${'is greater than or equal to'}</option>
                    <option value="less_equals">${'is less than or equal to'}</option>
                    <option value="contains">${'contains'}</option>
                    <option value="not_contains">${'does not contain'}</option>
                    <option value="is_empty">${'is empty'}</option>
                    <option value="is_not_empty">${'is not empty'}</option>
                </select>
                
                <div class="rgcc-value-wrapper">
                    <input type="text" class="rgcc-condition-value" placeholder="${'Value'}">
                    <select class="rgcc-condition-value-dropdown" style="display:none;">
                        <!-- Will be populated dynamically when needed -->
                    </select>
                </div>
                
                <button type="button" class="rgcc-delete-condition-row" title="${'Remove'}">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        $container.append(rowHtml);
    }
    
    // Add a new action row to a container
    function addActionRow($container) {
        const rowHtml = `
            <div class="rgcc-action-row">
                <select class="rgcc-action-type">
                    <option value="show">${'Show'}</option>
                    <option value="hide">${'Hide'}</option>
                    <option value="enable">${'Enable'}</option>
                    <option value="disable">${'Disable'}</option>
                    <option value="set_value">${'Set Value'}</option>
                    <option value="set_formula">${'Override Formula'}</option>
                    <option value="set_discount">${'Apply Discount'}</option>
                </select>
                
                <select class="rgcc-target-type">
                    <option value="field">${'Field'}</option>
                    <option value="formula">${'Formula'}</option>
                </select>
                
                <select class="rgcc-target">
                    <option value="">${'Select...'}</option>
                    <!-- Will be populated via JS -->
                </select>
                
                <div class="rgcc-action-value-wrapper">
                    <input type="text" class="rgcc-action-value" placeholder="${'Value'}">
                    <select class="rgcc-action-value-dropdown" style="display:none;">
                        <!-- Will be populated dynamically when needed -->
                    </select>
                </div>
                
                <button type="button" class="rgcc-delete-action" title="${'Remove'}">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        $container.append(rowHtml);
    }
    
    // Populate fields and formulas in dropdowns
    function populateFieldsAndFormulas($element) {
        const fields = getAllFields();
        const formulas = getAllFormulas();
        
        console.log('Available fields:', fields);
        console.log('Available formulas:', formulas);

        // Populate source dropdowns
        $element.find('.rgcc-source-type').each(function() {
            const $sourceType = $(this);
            const $sourceSelect = $sourceType.closest('.rgcc-condition-row').find('.rgcc-source');
            
            // Initial population
            populateSourceOptions($sourceSelect, $sourceType.val() === 'field' ? fields : formulas);
        });
        
        // Populate target dropdowns
        $element.find('.rgcc-target-type').each(function() {
            const $targetType = $(this);
            const $targetSelect = $targetType.closest('.rgcc-action-row').find('.rgcc-target');
            
            // Initial population
            populateSourceOptions($targetSelect, $targetType.val() === 'field' ? fields : formulas);
        });
    }

    // Helper function to populate select options
    function populateSourceOptions($select, items) {
        // Keep the first option (Select...)
        const firstOption = $select.find('option').first();
        $select.empty().append(firstOption);
        
        // Add each item
        if (items && items.length > 0) {
            items.forEach(item => {
                if (item && item.id && item.label) {
                    $select.append(`<option value="${item.id}">${item.label}</option>`);
                }
            });
        } else {
            console.warn('No items available to populate dropdown');
        }
    }

    // Get all calculator fields
    function getAllFields() {
        const fields = [];
        $('.rgcc-field').each(function() {
            const id = $(this).attr('id') || $(this).data('field-id');
            let label = $(this).find('.rgcc-field-header-title').text() || 
                       $(this).find('.field-label').val();
                       
            // If label is still empty, try other methods
            if (!label || label.trim() === '') {
                label = $(this).find('input[name="field_label[]"]').val() || 
                        'Field ' + id;
            }
            
            if (id) {
                fields.push({ id, label: label.trim() });
            }
        });
        return fields;
    }

    // Get all calculator formulas
    function getAllFormulas() {
        const formulas = [];
        $('.rgcc-formula-item').each(function() {
            const id = $(this).attr('id') || $(this).data('formula-id');
            let label = $(this).find('.rgcc-formula-name').text() || 
                       $(this).find('.formula-name').val() ||
                       $(this).find('input[name="formula_name[]"]').val();
            
            // If label is still empty, try other methods
            if (!label || label.trim() === '') {
                label = 'Formula ' + id;
            }
            
            if (id) {
                formulas.push({ id, label: label.trim() });
            }
        });
        
        // If no formulas found through standard methods, try finding through inputs
        if (formulas.length === 0) {
            $('input[name^="formula_name"]').each(function(index) {
                const formulaId = 'formula_' + (index + 1);
                const formulaName = $(this).val() || 'Formula ' + (index + 1);
                formulas.push({ 
                    id: formulaId,
                    label: formulaName.trim()
                });
            });
        }
        
        return formulas;
    }
    
    // Validate and save all conditions to the hidden input
    function validateAndSaveAllConditions() {
        const conditions = [];
        
        $('.rgcc-conditions-container .rgcc-condition-card').each(function() {
            const $card = $(this);
            const isValid = validateCondition($card);
            
            if (isValid) {
                conditions.push(extractConditionData($card));
            }
        });
        
        // Save to hidden input
        console.log('Saving conditions to hidden input:', conditions);
        $('#calculator_conditions').val(JSON.stringify(conditions));
        
        return conditions;
    }
    
    // Extract condition data from a card
    function extractConditionData($card) {
        const conditionData = {
            name: $card.find('.rgcc-condition-name').val() || 'Condition',
            active: $card.find('.rgcc-condition-active').is(':checked'),
            groups: []
        };
        
        // Extract all condition groups
        $card.find('.rgcc-condition-group').each(function() {
            const $group = $(this);
            const groupData = {
                operator: $group.find('.rgcc-group-operator').val() || 'and',
                conditions: []
            };
            
            // Extract all conditions in this group
            $group.find('.rgcc-condition-row').each(function() {
                const $row = $(this);
                groupData.conditions.push({
                    sourceType: $row.find('.rgcc-source-type').val(),
                    source: $row.find('.rgcc-source').val(),
                    operator: $row.find('.rgcc-operator').val(),
                    value: $row.find('.rgcc-condition-value').val()
                });
            });
            
            conditionData.groups.push(groupData);
        });
        
        // Extract then actions
        conditionData.thenActions = [];
        $card.find('.rgcc-then-actions .rgcc-action-row').each(function() {
            const $row = $(this);
            conditionData.thenActions.push({
                actionType: $row.find('.rgcc-action-type').val(),
                targetType: $row.find('.rgcc-target-type').val(),
                target: $row.find('.rgcc-target').val(),
                value: $row.find('.rgcc-action-value').val()
            });
        });
        
        // Extract else actions if enabled
        if ($card.find('.rgcc-has-else').is(':checked')) {
            conditionData.elseActions = [];
            $card.find('.rgcc-else-actions .rgcc-action-row').each(function() {
                const $row = $(this);
                conditionData.elseActions.push({
                    actionType: $row.find('.rgcc-action-type').val(),
                    targetType: $row.find('.rgcc-target-type').val(),
                    target: $row.find('.rgcc-target').val(),
                    value: $row.find('.rgcc-action-value').val()
                });
            });
        }
        
        return conditionData;
    }
    
    // Validate a condition card
    function validateCondition($card) {
        let isValid = true;
        
        // Check if all condition rows are valid
        $card.find('.rgcc-condition-row').each(function() {
            const $row = $(this);
            const sourceType = $row.find('.rgcc-source-type').val();
            const source = $row.find('.rgcc-source').val();
            const operator = $row.find('.rgcc-operator').val();
            
            if (!sourceType || !source || !operator) {
                isValid = false;
                return false; // break loop
            }
            
            // Check for value unless using is_empty or is_not_empty
            if (operator !== 'is_empty' && operator !== 'is_not_empty') {
                const value = $row.find('.rgcc-condition-value').val();
                if (!value && value !== '0') {
                    isValid = false;
                    return false; // break loop
                }
            }
        });
        
        // Check if all then actions are valid
        $card.find('.rgcc-then-actions .rgcc-action-row').each(function() {
            const $row = $(this);
            const actionType = $row.find('.rgcc-action-type').val();
            const targetType = $row.find('.rgcc-target-type').val();
            const target = $row.find('.rgcc-target').val();
            
            if (!actionType || !targetType || !target) {
                isValid = false;
                return false; // break loop
            }
            
            // Check for value if action is set_value, set_formula, or set_discount
            if (actionType === 'set_value' || actionType === 'set_formula' || actionType === 'set_discount') {
                const value = $row.find('.rgcc-action-value').val();
                if (!value && value !== '0') {
                    isValid = false;
                    return false; // break loop
                }
            }
        });
        
        // Check if all else actions are valid (if enabled)
        if ($card.find('.rgcc-has-else').is(':checked')) {
            $card.find('.rgcc-else-actions .rgcc-action-row').each(function() {
                const $row = $(this);
                const actionType = $row.find('.rgcc-action-type').val();
                const targetType = $row.find('.rgcc-target-type').val();
                const target = $row.find('.rgcc-target').val();
                
                if (!actionType || !targetType || !target) {
                    isValid = false;
                    return false; // break loop
                }
                
                // Check for value if action is set_value, set_formula, or set_discount
                if (actionType === 'set_value' || actionType === 'set_formula' || actionType === 'set_discount') {
                    const value = $row.find('.rgcc-action-value').val();
                    if (!value && value !== '0') {
                        isValid = false;
                        return false; // break loop
                    }
                }
            });
        }
        
        // Update the UI based on validation result
        if (isValid) {
            $card.find('.rgcc-status-valid').show();
            $card.find('.rgcc-status-invalid').hide();
        } else {
            $card.find('.rgcc-status-valid').hide();
            $card.find('.rgcc-status-invalid').show();
        }
        
        return isValid;
    }

    // Initialize everything
    initConditionBuilder();
}); 