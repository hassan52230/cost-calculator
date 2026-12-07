    document.addEventListener("DOMContentLoaded", function () {
        const nextButton = document.querySelector(".rgcc-next-button");
        const backButton = document.querySelector(".rgcc-back-button");
        const availableFields = document.querySelector(".rgcc-available-fields");
        const sidebar = document.querySelector(".rgcc-sidebar");
        const mainContent = document.querySelector(".rgcc-main");

        if (nextButton && backButton && availableFields && sidebar && mainContent) {
            nextButton.addEventListener("click", function () {
                availableFields.classList.add("hidden");
                sidebar.classList.add("hidden");
                mainContent.classList.add("full-width");
                backButton.style.display = "inline-block"; // Show Back button
                nextButton.style.display = "none"; // Hide Next button
            });

            backButton.addEventListener("click", function () {
                availableFields.classList.remove("hidden");
                sidebar.classList.remove("hidden");
                mainContent.classList.remove("full-width");
                backButton.style.display = "none"; // Hide Back button
                nextButton.style.display = "inline-block"; // Show Next button
            });
        }
    });

    jQuery(document).ready(function ($) {
        let fieldCounter = <?php echo !empty($fields) ? count($fields) : 0; ?>;

        // Initialize confirmation dialog text
        if (typeof rgccEditorData === 'undefined') {
            window.rgccEditorData = {
                i18n: {
                    confirmDelete: 'Are you sure you want to delete this field?'
                }
            };
        }

        // Make available fields draggable (left side)
        $('.rgcc-field-item').draggable({
            helper: 'clone',
            connectToSortable: false,
            revert: 'invalid',
            appendTo: 'body',
            zIndex: 999,
        opacity: 0.8,
        cursor: 'move',
        start: function(event, ui) {
                $(ui.helper).addClass('rgcc-dragging');
            $(ui.helper).css({
                'background-color': '#f0f8ff',
                'border': '2px solid #4a90e2',
                'box-shadow': '0 4px 8px rgba(0,0,0,0.1)',
                'transform': 'scale(1.05)',
                'transition': 'transform 0.2s ease'
            });
            
            // Highlight the drop area
            $('.rgcc-fields-container').addClass('rgcc-dropzone-highlight');
        },
        stop: function() {
            $('.rgcc-fields-container').removeClass('rgcc-dropzone-highlight');
            }
        });

        // Make calculator fields container droppable and sortable (right side)
        $('#calculator-fields').droppable({
            accept: '.rgcc-field-item',
            activeClass: 'rgcc-dropzone-active',
            hoverClass: 'rgcc-dropzone-hover',
            drop: function (event, ui) {
                // Remove empty message if it exists
            $('.rgcc-empty-fields-message').fadeOut(300, function() {
                $(this).remove();
            });

                var fieldType = $(ui.draggable).data('type');
                fieldCounter++;
                var fieldId = 'field_' + fieldType + '_' + fieldCounter;
                var fieldLabel = $(ui.draggable).find('.rgcc-field-label').text();
                var fieldIcon = $(ui.draggable).find('.rgcc-field-icon i').attr('class');

                // Create the new calculator field
                var $newField = $(createCalculatorFieldHtml(fieldType, fieldId, fieldLabel, fieldIcon));
                $(this).append($newField);
                initializeCalculatorField($newField);
                updateFieldPositions();
            updateFieldCounter();
            showMessage('success', 'Field added successfully!');
            }
        }).sortable({
            placeholder: 'rgcc-field-placeholder',
            handle: '.rgcc-field-grip',
            items: '.rgcc-field',
            tolerance: 'pointer',
        update: function (event, ui) {
                updateFieldPositions();
            }
        });

        function createCalculatorFieldHtml(fieldType, fieldId, fieldLabel, fieldIcon, fieldData) {
            fieldData = fieldData || {}; // Default to empty object if no data
            
            return '<div id="' + fieldId + '" class="rgcc-field" data-type="' + fieldType + '">' +
                '<div class="rgcc-field-header">' +
                '<span class="rgcc-field-grip"><i class="fas fa-grip-vertical"></i></span>' +
                '<span class="rgcc-field-icon"><i class="' + fieldIcon + '"></i></span>' +
                '<span class="rgcc-field-label">' + fieldLabel + '</span>' +
                '<div class="rgcc-field-actions">' +
                '<button type="button" class="rgcc-edit-field"><i class="fas fa-cog"></i></button>' +
                '<button type="button" class="rgcc-delete-field"><i class="fas fa-trash"></i></button>' +
                '</div>' +
                '</div>' +
                '<div class="rgcc-field-settings">' +
                createFieldSettings(fieldType, fieldId, fieldData) +
                '</div>' +
                '<input type="hidden" name="fields[' + fieldId + '][type]" value="' + fieldType + '">' +
                '<input type="hidden" class="field-position" name="fields[' + fieldId + '][position]" value="">' +
                '</div>';
        }

        var createFieldSettings = function(fieldType, fieldId, fieldData) {
            fieldData = fieldData || {}; // Default empty object if no data provided
            
            var html = '<div class="rgcc-settings-content">' +
                '<div class="rgcc-setting-row">' +
                '<label>Field Label</label>' +
                '<input type="text" name="fields[' + fieldId + '][label]" class="widefat" required value="' + (fieldData.label || '') + '">' +
                '</div>' +
                '<div class="rgcc-setting-row">' +
                '<label>Field Description</label>' +
                '<textarea name="fields[' + fieldId + '][description]" class="widefat" rows="2">' + (fieldData.description || '') + '</textarea>' +
                '</div>';

            // Add field-specific settings
            switch (fieldType) {
                case 'number':
                    html += '<div class="rgcc-setting-row">' +
                        '<label>Min Value</label>' +
                        '<input type="number" name="fields[' + fieldId + '][min]" class="small-text" value="' + (fieldData.min || '') + '">' +
                        '</div>' +
                        '<div class="rgcc-setting-row">' +
                        '<label>Max Value</label>' +
                        '<input type="number" name="fields[' + fieldId + '][max]" class="small-text" value="' + (fieldData.max || '') + '">' +
                        '</div>';
                    break;
                case 'range':
                    html += '<div class="rgcc-setting-row">' +
                        '<label>Min Value</label>' +
                        '<input type="number" name="fields[' + fieldId + '][min]" class="small-text" value="' + (fieldData.min || '0') + '">' +
                        '</div>' +
                        '<div class="rgcc-setting-row">' +
                        '<label>Max Value</label>' +
                        '<input type="number" name="fields[' + fieldId + '][max]" class="small-text" value="' + (fieldData.max || '100') + '">' +
                        '</div>' +
                        '<div class="rgcc-setting-row">' +
                        '<label>Step</label>' +
                        '<input type="number" name="fields[' + fieldId + '][step]" class="small-text" value="' + (fieldData.step || '1') + '" min="0.01" step="0.01">' +
                        '</div>' +
                        '<div class="rgcc-setting-row">' +
                        '<label>Default Value</label>' +
                        '<input type="number" name="fields[' + fieldId + '][default]" class="small-text" value="' + (fieldData.default || '50') + '">' +
                        '</div>';
                    break;
                case 'dropdown':
                case 'radio':
                case 'checkbox':
                    var optionsText = '';
                    // First check if options exist in fieldData
                    if (fieldData.options) {
                        console.log('Field options found for ' + fieldId + ':', fieldData.options);
                        if (Array.isArray(fieldData.options)) {
                            // Handle array of options
                            optionsText = fieldData.options.map(function(opt) {
                                if (typeof opt === 'object') {
                                    // If option has both label and value and they're different
                                    if (opt.label && opt.value && opt.label !== opt.value) {
                                        return opt.label + '|' + opt.value;
                                    }
                                    return opt.label || opt.value || '';
                                }
                                return opt;
                            }).join('\n');
                        } else if (typeof fieldData.options === 'string') {
                            // Handle string options (already formatted or from textarea)
                            optionsText = fieldData.options;
                        } else if (typeof fieldData.options === 'object' && !Array.isArray(fieldData.options)) {
                            // Handle object options (sometimes stored this way)
                            var optArray = [];
                            for (var key in fieldData.options) {
                                if (fieldData.options.hasOwnProperty(key)) {
                                    var value = fieldData.options[key];
                                    if (typeof value === 'object' && value.label) {
                                        if (value.value && value.label !== value.value) {
                                            optArray.push(value.label + '|' + value.value);
                                        } else {
                                            optArray.push(value.label);
                                        }
                                    } else {
                                        optArray.push(value);
                                    }
                                }
                            }
                            optionsText = optArray.join('\n');
                        }
                    }
                    // Check if optionsText exists and use that if available
                    else if (fieldData.optionsText) {
                        console.log('Field optionsText found for ' + fieldId + ':', fieldData.optionsText);
                        optionsText = fieldData.optionsText;
                    }
                    // Provide a default if no options found
                    if (!optionsText) {
                        console.log('No options found for ' + fieldId + ', using default');
                        optionsText = 'Option 1';
                    }
                    
                    console.log('Field options for ' + fieldId + ' formatted as:', optionsText);
                    
                    html += '<div class="rgcc-setting-row">' +
                        '<label>Options</label>' +
                        '<textarea name="fields[' + fieldId + '][options]" class="widefat" rows="4" placeholder="One option per line">' + optionsText + '</textarea>' +
                        '<p class="description">Enter one option per line. For different label and value, use format: Label|Value</p>' +
                        '</div>';
                    break;
            }

            html += '<div class="rgcc-setting-row text-right">' +
                '<button type="button" class="button rgcc-back-to-fields">Done</button>' +
                '</div></div>';

            // Add improved debug logging for options
            var oldCreateFieldSettings = createFieldSettings;
            createFieldSettings = function(fieldType, fieldId, fieldData) {
                // Call the original function
                var result = oldCreateFieldSettings(fieldType, fieldId, fieldData);
                
                // Add debug logging for options only
                if (fieldType === 'dropdown' || fieldType === 'radio' || fieldType === 'checkbox') {
                    console.log('Debug - Field options data for ' + fieldId + ':', fieldData.options);
                    
                    // Add improved options processing
                    jQuery(document).ready(function($) {
                        $('textarea[name="fields[' + fieldId + '][options]"]').on('change', function() {
                            console.log('Options textarea changed for ' + fieldId + ':', $(this).val());
                        });
                        
                        // If options are present but textarea is empty, update it
                        var optionsTextarea = $('textarea[name="fields[' + fieldId + '][options]"]');
                        if (optionsTextarea.length && !optionsTextarea.val().trim() && fieldData.options) {
                            var optionsText = '';
                            if (Array.isArray(fieldData.options)) {
                                optionsText = fieldData.options.map(function(opt) {
                                    if (typeof opt === 'object') {
                                        if (opt.label && opt.value && opt.label !== opt.value) {
                                            return opt.label + '|' + opt.value;
                                        }
                                        return opt.label || opt.value || '';
                                    }
                                    return opt;
                                }).join('\n');
                            }
                            optionsTextarea.val(optionsText);
                            console.log('Updated empty options textarea with:', optionsText);
                        }
                    });
                }
                
                return result;
            };

            return html;
        }

        // Initialize calculator fields
        function initializeCalculatorField($field) {
            // Add field settings toggle
            $field.find('.rgcc-edit-field').on('click', function (e) {
                e.preventDefault();
                // Hide all other fields
                $('.rgcc-field').not($field).hide();
                // Show this field's settings
                $field.addClass('rgcc-field-editing');
                $field.find('.rgcc-field-settings').slideDown(200);
            });

            // Back to fields button
            $field.find('.rgcc-back-to-fields').on('click', function (e) {
                e.preventDefault();
                // Show all fields
                $('.rgcc-field').show();
                // Hide settings
                $field.removeClass('rgcc-field-editing');
                $field.find('.rgcc-field-settings').slideUp(200);
            });

            // Handle field deletion
            $field.find('.rgcc-delete-field').on('click', function (e) {
                e.preventDefault();
                e.stopPropagation();

                if (confirm(rgccEditorData.i18n.confirmDelete)) {
                    $field.fadeOut(200, function () {
                        $field.remove();
                        updateFieldPositions();

                        // If no fields left, show the empty message
                        if ($('#calculator-fields').children('.rgcc-field').length === 0) {
                            $('#calculator-fields').append('<div class="rgcc-empty-fields-message"><p>' +
                                '<?php _e('Drag fields here from the left sidebar to build your calculator.', 'recruitgo-calculator'); ?>' +
                                '</p></div>');
                        }
                    });
                }
            });
        }

        // Update field positions
        function updateFieldPositions() {
            $('.rgcc-field').each(function (index) {
                $(this).find('.field-position').val(index);
            });
        }

        // Initialize existing calculator fields on page load
        $('.rgcc-field').each(function () {
            initializeCalculatorField($(this));
        });

        // Handle navigation between steps
        $('.rgcc-next-button').on('click', function () {
            // Save the current step data
            var currentStep = $('#calculator-step-1').is(':visible') ? 1 : 2;

            if (currentStep === 1) {
                // Validate calculator name
                var calculatorName = $('#calculator_name').val();
                if (!calculatorName) {
                    alert('<?php _e("Please enter a calculator name", "recruitgo-calculator"); ?>');
                    return;
                }

                // Populate field list for Step 2
                populateCalculatorFields();

                // Hide step 1 and show step 2
                $('#calculator-step-1').hide();
                $('#calculator-step-2').show();

                // Show back button
                $('.rgcc-back-button').show();
            } else {
                // Handle step 2 next button
                // Here you would normally save the entire calculator
                $('#calculator-form').submit();
            }
        });

        // Populate calculator fields list for the formula editor
        function populateCalculatorFields() {
            var $fieldList = $('#available-calculator-fields');
            $fieldList.empty();

            // Loop through all the fields in the calculator
            $('.rgcc-field').each(function (index) {
                var fieldId = $(this).attr('id');
                var fieldType = $(this).data('type');
                var fieldLabel = $(this).find('.rgcc-field-label').text() || 'Field ' + (index + 1);
                var fieldIcon = '';

                // Set icon based on field type
                switch (fieldType) {
                    case 'text':
                        fieldIcon = '<i class="fas fa-font"></i>';
                        break;
                    case 'number':
                        fieldIcon = '<i class="fas fa-calculator"></i>';
                        break;
                    case 'dropdown':
                        fieldIcon = '<i class="fas fa-caret-square-down"></i>';
                        break;
                    case 'radio':
                        fieldIcon = '<i class="fas fa-dot-circle"></i>';
                        break;
                    case 'checkbox':
                        fieldIcon = '<i class="fas fa-check-square"></i>';
                        break;
                    case 'switch':
                        fieldIcon = '<i class="fas fa-toggle-on"></i>';
                        break;
                    case 'range':
                        fieldIcon = '<i class="fas fa-sliders-h"></i>';
                        break;
                    default:
                        fieldIcon = '<i class="fas fa-square"></i>';
                }

                // Create field item element
                var $fieldItem = $('<div class="rgcc-field-item" data-field-id="' + fieldId + '"></div>');
                $fieldItem.append('<span class="rgcc-field-icon">' + fieldIcon + '</span>');
                $fieldItem.append('<span class="rgcc-field-label">' + fieldLabel + ' <small>(' + fieldId + ')</small></span>');

                // Add to the list
                $fieldList.append($fieldItem);

                // Add to condition selects
                $('.rgcc-condition-field, .rgcc-condition-target').each(function () {
                    $(this).append('<option value="' + fieldId + '">' + fieldLabel + ' (' + fieldId + ')</option>');
                });
            });

            // Make field items draggable for formula building
            $('.rgcc-field-item, .rgcc-operator-item, .rgcc-function-item').draggable({
                helper: 'clone',
                opacity: 0.7,
                cursor: 'move',
                revert: 'invalid'
            });

            // Make formula expression inputs droppable
            $('input[name="formula_expression[]"]').droppable({
                accept: '.rgcc-field-item, .rgcc-operator-item, .rgcc-function-item',
                drop: function (event, ui) {
                    var $input = $(this);
                    var currentValue = $input.val();
                    var element = '';

                    if (ui.draggable.hasClass('rgcc-field-item')) {
                        element = '{' + ui.draggable.data('field-id') + '}';
                    } else if (ui.draggable.hasClass('rgcc-operator-item')) {
                        element = ' ' + ui.draggable.data('operator') + ' ';
                    } else if (ui.draggable.hasClass('rgcc-function-item')) {
                        element = ui.draggable.data('function') + '()';
                    }

                    // Add element to formula
                    $input.val(currentValue + element);
                }
            });
        }

        // Tab switching for formula editor
        $('.rgcc-formula-tab').on('click', function () {
            $('.rgcc-formula-tab').removeClass('active');
            $(this).addClass('active');

            var tab = $(this).data('tab');
            $('.rgcc-formula-tab-content').hide();
            $('#' + tab + '-tab').show();
        });

        // Populate preview when switching to the preview tab
        $('.rgcc-formula-tab[data-tab="preview"]').on('click', function() {
            populatePreview();
        });

        // Update the add formula function to include an editable input for the formula name
        $('.rgcc-add-formula-btn').on('click', function () {
            var $container = $('.rgcc-formulas-container');
            var formulaCount = $container.children().length + 1;

            var $newFormula = $('<div class="rgcc-formula-item"></div>');
            $newFormula.append(
                '<div class="rgcc-formula-item-header">' +
                '<input type="text" class="rgcc-formula-name-input" value="<?php _e("Formula", "recruitgo-calculator"); ?> ' + formulaCount + '" />' +
                '<div class="rgcc-formula-actions">' +
                // Remove the edit icon
                '<button type="button" class="rgcc-delete-formula"><i class="fas fa-trash"></i></button>' +
                '</div>' +
                '</div>' +
                '<div class="rgcc-formula-expression">' +
                '<input type="text" name="formula_expression[]" class="widefat" placeholder="<?php _e("Build your formula here...", "recruitgo-calculator"); ?>">' +
                '</div>'
            );

            $container.append($newFormula);

            // Make new formula input droppable
            $newFormula.find('input[name="formula_expression[]"]').droppable({
                accept: '.rgcc-field-item, .rgcc-operator-item, .rgcc-function-item',
                drop: function (event, ui) {
                    var $input = $(this);
                    var currentValue = $input.val();
                    var element = '';

                    if (ui.draggable.hasClass('rgcc-field-item')) {
                        element = '{' + ui.draggable.data('field-id') + '}';
                    } else if (ui.draggable.hasClass('rgcc-operator-item')) {
                        element = ' ' + ui.draggable.data('operator') + ' ';
                    } else if (ui.draggable.hasClass('rgcc-function-item')) {
                        element = ui.draggable.data('function') + '()';
                    }

                    // Add element to formula
                    $input.val(currentValue + element);
                }
            });

            // Add delete handler
            $newFormula.find('.rgcc-delete-formula').on('click', function () {
                if (confirm('<?php _e("Are you sure you want to delete this formula?", "recruitgo-calculator"); ?>')) {
                    $newFormula.remove();
                }
            });
        });

        // Delete formula
        $(document).on('click', '.rgcc-delete-formula', function () {
            if (confirm('<?php _e("Are you sure you want to delete this formula?", "recruitgo-calculator"); ?>')) {
                $(this).closest('.rgcc-formula-item').remove();
            }
        });

        // Add new condition
        $('.rgcc-add-condition-btn').on('click', function () {
            var $container = $('.rgcc-conditions-container');
            var conditionCount = $container.children().length + 1;

            var $newCondition = $('<div class="rgcc-condition-item"></div>');
            $newCondition.append(
                '<div class="rgcc-condition-item-header">' +
                '<span class="rgcc-condition-name"><?php _e("Condition", "recruitgo-calculator"); ?> ' + conditionCount + '</span>' +
                '<div class="rgcc-condition-actions">' +
                '<button type="button" class="rgcc-edit-condition"><i class="fas fa-edit"></i></button>' +
                '<button type="button" class="rgcc-delete-condition"><i class="fas fa-trash"></i></button>' +
                '</div>' +
                '</div>' +
                '<div class="rgcc-condition-rule">' +
                '<div class="rgcc-condition-if">' +
                '<span class="rgcc-condition-label"><?php _e("IF", "recruitgo-calculator"); ?></span>' +
                '<select name="condition_field[]" class="rgcc-condition-field">' +
                '<option value=""><?php _e("Select Field", "recruitgo-calculator"); ?></option>' +
                '</select>' +
                '<select name="condition_operator[]" class="rgcc-condition-operator">' +
                '<option value="="><?php _e("equals", "recruitgo-calculator"); ?></option>' +
                '<option value=">"><?php _e("greater than", "recruitgo-calculator"); ?></option>' +
                '<option value="<"><?php _e("less than", "recruitgo-calculator"); ?></option>' +
                '</select>' +
                '<input type="text" name="condition_value[]" class="rgcc-condition-value" placeholder="<?php _e("Value", "recruitgo-calculator"); ?>">' +
                '</div>' +
                '<div class="rgcc-condition-then">' +
                '<span class="rgcc-condition-label"><?php _e("THEN", "recruitgo-calculator"); ?></span>' +
                '<select name="condition_action[]" class="rgcc-condition-action">' +
                '<option value="show"><?php _e("Show", "recruitgo-calculator"); ?></option>' +
                '<option value="hide"><?php _e("Hide", "recruitgo-calculator"); ?></option>' +
                '</select>' +
                '<select name="condition_target[]" class="rgcc-condition-target">' +
                '<option value=""><?php _e("Select Field", "recruitgo-calculator"); ?></option>' +
                '</select>' +
                '</div>' +
                '</div>'
            );

            $container.append($newCondition);

            // Populate field selects
            $('.rgcc-field-item').each(function () {
                var fieldId = $(this).data('field-id');
                var fieldLabel = $(this).find('.rgcc-field-label').text();

                $newCondition.find('.rgcc-condition-field, .rgcc-condition-target').append(
                    '<option value="' + fieldId + '">' + fieldLabel + '</option>'
                );
            });

            // Add delete handler
            $newCondition.find('.rgcc-delete-condition').on('click', function () {
                if (confirm('<?php _e("Are you sure you want to delete this condition?", "recruitgo-calculator"); ?>')) {
                    $newCondition.remove();
                }
            });
        });

        // Delete condition
        $(document).on('click', '.rgcc-delete-condition', function () {
            if (confirm('<?php _e("Are you sure you want to delete this condition?", "recruitgo-calculator"); ?>')) {
                $(this).closest('.rgcc-condition-item').remove();
            }
        });

        // Handle back button
        $('.rgcc-back-button').on('click', function () {
            // Hide step 2 and show step 1
            $('#calculator-step-2').hide();
            $('#calculator-step-1').show();

            // Hide back button on first step
            $(this).hide();
        });

        // Add debug code to find the Available Fields element
        console.log("Looking for Available Fields elements:");
        $("h2, h3, h4").each(function () {
            if ($(this).text().indexOf("Available Fields") >= 0) {
                console.log("Found heading:", $(this));
                console.log("Parent elements:", $(this).parents().get());
            }
        });

        // Function to run after a short delay to ensure all elements are loaded
        setTimeout(function () {
            // Log all postbox elements for debugging
            console.log("All postboxes on page:", $(".postbox").get());

            // Find the specific container with Available Fields
            var availableFieldsContainer = $(".postbox").filter(function () {
                return $(this).find("h2, h3, h4").filter(function () {
                    return $(this).text().trim() === "Available Fields";
                }).length > 0;
            });

            console.log("Found Available Fields container:", availableFieldsContainer.get());

            // Mark it with a special class for easy targeting
            availableFieldsContainer.addClass("available-fields-container");

            // More specific targeting based on the screenshot
            $(".postbox").find("h2, h3, h4").filter(function () {
                var text = $(this).text().trim();
                return text === "Available Fields" || text.indexOf("Available Fields") >= 0;
            }).closest(".postbox").addClass("available-fields-container");

            // Also mark the container's direct parent
            availableFieldsContainer.parent().addClass("available-fields-parent");

            console.log("Marked containers:", $(".available-fields-container, .available-fields-parent").get());
        }, 500);

        // Clear any previous nextStep/prevStep definitions
        window.nextStep = null;
        window.prevStep = null;

        // Simple functions using multiple targeting methods
        window.nextStep = function () {
            // Validate form
            const calculatorName = document.getElementById('calculator_name').value;
            if (!calculatorName) {
                alert('<?php _e("Please enter a calculator name", "recruitgo-calculator"); ?>');
                return;
            }

            // Hide Step 1, show Step 2
            document.getElementById('calculator-step-1').classList.add('hidden');
            document.getElementById('calculator-step-2').classList.remove('hidden');

            // Show Back button
            document.querySelector('.rgcc-back-button').style.display = 'inline-block';

            // HIDE AVAILABLE FIELDS: Multiple approaches to ensure it works

            // Approach 1: Direct content match (most reliable)
            $('.postbox-container').has('h2:contains("Available Fields")').hide();
            $('.postbox-container').has('h3:contains("Available Fields")').hide();
            $('#poststuff').find('div:contains("Available Fields")').closest('.postbox-container').hide();

            // Approach 2: If it's a WP metabox (from screenshot)
            $('.postbox').has('h2:contains("Available Fields"), h3:contains("Available Fields")').hide();

            // Approach 3: Target the parent of the box we see in the screenshot
            $('.meta-box-sortables').has('h2:contains("Available Fields"), h3:contains("Available Fields")').hide();

            // Approach 4: Lowest level direct match (should work in most cases)
            $('h2:contains("Available Fields"), h3:contains("Available Fields")').closest('.postbox, .meta-box-sortables > div').hide();

            // Populate calculator fields for formulas
            populateCalculatorFields();
        };

        window.prevStep = function () {
            // Hide Step 2, show Step 1
            document.getElementById('calculator-step-2').classList.add('hidden');
            document.getElementById('calculator-step-1').classList.remove('hidden');

            // Hide Back button
            document.querySelector('.rgcc-back-button').style.display = 'none';

            // SHOW AVAILABLE FIELDS: Multiple approaches to ensure it works

            // Approach 1: Direct content match
            $('.postbox-container').has('h2:contains("Available Fields")').show();
            $('.postbox-container').has('h3:contains("Available Fields")').show();
            $('#poststuff').find('div:contains("Available Fields")').closest('.postbox-container').show();

            // Approach 2: If it's a WP metabox
            $('.postbox').has('h2:contains("Available Fields"), h3:contains("Available Fields")').show();

            // Approach 3: Target the parent of the box
            $('.meta-box-sortables').has('h2:contains("Available Fields"), h3:contains("Available Fields")').show();

            // Approach 4: Lowest level direct match
            $('h2:contains("Available Fields"), h3:contains("Available Fields")').closest('.postbox, .meta-box-sortables > div').show();
        };

        // Handle formula name editing
        $(document).on('focus', '.rgcc-formula-name-input', function () {
            $(this).data('original-value', $(this).val());
        }).on('blur', '.rgcc-formula-name-input', function () {
            var $input = $(this);
            var newValue = $input.val().trim();
            if (newValue === '') {
                alert('<?php _e('Formula name cannot be empty.', 'recruitgo-calculator'); ?>');
                $input.val($input.data('original-value'));
                } else {
                // Update the formula name in the data structure if needed
                console.log('Formula name updated to:', newValue);
            }
        });

        // Event listener for view toggle buttons
        $('.rgcc-view-toggle').on('click', function() {
            $('.rgcc-view-toggle').removeClass('active');
            $(this).addClass('active');
            
            var view = $(this).data('view');
            $('.rgcc-preview-wrapper').removeClass('desktop-view mobile-view');
            $('.rgcc-preview-wrapper').addClass(view + '-view');
        });

        // Function to populate the preview tab
        function populatePreview() {
            var $previewContainer = $('.rgcc-preview-left-column .rgcc-preview-container');
            var $summaryTableBody = $('.rgcc-summary-table-body');
            var $formulaResults = $('.rgcc-formula-results');
            
            $previewContainer.empty();
            $summaryTableBody.empty();
            $formulaResults.empty();
            
            // Add calculator title
            var calculatorName = $('#calculator_name').val() || 'Untitled';
            $previewContainer.append('<h2 class="rgcc-preview-title">' + calculatorName + '</h2>');
            
            // Add fields to the preview
            $('.rgcc-field').each(function() {
                var fieldType = $(this).data('type');
                var fieldLabel = $(this).find('.rgcc-field-label').text();
                var fieldId = $(this).attr('id');
                var fieldDesc = $(this).find('textarea[name="fields[' + fieldId + '][description]"]').val() || '';
                var required = true; // Assume all fields are required for the preview
                var requiredMark = required ? ' <span class="rgcc-required-mark">*</span>' : '';
                var $fieldItem = $('<div class="rgcc-preview-item"></div>');
                var $fieldElement;
                
                // Add label with required mark if needed
                $fieldItem.append('<label for="preview-' + fieldId + '">' + fieldLabel + requiredMark + '</label>');
                
                // Add description if exists
                if (fieldDesc) {
                    $fieldItem.append('<div class="rgcc-preview-field-desc">' + fieldDesc + '</div>');
                }
                
                switch(fieldType) {
                    case 'text':
                        $fieldElement = $('<input type="text" class="rgcc-preview-field" id="preview-' + fieldId + '" placeholder="' + fieldLabel + '" ' + (required ? 'required' : '') + ' data-field-id="' + fieldId + '">');
                        break;
                    case 'number':
                        var min = $(this).find('input[name="fields[' + fieldId + '][min]"]').val() || '';
                        var max = $(this).find('input[name="fields[' + fieldId + '][max]"]').val() || '';
                        $fieldElement = $('<input type="number" class="rgcc-preview-field" id="preview-' + fieldId + '" placeholder="' + fieldLabel + '" ' + 
                            (min ? 'min="' + min + '"' : '') + ' ' + 
                            (max ? 'max="' + max + '"' : '') + ' ' + 
                            (required ? 'required' : '') + ' data-field-id="' + fieldId + '">');
                        break;
                    case 'dropdown':
                        $fieldElement = $('<select class="rgcc-preview-field" id="preview-' + fieldId + '" ' + (required ? 'required' : '') + ' data-field-id="' + fieldId + '"></select>');
                        // Add placeholder option
                        $fieldElement.append('<option value="" disabled selected>Select ' + fieldLabel + '</option>');
                        // Add options from the field settings
                        var options = $(this).find('textarea[name="fields[' + fieldId + '][options]"]').val();
                        if (options) {
                            options.split('\n').forEach(function(option) {
                                if (option.trim()) {
                                    $fieldElement.append('<option value="' + option.trim() + '">' + option.trim() + '</option>');
            }
        });
    }
                        break;
                    case 'radio':
                        $fieldElement = $('<div class="rgcc-radio-group" data-field-id="' + fieldId + '"></div>');
                        // Add options from the field settings
                        var options = $(this).find('textarea[name="fields[' + fieldId + '][options]"]').val();
                        if (options) {
                            options.split('\n').forEach(function(option, index) {
                                if (option.trim()) {
                                    $fieldElement.append(
                                        '<div class="rgcc-radio-option">' +
                                        '<input type="radio" id="preview-' + fieldId + '-' + index + '" name="preview-' + fieldId + '" value="' + option.trim() + '" ' + (index === 0 && required ? 'checked' : '') + ' data-field-id="' + fieldId + '">' +
                                        '<label for="preview-' + fieldId + '-' + index + '">' + option.trim() + '</label>' +
                                        '</div>'
                                    );
                                }
                            });
                        }
                        break;
                    case 'checkbox':
                        $fieldElement = $('<div class="rgcc-checkbox-group" data-field-id="' + fieldId + '"></div>');
                        // Add options from the field settings
                        var options = $(this).find('textarea[name="fields[' + fieldId + '][options]"]').val();
                        if (options) {
                            options.split('\n').forEach(function(option, index) {
                                if (option.trim()) {
                                    $fieldElement.append(
                                        '<div class="rgcc-checkbox-option">' +
                                        '<input type="checkbox" id="preview-' + fieldId + '-' + index + '" name="preview-' + fieldId + '[]" value="' + option.trim() + '" data-field-id="' + fieldId + '">' +
                                        '<label for="preview-' + fieldId + '-' + index + '">' + option.trim() + '</label>' +
                                        '</div>'
                                    );
                                }
                            });
                        }
                        break;
                    case 'switch':
                        $fieldElement = $('<div class="rgcc-switch"><label class="rgcc-switch-toggle"><input type="checkbox" class="rgcc-preview-field" id="preview-' + fieldId + '" data-field-id="' + fieldId + '"><span class="rgcc-switch-slider"></span></label></div>');
                        break;
                    case 'range':
                        var min = $(this).find('input[name="fields[' + fieldId + '][min]"]').val() || 0;
                        var max = $(this).find('input[name="fields[' + fieldId + '][max]"]').val() || 100;
                        var step = $(this).find('input[name="fields[' + fieldId + '][step]"]').val() || 1;
                        var defaultVal = $(this).find('input[name="fields[' + fieldId + '][default]"]').val() || 50;
                        
                        $fieldElement = $('<div class="rgcc-range-slider-container"><input type="range" class="rgcc-preview-field rgcc-range-slider" id="preview-' + fieldId + '" min="' + min + '" max="' + max + '" step="' + step + '" value="' + defaultVal + '" data-field-id="' + fieldId + '"><span class="rgcc-range-value">' + defaultVal + '</span></div>');
                        break;
                    // Add more cases for other field types
                }
                
                $fieldItem.append($fieldElement);
                $previewContainer.append($fieldItem);
                
                // Add field to summary table
                var $summaryRow = $('<div class="rgcc-summary-row" data-field-id="' + fieldId + '"></div>');
                $summaryRow.append('<div class="rgcc-summary-name">' + fieldLabel + '</div>');
                $summaryRow.append('<div class="rgcc-summary-total">0</div>');
                $summaryTableBody.append($summaryRow);
            });
            
            // Add formulas to the formula results section
            $('.rgcc-formula-item').each(function() {
                var formulaName = $(this).find('.rgcc-formula-name-input').val() || 'Formula';
                var $formulaResult = $('<div class="rgcc-formula-result" data-formula-id="' + formulaName.replace(/\s+/g, '-').toLowerCase() + '"></div>');
                $formulaResult.append('<div class="rgcc-formula-result-name">' + formulaName + '</div>');
                $formulaResult.append('<div class="rgcc-formula-result-value">$0.00</div>');
                $formulaResults.append($formulaResult);
            });
            
            // Add total calculation if there are formulas
            if ($('.rgcc-formula-item').length > 0) {
                $formulaResults.append(
                    '<div class="rgcc-formula-total">' +
                    '<div class="rgcc-formula-total-name">Total</div>' +
                    '<div class="rgcc-formula-total-value">$0.00</div>' +
                    '</div>'
                );
            }
            
            // Add event listeners for summary table toggle
            $('.rgcc-summary-toggle').on('click', function() {
                $('.rgcc-summary-table').slideToggle(200);
                $(this).find('i').toggleClass('fa-chevron-up fa-chevron-down');
            });
            
            // Add event listeners for real-time updating
            setupRealTimeUpdates();
        }

        // Function to set up real-time updates for the summary table
        function setupRealTimeUpdates() {
            // Listen for changes on all input elements
            $(document).on('input change', '.rgcc-preview-field, .rgcc-radio-group input, .rgcc-checkbox-group input', function() {
                var fieldId = $(this).data('field-id');
                var value = 0;
                
                // Get field value based on type
                if ($(this).hasClass('rgcc-range-slider')) {
                    value = $(this).val();
                    $(this).siblings('.rgcc-range-value').text(value);
                } else if ($(this).attr('type') === 'checkbox') {
                    // For checkboxes, count checked items
                    var $checkboxGroup = $(this).closest('.rgcc-checkbox-group');
                    var checkedCount = $checkboxGroup.find('input:checked').length;
                    value = checkedCount;
                } else if ($(this).attr('type') === 'radio') {
                    // For radio buttons, use the value of the selected option
                    value = $('input[name="' + $(this).attr('name') + '"]:checked').val() || 0;
                } else if ($(this).attr('type') === 'number') {
                    value = $(this).val() || 0;
                } else {
                    value = $(this).val() || 0;
                }
                
                // Update the summary row
                $('.rgcc-summary-row[data-field-id="' + fieldId + '"] .rgcc-summary-total').text(value);
                
                // Recalculate formulas
                calculateResults();
            });
        }

        // Calculate results based on input values
        function calculateResults() {
            // For now, we'll just display random values for the formulas
            // In a real implementation, this would calculate based on the actual formula expressions
            $('.rgcc-formula-result .rgcc-formula-result-value').each(function() {
                $(this).text('$' + (Math.random() * 1000).toFixed(2));
            });
            
            // Calculate total of all formula values
            var total = 0;
            $('.rgcc-formula-result .rgcc-formula-result-value').each(function() {
                total += parseFloat($(this).text().replace('$', '')) || 0;
            });
            
            // Update total
            $('.rgcc-formula-total-value').text('$' + total.toFixed(2));
        }

        // Event listener for input changes
        $(document).on('input', '.rgcc-preview-field', function() {
            // For the preview, we don't auto-calculate on input change
            // Results are only shown when the Calculate button is clicked
        });

        // Event listener specifically for range sliders to update displayed value
        $(document).on('input', '.rgcc-range-slider', function() {
            var value = $(this).val();
            $(this).siblings('.rgcc-range-value').text(value);
        });

    /**
     * Get the fields container using multiple selectors to ensure we find it
     */
    function getFieldsContainer() {
        let $container = null;
        
        // Try various selectors in order of specificity
        const selectors = [
            '#calculator-fields.rgcc-fields-container',  // Most specific
            '#calculator-fields',                       // By ID
            '.rgcc-fields-container',                   // By class
            '.rgcc-dropzone',                           // Alternative class
            '#calculator-step-1 div[class*="field"]'    // Any field-related container in step 1
        ];
        
        // Try each selector until we find a container
        for (const selector of selectors) {
            const $found = $(selector);
            if ($found.length > 0) {
                console.log('Found field container using selector:', selector);
                $container = $found.first();
                break;
            }
        }
        
        // If still not found, create a container
        if (!$container || $container.length === 0) {
            console.warn('Field container not found! Creating a new one.');
            const $step1 = $('#calculator-step-1');
            if ($step1.length > 0) {
                $container = $('<div id="calculator-fields" class="rgcc-fields-container"></div>');
                $step1.append($container);
                console.log('Created new field container in step 1');
            } else {
                console.error('Cannot find or create field container!');
                return null;
            }
        }
        
        return $container;
    }

    // Modified loadSavedFields function to use the new container finder
    function loadSavedFields() {
        console.log('Loading saved fields...');
        
        // Check if we have saved fields from PHP
        if (typeof savedCalculatorFields !== 'undefined' && Object.keys(savedCalculatorFields).length > 0) {
            console.log('Found ' + Object.keys(savedCalculatorFields).length + ' saved fields to load');
            
            // Get field container using the enhanced finder function
            const $fieldsContainer = getFieldsContainer();
            
            if (!$fieldsContainer) {
                console.error('Could not find or create fields container!');
                return false;
            }
            
            // Clear any existing placeholder messages
            $fieldsContainer.find('.rgcc-empty-fields-message').remove();
            
            // Loop through saved fields and add them to the calculator
            Object.keys(savedCalculatorFields).forEach(function(field_id) {
                const field = savedCalculatorFields[field_id];
                console.log('Processing field:', field_id, field);
                
                // Skip if field doesn't have required properties
                if (!field.type) {
                    console.warn('Skipping field without type:', field);
                    return;
                }
                
                // Use existing field ID or create new one
                const fieldId = field_id;
                
                // Get field settings
                let settings = field;
                
                // Determine field icon based on type
                let fieldIconClass = 'fas fa-cube'; // Default
                switch (field.type) {
                    case 'text':
                        fieldIconClass = 'fas fa-font';
                        break;
                    case 'number':
                        fieldIconClass = 'fas fa-calculator';
                        break;
                    case 'dropdown':
                    case 'select':
                        fieldIconClass = 'fas fa-caret-square-down';
                        break;
                    case 'radio':
                        fieldIconClass = 'fas fa-dot-circle';
                        break;
                    case 'checkbox':
                        fieldIconClass = 'fas fa-check-square';
                        break;
                    case 'switch':
                        fieldIconClass = 'fas fa-toggle-on';
                        break;
                    case 'range':
                        fieldIconClass = 'fas fa-sliders-h';
                        break;
                }
                
                // Create field HTML
                const $fieldItem = $(createCalculatorFieldHtml(
                    field.type,
                    fieldId,
                    field.label || field.name || 'Untitled Field',
                    fieldIconClass,
                    field // Pass the entire field object as data
                ));
                
                // Add field to the container
                $fieldsContainer.append($fieldItem);
                
                // Initialize the field
                initializeCalculatorField($fieldItem);
                
                // Ensure the field label is updated in the header
                $fieldItem.find('.rgcc-field-label').text(field.label || field.name || 'Untitled Field');
                
                // Update field counter to include this field
                if (fieldCounter < parseInt(fieldId.replace(/[^\d]/g, ''), 10)) {
                    fieldCounter = parseInt(fieldId.replace(/[^\d]/g, ''), 10);
                }
            });
            
            // Update positions
            updateFieldPositions();
            
            console.log('Successfully loaded fields into container:', $fieldsContainer);
            return true;
        } else {
            console.warn('No saved fields found or savedCalculatorFields is not defined');
            // Log available global variables for debugging
            console.log('Available global variables:', Object.keys(window));
            return false;
        }
    }
    
    // Update the field counter in step 1
    function updateFieldCounter() {
        var fieldCount = $('.rgcc-field').length;
        var $counter = $('#field-counter');
        
        if ($counter.length === 0) {
            // Create counter if it doesn't exist
            $counter = $('<div id="field-counter" class="field-counter">' +
                'Fields: <span class="count">' + fieldCount + '</span>' +
                '</div>');
            $('.step-content[data-step="1"]').find('h3').after($counter);
        } else {
            // Update existing counter
            $counter.find('.count').text(fieldCount);
        }
    }
    
    // Call on page load
    $(document).ready(function() {
        // Try to load saved fields
        var fieldsLoaded = loadSavedFields();
        
        // Set up counter even if no fields were loaded
        updateFieldCounter();
        
        // Update counter whenever fields change
        $('#calculator-fields').on('DOMNodeInserted DOMNodeRemoved', function() {
            updateFieldCounter();
        });
    });

    // Helper function to show messages
    function showMessage(type, message) {
        const $message = $('<div class="rgcc-message rgcc-message-' + type + '">' + message + '</div>');
        $message.css({
            'position': 'fixed',
            'top': '20px',
            'right': '20px',
            'background-color': type === 'success' ? '#4CAF50' : '#F44336',
            'color': 'white',
            'padding': '10px 20px',
            'border-radius': '4px',
            'box-shadow': '0 2px 8px rgba(0,0,0,0.2)',
            'z-index': 9999,
            'opacity': 0,
            'transform': 'translateY(-20px)'
        });
        
        $('body').append($message);
        
        // Animate in
        $message.animate({
            opacity: 1,
            transform: 'translateY(0)'
        }, 300);
        
        // Remove after delay
        setTimeout(function() {
            $message.animate({
                opacity: 0,
                transform: 'translateY(-20px)'
            }, 300, function() {
                $(this).remove();
            });
        }, 3000);
    }

    /* Adding diagnostic script */

    /**
     * Field ID Diagnostic Tool
     * This script helps troubleshoot issues with field IDs in the calculator admin
     */
    (function($) {
        // Add a debug button to the admin interface when the page is ready
        $(document).ready(function() {
            setTimeout(function() {
                $('.rgcc-tab[data-tab="formulas"] .rgcc-tab-title').after(
                    '<button type="button" id="diagnose-field-ids" class="button button-secondary" style="margin-bottom: 10px;">' +
                    '<span class="dashicons dashicons-search" style="margin-top: 3px;"></span> ' +
                    'Diagnose Field IDs</button>'
                );
                
                console.log("Field ID diagnostic tool initialized");
            }, 1000);
        });
        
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
    })(jQuery);

    // Add a document ready handler to fix dropdown options display
    console.log('Document ready - fixing options display');
    
    // Process all option fields when page loads
    setTimeout(function() {
        $('.rgcc-field-type-dropdown, .rgcc-field-type-radio, .rgcc-field-type-checkbox').each(function() {
            var fieldId = $(this).attr('id').replace('field-', '');
            console.log('Processing options for field:', fieldId);
            
            // Get the options textarea
            var optionsTextarea = $(this).find('textarea[name^="fields["][name$="][options]"]');
            if (optionsTextarea.length && !optionsTextarea.val().trim()) {
                // Look for hidden field with JSON data
                var jsonField = $('#field-' + fieldId + '-data');
                if (jsonField.length) {
                    try {
                        var fieldData = JSON.parse(jsonField.val());
                        console.log('Field data found:', fieldData);
                        
                        if (fieldData.options && Array.isArray(fieldData.options)) {
                            var optionsText = fieldData.options.map(function(opt) {
                                if (typeof opt === 'object') {
                                    if (opt.label && opt.value && opt.label !== opt.value) {
                                        return opt.label + '|' + opt.value;
                                    }
                                    return opt.label || opt.value || '';
                                }
                                return opt;
                            }).join('\n');
                            
                            // Update the textarea with options
                            optionsTextarea.val(optionsText);
                            console.log('Updated options textarea for field ' + fieldId + ' with:', optionsText);
                        }
                    } catch(e) {
                        console.error('Error parsing field data:', e);
                    }
                }
            }
        });
    }, 500); // Wait for other scripts to initialize
});

/ *   A d d i n g   d i a g n o s t i c   s c r i p t   * / 
 
 