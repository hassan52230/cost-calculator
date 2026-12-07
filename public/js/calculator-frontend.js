/**
 * Cost Calculator - Frontend Scripts
 */
(function ($) {
    'use strict';

    // Calculator class
    class CostCalculator {
        constructor(containerId) {
            this.container = $(containerId);
            this.calculatorId = this.container.data('calculator-id');
            this.previewContainer = this.container.find('.rgcc-preview-container');
            this.summaryTableBody = this.container.find('.rgcc-summary-table-body');
            this.formulaResults = this.container.find('.rgcc-formula-results');
            this.fields = {};

            // Get calculator data from the page
            const calculatorVarName = 'rgcc_calculator_' + this.calculatorId;
            if (window[calculatorVarName]) {
                this.calculatorData = window[calculatorVarName];
                this.calculator = this.calculatorData.calculator;
                this.fieldsData = this.calculatorData.fields;
                this.formulasData = this.calculatorData.formulas;
                console.log('Calculator data loaded:', this.calculatorData);
            } else {
                console.error('Calculator data not found for ID:', this.calculatorId);
                return;
            }

            // Initialize
            this.init();
        }

        init() {
            if (!this.container.length || !this.calculatorId) {
                console.error('Calculator container not found or invalid calculator ID');
                return;
            }

            console.log('Initializing calculator:', this.calculatorId);

            // Populate the preview with fields
            this.populatePreview();

            // Setup summary toggle functionality
            this.setupSummaryToggle();

            // Initialize modal buttons
            this.initializeModalButtons();

            // Bind events after populating
            this.bindEvents();

            // Initial field validation
            this.validateAllFields();

            // Evaluate all formulas
            this.evaluateAllFormulas();

            console.log('Calculator initialization complete');
        }

        setupSummaryToggle() {
            const $toggleBtn = this.container.find('.rgcc-summary-toggle');
            const $summaryTable = this.container.find('.rgcc-summary-table');
            const $icon = $toggleBtn.find('i');

            $toggleBtn.on('click', function () {
                $summaryTable.slideToggle();
                $icon.toggleClass('fa-chevron-up fa-chevron-down');
            });
        }

        populatePreview() {
            const $previewContainer = this.previewContainer;
            const $summaryTableBody = this.summaryTableBody;
            const $formulaResults = this.formulaResults;

            $previewContainer.empty();
            $summaryTableBody.empty();
            $formulaResults.empty();

            // Create form container
            const $form = $('<form class="rgcc-calculator-form"></form>');
            $previewContainer.append($form);

            // Process each field
            this.fieldsData.forEach((field) => {
                const fieldId = field.id;
                const fieldType = field.type;
                // const fieldLabel = field.label;
                const fieldDescription = field.description;

                // Parse settings from JSON
                const settings = JSON.parse(field.settings || '{}');
                const fieldRequired = settings.required ? true : false;
                const fieldDefault = settings.default || '';
                const fieldMin = settings.min || '';
                const fieldMax = settings.max || '';
                const fieldStep = settings.step || '1';
                const fieldLabel = settings.label || field.label;
                // Create field item container
                const $fieldItem = $('<div class="rgcc-preview-item rgcc-field-type-' + fieldType + '"></div>');

                // Add label with required mark if needed
                const $label = $('<label for="preview-' + fieldId + '">' + fieldLabel + '</label>');
                if (fieldRequired) {
                    $label.append('<span class="rgcc-required-mark">*</span>');
                }
                $fieldItem.append($label);

                // Create field element based on type
                let $fieldElement;

                switch (fieldType) {
                    case 'text':
                        $fieldElement = $('<input type="text" class="rgcc-preview-field" id="preview-' + fieldId + '" placeholder="' + fieldLabel + '" ' + (fieldRequired ? 'required' : '') + ' data-field-id="' + fieldId + '" data-field-type="' + fieldType + '" value="' + fieldDefault + '">');
                        break;

                    case 'number':
                        $fieldElement = $('<input type="number" class="rgcc-preview-field" id="preview-' + fieldId + '" placeholder="' + fieldLabel + '" ' +
                            (fieldMin ? 'min="' + fieldMin + '"' : '') + ' ' +
                            (fieldMax ? 'max="' + fieldMax + '"' : '') + ' ' +
                            (fieldStep ? 'step="' + fieldStep + '"' : '') + ' ' +
                            (fieldRequired ? 'required' : '') + ' data-field-id="' + fieldId + '" data-field-type="' + fieldType + '" value="' + fieldDefault + '">');
                        break;

                    case 'dropdown':
                        $fieldElement = $('<select class="rgcc-preview-field" id="preview-' + fieldId + '" ' + (fieldRequired ? 'required' : '') + ' data-field-id="' + fieldId + '" data-field-type="' + fieldType + '"></select>');

                        // Add placeholder option
                        $fieldElement.append('<option value="" disabled selected>Select ' + fieldLabel + '</option>');

                        // Add options from settings
                        let options = [];

                        // Check if options are in array format
                        if (settings.options && Array.isArray(settings.options)) {
                            options = settings.options;
                        }
                        // Check if options are in text format
                        else if (settings.optionsText) {
                            options = this.parseOptionsText(settings.optionsText);
                        }

                        options.forEach(option => {
                            const selected = option.value === fieldDefault ? 'selected' : '';
                            $fieldElement.append('<option value="' + option.value + '" ' + selected + '>' + option.label + '</option>');
                        });
                        break;

                    case 'radio':
                        $fieldElement = $('<div class="rgcc-radio-group" data-field-id="' + fieldId + '" data-field-type="' + fieldType + '"></div>');

                        // Add options from settings
                        let radioOptions = [];

                        // Check if options are in array format
                        if (settings.options && Array.isArray(settings.options)) {
                            radioOptions = settings.options;
                        }
                        // Check if options are in text format
                        else if (settings.optionsText) {
                            radioOptions = this.parseOptionsText(settings.optionsText);
                        }

                        radioOptions.forEach((option, index) => {
                            const checked = option.value === fieldDefault ? 'checked' : '';
                            const required = index === 0 && fieldRequired ? 'required' : '';

                            $fieldElement.append(
                                '<div class="rgcc-radio-option">' +
                                '<input type="radio" id="preview-' + fieldId + '-' + index + '" name="preview-' + fieldId + '" value="' + option.value + '" ' + checked + ' ' + required + ' data-field-id="' + fieldId + '">' +
                                '<label for="preview-' + fieldId + '-' + index + '">' + option.label + '</label>' +
                                '</div>'
                            );
                        });
                        break;

                    case 'checkbox':
                        $fieldElement = $('<div class="rgcc-checkbox-group" data-field-id="' + fieldId + '" data-field-type="' + fieldType + '"></div>');

                        // Add options from settings
                        let checkboxOptions = [];

                        // Check if options are in array format
                        if (settings.options && Array.isArray(settings.options)) {
                            checkboxOptions = settings.options;
                        }
                        // Check if options are in text format
                        else if (settings.optionsText) {
                            checkboxOptions = this.parseOptionsText(settings.optionsText);
                        }

                        checkboxOptions.forEach((option, index) => {
                            const checked = option.value === fieldDefault ? 'checked' : '';

                            $fieldElement.append(
                                '<div class="rgcc-checkbox-option">' +
                                '<input type="checkbox" id="preview-' + fieldId + '-' + index + '" name="preview-' + fieldId + '[]" value="' + option.value + '" ' + checked + ' data-field-id="' + fieldId + '">' +
                                '<label for="preview-' + fieldId + '-' + index + '">' + option.label + '</label>' +
                                '</div>'
                            );
                        });
                        break;

                    case 'range':
                        const rangeValue = fieldDefault || fieldMin || '0';

                        $fieldElement = $('<div class="rgcc-range-slider-container"></div>');
                        $fieldElement.append(
                            '<input type="range" class="rgcc-preview-field rgcc-range-slider" id="preview-' + fieldId + '" min="' + (fieldMin || '0') + '" max="' + (fieldMax || '100') + '" step="' + (fieldStep || '1') + '" value="' + rangeValue + '" data-field-id="' + fieldId + '" data-field-type="' + fieldType + '">' +
                            '<span class="rgcc-range-value">' + rangeValue + '</span>'
                        );
                        break;

                    case 'switch':
                        const onValue = settings.on_value || '1';
                        const offValue = settings.off_value || '0';
                        const onText = settings.on_text || 'On';
                        const offText = settings.off_text || 'Off';
                        const checked = fieldDefault === onValue ? 'checked' : '';

                        $fieldElement = $('<div class="rgcc-switch"></div>');
                        $fieldElement.append(
                            '<label class="rgcc-switch-toggle">' +
                            '<input type="checkbox" class="rgcc-preview-field" id="preview-' + fieldId + '" value="' + onValue + '" data-off-value="' + offValue + '" ' + checked + ' data-field-id="' + fieldId + '" data-field-type="' + fieldType + '">' +
                            '<span class="rgcc-switch-slider"></span>' +
                            '</label>'
                            // '<span class="rgcc-switch-labels">' +
                            // '<span class="rgcc-switch-off">' + offText + '</span>' +
                            // '<span class="rgcc-switch-on">' + onText + '</span>' +
                            // '</span>'
                        );
                        break;

                    default:
                        $fieldElement = $('<div>Unsupported field type: ' + fieldType + '</div>');
                        break;
                }

                // Add field element to item
                $fieldItem.append($fieldElement);
                // Add description if exists
                if (fieldDescription) {
                    $fieldItem.append('<div class="rgcc-preview-field-desc">' + fieldDescription + '</div>');
                }
                // Add field item to form
                $form.append($fieldItem);

                // Add field to summary table
                const $summaryRow = $('<div class="rgcc-summary-row" data-field-id="' + fieldId + '"></div>');
                $summaryRow.append('<div class="rgcc-summary-label">' + fieldLabel + '</div>');
                // $summaryRow.append('<div class="rgcc-summary-description"></div>');
                $summaryRow.append('<div class="rgcc-summary-total">-</div>');

                $summaryTableBody.append($summaryRow);

                // Store field in fields object
                this.fields[fieldId] = {
                    id: fieldId,
                    type: fieldType,
                    element: $fieldElement,
                    value: this.getFieldValue($fieldElement, fieldType)
                };
            });

            // Add formulas to results container
            this.processFormulas();
        }

        parseOptionsText(optionsText) {
            if (!optionsText) return [];

            const options = [];
            optionsText.split('\n').forEach(line => {
                if (line.trim()) {
                    const parts = line.split('|');
                    if (parts.length >= 2) {
                        const label = parts[0].trim();
                        const value = parts[1].trim();
                        options.push({ label, value });
                    }
                }
            });

            return options;
        }

        processFormulas() {
            const $formulaResults = this.formulaResults;
            $formulaResults.empty();

            // Filter formulas to keep only those with formula field
            const formulas = this.formulasData.filter(item => item.formula && item.formula.trim());

            // Process each formula
            formulas.forEach(formula => {
                const $formulaResult = $('<div class="rgcc-formula-result" data-formula-id="' + formula.id + '"></div>');
                $formulaResult.append('<div class="rgcc-formula-name">' + formula.name + '</div>');
                $formulaResult.append('<div class="rgcc-formula-value">0.00</div>');

                // Add a debug element (hidden by default)
                $formulaResult.append('<div class="rgcc-formula-debug" style="display:none;font-size:0.8em;color:#777;margin-top:5px;">' +
                    '<span class="rgcc-formula-expression">' + formula.formula + '</span>' +
                    '</div>');

                $formulaResults.append($formulaResult);
            });

            // Add debug toggle if in development
            // if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
            //     const $debugToggle = $('<button type="button" class="rgcc-debug-toggle" style="margin-top:10px;font-size:0.8em;">Show/Hide Formula Debug</button>');
            //     $formulaResults.append($debugToggle);

            //     $debugToggle.on('click', () => {
            //         this.formulaResults.find('.rgcc-formula-debug').toggle();
            //     });
            // }
        }

        bindEvents() {
            // Input change events for direct fields
            this.container.on('input change', '.rgcc-preview-field', (event) => {
                const $element = $(event.currentTarget);
                const fieldId = $element.data('field-id');
                const fieldType = $element.data('field-type');
                
                if (fieldId && this.fields[fieldId]) {
                    // Update field value
                    this.fields[fieldId].value = this.getFieldValue($element, fieldType);
                    
                    // Update summary field
                    this.updateSummaryField(fieldId, this.fields[fieldId].value);
                    
                    // Validate field
                    const validation = this.validateField(this.fields[fieldId].element, fieldType);
                    
                    // Only recalculate formulas if field is valid or it's a dropdown
                    if (validation.valid || $element.is('select')) {
                        this.evaluateAllFormulas();
                    }
                }
            });

            // Radio button change events
            this.container.on('change', '.rgcc-radio-group input[type="radio"]', (event) => {
                const $radio = $(event.currentTarget);
                const $group = $radio.closest('.rgcc-radio-group');
                const fieldId = $group.data('field-id');

                if (fieldId && this.fields[fieldId]) {
                    // Update field value
                    this.fields[fieldId].value = this.getFieldValue($group, 'radio');
                    
                    // Update summary with label text
                    this.updateSummaryField(fieldId, this.fields[fieldId].value, $radio.siblings('label').text());
                    
                    // Validate field
                    const validation = this.validateField($group, 'radio');
                    
                    // Recalculate formulas if valid
                    if (validation.valid) {
                        this.evaluateAllFormulas();
                    }
                }
            });

            // Checkbox change events
            this.container.on('change', '.rgcc-checkbox-group input[type="checkbox"]', (event) => {
                const $checkbox = $(event.currentTarget);
                const $group = $checkbox.closest('.rgcc-checkbox-group');
                const fieldId = $group.data('field-id');

                if (fieldId && this.fields[fieldId]) {
                    // Update field value
                    this.fields[fieldId].value = this.getFieldValue($group, 'checkbox');

                    // Get selected labels for description
                    const selectedLabels = [];
                    $group.find('input[type="checkbox"]:checked').each(function () {
                        selectedLabels.push($(this).siblings('label').text());
                    });

                    // Update summary
                    this.updateSummaryField(fieldId, this.fields[fieldId].value, selectedLabels.join(', '));
                    
                    // Validate field
                    const validation = this.validateField($group, 'checkbox');
                    
                    // Recalculate formulas if valid
                    if (validation.valid) {
                        this.evaluateAllFormulas();
                    }
                }
            });


            // Range slider specific event
            this.container.on('input', '.rgcc-range-slider', (event) => {
                const $element = $(event.currentTarget);
                const value = $element.val();
                const fieldId = $element.data('field-id');
                const $container = $element.closest('.rgcc-range-slider-container');

                $container.find('.rgcc-range-value').text(value);

                if (fieldId && this.fields[fieldId]) {
                    // Update field value
                    this.fields[fieldId].value = parseFloat(value);
                    
                    // Update summary
                    this.updateSummaryField(fieldId, this.fields[fieldId].value);
                    
                    // Validate field
                    const validation = this.validateField($container, 'range');
                    
                    // Recalculate formulas if valid
                    if (validation.valid) {
                        this.evaluateAllFormulas();
                    }
                }
            });

            // Switch toggle specific event
            this.container.on('change', '.rgcc-switch input[type="checkbox"]', (event) => {
                const $element = $(event.currentTarget);
                const isChecked = $element.is(':checked');
                const fieldId = $element.data('field-id');
                const $switch = $element.closest('.rgcc-switch');

                // Update visual state
                // const $switchLabels = $switch.find('.rgcc-switch-labels');
                // const $onLabel = $switchLabels.find('.rgcc-switch-on');
                // const $offLabel = $switchLabels.find('.rgcc-switch-off');

                // if (isChecked) {
                //     $onLabel.css('font-weight', 'bold');
                //     $offLabel.css('font-weight', 'normal');
                // } else {
                //     $onLabel.css('font-weight', 'normal');
                //     $offLabel.css('font-weight', 'bold');
                // }

                if (fieldId && this.fields[fieldId]) {
                    // Update field value
                    this.fields[fieldId].value = this.getFieldValue($element, 'switch');
                    
                    // Update summary
                    this.updateSummaryField(fieldId, this.fields[fieldId].value, isChecked ? $onLabel.text() : $offLabel.text());
                    
                    // Validate field
                    const validation = this.validateField($switch, 'switch');
                    
                    // Recalculate formulas if valid
                    if (validation.valid) {
                        this.evaluateAllFormulas();
                    }
                }
            });
            
            // Note: PDF-related events are now handled in initializeModalButtons
        }

        updateSummaryField(fieldId, value, description = '') {
            const $summaryRow = this.summaryTableBody.find(`.rgcc-summary-row[data-field-id="${fieldId}"]`);

            if ($summaryRow.length) {
                let displayValue = value;

                // Format value based on type
                if (Array.isArray(value)) {
                    displayValue = value.join(', ');
                } else if (typeof value === 'number') {
                    displayValue = value.toFixed(2);
                }

                $summaryRow.find('.rgcc-summary-total').text(displayValue);

                // if (description) {
                //     $summaryRow.find('.rgcc-summary-description').text(description);
                // }
            }
        }

        getFieldValue($element, fieldType) {
            let value = 0;

            switch (fieldType) {
                case 'number':
                case 'range':
                    value = parseFloat($element.val()) || 0;
                    break;

                case 'text':
                    value = $element.val();
                    break;

                case 'dropdown':
                    const selectedOption = $element.val();
                    value = selectedOption ? parseFloat(selectedOption) || selectedOption : 0;
                    break;

                case 'radio':
                    const $checkedRadio = $element.find('input[type="radio"]:checked');
                    value = $checkedRadio.length ? (parseFloat($checkedRadio.val()) || $checkedRadio.val()) : 0;
                    break;

                case 'checkbox':
                    const $checkedBoxes = $element.find('input[type="checkbox"]:checked');
                    if ($checkedBoxes.length) {
                        const values = [];
                        $checkedBoxes.each(function () {
                            values.push(parseFloat($(this).val()) || $(this).val());
                        });
                        value = values.length === 1 ? values[0] : values;
                    }
                    break;

                case 'switch':
                    value = $element.is(':checked') ?
                        (parseFloat($element.val()) || $element.val()) :
                        (parseFloat($element.data('off-value')) || 0);
                    break;

                default:
                    console.warn('Unsupported field type:', fieldType);
                    break;
            }

            return value;
        }

        evaluateAllFormulas() {
            console.log('%c FORMULA EVALUATION ', 'background: #4CAF50; color: white; font-size: 14px; padding: 5px;');
            console.log('Calculator ID:', this.calculatorId);
            console.log('Calculator container:', this.container);
            
            // Only proceed if all fields are valid
            const isValid = this.validateAllFields();
            if (!isValid) {
                console.log('Field validation failed, skipping formula evaluation');
                // Still trigger the event but with an error flag
                $(document).trigger('rgcc-formula-updated', [
                    { error: true, message: 'Validation failed' }, 
                    this.calculatorId
                ]);
                return {};
            }
            
            // Debug output - check field values
            console.log('Field values to use in formulas:', this.fields);
            
            // Get all formula items
            const formulas = this.formulasData || [];
            console.log('Raw formula data from database:', formulas);
            
            // Store all found formula data
            const formulaData = [];
            
            // Process each formula from database
            formulas.forEach((formula, index) => {
                if (!formula.formula) return;
                
                formulaData.push({
                    id: formula.id,
                    name: formula.name,
                    expression: formula.formula.trim(),
                    source: 'database',
                    refId: `formula_${index + 1}`, // Add a unique reference ID
                    hidden: formula.hidden === '1' || formula.hidden === true
                });
            });
            
            console.log(`Found ${formulaData.length} formulas to evaluate:`, formulaData);
            
            // Track formula results for triggering the event and for formula references
            const formulaResults = {};
            
            // Process each formula in order - allows referencing previous formula results
            formulaData.forEach(formula => {
                console.log(`Evaluating formula: ${formula.name} (${formula.refId}) - Expression: ${formula.expression}`);
                
                try {
                    // Evaluate the formula, passing the already calculated formula results
                    const result = this.evaluateFormula(formula.expression, formulaResults);
                    console.log(`Formula '${formula.name}' evaluated to: ${result}`);
                    
                    // Store the result with both ID and reference ID
                    formulaResults[formula.id] = {
                        name: formula.name,
                        value: result,
                        refId: formula.refId,
                        hidden: formula.hidden === '1' || formula.hidden === true
                    };
                    
                    // Also store with reference ID for easy reference by other formulas
                    formulaResults[formula.refId] = result;
                    
                    // Update the result in the preview if not hidden
                    if (formula.hidden !== '1' && formula.hidden !== true) {
                        this.updateFormulaResult(formula.name, result, formula.id, formula.refId);
                    } else {
                        console.log(`Formula '${formula.name}' is hidden in preview`);
                    }
                } catch (error) {
                    console.error(`Error evaluating formula ${formula.name}:`, error);
                    console.error('Formula expression:', formula.expression);
                    console.error('Current formula results:', formulaResults);
                    
                    // Show a basic result anyway to avoid breaking the UI - unless hidden
                    if (formula.hidden !== '1' && formula.hidden !== true) {
                        this.updateFormulaResult(formula.name, 0, formula.id, formula.refId);
                    }
                    
                    // Still track the error result
                    formulaResults[formula.id] = {
                        name: formula.name,
                        value: 0,
                        error: true,
                        refId: formula.refId,
                        hidden: formula.hidden === '1' || formula.hidden === true
                    };
                    formulaResults[formula.refId] = 0;
                }
            });
            
            // Calculate the grand total from all formulas
            const grandTotal = this.calculateGrandTotal();
            console.log(`Grand total from all formulas: ${grandTotal}`);
            
            // Trigger a custom event so other elements can react to formula updates
            $(document).trigger('rgcc-formula-updated', [formulaResults, this.calculatorId]);
            
            // Return the results for potential use by the calling code
            return formulaResults;
        }

        updateFormulaResult(formulaName, result, formulaId, formulaRefId) {
            // Find the formula result element
            const $formulaResult = this.formulaResults.find(`[data-formula-id="${formulaId}"]`);
            
            // Apply template settings for formulas if they exist
            let style = '';
            const templateSettings = this.getTemplateSettings();
            
            if (templateSettings && templateSettings.formula_settings && templateSettings.formula_settings[formulaId]) {
                const formulaSettings = templateSettings.formula_settings[formulaId];
                // Apply visibility but keep formula in DOM with display:none
                if (formulaSettings.hidden) {
                    style += 'display: none;';
                }
                
                // Apply formula-specific styles if defined
                if (formulaSettings.styles) {
                    const styles = formulaSettings.styles;
                    if (styles.fontWeight) {
                        style += `font-weight: ${styles.fontWeight};`;
                    }
                }
            }
            
            // Get style from template settings
            const resultStyle = this.getFormulaResultStyle(formulaId);
            const nameStyle = this.getFormulaNameStyle(formulaId);
            
            if ($formulaResult.length === 0) {
                // Create new result container if it doesn't exist
                const $newResult = $(`
                    <div class="rgcc-formula-result" data-formula-id="${formulaId}" data-formula-ref="${formulaRefId}" style="${style}">
                        <div class="rgcc-formula-name" style="${nameStyle}">
                            ${formulaName}
       
                        </div>
                        <div class="rgcc-formula-value" style="${resultStyle}">${this.formatCurrency(result, formulaId)}</div>
                    </div>
                `);
                
                // Add toggle highlight event handler
                $newResult.find('.rgcc-formula-highlight-toggle').on('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    this.toggleFormulaHighlight(formulaId);
                });
                
                this.formulaResults.append($newResult);
            } else {
                // Update existing element
                $formulaResult.attr('style', style);
                $formulaResult.find('.rgcc-formula-name').attr('style', nameStyle);
                $formulaResult.find('.rgcc-formula-value').html(this.formatCurrency(result, formulaId));
                $formulaResult.find('.rgcc-formula-value').attr('style', resultStyle);
                
                // // Make sure it has the highlight toggle button
                // if ($formulaResult.find('.rgcc-formula-highlight-toggle').length === 0) {
                //     $formulaResult.find('.rgcc-formula-name').append(`
                //         // <span class="rgcc-formula-highlight-toggle" title="Toggle highlight this formula">
                //         //     <i class="fas fa-star"></i>
                //         // </span>
                //     `);
                    
                //     // Add event handler
                //     $formulaResult.find('.rgcc-formula-highlight-toggle').on('click', (e) => {
                //         e.preventDefault();
                //         e.stopPropagation();
                //         this.toggleFormulaHighlight(formulaId);
                //     });
                // }
            }
        }

        // Toggle highlight for a formula
        toggleFormulaHighlight(formulaId) {
            const $targetFormula = this.formulaResults.find(`[data-formula-id="${formulaId}"]`);
            const isHighlighted = $targetFormula.hasClass('highlighted');
            
            if (isHighlighted) {
                // Remove highlight
                $targetFormula.removeClass('highlighted');
                this.formulaResults.find('.rgcc-formula-result').removeClass('faded');
            } else {
                // Add highlight
                this.formulaResults.find('.rgcc-formula-result').addClass('faded');
                $targetFormula.removeClass('faded').addClass('highlighted');
            }
        }

        evaluateFormula(expression, existingFormulaResults) {
            if (!expression) return 0;
            
            console.log('Evaluating formula expression:', expression);
            
            // STEP 0: Check for special patterns that need specific handling
            // Check specifically for our problematic double-parenthesis pattern
            if (expression.includes('if ((') && expression.includes(') {') && expression.includes('} else {')) {
                const specialResult = this.handleSpecialIfElsePattern(expression);
                if (specialResult !== null) {
                    console.log('Used special pattern handling, result:', specialResult);
                    return specialResult;
                }
            }
            
            // Normalize spaces and clean up the expression
            let processedExpression = expression.trim().replace(/\s+/g, ' ');
            console.log('Normalized expression:', processedExpression);
            
            // STEP 1: Replace field references with their values
            // Get all field values
            const fieldValues = {};

            // Populate field values for evaluation
            for (const fieldId in this.fields) {
                fieldValues[fieldId] = this.fields[fieldId].value;
            }

            console.log('%c FORMULA DETAILS ', 'background: #ff6b6b; color: white; font-size: 14px; padding: 5px;');
            console.log('Original expression:', processedExpression);
            console.log('Field values:', fieldValues);
            console.log('Existing formula results:', existingFormulaResults);

            // Create a mapping of field names to values
            const fieldNameToValueMap = {};
            this.fieldsData.forEach(field => {
                if (field.name) {
                    fieldNameToValueMap[field.name] = parseFloat(fieldValues[field.id]) || 0;
                }
            });

            // Log the field name map
            console.log('Field name to value mapping:', fieldNameToValueMap);

            // Replace all field references with their values
            for (const fieldName in fieldNameToValueMap) {
                const fieldValue = fieldNameToValueMap[fieldName];
                const pattern = new RegExp('\\{' + fieldName + '\\}', 'g');
                processedExpression = processedExpression.replace(pattern, fieldValue);
            }

            // STEP 2: Replace all formula references with their calculated values
            for (const formulaRef in existingFormulaResults) {
                // Only handle formula_X format references
                if (formulaRef.startsWith('formula_')) {
                    const formulaValue = existingFormulaResults[formulaRef];
                    // If it's a direct numeric value (not an object)
                    if (typeof formulaValue === 'number') {
                        const pattern = new RegExp('\\{' + formulaRef + '\\}', 'g');
                        processedExpression = processedExpression.replace(pattern, formulaValue);
                    }
                }
            }

            console.log('After all replacements:', processedExpression);

            // STEP 3: Process if-else expressions (including nested ones)
            return this.evaluateIfElseExpression(processedExpression);
        }

        evaluateIfElseExpression(expression) {
            console.log('Evaluating if-else expression:', expression);

            // First check if this is an if-else expression
            if (!expression.includes('if') || !expression.includes('(')) {
                console.log('No if statement found, evaluating as simple expression');
                return this.evalMathExpression(expression);
            }
            
            // Check for our special problematic pattern with double parenthesis
            if (expression.includes('if ((') && expression.includes('))')) {
                const specialResult = this.handleSpecialIfElsePattern(expression);
                if (specialResult !== null) {
                    console.log('Used special pattern handling in if-else evaluation, result:', specialResult);
                    return specialResult;
                }
            }

            try {
                // Enhanced if-else parsing to handle nested conditions
                let matches;
                let condition;
                let trueBlock;
                let falseBlock = "0"; // Default false block if not found
                
                // First, clean up the expression by normalizing spaces and fixing extra parentheses
                expression = this.normalizeIfElseExpression(expression);
                
                // Handle double parentheses in condition specifically
                // Convert if (( condition )) { ... } to if (condition) { ... }
                expression = expression.replace(/if\s*\(\s*\(([^()]*(?:\([^()]*\)[^()]*)*)\)\s*\)/, 'if ($1)');
                
                // Pattern 1: Complete if-else with possible nested if statements
                // This is a more flexible regex that can handle some forms of nesting
                const ifElseRegex = /if\s*\(([^()]*(?:\([^()]*\)[^()]*)*)\)\s*\{([^{}]*(?:\{[^{}]*\}[^{}]*)*)\}\s*else\s*\{([^{}]*(?:\{[^{}]*\}[^{}]*)*)\}/;
                matches = expression.match(ifElseRegex);
                
                if (matches && matches.length >= 4) {
                    condition = matches[1].trim();
                    trueBlock = matches[2].trim();
                    falseBlock = matches[3].trim();
                    console.log('Full if-else statement matched with enhanced parser');
                } else {
                    // Pattern 2: if with else-if structure
                    const ifElseIfRegex = /if\s*\(([^()]*(?:\([^()]*\)[^()]*)*)\)\s*\{([^{}]*(?:\{[^{}]*\}[^{}]*)*)\}\s*else\s*if\s*\(/;
                    
                    if (ifElseIfRegex.test(expression)) {
                        // Handle else-if by splitting at the first else if
                        const parts = expression.split(/\s*else\s*if\s*\(/);
                        const ifPart = parts[0];
                        
                        // Extract the condition and true block from the if part
                        const ifMatch = ifPart.match(/if\s*\(([^()]*(?:\([^()]*\)[^()]*)*)\)\s*\{([^{}]*(?:\{[^{}]*\}[^{}]*)*)\}/);
                        
                        if (ifMatch && ifMatch.length >= 3) {
                            condition = ifMatch[1].trim();
                            trueBlock = ifMatch[2].trim();
                            // The false block is the rest of the expression with 'if' added back
                            falseBlock = 'if(' + parts.slice(1).join('else if(');
                            console.log('If-else-if structure detected and parsed');
                        } else {
                            console.error('Failed to parse if-else-if structure');
                            return 0;
                        }
                    } else {
                        // Pattern 3: Simple if-only
                        const ifOnlyRegex = /if\s*\(([^()]*(?:\([^()]*\)[^()]*)*)\)\s*\{(.*?)\}/;
                        matches = expression.match(ifOnlyRegex);
                        
                        if (matches && matches.length >= 3) {
                            condition = matches[1].trim();
                            trueBlock = matches[2].trim();
                            console.log('If-only statement matched, using default else value: 0');
                        } else {
                            // Last attempt with a simpler regex for basic cases
                            const basicIfRegex = /if\s*\((.*?)\)\s*\{(.*?)\}/;
                            matches = expression.match(basicIfRegex);
                            
                            if (matches && matches.length >= 3) {
                                condition = matches[1].trim();
                                trueBlock = matches[2].trim();
                                console.log('Basic if pattern matched as fallback');
                            } else {
                                console.error('Invalid if-else syntax. Could not parse:', expression);
                                return 0;
                            }
                        }
                    }
                }
                
                // Balance any remaining parentheses in condition and blocks
                condition = this.balanceParentheses(condition);
                trueBlock = this.balanceParentheses(trueBlock);
                falseBlock = this.balanceParentheses(falseBlock);
                
                console.log('Parsed if-else components:');
                console.log('- Condition:', condition);
                console.log('- True block:', trueBlock);
                console.log('- False block:', falseBlock);
                
                // Evaluate the condition
                let conditionResult = false;
                
                try {
                    // First try evaluating the condition directly if it's a comparison
                    if (condition.includes('>') || condition.includes('<') || 
                        condition.includes('==') || condition.includes('!=')) {
                        
                        // Replace any math functions in the condition
                        condition = condition.replace(/round\s*\(\s*([^)]+)\s*\)/g, 'Math.round($1)');
                        condition = condition.replace(/floor\s*\(\s*([^)]+)\s*\)/g, 'Math.floor($1)');
                        condition = condition.replace(/ceil\s*\(\s*([^)]+)\s*\)/g, 'Math.ceil($1)');
                        
                        // Create a safe evaluation function
                        const evalFn = new Function('return ' + condition);
                        conditionResult = evalFn();
                        console.log(`Direct condition evaluation: ${condition} => ${conditionResult}`);
                        
                    } else {
                        // If it's not a direct comparison, use our evaluator
                        conditionResult = this.evalMathExpression(condition);
                    }
                    
                    // Ensure we have a boolean result
                    conditionResult = Boolean(conditionResult);
                    console.log('Condition evaluated to:', conditionResult);
                } catch (condError) {
                    console.error('Error evaluating condition:', condError);
                    return 0;
                }
                
                // Execute the appropriate block based on condition result
                let blockToEvaluate = conditionResult ? trueBlock : falseBlock;
                console.log(`Condition is ${conditionResult}, evaluating ${conditionResult ? 'TRUE' : 'FALSE'} block`);
                
                // Evaluate the selected block (could be another if-else or simple expression)
                if (blockToEvaluate.includes('if') && (
                    blockToEvaluate.includes('if(') || 
                    blockToEvaluate.includes('if (')
                )) {
                    return this.evaluateIfElseExpression(blockToEvaluate);
                } else {
                    return this.evalMathExpression(blockToEvaluate);
                }
            } catch (error) {
                console.error('Error in if-else evaluation:', error);
                return 0;
            }
        }
        
        // Helper method to normalize if-else expressions
        normalizeIfElseExpression(expression) {
            // Trim whitespace and normalize spaces
            let normalized = expression.trim().replace(/\s+/g, ' ');
            
            // Fix common syntax issues like extra parentheses
            // 1. Fix condition with double opening parentheses: if (( ... ))
            normalized = normalized.replace(/if\s*\(\s*\(/g, 'if (');
            
            // Fix if-else patterns with missing spaces between parentheses and braces
            normalized = normalized.replace(/\)\{/g, ') {');
            normalized = normalized.replace(/\}\s*else\s*\{/g, '} else {');
            
            // Fix cases with double closing parentheses before opening brace
            normalized = normalized.replace(/\)\s*\)\s*{/g, ')) {');
            
            // 2. Fix imbalanced parentheses in the true/false blocks
            // First identify the blocks within curly braces
            const blockRegex = /\{([^{}]*(?:\{[^{}]*\}[^{}]*)*)\}/g;
            let match;
            while ((match = blockRegex.exec(normalized)) !== null) {
                const blockContent = match[1];
                const balanced = this.balanceParentheses(blockContent);
                
                if (blockContent !== balanced) {
                    // Replace the original block with the balanced version
                    const originalBlock = '{' + blockContent + '}';
                    const balancedBlock = '{' + balanced + '}';
                    normalized = normalized.replace(originalBlock, balancedBlock);
                }
            }
            
            return normalized;
        }
        
        // Helper method to balance parentheses in an expression
        balanceParentheses(expr) {
            if (!expr) return expr;
            
            // Count opening and closing parentheses
            const openCount = (expr.match(/\(/g) || []).length;
            const closeCount = (expr.match(/\)/g) || []).length;
            
            if (openCount === closeCount) {
                return expr; // Already balanced
            }
            
            let balanced = expr;
            
            if (openCount > closeCount) {
                // Add missing closing parentheses at the end
                balanced += ')'.repeat(openCount - closeCount);
            } else if (closeCount > openCount) {
                // Add missing opening parentheses at the beginning
                balanced = '('.repeat(closeCount - openCount) + balanced;
            }
            
            console.log(`Balanced expression: "${expr}" → "${balanced}"`);
            return balanced;
        }
        
        // Enhanced helper method to evaluate math expressions safely
        evalMathExpression(expression) {
            // Safely evaluate a mathematical expression
            if (!expression) return 0;
            
            // Clean up the expression before evaluation
            let cleanExpr = expression.toString();
            
            try {
                // First, check if this is just a simple number
                if (/^\s*-?\d+(\.\d+)?\s*$/.test(cleanExpr)) {
                    return parseFloat(cleanExpr);
                }
                
                // Check for specific patterns with floor function
                const floorPattern = /(\d+)\s*\+\s*\(\s*floor\s*\(\s*\(\s*([^-]+)\s*-\s*(\d+)\s*\)\s*\/\s*(\d+)\s*\)\s*\+\s*(\d+)\s*\)\s*\*\s*(\d+)/;
                const floorMatch = floorPattern.exec(cleanExpr);
                if (floorMatch) {
                    try {
                        const initialValue = parseFloat(floorMatch[1]);
                        const formulaValue = this.evalMathExpression(floorMatch[2]);
                        const subtractValue = parseFloat(floorMatch[3]);
                        const divideValue = parseFloat(floorMatch[4]);
                        const addValue = parseFloat(floorMatch[5]);
                        const multiplyValue = parseFloat(floorMatch[6]);
                        
                        console.log(`Special floor pattern detected: ${initialValue} + (floor((${formulaValue} - ${subtractValue}) / ${divideValue}) + ${addValue}) * ${multiplyValue}`);
                        
                        // Calculate the result step by step
                        const insideParenthesis = formulaValue - subtractValue;
                        const afterDivision = insideParenthesis / divideValue;
                        const afterFloor = Math.floor(afterDivision);
                        const afterAddition = afterFloor + addValue;
                        const afterMultiplication = afterAddition * multiplyValue;
                        const finalResult = initialValue + afterMultiplication;
                        
                        console.log(`Special floor calculation:
                        1. (${formulaValue} - ${subtractValue}) = ${insideParenthesis}
                        2. ${insideParenthesis} / ${divideValue} = ${afterDivision}
                        3. floor(${afterDivision}) = ${afterFloor}
                        4. ${afterFloor} + ${addValue} = ${afterAddition}
                        5. ${afterAddition} * ${multiplyValue} = ${afterMultiplication}
                        6. ${initialValue} + ${afterMultiplication} = ${finalResult}`);
                        
                        return finalResult;
                    } catch (floorError) {
                        console.error('Error processing special floor pattern:', floorError);
                        // Continue with normal processing if special handling fails
                    }
                }
                
                // Check for special round function pattern: 1000 * round(value / 1000)
                const roundPattern = /(\d+)\s*\*\s*round\s*\(\s*([^\/]+)\/\s*(\d+)\s*\)/;
                const roundMatch = roundPattern.exec(cleanExpr);
                if (roundMatch) {
                    try {
                        const factor = parseFloat(roundMatch[1]);
                        const value = this.evalMathExpression(roundMatch[2]);
                        const divisor = parseFloat(roundMatch[3]);
                        
                        console.log(`Special round pattern detected: ${factor} * round(${value} / ${divisor})`);
                        const result = factor * Math.round(value / divisor);
                        console.log(`Special round result: ${result}`);
                        return result;
                    } catch (roundError) {
                        console.error('Error processing special round pattern:', roundError);
                        // Continue with normal processing if special handling fails
                    }
                }
                
                // Add better handling for general floor calls
                const generalFloorPattern = /floor\s*\(\s*([^)]+)\s*\)/g;
                let floorMatches = [];
                let match;
                
                // Collect all floor patterns in the expression
                while ((match = generalFloorPattern.exec(cleanExpr)) !== null) {
                    floorMatches.push({
                        fullMatch: match[0],
                        argument: match[1].trim()
                    });
                }
                
                // Process each floor expression separately, starting from the innermost ones
                floorMatches.reverse().forEach(floorMatch => {
                    try {
                        const argValue = this.evalMathExpression(floorMatch.argument);
                        const floorResult = Math.floor(argValue);
                        console.log(`Evaluating floor(${floorMatch.argument}) = floor(${argValue}) = ${floorResult}`);
                        cleanExpr = cleanExpr.replace(floorMatch.fullMatch, floorResult);
                    } catch (e) {
                        console.error(`Error evaluating floor(${floorMatch.argument}):`, e);
                    }
                });
                
                // Same for round functions
                const generalRoundPattern = /round\s*\(\s*([^)]+)\s*\)/g;
                let roundMatches = [];
                match = null;
                
                // Collect all round patterns in the expression
                while ((match = generalRoundPattern.exec(cleanExpr)) !== null) {
                    roundMatches.push({
                        fullMatch: match[0],
                        argument: match[1].trim()
                    });
                }
                
                // Process each round expression separately
                roundMatches.reverse().forEach(roundMatch => {
                    try {
                        const argValue = this.evalMathExpression(roundMatch.argument);
                        const roundResult = Math.round(argValue);
                        console.log(`Evaluating round(${roundMatch.argument}) = round(${argValue}) = ${roundResult}`);
                        cleanExpr = cleanExpr.replace(roundMatch.fullMatch, roundResult);
                    } catch (e) {
                        console.error(`Error evaluating round(${roundMatch.argument}):`, e);
                    }
                });
                
                // Process any nested parentheses expressions first
                const nestedParenthesesRegex = /\(([^()]+)\)/g;
                match = null;
                
                while ((match = nestedParenthesesRegex.exec(cleanExpr)) !== null) {
                    const parenContent = match[1];
                    // Skip if it contains only a number to avoid infinite recursion
                    if (!/^\s*-?\d+(\.\d+)?\s*$/.test(parenContent)) {
                        try {
                            const evalResult = this.evalMathExpression(parenContent);
                            cleanExpr = cleanExpr.replace('(' + parenContent + ')', evalResult);
                        } catch(e) {
                            console.error('Error evaluating nested parentheses:', e);
                        }
                    }
                }
                
                // IMPORTANT: Replace round() function with Math.round()
                cleanExpr = cleanExpr.replace(/round\s*\(\s*([^)]+)\s*\)/g, 'Math.round($1)');
                
                // Replace other math functions if needed
                cleanExpr = cleanExpr.replace(/floor\s*\(\s*([^)]+)\s*\)/g, 'Math.floor($1)');
                cleanExpr = cleanExpr.replace(/ceil\s*\(\s*([^)]+)\s*\)/g, 'Math.ceil($1)');
                    
                    // Make sure operators have spaces around them for better parsing
                    cleanExpr = cleanExpr.replace(/([+\-*/()><!=])/g, ' $1 ').replace(/\s+/g, ' ').trim();
                    
                    // Fix double operators like == and !=
                    cleanExpr = cleanExpr.replace(/([=!])\s+([=])/g, '$1$2');
                
                // Fix issues with decimal points after operators
                cleanExpr = cleanExpr.replace(/\s*\.\s*/g, '.'); // Ensure there's no spaces around decimal points
                cleanExpr = cleanExpr.replace(/(\s*[+\-*/]\s*)\.(\d+)/g, '$1 0.$2'); // Add 0 before decimal if after an operator
                    
                    // Remove any invalid characters while preserving math operators
                    cleanExpr = cleanExpr.replace(/[^0-9\s.+\-*/()><!=]/g, '');
                    
                    console.log('Evaluating math expression:', cleanExpr);
                
                // Before evaluating, ensure parentheses are balanced
                let openCount = (cleanExpr.match(/\(/g) || []).length;
                let closeCount = (cleanExpr.match(/\)/g) || []).length;
                
                if (openCount > closeCount) {
                    // Add missing closing parentheses
                    cleanExpr += ')'.repeat(openCount - closeCount);
                    console.log('Added missing closing parentheses:', cleanExpr);
                } else if (closeCount > openCount) {
                    // Add missing opening parentheses at the beginning
                    cleanExpr = '('.repeat(closeCount - openCount) + cleanExpr;
                    console.log('Added missing opening parentheses:', cleanExpr);
                }
                    
                    // Use the safe eval method
                    const fn = new Function('return ' + cleanExpr);
                    const result = fn();
                    
                    // Handle undefined results
                    if (result === undefined || result === null) {
                        console.log(`Expression returned undefined: ${cleanExpr}`);
                        return 0;
                    }
                    
                    // Handle boolean results
                    if (typeof result === 'boolean') {
                        console.log(`Boolean result: ${cleanExpr} => ${result ? 1 : 0}`);
                        return result ? 1 : 0;
                    }
                    
                    console.log('Math expression result:', result);
                    return parseFloat(result) || 0;
                } catch (error) {
                    console.error('Error evaluating math expression:', cleanExpr, error);
                return 0;
            }
        }

        formatCurrency(value, formulaId) {
            // Get formula settings from the calculator data
            let settings = {
                unit_symbol: '$',
                symbol_position: 'left',
                thousands_separator: ',',
                decimal_separator: '.',
                decimals: '2'
            };
            
            // Check if we have formula settings in the calculator data for the specific formula
            if (this.formulasData && this.formulasData.length > 0) {
                try {
                    // Find the specific formula by ID if provided
                    let formulaSettings = null;
                    
                    if (formulaId) {
                        // Find the formula with the matching ID
                        const specificFormula = this.formulasData.find(formula => formula.id == formulaId);
                        if (specificFormula && specificFormula.settings) {
                            formulaSettings = JSON.parse(specificFormula.settings);
                            console.log(`Using settings for formula ID ${formulaId}:`, formulaSettings);
                        }
                    }
                    
                    // If we found formula-specific settings, use them
                    if (formulaSettings) {
                        if (formulaSettings.unit_symbol) settings.unit_symbol = formulaSettings.unit_symbol;
                        if (formulaSettings.symbol_position) settings.symbol_position = formulaSettings.symbol_position;
                        if (formulaSettings.thousands_separator) settings.thousands_separator = formulaSettings.thousands_separator;
                        if (formulaSettings.decimal_separator) settings.decimal_separator = formulaSettings.decimal_separator;
                        if (formulaSettings.decimals) settings.decimals = formulaSettings.decimals;
                                    // Convert value to number and format with the specified number of decimal places
            const numValue = parseFloat(value) || 0;
            const decimalPlaces = parseInt(settings.decimals, 10) || 2;
            
            // Format the number with the specified decimal and thousands separators
            const parts = numValue.toFixed(decimalPlaces).split('.');
            const integerPart = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, settings.thousands_separator);
            const decimalPart = parts.length > 1 ? parts[1] : '';
            
            // Build the formatted number with proper decimal separator
            let formattedNumber = integerPart;
            if (decimalPart !== '') {
                formattedNumber += settings.decimal_separator + decimalPart;
            }
            
            // Add the currency symbol based on position
            if (settings.symbol_position === 'left') {
                return settings.unit_symbol + " " + formattedNumber;
            } else {
                return formattedNumber + " " + settings.unit_symbol;
            }
                    }
                } catch (error) {
                    console.error('Error parsing formula settings:', error);
                }
            }
            

        }

        calculateGrandTotal() {
            let total = 0;

            // Sum up all visible formula results
            this.formulaResults.find('.rgcc-formula-result:visible').each(function () {
                // Extract the numeric value from the data attribute which is more reliable than parsing the text
                const value = parseFloat($(this).attr('data-formula-value')) || 0;
                total += value;
            });

            return total;
        }

        safeEval(expression) {
            try {
                // Clean up the expression first - ensure spaces are properly handled
                expression = expression.trim().replace(/\s+/g, ' ');

                // Make sure operators have spaces around them for better parsing
                expression = expression.replace(/([+\-*/()><!=])/g, ' $1 ').replace(/\s+/g, ' ').trim();

                // Fix double operators like == and !=
                expression = expression.replace(/([=!])\s+([=])/g, '$1$2');

                // Remove any invalid characters while preserving math operators and comparison operators
                expression = expression.replace(/[^0-9\s.+\-*/()><!=]/g, '');

                // Make sure we don't have multiple spaces between numbers and operators
                expression = expression.replace(/\s+/g, ' ');

                console.log('Sanitized expression for evaluation:', expression);

                // Use Function constructor instead of eval - safer than eval
                const result = new Function('return ' + expression)();
                return isNaN(result) ? 0 : result;
            } catch (error) {
                console.error('Error evaluating expression:', expression, error);
                return 0;
            }
        }

        // Open the PDF Download Modal
        openPdfModal() {
            const modalId = `#rgcc-pdf-modal-${this.calculatorId}`;
            console.log('Opening PDF modal: ', modalId);
            $(modalId).css('display', 'flex');

            // Reset form and messages
            $(`#rgcc-email-form-${this.calculatorId}`)[0].reset();
            $(modalId).find('.rgcc-form-message').html('').removeClass('rgcc-form-success rgcc-form-error').hide();
            $(modalId).find('.rgcc-submit-button').html('Send PDF').prop('disabled', false);
            $(modalId).find('.rgcc-download-button').html('<i class="fas fa-download"></i> Download Summary').prop('disabled', false);
        }

        // Close the PDF Download Modal
        closePdfModal() {
            const modalId = `#rgcc-pdf-modal-${this.calculatorId}`;
            console.log('Closing PDF modal');
            $(modalId).css('display', 'none');
        }

        // Send PDF to email
        sendPdfEmail() {
            const modalId = `#rgcc-pdf-modal-${this.calculatorId}`;
            const $form = $(`#rgcc-email-form-${this.calculatorId}`);
            const $submitBtn = $(modalId).find('.rgcc-submit-button');
            const $messageBox = $(modalId).find('.rgcc-form-message');

            console.log('Sending PDF email from form: ', `#rgcc-email-form-${this.calculatorId}`);

            // Validations
            const email = $form.find('input[name="email"]').val();
            if (!email || !this.validateEmail(email)) {
                console.log('Email validation failed: ', email);
                $messageBox.html('Please enter a valid email address.').addClass('rgcc-form-error').show();
                return;
            }

            // Show loading state
            $submitBtn.html('<span class="rgcc-spinner"></span> Sending...').prop('disabled', true);
            $messageBox.html('').removeClass('rgcc-form-success rgcc-form-error').hide();

            // Prepare data for sending
            const fieldValues = this.getAllFieldValues();

            // Create a FormData object
            const ajaxFormData = new FormData();

            // Add form fields
            const formFields = $form.serializeArray();
            formFields.forEach(field => {
                ajaxFormData.append(field.name, field.value);
                console.log('Adding form field:', field.name, field.value);
            });

            // Get nonce from calculator data if available
            const calculatorVarName = 'rgcc_calculator_' + this.calculatorId;
            let nonce = '';

            if (window[calculatorVarName] && window[calculatorVarName].nonce) {
                nonce = window[calculatorVarName].nonce;
                console.log('Using nonce from calculator data:', nonce);
            } else if (rgcc_data && rgcc_data.nonce) {
                nonce = rgcc_data.nonce;
                console.log('Using nonce from rgcc_data:', nonce);
            }

            // Ensure nonce is included
            if (nonce && !ajaxFormData.has('nonce')) {
                ajaxFormData.append('nonce', nonce);
                console.log('Added nonce to form data');
            }

            // Add the calculator ID and calculator data
            ajaxFormData.append('calculator_id', this.calculatorId);
            ajaxFormData.append('calculator_name', this.calculator.name);
            ajaxFormData.append('calculator_data', JSON.stringify(fieldValues));

            console.log('AJAX URL: ', rgcc_data.ajax_url);
            console.log('Field Values: ', fieldValues);
            console.log('Form data entries:');
            for (let pair of ajaxFormData.entries()) {
                console.log(pair[0] + ': ' + (pair[0] === 'calculator_data' ? '[DATA]' : pair[1]));
            }

            // Send AJAX request
            $.ajax({
                url: rgcc_data.ajax_url,
                type: 'POST',
                data: ajaxFormData,
                processData: false,
                contentType: false,
                success: (response) => {
                    console.log('AJAX Success Response: ', response);
                    if (response.success) {
                        $messageBox.html('PDF sent successfully! Please check your email inbox.').addClass('rgcc-form-success').show();
                        $submitBtn.html('Send PDF').prop('disabled', false);

                        // Auto close after 3 seconds
                        setTimeout(() => {
                            this.closePdfModal();
                        }, 3000);
                    } else {
                        $messageBox.html(response.data && response.data.message ? response.data.message : 'Error sending PDF. Please try again.').addClass('rgcc-form-error').show();
                        $submitBtn.html('Send PDF').prop('disabled', false);
                        console.error('AJAX Error Response: ', response);
                    }
                },
                error: (xhr, status, error) => {
                    console.error('AJAX Request Failed: ', status, error);
                    console.error('Server Response: ', xhr.responseText);
                    $messageBox.html('Error sending PDF. Please try again.').addClass('rgcc-form-error').show();
                    $submitBtn.html('Send PDF').prop('disabled', false);
                }
            });
        }

        // Validate email format
        validateEmail(email) {
            const re = /^(([^<>()\[\]\\.,;:\s@"]+(\.[^<>()\[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
            return re.test(String(email).toLowerCase());
        }

        // Download PDF directly after storing email
        downloadPdfDirect() {
            console.log('downloadPdfDirect method called');

            const modalId = `#rgcc-pdf-modal-${this.calculatorId}`;
            const $form = $(`#rgcc-email-form-${this.calculatorId}`);
            const $downloadBtn = $(modalId).find('.rgcc-download-button');
            const $messageBox = $(modalId).find('.rgcc-form-message');

            console.log('Using modal ID:', modalId);
            console.log('Form found:', $form.length > 0);

            // Validations
            const email = $form.find('input[name="email"]').val();
            console.log('Email input value:', email);

            if (!email || !this.validateEmail(email)) {
                console.log('Email validation failed:', email);
                $messageBox.html('Please enter a valid email address to download the summary.').addClass('rgcc-form-error').show();
                return;
            }

            // Show loading state
            $downloadBtn.html('<span class="rgcc-spinner"></span> Processing...').prop('disabled', true);
            $messageBox.html('').removeClass('rgcc-form-success rgcc-form-error').hide();

            // Get all field values
            const fieldValues = this.getAllFieldValues();
            console.log('Field values collected:', fieldValues);

            // Create a FormData object
            const formData = new FormData();

            // Add form fields
            const formFields = $form.serializeArray();
            formFields.forEach(field => {
                formData.append(field.name, field.value);
                console.log('Adding form field:', field.name, field.value);
            });

            // Get nonce from calculator data if available
            const calculatorVarName = 'rgcc_calculator_' + this.calculatorId;
            let nonce = '';

            if (window[calculatorVarName] && window[calculatorVarName].nonce) {
                nonce = window[calculatorVarName].nonce;
                console.log('Using nonce from calculator data:', nonce);
            } else if (rgcc_data && rgcc_data.nonce) {
                nonce = rgcc_data.nonce;
                console.log('Using nonce from rgcc_data:', nonce);
            }

            // Ensure nonce is included
            if (nonce && !formData.has('nonce')) {
                formData.append('nonce', nonce);
                console.log('Added nonce to form data');
            }

            // Add the calculator ID, download flag, and calculator data
            formData.append('action', 'rgcc_send_pdf');
            formData.append('download_direct', 'true');
            formData.append('calculator_id', this.calculatorId);
            formData.append('calculator_name', this.calculator.name);
            formData.append('calculator_data', JSON.stringify(fieldValues));

            console.log('AJAX URL:', rgcc_data.ajax_url);
            console.log('Calculator ID:', this.calculatorId);
            console.log('Calculator name:', this.calculator.name);
            console.log('Form data entries:');
            for (let pair of formData.entries()) {
                console.log(pair[0] + ': ' + (pair[0] === 'calculator_data' ? '[DATA]' : pair[1]));
            }

            // First save the email to the server and generate PDF
            $.ajax({
                url: rgcc_data.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: (response) => {
                    console.log('AJAX Success Response:', response);
                    if (response.success && response.data && response.data.pdf_url) {
                        // Download the PDF using the URL provided by the server
                        const downloadLink = document.createElement('a');
                        downloadLink.href = response.data.pdf_url;
                        downloadLink.download = response.data.pdf_name || 'calculator-summary.pdf';
                        downloadLink.target = '_blank';
                        document.body.appendChild(downloadLink);
                        downloadLink.click();
                        document.body.removeChild(downloadLink);

                        // Show success message
                        $messageBox.html('Your summary is being downloaded. Your email has been saved.').addClass('rgcc-form-success').show();

                        // Reset button
                        $downloadBtn.html('<i class="fas fa-download"></i> Download Summary').prop('disabled', false);

                        // Auto close after 3 seconds
                        setTimeout(() => {
                            this.closePdfModal();
                        }, 3000);
                    } else {
                        $messageBox.html(response.data && response.data.message ? response.data.message : 'Error downloading summary. Please try again.').addClass('rgcc-form-error').show();
                        $downloadBtn.html('<i class="fas fa-download"></i> Download Summary').prop('disabled', false);
                        console.error('AJAX Error Response:', response);
                    }
                },
                error: (xhr, status, error) => {
                    console.error('AJAX Request Failed:', status, error);
                    console.error('Server Response:', xhr.responseText);
                    $messageBox.html('Error downloading summary. Please try again.').addClass('rgcc-form-error').show();
                    $downloadBtn.html('<i class="fas fa-download"></i> Download Summary').prop('disabled', false);
                }
            });
        }

        // Get all field values
        getAllFieldValues() {
            const fieldValues = {};

            // Add all field values
            for (const fieldId in this.fields) {
                const field = this.fields[fieldId];
                const fieldData = this.fieldsData.find(f => f.id === parseInt(fieldId));

                if (fieldData) {
                    // Create a field key based on the label
                    const fieldKey = this.sanitizeFieldName(fieldData.label);
                    fieldValues[fieldKey] = field.value;

                    // Also store with field ID for reference
                    fieldValues['field_' + fieldId] = field.value;
                }
            }

            // Add formula results
            this.formulaResults.find('.rgcc-formula-result').each(function () {
                const name = $(this).find('.rgcc-formula-name').text();
                const value = $(this).find('.rgcc-formula-value').text();
                const fieldKey = this.sanitizeFieldName(name);

                fieldValues[fieldKey] = value;

                // If it's the last formula, also store as total
                if ($(this).is(':last-child')) {
                    fieldValues['total'] = value.replace(/[^0-9.-]+/g, ''); // Store numeric value
                }
            }.bind(this));

            return fieldValues;
        }

        // Sanitize field name for use as an object key
        sanitizeFieldName(name) {
            return name.toLowerCase()
                .replace(/[^a-z0-9]+/g, '_') // Replace non-alphanumeric with underscore
                .replace(/^_+|_+$/g, '');    // Remove leading/trailing underscores
        }

        // Prepare calculator data for PDF
        prepareDataForPdf() {
            const summaryItems = [];

            // Add all field values
            for (const fieldId in this.fields) {
                const field = this.fields[fieldId];
                const fieldData = this.fieldsData.find(f => f.id === parseInt(fieldId));

                if (fieldData) {
                    summaryItems.push({
                        label: fieldData.label,
                        value: field.value
                    });
                }
            }

            // Add all formula results
            this.formulaResults.find('.rgcc-formula-result').each(function () {
                const formulaId = $(this).data('formula-id');
                const formulaName = $(this).data('formula-name');
                const formulaValue = parseFloat($(this).data('formula-value'));
                
                summaryItems.push({
                    label: formulaName,
                    value: this.formatCurrency(formulaValue, formulaId)
                });
            }.bind(this));

            return {
                calculatorName: this.calculator.name,
                items: summaryItems
            };
        }

        /**
         * Initialize modal event handlers specifically
         */
        initializeModalButtons() {
            console.log('Initializing modal buttons for calculator:', this.calculatorId);

            // PDF download button in summary - Opens modal
            this.container.find('.rgcc-pdf-download').off('click').on('click', (e) => {
                e.preventDefault();
                console.log('PDF download button clicked');
                
                this.openPdfModal();
            });

            // Close modal buttons
            $(document).off('click', `.rgcc-close-modal-${this.calculatorId}`).on('click', `.rgcc-close-modal-${this.calculatorId}`, (e) => {
                e.preventDefault();
                console.log('Close modal button clicked');
                this.closePdfModal();
            });

            // Close modal when clicking outside
            $(document).off('click', `#rgcc-pdf-modal-${this.calculatorId}`).on('click', `#rgcc-pdf-modal-${this.calculatorId}`, (e) => {
                if ($(e.target).attr('id') === `rgcc-pdf-modal-${this.calculatorId}`) {
                    console.log('Modal background clicked');
                    this.closePdfModal();
                }
            });

            // Form submission
            $(`#rgcc-email-form-${this.calculatorId}`).off('submit').on('submit', (e) => {
                e.preventDefault();
                console.log('Email form submitted');
                
                // Validate the email field
                const $emailField = $(`#rgcc-email-${this.calculatorId}`);
                const email = $emailField.val();
                if (!email || !this.validateEmail(email)) {
                    $emailField.addClass('rgcc-field-error');
                    $emailField.next('.rgcc-error-message').remove();
                    $emailField.after('<div class="rgcc-error-message">Please enter a valid email address</div>');
                    return;
                } else {
                    $emailField.removeClass('rgcc-field-error');
                    $emailField.next('.rgcc-error-message').remove();
                }
                
                this.sendPdfEmail();
            });

            // Download button (inside modal)
            $(`.rgcc-download-button-${this.calculatorId}`).off('click').on('click', (e) => {
                e.preventDefault();
                console.log('Download button clicked for calculator', this.calculatorId);
                this.downloadPdfDirect();
            });
        }

        // Validate field according to its settings
        validateField($element, fieldType) {
            // Get field DOM element based on type
            let $fieldEl = $element;
            if (fieldType === 'radio') {
                $fieldEl = $element.find('input[type="radio"]').first();
            } else if (fieldType === 'checkbox') {
                $fieldEl = $element.find('input[type="checkbox"]').first();
            } else if (fieldType === 'range') {
                $fieldEl = $element.find('input[type="range"]');
            } else if (fieldType === 'switch') {
                $fieldEl = $element.find('input[type="checkbox"]');
            }

            // Get field actual input element
            if (!$fieldEl.is('input, select, textarea')) {
                $fieldEl = $fieldEl.find('input, select, textarea');
            }

            // Clear any existing error states
            this.clearFieldError($element);

            // Skip validation for non-input elements
            if (!$fieldEl.length) {
                return { valid: true };
            }

            const value = $fieldEl.val();
            const errors = [];

            // Check required attribute
            if ($fieldEl.prop('required') && (value === null || value === undefined || value === '')) {
                errors.push('This field is required');
            }

            // Check min attribute for number and range fields
            if (
                (fieldType === 'number' || fieldType === 'range') && 
                $fieldEl.attr('min') !== undefined && 
                value !== '' && 
                parseFloat(value) < parseFloat($fieldEl.attr('min'))
            ) {
                errors.push(`Value must be at least ${$fieldEl.attr('min')}`);
            }

            // Check max attribute for number and range fields
            if (
                (fieldType === 'number' || fieldType === 'range') && 
                $fieldEl.attr('max') !== undefined && 
                value !== '' && 
                parseFloat(value) > parseFloat($fieldEl.attr('max'))
            ) {
                errors.push(`Value must be at most ${$fieldEl.attr('max')}`);
            }

            // If there are errors, mark the field as invalid and display the error message
            if (errors.length > 0) {
                this.showFieldError($element, errors.join(', '));
                return { valid: false, errors: errors };
            }

            return { valid: true };
        }

        // Show error message for field
        showFieldError($element, errorMessage) {
            // First clear any existing error
            this.clearFieldError($element);

            // Handle different field types for styling
            let $targetElement = $element;
            
            // For special field types, target the actual input element
            if ($element.is('.rgcc-radio-group, .rgcc-checkbox-group, .rgcc-range-slider-container, .rgcc-switch')) {
                $targetElement = $element.find('input');
            }

            // Add error styles
            $targetElement.addClass('rgcc-field-error');
            
            // Create error message element
            const $errorMessage = $('<div class="rgcc-error-message">' + errorMessage + '</div>');
            
            // Add error message after the field
            $element.after($errorMessage);
            
            // For switches, radio buttons, and checkboxes, add a wrapper error class
            if ($element.is('.rgcc-radio-group, .rgcc-checkbox-group, .rgcc-switch')) {
                $element.addClass('rgcc-wrapper-error');
            }
        }

        // Clear error state for field
        clearFieldError($element) {
            // For special field types, target the actual input element
            let $targetElement = $element;
            
            if ($element.is('.rgcc-radio-group, .rgcc-checkbox-group, .rgcc-range-slider-container, .rgcc-switch')) {
                $targetElement = $element.find('input');
            }

            // Remove error styles
            $targetElement.removeClass('rgcc-field-error');
            $element.removeClass('rgcc-wrapper-error');
            
            // Remove error message
            $element.next('.rgcc-error-message').remove();
        }

        // Validate all fields in the calculator
        validateAllFields() {
            let allValid = true;
            
            for (const fieldId in this.fields) {
                const field = this.fields[fieldId];
                const validation = this.validateField(field.element, field.type);
                if (!validation.valid) {
                    allValid = false;
                }
            }
            
            return allValid;
        }

        // Add a special method to handle the problematic if-else pattern with double parentheses
        handleSpecialIfElsePattern(expression) {
            console.log('Handling special if-else pattern:', expression);
            
            // This pattern specifically handles: if (( {formula_X} < VALUE)) {...} else {...}
            const specialPattern = /if\s*\(\(\s*([^)]+)\s*<\s*(\d+)\s*\)\)\s*\{([^{}]*)\}\s*else\s*\{([^{}]*)\}/;
            const match = specialPattern.exec(expression);
            
            if (match) {
                const leftSide = match[1].trim();
                const rightSide = match[2].trim();
                const trueBlock = match[3].trim();
                const falseBlock = match[4].trim();
                
                console.log('Special pattern matched:');
                console.log('- Left side:', leftSide);
                console.log('- Right side:', rightSide);
                console.log('- True block:', trueBlock);
                console.log('- False block:', falseBlock);
                
                // Reconstruct a cleaner version
                const cleanExpression = `if (${leftSide} < ${rightSide}) {${trueBlock}} else {${falseBlock}}`;
                console.log('Cleaned expression:', cleanExpression);
                
                // Now evaluate the cleaned expression
                return this.evaluateIfElseExpression(cleanExpression);
            }
            
            return null; // Not a special pattern, let regular evaluation handle it
        }

        // Get template settings from calculator data
        getTemplateSettings() {
            // If we have calculator data and a template is specified
            if (this.calculatorData && this.calculatorData.template) {
                return this.calculatorData.template;
            }
            return null;
        }

        // Get formula name style based on template settings
        getFormulaNameStyle(formulaId) {
            let style = '';
            const templateSettings = this.getTemplateSettings();
            
            // Apply global name style from template
            if (templateSettings) {
                if (templateSettings.formula_label_font_size) {
                    style += `font-size: ${templateSettings.formula_label_font_size}px;`;
                }
                
                if (templateSettings.formula_label_color) {
                    style += `color: ${templateSettings.formula_label_color};`;
                }
            }
            
            // Apply formula-specific style if defined
            if (templateSettings && templateSettings.formula_settings && templateSettings.formula_settings[formulaId]) {
                const formulaSettings = templateSettings.formula_settings[formulaId];
                if (formulaSettings.styles) {
                    const styles = formulaSettings.styles;
                    if (styles.labelColor) {
                        style += `color: ${styles.labelColor};`;
                    }
                    if (styles.fontWeight) {
                        style += `font-weight: ${styles.fontWeight};`;
                    }
                }
            }
            
            return style;
        }

        // Get formula result style based on template settings
        getFormulaResultStyle(formulaId) {
            let style = '';
            const templateSettings = this.getTemplateSettings();
            
            // Apply global result style from template
            if (templateSettings) {
                if (templateSettings.formula_result_font_size) {
                    style += `font-size: ${templateSettings.formula_result_font_size}px;`;
                }
                
                if (templateSettings.formula_result_color) {
                    style += `color: ${templateSettings.formula_result_color};`;
                }
            }
            
            // Apply formula-specific style if defined
            if (templateSettings && templateSettings.formula_settings && templateSettings.formula_settings[formulaId]) {
                const formulaSettings = templateSettings.formula_settings[formulaId];
                if (formulaSettings.styles) {
                    const styles = formulaSettings.styles;
                    if (styles.resultColor) {
                        style += `color: ${styles.resultColor};`;
                    }
                    if (styles.fontWeight) {
                        style += `font-weight: ${styles.fontWeight};`;
                    }
                }
            }
            
            return style;
        }
    }

    // Make the class globally available to initialize from inline script
    window.CostCalculator = CostCalculator;

    // Initialize all calculators on the page
    $(document).ready(function () {
        $('.rgcc-calculator-container').each(function () {
            const containerId = '#' + $(this).attr('id');
            console.log('Found calculator container:', containerId);
            const calculator = new CostCalculator(containerId);
            calculator.init();
        });
    });

    $(document).ready(function () {
    const $slider = $(".rgcc-range-slider");

    function updateSlider() {
        let min = $slider.attr("min");
        let max = $slider.attr("max");
        let value = $slider.val();
        let percent = ((value - min) / (max - min)) * 100;

        $slider.css("background", 
            `linear-gradient(to right, rgb(25, 123, 255) 0%, 
            rgb(25, 123, 255) ${percent}%, 
            rgba(17, 17, 17, 0.05) ${percent}%, 
            rgba(17, 17, 17, 0.05) 100%)`
        );
    }

    $slider.on("input", updateSlider);
    updateSlider(); // Initialize on page load
});

})(jQuery); 