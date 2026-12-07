/**
 * Template Editor JavaScript
 */
(function($) {
    'use strict';

    // Add debounce function
    $.debounce = function(delay, callback) {
        let timeout;
        return function() {
            const context = this;
            const args = arguments;
            clearTimeout(timeout);
            timeout = setTimeout(function() {
                callback.apply(context, args);
            }, delay);
        };
    };

    // Create the TemplateEditor object in the global scope
    window.TemplateEditor = {
            init: function() {
                console.log('Initializing Template Editor');
            
            // Debug: Check if the add_text_element button exists
            console.log('Checking for #add_text_element button:', $('#add_text_element').length ? 'FOUND' : 'NOT FOUND');
            
            // Initialize text elements array
            this.textElements = this.textElements || [];
                
                // Check if rgccTemplateEditorData is defined
                if (typeof rgccTemplateEditorData === 'undefined') {
                    console.error('rgccTemplateEditorData is not defined. This may cause issues with template editor functionality.');
                } else {
                    console.log('rgccTemplateEditorData loaded:', rgccTemplateEditorData);
                
                // If we have template data with text elements, initialize from that
                if (rgccTemplateEditorData.templateData && rgccTemplateEditorData.templateData.text_elements) {
                    console.log('Found text elements in template data, initializing from there');
                    this.textElements = rgccTemplateEditorData.templateData.text_elements;
                }
                }
                
                this.initTabs();
                this.initColorPickers();
                this.initLayoutOptions();
                this.initCalculatorSelector();
                this.initPreview();
                this.initSaveTemplate();
                this.initBoxShadowToggle();
                this.initContainerWidthToggle();
                this.initBorderToggles();
                this.initFieldWidthToggle();
                this.initTextElements();
                this.initFormulaSettings();
            },

            // Initialize tabs
            initTabs: function() {
                $('.rgcc-tab-nav').on('click', function(e) {
                    console.log('.rgcc-tab-nav')
                    e.preventDefault();
                    const target = $(this).attr('data-tab');
                    console.log(target)
                    // Update active tab
                    $('.rgcc-tab-nav').removeClass('nav-tab-active');
                    $(this).addClass('nav-tab-active');
                    
                    // Show target tab content
                    $('.rgcc-tab-content').removeClass('active');
                    $('#' + target).addClass('active');
                
                // If colors tab is clicked, add summary background color if it doesn't exist
                // if (target === 'tab-colors' && $('#summary_bg_color').length === 0) {
                //     const $summarySettings = $('<div>', { class: 'rgcc-form-row' });
                    
                //     // Create label and input for summary background color
                //     $summarySettings.append('<div class="rgcc-color-picker-wrapper"><span class="rgcc-color-picker-label">Summary Background Color</span></div>');
                //     const $summaryBgInput = $('<input>', {
                //         type: 'text',
                //         id: 'summary_bg_color',
                //         name: 'summary_bg_color',
                //         class: 'rgcc-color-picker',
                //         value: '#1e3c5c'
                //     });
                    
                //     $summarySettings.find('.rgcc-color-picker-wrapper').append($summaryBgInput);
                    
                //     // Add to the colors tab after the formula result color input or header colors section
                //     const $formulaResultColor = $('#formula_result_color').closest('.rgcc-form-row');
                //     if ($formulaResultColor.length > 0) {
                //         $summarySettings.insertAfter($formulaResultColor);
                //     } else {
                //         // If formula result color not found, add to the end of the section
                //         $('#tab-colors').append($summarySettings);
                //     }
                    
                //     // Initialize the color picker
                //     $summaryBgInput.wpColorPicker({
                //         change: function(event, ui) {
                //             // Update preview on color change
                //             TemplateEditor.updatePreview();
                //         }
                //     });
                // }
                });
                
                // Set first tab as active
                $('.rgcc-tab-nav').first().trigger('click');
                // this.addBoxShadowsTab();
            
            // Add Box Shadows tab dynamically if it doesn't exist
            // if ($('[data-tab="tab-shadows"]').length === 0) {
            //     // Add tab navigation
            //     $('.rgcc-tab-nav-wrapper').append(
            //         $('<a>', {
            //             href: '#',
            //             class: 'rgcc-tab-nav',
            //             'data-tab': 'tab-shadows',
            //             text: 'Box Shadows'
            //         })
            //     );
                
            //     // Create tab content
            //     const $shadowsTab = $('<div>', {
            //         id: 'tab-shadows',
            //         class: 'rgcc-tab-content'
            //     });
                
            //     // Add tab heading
            //     $shadowsTab.append('<h3>Box Shadow Settings</h3>');
            //     $shadowsTab.append('<p>Add box shadows to different containers in your calculator.</p>');
                
            //     // Main Calculator Box Shadow
            //     const $calculatorShadow = $('<div>', { class: 'rgcc-setting-group' });
            //     $calculatorShadow.append('<h4>Main Calculator Container</h4>');
                
            //     // Enable/disable toggle
            //     const $mainShadowToggle = $('<div>', { class: 'rgcc-form-row' });
            //     $mainShadowToggle.append('<label for="box_shadow_enable">Enable Box Shadow</label>');
            //     const $mainShadowCheckbox = $('<input>', {
            //         type: 'checkbox',
            //         id: 'box_shadow_enable',
            //         checked: this.getTemplateData().box_shadow_enable === 'yes'
            //     });
            //     $mainShadowToggle.append($mainShadowCheckbox);
            //     $calculatorShadow.append($mainShadowToggle);
                
            //     // Box shadow settings
            //     const $boxShadowSettings = $('<div>', { 
            //         class: 'rgcc-box-shadow-settings',
            //         style: this.getTemplateData().box_shadow_enable === 'yes' ? '' : 'display:none;'
            //     });
                
            //     // Shadow color
            //     const $shadowColor = $('<div>', { class: 'rgcc-form-row' });
            //     $shadowColor.append('<label for="box_shadow_color">Shadow Color</label>');
            //     const $shadowColorInput = $('<input>', {
            //         type: 'text',
            //         id: 'box_shadow_color',
            //         class: 'rgcc-color-picker',
            //         value: this.getTemplateData().box_shadow_color || 'rgba(0,0,0,0.1)'
            //     });
            //     $shadowColor.append($shadowColorInput);
            //     $boxShadowSettings.append($shadowColor);
                
            //     // Horizontal offset
            //     const $horizontalOffset = $('<div>', { class: 'rgcc-form-row' });
            //     $horizontalOffset.append('<label for="box_shadow_horizontal">Horizontal Offset (px)</label>');
            //     const $horizontalInput = $('<input>', {
            //         type: 'number',
            //         id: 'box_shadow_horizontal',
            //         min: '-50',
            //         max: '50',
            //         value: this.getTemplateData().box_shadow_horizontal || '0'
            //     });
            //     $horizontalOffset.append($horizontalInput);
            //     $boxShadowSettings.append($horizontalOffset);
                
            //     // Vertical offset
            //     const $verticalOffset = $('<div>', { class: 'rgcc-form-row' });
            //     $verticalOffset.append('<label for="box_shadow_vertical">Vertical Offset (px)</label>');
            //     const $verticalInput = $('<input>', {
            //         type: 'number',
            //         id: 'box_shadow_vertical',
            //         min: '-50',
            //         max: '50',
            //         value: this.getTemplateData().box_shadow_vertical || '2'
            //     });
            //     $verticalOffset.append($verticalInput);
            //     $boxShadowSettings.append($verticalOffset);
                
            //     // Blur radius
            //     const $blurRadius = $('<div>', { class: 'rgcc-form-row' });
            //     $blurRadius.append('<label for="box_shadow_blur">Blur Radius (px)</label>');
            //     const $blurInput = $('<input>', {
            //         type: 'number',
            //         id: 'box_shadow_blur',
            //         min: '0',
            //         max: '100',
            //         value: this.getTemplateData().box_shadow_blur || '5'
            //     });
            //     $blurRadius.append($blurInput);
            //     $boxShadowSettings.append($blurRadius);
                
            //     // Spread radius
            //     const $spreadRadius = $('<div>', { class: 'rgcc-form-row' });
            //     $spreadRadius.append('<label for="box_shadow_spread">Spread Radius (px)</label>');
            //     const $spreadInput = $('<input>', {
            //         type: 'number',
            //         id: 'box_shadow_spread',
            //         min: '-50',
            //         max: '50',
            //         value: this.getTemplateData().box_shadow_spread || '0'
            //     });
            //     $spreadRadius.append($spreadInput);
            //     $boxShadowSettings.append($spreadRadius);
                
            //     $calculatorShadow.append($boxShadowSettings);
            //     $shadowsTab.append($calculatorShadow);
                
            //     // Fields Container Box Shadow
            //     const $fieldsContainerShadow = $('<div>', { class: 'rgcc-setting-group' });
            //     $fieldsContainerShadow.append('<h4>Fields Container</h4>');
                
            //     // Enable/disable toggle
            //     const $fieldsShadowToggle = $('<div>', { class: 'rgcc-form-row' });
            //     $fieldsShadowToggle.append('<label for="fields_box_shadow_enable">Enable Box Shadow</label>');
            //     const $fieldsShadowCheckbox = $('<input>', {
            //         type: 'checkbox',
            //         id: 'fields_box_shadow_enable',
            //         checked: this.getTemplateData().fields_box_shadow_enable === 'yes'
            //     });
            //     $fieldsShadowToggle.append($fieldsShadowCheckbox);
            //     $fieldsContainerShadow.append($fieldsShadowToggle);
                
            //     // Box shadow settings
            //     const $fieldsBoxShadowSettings = $('<div>', { 
            //         class: 'rgcc-fields-box-shadow-settings',
            //         style: this.getTemplateData().fields_box_shadow_enable === 'yes' ? '' : 'display:none;'
            //     });
                
            //     // Shadow color
            //     const $fieldsShadowColor = $('<div>', { class: 'rgcc-form-row' });
            //     $fieldsShadowColor.append('<label for="fields_box_shadow_color">Shadow Color</label>');
            //     const $fieldsShadowColorInput = $('<input>', {
            //         type: 'text',
            //         id: 'fields_box_shadow_color',
            //         class: 'rgcc-color-picker',
            //         value: this.getTemplateData().fields_box_shadow_color || 'rgba(0,0,0,0.1)'
            //     });
            //     $fieldsShadowColor.append($fieldsShadowColorInput);
            //     $fieldsBoxShadowSettings.append($fieldsShadowColor);
                
            //     // Horizontal offset
            //     const $fieldsHorizontalOffset = $('<div>', { class: 'rgcc-form-row' });
            //     $fieldsHorizontalOffset.append('<label for="fields_box_shadow_horizontal">Horizontal Offset (px)</label>');
            //     const $fieldsHorizontalInput = $('<input>', {
            //         type: 'number',
            //         id: 'fields_box_shadow_horizontal',
            //         min: '-50',
            //         max: '50',
            //         value: this.getTemplateData().fields_box_shadow_horizontal || '0'
            //     });
            //     $fieldsHorizontalOffset.append($fieldsHorizontalInput);
            //     $fieldsBoxShadowSettings.append($fieldsHorizontalOffset);
                
            //     // Vertical offset
            //     const $fieldsVerticalOffset = $('<div>', { class: 'rgcc-form-row' });
            //     $fieldsVerticalOffset.append('<label for="fields_box_shadow_vertical">Vertical Offset (px)</label>');
            //     const $fieldsVerticalInput = $('<input>', {
            //         type: 'number',
            //         id: 'fields_box_shadow_vertical',
            //         min: '-50',
            //         max: '50',
            //         value: this.getTemplateData().fields_box_shadow_vertical || '2'
            //     });
            //     $fieldsVerticalOffset.append($fieldsVerticalInput);
            //     $fieldsBoxShadowSettings.append($fieldsVerticalOffset);
                
            //     // Blur radius
            //     const $fieldsBlurRadius = $('<div>', { class: 'rgcc-form-row' });
            //     $fieldsBlurRadius.append('<label for="fields_box_shadow_blur">Blur Radius (px)</label>');
            //     const $fieldsBlurInput = $('<input>', {
            //         type: 'number',
            //         id: 'fields_box_shadow_blur',
            //         min: '0',
            //         max: '100',
            //         value: this.getTemplateData().fields_box_shadow_blur || '5'
            //     });
            //     $fieldsBlurRadius.append($fieldsBlurInput);
            //     $fieldsBoxShadowSettings.append($fieldsBlurRadius);
                
            //     // Spread radius
            //     const $fieldsSpreadRadius = $('<div>', { class: 'rgcc-form-row' });
            //     $fieldsSpreadRadius.append('<label for="fields_box_shadow_spread">Spread Radius (px)</label>');
            //     const $fieldsSpreadInput = $('<input>', {
            //         type: 'number',
            //         id: 'fields_box_shadow_spread',
            //         min: '-50',
            //         max: '50',
            //         value: this.getTemplateData().fields_box_shadow_spread || '0'
            //     });
            //     $fieldsSpreadRadius.append($fieldsSpreadInput);
            //     $fieldsBoxShadowSettings.append($fieldsSpreadRadius);
                
            //     $fieldsContainerShadow.append($fieldsBoxShadowSettings);
            //     $shadowsTab.append($fieldsContainerShadow);
                
            //     // Formula Container Box Shadow
            //     const $formulaContainerShadow = $('<div>', { class: 'rgcc-setting-group' });
            //     $formulaContainerShadow.append('<h4>Formula Container</h4>');
                
            //     // Enable/disable toggle
            //     const $formulaShadowToggle = $('<div>', { class: 'rgcc-form-row' });
            //     $formulaShadowToggle.append('<label for="formula_box_shadow_enable">Enable Box Shadow</label>');
            //     const $formulaShadowCheckbox = $('<input>', {
            //         type: 'checkbox',
            //         id: 'formula_box_shadow_enable',
            //         checked: this.getTemplateData().formula_box_shadow_enable === 'yes'
            //     });
            //     $formulaShadowToggle.append($formulaShadowCheckbox);
            //     $formulaContainerShadow.append($formulaShadowToggle);
                
            //     // Box shadow settings
            //     const $formulaBoxShadowSettings = $('<div>', { 
            //         class: 'rgcc-formula-box-shadow-settings',
            //         style: this.getTemplateData().formula_box_shadow_enable === 'yes' ? '' : 'display:none;'
            //     });
                
            //     // Shadow color
            //     const $formulaShadowColor = $('<div>', { class: 'rgcc-form-row' });
            //     $formulaShadowColor.append('<label for="formula_box_shadow_color">Shadow Color</label>');
            //     const $formulaShadowColorInput = $('<input>', {
            //         type: 'text',
            //         id: 'formula_box_shadow_color',
            //         class: 'rgcc-color-picker',
            //         value: this.getTemplateData().formula_box_shadow_color || 'rgba(0,0,0,0.1)'
            //     });
            //     $formulaShadowColor.append($formulaShadowColorInput);
            //     $formulaBoxShadowSettings.append($formulaShadowColor);
                
            //     // Horizontal offset
            //     const $formulaHorizontalOffset = $('<div>', { class: 'rgcc-form-row' });
            //     $formulaHorizontalOffset.append('<label for="formula_box_shadow_horizontal">Horizontal Offset (px)</label>');
            //     const $formulaHorizontalInput = $('<input>', {
            //         type: 'number',
            //         id: 'formula_box_shadow_horizontal',
            //         min: '-50',
            //         max: '50',
            //         value: this.getTemplateData().formula_box_shadow_horizontal || '0'
            //     });
            //     $formulaHorizontalOffset.append($formulaHorizontalInput);
            //     $formulaBoxShadowSettings.append($formulaHorizontalOffset);
                
            //     // Vertical offset
            //     const $formulaVerticalOffset = $('<div>', { class: 'rgcc-form-row' });
            //     $formulaVerticalOffset.append('<label for="formula_box_shadow_vertical">Vertical Offset (px)</label>');
            //     const $formulaVerticalInput = $('<input>', {
            //         type: 'number',
            //         id: 'formula_box_shadow_vertical',
            //         min: '-50',
            //         max: '50',
            //         value: this.getTemplateData().formula_box_shadow_vertical || '2'
            //     });
            //     $formulaVerticalOffset.append($formulaVerticalInput);
            //     $formulaBoxShadowSettings.append($formulaVerticalOffset);
                
            //     // Blur radius
            //     const $formulaBlurRadius = $('<div>', { class: 'rgcc-form-row' });
            //     $formulaBlurRadius.append('<label for="formula_box_shadow_blur">Blur Radius (px)</label>');
            //     const $formulaBlurInput = $('<input>', {
            //         type: 'number',
            //         id: 'formula_box_shadow_blur',
            //         min: '0',
            //         max: '100',
            //         value: this.getTemplateData().formula_box_shadow_blur || '5'
            //     });
            //     $formulaBlurRadius.append($formulaBlurInput);
            //     $formulaBoxShadowSettings.append($formulaBlurRadius);
                
            //     // Spread radius
            //     const $formulaSpreadRadius = $('<div>', { class: 'rgcc-form-row' });
            //     $formulaSpreadRadius.append('<label for="formula_box_shadow_spread">Spread Radius (px)</label>');
            //     const $formulaSpreadInput = $('<input>', {
            //         type: 'number',
            //         id: 'formula_box_shadow_spread',
            //         min: '-50',
            //         max: '50',
            //         value: this.getTemplateData().formula_box_shadow_spread || '0'
            //     });
            //     $formulaSpreadRadius.append($formulaSpreadInput);
            //     $formulaBoxShadowSettings.append($formulaSpreadRadius);
                
            //     $formulaContainerShadow.append($formulaBoxShadowSettings);
            //     $shadowsTab.append($formulaContainerShadow);
                
            //     // Add the tab to the content wrapper
            //     $('.rgcc-tab-content-wrapper').append($shadowsTab);
                
            //     // Initialize color pickers in the new tab
            //     $shadowsTab.find('.rgcc-color-picker').wpColorPicker({
            //         change: function(event, ui) {
            //             // Update preview on color change
            //             TemplateEditor.updatePreview();
            //         }
            //     });
                
            //     // Add event handlers for the box shadow toggles
            //     $('#box_shadow_enable').on('change', function() {
            //         if ($(this).is(':checked')) {
            //             $('.rgcc-box-shadow-settings').slideDown();
            //         } else {
            //             $('.rgcc-box-shadow-settings').slideUp();
            //         }
                    
            //         // Update preview
            //         TemplateEditor.updatePreview();
            //     });
                
            //     $('#fields_box_shadow_enable').on('change', function() {
            //         if ($(this).is(':checked')) {
            //             $('.rgcc-fields-box-shadow-settings').slideDown();
            //         } else {
            //             $('.rgcc-fields-box-shadow-settings').slideUp();
            //         }
                    
            //         // Update preview
            //         TemplateEditor.updatePreview();
            //     });
                
            //     $('#formula_box_shadow_enable').on('change', function() {
            //         if ($(this).is(':checked')) {
            //             $('.rgcc-formula-box-shadow-settings').slideDown();
            //         } else {
            //             $('.rgcc-formula-box-shadow-settings').slideUp();
            //         }
                    
            //         // Update preview
            //         TemplateEditor.updatePreview();
            //     });
                
            //     // Add event handlers for all inputs
            //     $('#tab-shadows input[type="number"]').on('change', function() {
            //         TemplateEditor.updatePreview();
            //     });
            // }
            },

                        // Add box shadows tab and content
                        addBoxShadowsTab: function() {
                            console.log('Adding Box Shadows tab...');
                            
                            // Get template data first to have access to saved values
                            let templateData = {};
                            if (typeof rgccTemplateEditorData !== 'undefined' && rgccTemplateEditorData.templateData) {
                                templateData = rgccTemplateEditorData.templateData;
                                console.log('Template data for box shadows:', templateData);
                            }
                            
                            // Only add the tab if it doesn't already exist
                            if ($('[data-tab="tab-shadows"]').length === 0) {
                                
                                // Add tab navigation
                                $('.rgcc-tab-nav-wrapper').append(
                                    $('<a>', {
                                        href: '#',
                                        class: 'rgcc-tab-nav',
                                        'data-tab': 'tab-shadows',
                                        text: 'Box Shadows'
                                    })
                                );
                                
                                // Create tab content
                                const $shadowsTab = $('<div>', {
                                    id: 'tab-shadows',
                                    class: 'rgcc-tab-content'
                                });
                                
                                // Add tab heading
                                $shadowsTab.append('<h3>Box Shadow Settings</h3>');
                                $shadowsTab.append('<p>Add box shadows to different containers in your calculator.</p>');
                                
                                // Main Calculator Box Shadow
                                const $calculatorShadow = $('<div>', { class: 'rgcc-setting-group' });
                                $calculatorShadow.append('<h4>Main Calculator Container</h4>');
                                
                                // Enable/disable toggle
                                const $mainShadowToggle = $('<div>', { class: 'rgcc-form-row' });
                                $mainShadowToggle.append('<label for="box_shadow_enable">Enable Box Shadow</label>');
                                const $mainShadowCheckbox = $('<input>', {
                                    type: 'checkbox',
                                    id: 'box_shadow_enable',
                                    checked: templateData.box_shadow_enable === 'yes'
                                });
                                $mainShadowToggle.append($mainShadowCheckbox);
                                $calculatorShadow.append($mainShadowToggle);
                                
                                // Box shadow settings
                                const $boxShadowSettings = $('<div>', { 
                                    class: 'rgcc-box-shadow-settings',
                                    style: templateData.box_shadow_enable === 'yes' ? '' : 'display:none;'
                                });
                                
                                // Shadow color
                                const $shadowColor = $('<div>', { class: 'rgcc-form-row' });
                                $shadowColor.append('<label for="box_shadow_color">Shadow Color</label>');
                                const $shadowColorInput = $('<input>', {
                                    type: 'text',
                                    id: 'box_shadow_color',
                                    class: 'rgcc-color-picker',
                                    value: templateData.box_shadow_color || 'rgba(0,0,0,0.1)'
                                });
                                $shadowColor.append($shadowColorInput);
                                $boxShadowSettings.append($shadowColor);
                                
                                // Horizontal offset
                                const $horizontalOffset = $('<div>', { class: 'rgcc-form-row' });
                                $horizontalOffset.append('<label for="box_shadow_horizontal">Horizontal Offset (px)</label>');
                                const $horizontalInput = $('<input>', {
                                    type: 'number',
                                    id: 'box_shadow_horizontal',
                                    min: '-50',
                                    max: '50',
                                    value: templateData.box_shadow_horizontal || '0'
                                });
                                $horizontalOffset.append($horizontalInput);
                                $boxShadowSettings.append($horizontalOffset);
                                
                                // Vertical offset
                                const $verticalOffset = $('<div>', { class: 'rgcc-form-row' });
                                $verticalOffset.append('<label for="box_shadow_vertical">Vertical Offset (px)</label>');
                                const $verticalInput = $('<input>', {
                                    type: 'number',
                                    id: 'box_shadow_vertical',
                                    min: '-50',
                                    max: '50',
                                    value: templateData.box_shadow_vertical || '2'
                                });
                                $verticalOffset.append($verticalInput);
                                $boxShadowSettings.append($verticalOffset);
                                
                                // Blur radius
                                const $blurRadius = $('<div>', { class: 'rgcc-form-row' });
                                $blurRadius.append('<label for="box_shadow_blur">Blur Radius (px)</label>');
                                const $blurInput = $('<input>', {
                                    type: 'number',
                                    id: 'box_shadow_blur',
                                    min: '0',
                                    max: '100',
                                    value: templateData.box_shadow_blur || '5'
                                });
                                $blurRadius.append($blurInput);
                                $boxShadowSettings.append($blurRadius);
                                
                                // Spread radius
                                const $spreadRadius = $('<div>', { class: 'rgcc-form-row' });
                                $spreadRadius.append('<label for="box_shadow_spread">Spread Radius (px)</label>');
                                const $spreadInput = $('<input>', {
                                    type: 'number',
                                    id: 'box_shadow_spread',
                                    min: '-50',
                                    max: '50',
                                    value: templateData.box_shadow_spread || '0'
                                });
                                $spreadRadius.append($spreadInput);
                                $boxShadowSettings.append($spreadRadius);
                                
                                $calculatorShadow.append($boxShadowSettings);
                                $shadowsTab.append($calculatorShadow);
                                
                                // Fields Container Box Shadow
                                const $fieldsContainerShadow = $('<div>', { class: 'rgcc-setting-group' });
                                $fieldsContainerShadow.append('<h4>Fields Container</h4>');
                                
                                // Enable/disable toggle
                                const $fieldsShadowToggle = $('<div>', { class: 'rgcc-form-row' });
                                $fieldsShadowToggle.append('<label for="fields_box_shadow_enable">Enable Box Shadow</label>');
                                const $fieldsShadowCheckbox = $('<input>', {
                                    type: 'checkbox',
                                    id: 'fields_box_shadow_enable',
                                    checked: templateData.fields_box_shadow_enable === 'yes'
                                });
                                $fieldsShadowToggle.append($fieldsShadowCheckbox);
                                $fieldsContainerShadow.append($fieldsShadowToggle);
                                
                                // Box shadow settings
                                const $fieldsBoxShadowSettings = $('<div>', { 
                                    class: 'rgcc-fields-box-shadow-settings',
                                    style: templateData.fields_box_shadow_enable === 'yes' ? '' : 'display:none;'
                                });
                                
                                // Shadow color
                                const $fieldsShadowColor = $('<div>', { class: 'rgcc-form-row' });
                                $fieldsShadowColor.append('<label for="fields_box_shadow_color">Shadow Color</label>');
                                const $fieldsShadowColorInput = $('<input>', {
                                    type: 'text',
                                    id: 'fields_box_shadow_color',
                                    class: 'rgcc-color-picker',
                                    value: templateData.fields_box_shadow_color || 'rgba(0,0,0,0.1)'
                                });
                                $fieldsShadowColor.append($fieldsShadowColorInput);
                                $fieldsBoxShadowSettings.append($fieldsShadowColor);
                                
                                // Horizontal offset
                                const $fieldsHorizontalOffset = $('<div>', { class: 'rgcc-form-row' });
                                $fieldsHorizontalOffset.append('<label for="fields_box_shadow_horizontal">Horizontal Offset (px)</label>');
                                const $fieldsHorizontalInput = $('<input>', {
                                    type: 'number',
                                    id: 'fields_box_shadow_horizontal',
                                    min: '-50',
                                    max: '50',
                                    value: templateData.fields_box_shadow_horizontal || '0'
                                });
                                $fieldsHorizontalOffset.append($fieldsHorizontalInput);
                                $fieldsBoxShadowSettings.append($fieldsHorizontalOffset);
                                
                                // Vertical offset
                                const $fieldsVerticalOffset = $('<div>', { class: 'rgcc-form-row' });
                                $fieldsVerticalOffset.append('<label for="fields_box_shadow_vertical">Vertical Offset (px)</label>');
                                const $fieldsVerticalInput = $('<input>', {
                                    type: 'number',
                                    id: 'fields_box_shadow_vertical',
                                    min: '-50',
                                    max: '50',
                                    value: templateData.fields_box_shadow_vertical || '2'
                                });
                                $fieldsVerticalOffset.append($fieldsVerticalInput);
                                $fieldsBoxShadowSettings.append($fieldsVerticalOffset);
                                
                                // Blur radius
                                const $fieldsBlurRadius = $('<div>', { class: 'rgcc-form-row' });
                                $fieldsBlurRadius.append('<label for="fields_box_shadow_blur">Blur Radius (px)</label>');
                                const $fieldsBlurInput = $('<input>', {
                                    type: 'number',
                                    id: 'fields_box_shadow_blur',
                                    min: '0',
                                    max: '100',
                                    value: templateData.fields_box_shadow_blur || '5'
                                });
                                $fieldsBlurRadius.append($fieldsBlurInput);
                                $fieldsBoxShadowSettings.append($fieldsBlurRadius);
                                
                                // Spread radius
                                const $fieldsSpreadRadius = $('<div>', { class: 'rgcc-form-row' });
                                $fieldsSpreadRadius.append('<label for="fields_box_shadow_spread">Spread Radius (px)</label>');
                                const $fieldsSpreadInput = $('<input>', {
                                    type: 'number',
                                    id: 'fields_box_shadow_spread',
                                    min: '-50',
                                    max: '50',
                                    value: templateData.fields_box_shadow_spread || '0'
                                });
                                $fieldsSpreadRadius.append($fieldsSpreadInput);
                                $fieldsBoxShadowSettings.append($fieldsSpreadRadius);
                                
                                $fieldsContainerShadow.append($fieldsBoxShadowSettings);
                                $shadowsTab.append($fieldsContainerShadow);
                                
                                // Formula Container Box Shadow
                                const $formulaContainerShadow = $('<div>', { class: 'rgcc-setting-group' });
                                $formulaContainerShadow.append('<h4>Formula Container</h4>');
                                
                                // Enable/disable toggle
                                const $formulaShadowToggle = $('<div>', { class: 'rgcc-form-row' });
                                $formulaShadowToggle.append('<label for="formula_box_shadow_enable">Enable Box Shadow</label>');
                                const $formulaShadowCheckbox = $('<input>', {
                                    type: 'checkbox',
                                    id: 'formula_box_shadow_enable',
                                    checked: templateData.formula_box_shadow_enable === 'yes'
                                });
                                $formulaShadowToggle.append($formulaShadowCheckbox);
                                $formulaContainerShadow.append($formulaShadowToggle);
                                
                                // Box shadow settings
                                const $formulaBoxShadowSettings = $('<div>', { 
                                    class: 'rgcc-formula-box-shadow-settings',
                                    style: templateData.formula_box_shadow_enable === 'yes' ? '' : 'display:none;'
                                });
                                
                                // Shadow color
                                const $formulaShadowColor = $('<div>', { class: 'rgcc-form-row' });
                                $formulaShadowColor.append('<label for="formula_box_shadow_color">Shadow Color</label>');
                                const $formulaShadowColorInput = $('<input>', {
                                    type: 'text',
                                    id: 'formula_box_shadow_color',
                                    class: 'rgcc-color-picker',
                                    value: templateData.formula_box_shadow_color || 'rgba(0,0,0,0.1)'
                                });
                                $formulaShadowColor.append($formulaShadowColorInput);
                                $formulaBoxShadowSettings.append($formulaShadowColor);
                                
                                // Horizontal offset
                                const $formulaHorizontalOffset = $('<div>', { class: 'rgcc-form-row' });
                                $formulaHorizontalOffset.append('<label for="formula_box_shadow_horizontal">Horizontal Offset (px)</label>');
                                const $formulaHorizontalInput = $('<input>', {
                                    type: 'number',
                                    id: 'formula_box_shadow_horizontal',
                                    min: '-50',
                                    max: '50',
                                    value: templateData.formula_box_shadow_horizontal || '0'
                                });
                                $formulaHorizontalOffset.append($formulaHorizontalInput);
                                $formulaBoxShadowSettings.append($formulaHorizontalOffset);
                                
                                // Vertical offset
                                const $formulaVerticalOffset = $('<div>', { class: 'rgcc-form-row' });
                                $formulaVerticalOffset.append('<label for="formula_box_shadow_vertical">Vertical Offset (px)</label>');
                                const $formulaVerticalInput = $('<input>', {
                                    type: 'number',
                                    id: 'formula_box_shadow_vertical',
                                    min: '-50',
                                    max: '50',
                                    value: templateData.formula_box_shadow_vertical || '2'
                                });
                                $formulaVerticalOffset.append($formulaVerticalInput);
                                $formulaBoxShadowSettings.append($formulaVerticalOffset);
                                
                                // Blur radius
                                const $formulaBlurRadius = $('<div>', { class: 'rgcc-form-row' });
                                $formulaBlurRadius.append('<label for="formula_box_shadow_blur">Blur Radius (px)</label>');
                                const $formulaBlurInput = $('<input>', {
                                    type: 'number',
                                    id: 'formula_box_shadow_blur',
                                    min: '0',
                                    max: '100',
                                    value: templateData.formula_box_shadow_blur || '5'
                                });
                                $formulaBlurRadius.append($formulaBlurInput);
                                $formulaBoxShadowSettings.append($formulaBlurRadius);
                                
                                // Spread radius
                                const $formulaSpreadRadius = $('<div>', { class: 'rgcc-form-row' });
                                $formulaSpreadRadius.append('<label for="formula_box_shadow_spread">Spread Radius (px)</label>');
                                const $formulaSpreadInput = $('<input>', {
                                    type: 'number',
                                    id: 'formula_box_shadow_spread',
                                    min: '-50',
                                    max: '50',
                                    value: templateData.formula_box_shadow_spread || '0'
                                });
                                $formulaSpreadRadius.append($formulaSpreadInput);
                                $formulaBoxShadowSettings.append($formulaSpreadRadius);
                                
                                $formulaContainerShadow.append($formulaBoxShadowSettings);
                                $shadowsTab.append($formulaContainerShadow);
                                
                                // Add the tab to the content wrapper
                                $('.rgcc-tab-content-wrapper').append($shadowsTab);
                                
                                console.log('Box Shadows tab added to DOM');
                                
                                // Initialize color pickers in the new tab
                                $shadowsTab.find('.rgcc-color-picker').wpColorPicker({
                                    change: function(event, ui) {
                                        // Update preview on color change
                                        TemplateEditor.updatePreview();
                                    }
                                });
                                
                                // Add event handlers for the box shadow toggles
                                $('#box_shadow_enable').on('change', function() {
                                    if ($(this).is(':checked')) {
                                        $('.rgcc-box-shadow-settings').slideDown();
                                    } else {
                                        $('.rgcc-box-shadow-settings').slideUp();
                                    }
                                    
                                    // Update preview
                                    TemplateEditor.updatePreview();
                                });
                                
                                $('#fields_box_shadow_enable').on('change', function() {
                                    if ($(this).is(':checked')) {
                                        $('.rgcc-fields-box-shadow-settings').slideDown();
                                    } else {
                                        $('.rgcc-fields-box-shadow-settings').slideUp();
                                    }
                                    
                                    // Update preview
                                    TemplateEditor.updatePreview();
                                });
                                
                                $('#formula_box_shadow_enable').on('change', function() {
                                    if ($(this).is(':checked')) {
                                        $('.rgcc-formula-box-shadow-settings').slideDown();
                                    } else {
                                        $('.rgcc-formula-box-shadow-settings').slideUp();
                                    }
                                    
                                    // Update preview
                                    TemplateEditor.updatePreview();
                                });
                                
                                // Add event handlers for all inputs
                                $('#tab-shadows input[type="number"]').on('change', function() {
                                    TemplateEditor.updatePreview();
                                });
                                
                                // Add a direct click handler for the box shadows tab
                                $('[data-tab="tab-shadows"]').on('click', function(e) {
                                    e.preventDefault();
                                    console.log('Box shadows tab clicked directly');
                                    
                                    // Update active tab
                                    $('.rgcc-tab-nav').removeClass('nav-tab-active');
                                    $(this).addClass('nav-tab-active');
                                    
                                    // Show target tab content
                                    $('.rgcc-tab-content').removeClass('active');
                                    $('#tab-shadows').addClass('active');
                                });
                                
                                // Create a debug button at the top of the tab
                                // const $debugButton = $('<button>', {
                                //     text: 'Activate Tab (Debug)',
                                //     class: 'button',
                                //     style: 'margin-bottom: 10px;',
                                //     click: function(e) {
                                //         e.preventDefault();
                                //         console.log('Debug button clicked');
                                        
                                //         // Directly activate the tab
                                //         $('.rgcc-tab-nav').removeClass('nav-tab-active');
                                //         $('[data-tab="tab-shadows"]').addClass('nav-tab-active');
                                        
                                //         $('.rgcc-tab-content').removeClass('active');
                                //         $('#tab-shadows').addClass('active');
                                //     }
                                // });
                                
                                // $shadowsTab.prepend($debugButton);
                            }
                        },
            

            // Initialize color pickers
            initColorPickers: function() {
                $('.rgcc-color-picker').wpColorPicker({
                    change: function(event, ui) {
                        // Update preview on color change
                        TemplateEditor.updatePreview();
                    }
                });
            },

            // Initialize layout options
            initLayoutOptions: function() {
                $('.rgcc-layout-option').on('click', function() {
                    const oldLayout = $('#layout_style').val();
                    const newLayout = $(this).data('layout');
                    
                    console.log(`Layout changed from "${oldLayout}" to "${newLayout}"`);
                    
                    $('.rgcc-layout-option').removeClass('active');
                    $(this).addClass('active');
                    $('#layout_style').val(newLayout);
                    
                    // Completely clear the preview container to ensure no stale CSS/HTML remains
                    $('#preview_container').empty();
                    
                    // Update preview
                    console.log('Updating preview due to layout change');
                    TemplateEditor.updatePreview();
                    
                    // Force a repaint/reflow
                    $('#preview_container').hide().show(0);
                    
                    // Log container visibility after update
                    setTimeout(function() {
                        const fieldsContainerVisible = $('.rgcc-preview-fields-container').is(':visible');
                        const formulaContainerVisible = $('.rgcc-preview-formula-container').is(':visible');
                        const summaryTableVisible = $('.rgcc-preview-summary-table').is(':visible');
                        console.log('After update - Fields container visible:', fieldsContainerVisible);
                        console.log('After update - Formula container visible:', formulaContainerVisible);
                        console.log('After update - Summary table visible:', summaryTableVisible);
                        console.log('After update - Summary cells count:', $('.rgcc-preview-summary-cell').length);
                        
                        // If the summary table is not visible but should be, try to force a redraw
                        if (newLayout === 'columns' && !summaryTableVisible && TemplateEditor.calculatorData && TemplateEditor.calculatorData.fields && TemplateEditor.calculatorData.fields.length > 0) {
                            console.warn('Summary table not visible but should be, forcing redraw');
                            TemplateEditor.updatePreview();
                        }
                    }, 100);
                });
            },

            // Initialize calculator selector
            initCalculatorSelector: function() {
                $('#calculator_selector').on('change', function() {
                    const calculatorId = $(this).val();
                    if (calculatorId) {
                        TemplateEditor.loadCalculatorData(calculatorId);
                    }
                });
                
                // If we're in edit mode and the calculator is already selected, load its data
                if ($('#template_id').length > 0 && $('#calculator_selector').val()) {
                    TemplateEditor.loadCalculatorData($('#calculator_selector').val());
                }
            },

            // Initialize formula settings
            initFormulaSettings: function() {
                console.log('Initializing formula settings...');
                // When calculator data is loaded, populate formula settings
                $(document).on('calculatorDataLoaded', function() {
                    console.log('Calculator data loaded event triggered');
                    TemplateEditor.populateFormulaSettings();
                });
                
                // Handle formula visibility toggle with Font Awesome icon
                $(document).on('click', '.formula-visibility-toggle', function(e) {
                    e.preventDefault();
                    
                    const $toggle = $(this);
                    const formulaId = $toggle.data('formula-id');
                    const isCurrentlyVisible = $toggle.data('visible') === 'true';
                    const newVisibility = !isCurrentlyVisible;
                    
                    console.log('Formula visibility toggle clicked:', formulaId, 'Current:', isCurrentlyVisible, 'New:', newVisibility);
                    
                    // Update the toggle state
                    $toggle.data('visible', newVisibility ? 'true' : 'false');
                    
                    // Update the icon
                    $toggle.find('i').removeClass('fa-eye fa-eye-slash').addClass(newVisibility ? 'fa-eye' : 'fa-eye-slash');
                    
                    // Update the title
                    $toggle.attr('title', newVisibility ? 'Click to hide formula' : 'Click to show formula');
                    
                    // Update formula visibility in calculator data
                    if (TemplateEditor.calculatorData && TemplateEditor.calculatorData.formulas) {
                        TemplateEditor.calculatorData.formulas.forEach(function(formula) {
                            if (formula.id == formulaId) {
                                formula.hidden = !newVisibility;
                                console.log('Updated formula visibility:', formula);
                            }
                        });
                    }
                    
                    // Show/hide styling options
                    const $formulaItem = $toggle.closest('.formula-item');
                    if (newVisibility) {
                        $formulaItem.find('.formula-styling-options').slideDown(200);
                    } else {
                        $formulaItem.find('.formula-styling-options').slideUp(200);
                    }
                    
                    // Update preview
                    TemplateEditor.updatePreview();
                    
                    return false;
                });
                
                // Handle style option changes (not color pickers)
                $(document).on('change', 'select.formula-style-option', function() {
                    const formulaId = $(this).data('formula-id');
                    const styleProp = $(this).data('style-prop');
                    const value = $(this).val();
                    
                    console.log('Formula style changed:', formulaId, styleProp, value);
                    
                    // Update formula style in calculator data
                    if (TemplateEditor.calculatorData && TemplateEditor.calculatorData.formulas) {
                        TemplateEditor.calculatorData.formulas.forEach(function(formula) {
                            if (formula.id == formulaId) {
                                if (!formula.styles) {
                                    formula.styles = {};
                                }
                                formula.styles[styleProp] = value;
                                console.log('Updated formula style:', formula);
                            }
                        });
                    }
                    
                    // Update preview
                    TemplateEditor.updatePreview();
                });
            },

            // Populate formula settings
            populateFormulaSettings: function() {
                console.log('Populating formula settings...');
                
                // Check if we have calculator data
                if (!this.calculatorData) {
                    console.error('Cannot populate formula settings: Calculator data is not available');
                    $('.rgcc-loading-message').text('No calculator selected. Please select a calculator first.');
                    return;
                }
                
                // Check if we have formulas
                if (!this.calculatorData.formulas || !Array.isArray(this.calculatorData.formulas)) {
                    console.error('Cannot populate formula settings: No formulas found in calculator data');
                    $('.rgcc-loading-message').text('No formulas found for this calculator.');
                    return;
                }
                
                if (this.calculatorData.formulas.length === 0) {
                    $('.rgcc-loading-message').hide();
                    $('#formula_settings_list').html('<p class="no-formulas-message">No formulas found for this calculator.</p>');
                    return;
                }
                
                // Get template data to check for existing formula settings
                let templateData = null;
                let formulaSettings = {};
                
                // If we're in edit mode, get template settings from hidden input
                if ($('#template_id').length > 0) {
                    try {
                        console.log('Template edit mode detected, looking for saved formula settings');
                        
                        // Check if rgccTemplateEditorData.templateData is available
                        if (typeof rgccTemplateEditorData !== 'undefined' && rgccTemplateEditorData.templateData) {
                            templateData = rgccTemplateEditorData.templateData;
                            console.log('Template data found:', templateData);
                            
                            // Extract formula settings
                            if (templateData.formula_settings) {
                                formulaSettings = templateData.formula_settings;
                                console.log('Found saved formula settings:', formulaSettings);
                            }
                        }
                    } catch (e) {
                        console.error('Error parsing template data:', e);
                    }
                }
                
                // Clear previous content
                $('#formula_settings_list').empty();
                
                // Remove any existing click handlers for formula visibility to prevent double binding
                $(document).off('click', '.formula-visibility-toggle');
                
                // Loop through formulas and create settings UI
                this.calculatorData.formulas.forEach(function(formula, index) {
                    // Skip if formula is invalid
                    if (!formula || !formula.id) {
                        console.warn('Skipping invalid formula at index', index);
                        return;
                    }
                    
                    const formulaId = formula.id;
                    let isHidden = false;
                    let styles = {};
                    
                    // Check if we have saved settings for this formula
                    if (formulaSettings && formulaSettings[formulaId]) {
                        console.log(`Applying saved settings for formula ${formulaId}:`, formulaSettings[formulaId]);
                        
                        // Apply hidden state
                        if (typeof formulaSettings[formulaId].hidden !== 'undefined') {
                            isHidden = !!formulaSettings[formulaId].hidden;
                            // Update the formula object with the saved hidden state
                            formula.hidden = isHidden;
                        }
                        
                        // Apply styles
                        if (formulaSettings[formulaId].styles) {
                            styles = formulaSettings[formulaId].styles;
                            // Update the formula object with the saved styles
                            formula.styles = styles;
                        }
                    } else if (typeof formula.hidden !== 'undefined') {
                        // Use formula's hidden property if no saved settings
                        isHidden = !!formula.hidden;
                    }
                    
                    console.log(`Formula ${formulaId} visibility:`, isHidden ? 'Hidden' : 'Visible');
                    
                    // Create formula settings element
                    const $formulaItem = $('<div>', {
                        class: 'formula-item',
                        'data-formula-id': formulaId
                    });
                    
                    // Create header with name and visibility toggle
                    const $formulaHeader = $('<div>', { class: 'formula-header' });
                    $formulaHeader.append($('<div>', { class: 'formula-name', text: formula.name || `Formula ${formulaId}` }));
                    
                    // Create visibility toggle
                    const $visibilityContainer = $('<div>', { class: 'formula-visibility-container' });
                    const $visibilityLabel = $('<span>', { class: 'formula-visibility-label', text: 'Show in Calculator:' });
                    
                    // Create the eye icon toggle - CRITICAL FIX: We need to make sure the icon matches the hidden state
                    const $visibilityToggle = $('<a>', { 
                        href: '#',
                        class: 'formula-visibility-toggle',
                        title: isHidden ? 'Click to show this formula' : 'Click to hide this formula',
                        'data-hidden': isHidden ? 'true' : 'false', // Add data attribute for easier state tracking
                        html: `<i class="fas ${isHidden ? 'fa-eye-slash' : 'fa-eye'}"></i>`
                    });
                    
                    $visibilityContainer.append($visibilityLabel, $visibilityToggle);
                    $formulaHeader.append($visibilityContainer);
                    $formulaItem.append($formulaHeader);
                    
                    // Create styling options section
                    const $stylingOptions = $('<div>', { class: 'formula-styling-options' });
                    
                    // Label Color
                    const $labelColorRow = $('<div>', { class: 'formula-style-row' });
                    $labelColorRow.append($('<label>', { for: `formula_label_color_${formulaId}`, text: 'Label Color:' }));
                    
                    const $labelColorInput = $('<input>', {
                        type: 'text',
                        id: `formula_label_color_${formulaId}`,
                        class: 'formula-color-picker',
                        value: styles.labelColor || '#333333'
                    });
                    
                    $labelColorRow.append($labelColorInput);
                    $stylingOptions.append($labelColorRow);
                    
                    // Result Color
                    const $resultColorRow = $('<div>', { class: 'formula-style-row' });
                    $resultColorRow.append($('<label>', { for: `formula_result_color_${formulaId}`, text: 'Result Color:' }));
                    
                    const $resultColorInput = $('<input>', {
                        type: 'text',
                        id: `formula_result_color_${formulaId}`,
                        class: 'formula-color-picker',
                        value: styles.resultColor || '#333333'
                    });
                    
                    $resultColorRow.append($resultColorInput);
                    $stylingOptions.append($resultColorRow);
                    
                    // Font Weight
                    const $fontWeightRow = $('<div>', { class: 'formula-style-row' });
                    $fontWeightRow.append($('<label>', { for: `formula_font_weight_${formulaId}`, text: 'Font Weight:' }));
                    
                    const $fontWeightSelect = $('<select>', {
                        id: `formula_font_weight_${formulaId}`,
                    class: 'formula-style-option formula-font-weight',
                    'data-formula-id': formulaId,
                    'data-style-prop': 'fontWeight'
                    });
                    
                    // Add options
                    const fontWeightOptions = [
                        { value: 'normal', text: rgccTemplateEditorData.i18n && rgccTemplateEditorData.i18n.normal ? rgccTemplateEditorData.i18n.normal : 'Normal' },
                        { value: 'bold', text: rgccTemplateEditorData.i18n && rgccTemplateEditorData.i18n.bold ? rgccTemplateEditorData.i18n.bold : 'Bold' }
                    ];
                    
                    $.each(fontWeightOptions, function(i, option) {
                        const $option = $('<option>', {
                            value: option.value,
                            text: option.text,
                            selected: (styles.fontWeight || 'normal') === option.value
                        });
                        $fontWeightSelect.append($option);
                    });
                    
                    $fontWeightRow.append($fontWeightSelect);
                    $stylingOptions.append($fontWeightRow);
                
                // Font Size
                const $fontSizeRow = $('<div>', { class: 'formula-style-row' });
                $fontSizeRow.append($('<label>', { for: `formula_font_size_${formulaId}`, text: 'Font Size:' }));
                
                const $fontSizeInput = $('<input>', {
                    type: 'number',
                    id: `formula_font_size_${formulaId}`,
                    class: 'formula-style-option formula-font-size',
                    'data-formula-id': formulaId,
                    'data-style-prop': 'fontSize',
                    min: '10',
                    max: '36',
                    value: styles.fontSize || '16'
                });
                
                $fontSizeRow.append($fontSizeInput);
                $stylingOptions.append($fontSizeRow);
                
                // Font Family
                const $fontFamilyRow = $('<div>', { class: 'formula-style-row' });
                $fontFamilyRow.append($('<label>', { for: `formula_font_family_${formulaId}`, text: 'Font Family:' }));
                
                const $fontFamilySelect = $('<select>', {
                    id: `formula_font_family_${formulaId}`,
                    class: 'formula-style-option formula-font-family',
                    'data-formula-id': formulaId,
                    'data-style-prop': 'fontFamily'
                });
                
                // Add font family options
                const fontFamilyOptions = [
                    { value: 'inherit', text: 'Default' },
                    { value: 'Arial, sans-serif', text: 'Arial' },
                    { value: 'Helvetica, Arial, sans-serif', text: 'Helvetica' },
                    { value: 'Georgia, serif', text: 'Georgia' },
                    { value: '"Times New Roman", Times, serif', text: 'Times New Roman' },
                    { value: 'Verdana, Geneva, sans-serif', text: 'Verdana' },
                    { value: '"Courier New", Courier, monospace', text: 'Courier New' }
                ];
                
                $.each(fontFamilyOptions, function(i, option) {
                    const $option = $('<option>', {
                        value: option.value,
                        text: option.text,
                        selected: (styles.fontFamily || 'inherit') === option.value
                    });
                    $fontFamilySelect.append($option);
                });
                
                $fontFamilyRow.append($fontFamilySelect);
                $stylingOptions.append($fontFamilyRow);
                
                // Border Options
                const $borderOptionsRow = $('<div>', { class: 'formula-style-row' });
                $borderOptionsRow.append($('<label>', { for: `formula_border_style_${formulaId}`, text: 'Border Style:' }));
                
                const $borderStyleSelect = $('<select>', {
                    id: `formula_border_style_${formulaId}`,
                    class: 'formula-style-option formula-border-style',
                    'data-formula-id': formulaId,
                    'data-style-prop': 'borderStyle'
                });
                
                // Add border style options
                const borderStyleOptions = [
                    { value: 'none', text: 'None' },
                    { value: 'solid', text: 'Solid' },
                    { value: 'dashed', text: 'Dashed' },
                    { value: 'dotted', text: 'Dotted' },
                    { value: 'double', text: 'Double' }
                ];
                
                $.each(borderStyleOptions, function(i, option) {
                    const $option = $('<option>', {
                        value: option.value,
                        text: option.text,
                        selected: (styles.borderStyle || 'none') === option.value
                    });
                    $borderStyleSelect.append($option);
                });
                
                $borderOptionsRow.append($borderStyleSelect);
                $stylingOptions.append($borderOptionsRow);
                
                // Border Position
                const $borderPositionRow = $('<div>', { 
                    class: 'formula-style-row formula-border-settings',
                    style: (styles.borderStyle && styles.borderStyle !== 'none') ? '' : 'display: none;'
                });
                $borderPositionRow.append($('<label>', { for: `formula_border_position_${formulaId}`, text: 'Border Position:' }));
                
                const $borderPositionSelect = $('<select>', {
                    id: `formula_border_position_${formulaId}`,
                    class: 'formula-style-option formula-border-position',
                    'data-formula-id': formulaId,
                    'data-style-prop': 'borderPosition'
                });
                
                // Add border position options
                const borderPositionOptions = [
                    { value: 'all', text: 'All Sides' },
                    { value: 'bottom', text: 'Bottom Only' },
                    { value: 'top', text: 'Top Only' },
                    { value: 'left', text: 'Left Only' },
                    { value: 'right', text: 'Right Only' }
                ];
                
                $.each(borderPositionOptions, function(i, option) {
                    const $option = $('<option>', {
                        value: option.value,
                        text: option.text,
                        selected: (styles.borderPosition || 'all') === option.value
                    });
                    $borderPositionSelect.append($option);
                });
                
                $borderPositionRow.append($borderPositionSelect);
                $stylingOptions.append($borderPositionRow);
                
                // Border Color
                const $borderColorRow = $('<div>', { 
                    class: 'formula-style-row formula-border-settings',
                    style: (styles.borderStyle && styles.borderStyle !== 'none') ? '' : 'display: none;'
                });
                $borderColorRow.append($('<label>', { for: `formula_border_color_${formulaId}`, text: 'Border Color:' }));
                
                const $borderColorInput = $('<input>', {
                    type: 'text',
                    id: `formula_border_color_${formulaId}`,
                    class: 'formula-color-picker formula-border-color',
                    'data-formula-id': formulaId,
                    value: styles.borderColor || '#dddddd'
                });
                
                $borderColorRow.append($borderColorInput);
                $stylingOptions.append($borderColorRow);
                
                // Border Width
                const $borderWidthRow = $('<div>', { 
                    class: 'formula-style-row formula-border-settings',
                    style: (styles.borderStyle && styles.borderStyle !== 'none') ? '' : 'display: none;'
                });
                $borderWidthRow.append($('<label>', { for: `formula_border_width_${formulaId}`, text: 'Border Width:' }));
                
                const $borderWidthInput = $('<input>', {
                    type: 'number',
                    id: `formula_border_width_${formulaId}`,
                    class: 'formula-style-option formula-border-width',
                    'data-formula-id': formulaId,
                    'data-style-prop': 'borderWidth',
                    min: '1',
                    max: '10',
                    value: styles.borderWidth || '1'
                });
                
                $borderWidthRow.append($borderWidthInput);
                $stylingOptions.append($borderWidthRow);
                    
                    $formulaItem.append($stylingOptions);
                    
                    // Add to container
                    $('#formula_settings_list').append($formulaItem);
                });

                // Hide loading message
                $('.rgcc-loading-message').hide();
                
                // Initialize color pickers
                $('#formula_settings_list .formula-color-picker').each(function() {
                    if (!$(this).hasClass('wp-color-picker')) {
                        try {
                            $(this).wpColorPicker({
                                change: function(event, ui) {
                                    const $input = $(this);
                                    const formulaId = $input.closest('.formula-item').data('formula-id');
                                let property = '';
                                
                                // Determine which property this color picker controls
                                if ($input.attr('id').includes('label')) {
                                    property = 'labelColor';
                                } else if ($input.attr('id').includes('result')) {
                                    property = 'resultColor';
                                } else if ($input.attr('id').includes('border')) {
                                    property = 'borderColor';
                                }
                                    
                                    // Update the formula style in the calculator data
                                    TemplateEditor.updateFormulaStyle(formulaId, property, ui.color.toString());
                                    
                                    // Trigger preview update
                                    TemplateEditor.updatePreview();
                                }
                            });
                        } catch(e) {
                            console.error('Error initializing color picker:', e);
                        }
                    }
                });
            
            // Event listener for border style changes
            $(document).on('change', '.formula-border-style', function() {
                const formulaId = $(this).data('formula-id');
                const value = $(this).val();
                
                // Show or hide border settings based on selected style
                const $borderSettings = $(this).closest('.formula-item').find('.formula-border-settings');
                if (value === 'none') {
                    $borderSettings.slideUp(200);
                } else {
                    $borderSettings.slideDown(200);
                }
                
                // Update formula style in calculator data
                TemplateEditor.updateFormulaStyle(formulaId, 'borderStyle', value);
                
                // Update preview
                TemplateEditor.updatePreview();
            });
            
            // Event handler for border width changes
            $(document).on('change', '.formula-border-width', function() {
                const formulaId = $(this).data('formula-id');
                const value = $(this).val();
                
                // Update formula style in calculator data
                TemplateEditor.updateFormulaStyle(formulaId, 'borderWidth', value);
                
                // Update preview
                TemplateEditor.updatePreview();
                });
                
                // Add event listener for visibility toggle - crucial fix for double click issue
                $(document).on('click', '.formula-visibility-toggle', function(e) {
                    e.preventDefault();
                    
                    const $toggle = $(this);
                    const $formulaItem = $toggle.closest('.formula-item');
                    const formulaId = $formulaItem.data('formula-id');
                    
                    // Get current hidden state from data attribute
                    const currentlyHidden = $toggle.attr('data-hidden') === 'true';
                    
                    // Toggle visibility
                    const newHiddenState = !currentlyHidden;
                    
                    console.log(`Toggling formula ${formulaId} visibility: ${currentlyHidden ? 'Hidden → Visible' : 'Visible → Hidden'} (new state: ${newHiddenState ? 'Hidden' : 'Visible'})`);
                    
                    // Update the icon
                    $toggle.find('i').removeClass(currentlyHidden ? 'fa-eye-slash' : 'fa-eye')
                           .addClass(currentlyHidden ? 'fa-eye' : 'fa-eye-slash');
                    
                    // Update the title
                    $toggle.attr('title', currentlyHidden ? 'Click to hide this formula' : 'Click to show this formula');
                    
                    // Update the data attribute
                    $toggle.attr('data-hidden', newHiddenState ? 'true' : 'false');
                    
                    // Update the formula visibility in calculator data
                    TemplateEditor.updateFormulaVisibility(formulaId, newHiddenState);
                    
                    // Update preview
                    TemplateEditor.updatePreview();
                });
                
                // Trigger an event to let other components know formula settings have been populated
                $(document).trigger('afterFormulaSettingsPopulated');
            },

            // Load calculator data for preview
            loadCalculatorData: function(calculatorId) {
                console.log('Loading calculator data for ID:', calculatorId);
                
                if (!calculatorId) {
                    console.error('No calculator ID provided');
                    $('#formula_settings_list').html('<p class="no-formulas-message">Please select a calculator to load formulas.</p>');
                    return;
                }
                
                // Show loading message in formula settings
                $('#formula_settings_list').html('<p class="rgcc-loading-message">Loading formulas...</p>');
                
                const ajaxData = {
                    action: 'rgcc_get_calculator_data',
                    calculator_id: calculatorId
                };
                
                // Verify nonce availability
                if (typeof rgccTemplateEditorData === 'undefined' || !rgccTemplateEditorData.nonce) {
                    console.error('Missing nonce for AJAX request. rgccTemplateEditorData:', typeof rgccTemplateEditorData !== 'undefined' ? rgccTemplateEditorData : 'undefined');
                    $('#formula_settings_list').html('<p class="no-formulas-message">Error: Missing security token. Please refresh the page.</p>');
                    return;
                }
                
                ajaxData.nonce = rgccTemplateEditorData.nonce;
                console.log('Using nonce from rgccTemplateEditorData');
                
                // Get the AJAX URL
                let ajaxUrl = '';
                if (typeof rgccTemplateEditorData !== 'undefined' && rgccTemplateEditorData.ajaxUrl) {
                    ajaxUrl = rgccTemplateEditorData.ajaxUrl;
                } else if (typeof ajaxurl !== 'undefined') {
                    ajaxUrl = ajaxurl;
                    console.log('Using global ajaxurl');
                } else {
                    console.error('No AJAX URL available');
                    $('#formula_settings_list').html('<p class="no-formulas-message">Error: AJAX URL not found. Please refresh the page.</p>');
                    return;
                }
                
                console.log('Sending AJAX request to:', ajaxUrl, 'with data:', ajaxData);
            
            // Store a reference to the current object to use in the callbacks
            const self = this;
                
                $.ajax({
                    url: ajaxUrl,
                    type: 'POST',
                    data: ajaxData,
                    success: function(response) {
                        console.log('AJAX response received:', response);
                        
                        if (response.success) {
                            console.log('Calculator data loaded successfully');
                            
                            if (!response.data) {
                                console.error('Response does not contain data');
                                $('#formula_settings_list').html('<p class="no-formulas-message">Error: Invalid response data</p>');
                                return;
                            }
                            
                            // Store calculator data
                        self.calculatorData = response.data;
                            
                            // Check formulas
                            if (!response.data.formulas) {
                                console.error('Response does not contain formulas');
                                $('#formula_settings_list').html('<p class="no-formulas-message">No formulas found for this calculator</p>');
                            } else {
                                console.log('Formulas found:', response.data.formulas.length);
                            }
                            
                            // Apply template formula settings if available
                        if (self.getTemplateData().formula_settings) {
                            const formulaSettings = self.getTemplateData().formula_settings;
                                
                            if (self.calculatorData.formulas) {
                                self.calculatorData.formulas.forEach(function(formula) {
                                        if (formulaSettings[formula.id]) {
                                            formula.hidden = formulaSettings[formula.id].hidden || false;
                                            formula.styles = formulaSettings[formula.id].styles || {};
                                        }
                                    });
                                }
                            }
                            
                            // Trigger event for other components to react
                            $(document).trigger('calculatorDataLoaded');
                            
                            // Directly populate formula settings
                        self.populateFormulaSettings();
                            
                            // Update preview
                        self.updatePreview();
                        } else {
                            console.error('AJAX error:', response);
                            $('#formula_settings_list').html('<p class="no-formulas-message">Error: ' + 
                                (response.data && response.data.message ? response.data.message : 'Failed to load calculator data') + '</p>');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX request failed:', status, error);
                        console.error('Response:', xhr.responseText);
                        $('#formula_settings_list').html('<p class="no-formulas-message">Error: Server request failed. Please try again.</p>');
                    }
                });
            },

            // Initialize preview
            initPreview: function() {
                // Set up event listeners for inputs that affect the preview
                $('input, select, textarea').on('change', function() {
                    TemplateEditor.updatePreview();
                });
                
                // Update preview on input
                $('input, textarea').on('input', $.debounce(500, function() {
                    TemplateEditor.updatePreview();
                }));
            },

            // Update the preview
            updatePreview: function() {
                if (!this.calculatorData) {
                console.log('Cannot update preview: Calculator data is missing');
                $('#preview_container').html('<div class="rgcc-preview-error">Please select a calculator from the dropdown to see a preview.</div>');
                    return;
                }
                
                console.log('Updating preview with current settings');
                
                // Get current template settings
                const templateData = this.getTemplateData();
                
                // Force reset the preview container to ensure clean redraw
                $('#preview_container').empty();
                
                // Create preview HTML
                let previewHtml = '';
            
            // Add text elements above calculator
            if (this.textElements && this.textElements.length > 0) {
                const aboveCalculatorElements = this.textElements.filter(el => el.position === 'above_calculator');
                aboveCalculatorElements.forEach(element => {
                    previewHtml += this.renderTextElement(element, false);
                });
            }
                
                // Create calculator container with styling
                previewHtml += '<div class="rgcc-preview-calculator" style="';
                previewHtml += 'font-family: ' + templateData.font_family + '; ';
                previewHtml += 'background-color: ' + templateData.main_bg_color + '; ';
                previewHtml += 'padding: 20px; ';
            previewHtml += 'border-radius: ' + (templateData.box_corner_radius || 0) + 'px; ';
            
            // Add box shadow if enabled
            if (templateData.box_shadow_enable === 'yes') {
                previewHtml += 'box-shadow: ' +
                    (templateData.box_shadow_horizontal || 0) + 'px ' +
                    (templateData.box_shadow_vertical || 0) + 'px ' +
                    (templateData.box_shadow_blur || 0) + 'px ' +
                    (templateData.box_shadow_spread || 0) + 'px ' +
                    templateData.box_shadow_color + '; ';
            }
            
            // Custom width if enabled
            if (templateData.container_width === 'custom') {
                previewHtml += 'width: ' + (templateData.custom_width || 800) + 'px; ';
            } else {
                previewHtml += 'width: 100%; ';
            }
            
                previewHtml += '">';
                
                // Add calculator title
                const calculatorName = this.calculatorData.calculator ? this.calculatorData.calculator.name : 'Sample Calculator';
                previewHtml += '<h2 class="rgcc-preview-calculator-title" style="';
                previewHtml += 'background-color: ' + templateData.header_bg_color + '; ';
                previewHtml += 'color: ' + templateData.title_text_color + '; ';
                previewHtml += 'font-size: ' + templateData.title_font_size + 'px; ';
            previewHtml += 'padding: 10px 15px; ';
            previewHtml += 'margin: 0 0 15px 0; ';
            previewHtml += 'border-radius: 4px; ';
                previewHtml += '">' + calculatorName + '</h2>';
            
            // Add text elements below title
            if (this.textElements && this.textElements.length > 0) {
                const belowTitleElements = this.textElements.filter(el => el.position === 'below_title');
                belowTitleElements.forEach(element => {
                    previewHtml += this.renderTextElement(element, false);
                });
            }
            
            console.log('Layout style:', templateData.layout_style);
                
                // Layout based on template settings
                if (templateData.layout_style === 'columns') {
                // Column layout
                console.log('Rendering two-column layout');
                
                // Add inline style to debug any CSS issues
                previewHtml += '<div class="rgcc-preview-layout-columns" style="display: flex; flex-direction: row; gap: 20px; width: 100%; overflow: hidden;">';
                previewHtml += '<div class="rgcc-preview-column rgcc-preview-fields-column" style="flex: 1; width: 48%; min-width: 250px;">';
                
                // Add text elements above fields
                if (this.textElements && this.textElements.length > 0) {
                    const aboveFieldsElements = this.textElements.filter(el => el.position === 'above_fields');
                    aboveFieldsElements.forEach(element => {
                        previewHtml += this.renderTextElement(element, false);
                    });
                }
                    
                    // Fields container
                    previewHtml += '<div class="rgcc-preview-fields-container" style="';
                    previewHtml += 'background-color: ' + templateData.fields_container_bg_color + '; ';
                    previewHtml += 'padding: 15px; ';
                    previewHtml += 'border-radius: 4px; ';
                    previewHtml += 'width: 100%; ';
                    previewHtml += 'box-sizing: border-box; ';
                    previewHtml += 'overflow: visible; ';
                    // previewHtml += 'border: 1px solid #ddd; ';
                    previewHtml += 'min-height: 150px; ';
                
                // Add box shadow if enabled for fields container
                if (templateData.fields_box_shadow_enable === 'yes') {
                    previewHtml += 'box-shadow: ' +
                        (templateData.fields_box_shadow_horizontal || 0) + 'px ' +
                        (templateData.fields_box_shadow_vertical || 0) + 'px ' +
                        (templateData.fields_box_shadow_blur || 0) + 'px ' +
                        (templateData.fields_box_shadow_spread || 0) + 'px ' +
                        templateData.fields_box_shadow_color + '; ';
                }
                
                    previewHtml += '">';
                    
                    // Add fields if available
                    if (this.calculatorData.fields && this.calculatorData.fields.length > 0) {
                        console.log('Rendering', this.calculatorData.fields.length, 'fields in two-column layout');
                        
                        // Sort fields by position
                        const sortedFields = [...this.calculatorData.fields].sort((a, b) => {
                            return (a.position || 0) - (b.position || 0);
                        });
                        
                        console.log('Fields sorted by position:', sortedFields);
                        
                        sortedFields.forEach(function(field, index) {
                            if (field) {
                                console.log(`Rendering field ${index + 1}/${sortedFields.length}: ${field.name} (${field.type})`);
                            previewHtml += TemplateEditor.renderPreviewField(field, templateData);
                            } else {
                                console.warn(`Field at index ${index} is null or undefined`);
                            }
                        });
                    } else {
                        console.warn('No fields found for calculator in two-column layout. Calculator data:', this.calculatorData);
                        previewHtml += '<p style="font-style: italic; color: #666;">' + 
                            'No fields available for this calculator' + 
                            '</p>';
                    }
                    
                    previewHtml += '</div>'; // End fields container
                
                // Add text elements below fields
                if (this.textElements && this.textElements.length > 0) {
                    const belowFieldsElements = this.textElements.filter(el => el.position === 'below_fields');
                    belowFieldsElements.forEach(element => {
                        previewHtml += this.renderTextElement(element, false);
                    });
                }
                
                    previewHtml += '</div>'; // End fields column
                    
                previewHtml += '<div class="rgcc-preview-column rgcc-preview-formulas-column" style="flex: 1; width: 48%; min-width: 250px;">';
                
                // Add text elements above formulas
                if (this.textElements && this.textElements.length > 0) {
                    const aboveFormulasElements = this.textElements.filter(el => el.position === 'above_formulas');
                    aboveFormulasElements.forEach(element => {
                        previewHtml += this.renderTextElement(element, false);
                    });
                }
                
                // Formula container - start with the Summary header
                    previewHtml += '<div class="rgcc-preview-formula-container" style="';
                    previewHtml += 'background-color: ' + templateData.formula_container_bg_color + '; ';
                    previewHtml += 'padding: 15px; ';
                    previewHtml += 'border-radius: 4px; ';
                    previewHtml += 'width: 100%; ';
                    previewHtml += 'box-sizing: border-box; ';
                    previewHtml += 'overflow: visible; ';
                    // previewHtml += 'border: 1px solid #ddd; ';
                    previewHtml += 'min-height: 150px; ';
                
                // Add box shadow if enabled for formula container
                if (templateData.formula_box_shadow_enable === 'yes') {
                    previewHtml += 'box-shadow: ' +
                        (templateData.formula_box_shadow_horizontal || 0) + 'px ' +
                        (templateData.formula_box_shadow_vertical || 0) + 'px ' +
                        (templateData.formula_box_shadow_blur || 0) + 'px ' +
                        (templateData.formula_box_shadow_spread || 0) + 'px ' +
                        templateData.formula_box_shadow_color + '; ';
                }
                
                    previewHtml += '">';
                
                // Add Summary header
                previewHtml += '<div class="rgcc-preview-summary-header" style="';
                previewHtml += 'background-color: ' + templateData.summary_bg_color + '; ';
                previewHtml += 'color: ' + templateData.summary_text_color + '; ';
                previewHtml += 'padding: 10px 15px; ';
                previewHtml += 'font-size: 18px; ';
                previewHtml += 'font-weight: bold; ';
                previewHtml += 'margin-bottom: 15px; ';
                    previewHtml += 'border-radius: 4px; ';
                previewHtml += '">Summary</div>';
                    
                    // Add field values (Name-Value table) - THIS IS WHAT WAS MISSING IN TWO-COLUMN LAYOUT
                    if (this.calculatorData.fields && this.calculatorData.fields.length > 0) {
                        console.log('Adding field summary table to two-column layout');
                        previewHtml += '<div class="rgcc-preview-summary-table" style="margin-bottom: 20px; padding: 10px; color: ' + templateData.selected_field_label_color + '; background-color: ' + templateData.selected_fields_container_bg_color + ';">';

                        previewHtml += '<div class="rgcc-preview-summary-header-row" style="';
                        previewHtml += 'display: flex; ';
                        previewHtml += 'justify-content: space-between; ';
                        previewHtml += 'padding: 8px 10px; ';
                        previewHtml += 'border-bottom: 2px solid #ccc; ';
                        previewHtml += 'font-weight: bold; ';
                        previewHtml +=  'background-color: ' + templateData.selected_fields_container_bg_color + '; ';
                        
                        previewHtml += '">';
                        previewHtml += '<div class="rgcc-preview-summary-cell" style="flex: 1; font-weight: bold; color: ' + templateData.selected_field_label_color + ';">Name</div>';
                        previewHtml += '<div class="rgcc-preview-summary-cell" style="flex: 1; text-align: right; font-weight: bold; color: ' + templateData.selected_field_label_color + ';">Value</div>';
                        previewHtml += '</div>';
                    
                        // Sort fields by position for consistent order - same as in the fields display
                        const sortedFieldsForSummary = [...this.calculatorData.fields].sort((a, b) => {
                            return (a.position || 0) - (b.position || 0);
                        });
                        
                        console.log('Fields for summary table:', sortedFieldsForSummary.length);
                        
                        sortedFieldsForSummary.forEach(function(field, index) {
                            if (!field) return;
                            
                            let fieldValue = "0";
                            if (field.type === 'number' && field.id === 1) {
                                fieldValue = "23333.00";
                            } else if (field.type === 'dropdown' || field.type === 'radio') {
                                fieldValue = "Option 1";
                            } else if (field.type === 'checkbox') {
                                fieldValue = "Selected";
                            }
                            
                            console.log(`Adding summary row ${index + 1}: ${field.name} = ${fieldValue}`);
                            
                            previewHtml += '<div class="rgcc-preview-summary-row" style="';
                            previewHtml += 'display: flex; ';
                            previewHtml += 'justify-content: space-between; ';
                            previewHtml += 'padding: 8px 10px; ';
                            previewHtml += 'border-bottom: 1px solid #eee; ';
                    previewHtml += '">';
                            previewHtml += `<div class="rgcc-preview-summary-cell" style="flex: 1;">${field.name}</div>`;
                            previewHtml += `<div class="rgcc-preview-summary-cell" style="flex: 1; text-align: right; font-weight: bold;">${fieldValue}</div>`;
                            previewHtml += '</div>';
                        });
                    
                        previewHtml += '</div>'; // End summary table
                    } else {
                        console.warn('No fields available for summary table');
                    }
                    
                    // Add formulas if available
                    if (this.calculatorData.formulas && this.calculatorData.formulas.length > 0) {
                        let visibleFormulasCount = 0;
                        
                        this.calculatorData.formulas.forEach(function(formula) {
                            // Skip hidden formulas
                            if (formula.hidden === true) {
                                console.log(`Formula ${formula.id} (${formula.name}) is hidden and will not be displayed in preview`);
                                return;
                            }
                            
                        if (formula && formula.id) {
                            previewHtml += TemplateEditor.renderPreviewFormula(formula, templateData);
                            visibleFormulasCount++;
                        }
                        });
                        
                        if (visibleFormulasCount === 0) {
                            previewHtml += '<p style="font-style: italic; color: #666;">' + 
                                'All formulas are currently hidden. Enable visibility in the Formulas tab to see them here.' + 
                                '</p>';
                        }
                    } else {
                        previewHtml += '<p style="font-style: italic; color: #666;">' + 
                            'No formulas available for this calculator' + 
                            '</p>';
                    }
                    
                // Add download PDF button
                previewHtml += '<div class="rgcc-preview-actions" style="margin-top: 20px;">';
                previewHtml += '<button class="rgcc-preview-button" style="';
                previewHtml += 'background-color: ' + templateData.button_bg_color + '; ';
                previewHtml += 'color: ' + templateData.button_text_color + '; ';
                previewHtml += 'border: none; ';
                previewHtml += 'padding: 10px 20px; ';
                previewHtml += 'border-radius: 4px; ';
                previewHtml += 'cursor: pointer; ';
                previewHtml += 'font-weight: 600; ';
                previewHtml += 'width: 100%; ';
                previewHtml += 'display: flex; ';
                previewHtml += 'align-items: center; ';
                previewHtml += 'justify-content: center; ';
                previewHtml += '">';
                
                // PDF icon
                previewHtml += '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" style="width: 16px; height: 16px; margin-right: 8px; fill: ' + templateData.button_text_color + ';">';
                previewHtml += '<path d="M0 64C0 28.7 28.7 0 64 0H224V128c0 17.7 14.3 32 32 32H384V304H176c-35.3 0-64 28.7-64 64V512H64c-35.3 0-64-28.7-64-64V64zm384 64H256V0L384 128zM176 352h32c30.9 0 56 25.1 56 56s-25.1 56-56 56H192v32c0 8.8-7.2 16-16 16s-16-7.2-16-16V448 368c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24H192v48h16zm96-80h32c26.5 0 48 21.5 48 48v64c0 26.5-21.5 48-48 48H304c-8.8 0-16-7.2-16-16V368c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16V400c0-8.8-7.2-16-16-16H320v96h16zm80-112c0-8.8 7.2-16 16-16h48c8.8 0 16 7.2 16 16s-7.2 16-16 16H448v32h32c8.8 0 16 7.2 16 16s-7.2 16-16 16H448v48c0 8.8-7.2 16-16 16s-16-7.2-16-16V432 368z"/>';
                previewHtml += '</svg>';
                
                previewHtml += 'Download PDF</button>';
                previewHtml += '</div>'; // End actions
                
                previewHtml += '</div>'; // End formula container
                
                // Add text elements below formulas
                if (this.textElements && this.textElements.length > 0) {
                    const belowFormulasElements = this.textElements.filter(el => el.position === 'below_formulas');
                    belowFormulasElements.forEach(element => {
                        previewHtml += this.renderTextElement(element, false);
                    });
                }
                
                previewHtml += '</div>'; // End stacked layout
                    } else {
                // Stacked layout - make sure this is visible
                console.log('Rendering stacked layout');
                previewHtml += '<div class="rgcc-preview-layout-stacked" style="display: block !important; width: 100%;">';
                
                // Add text elements above fields
                if (this.textElements && this.textElements.length > 0) {
                    const aboveFieldsElements = this.textElements.filter(el => el.position === 'above_fields');
                    aboveFieldsElements.forEach(element => {
                        previewHtml += this.renderTextElement(element, false);
                    });
                }
                
                // Fields container
                previewHtml += '<div class="rgcc-preview-fields-container" style="';
                previewHtml += 'background-color: ' + templateData.fields_container_bg_color + '; ';
                previewHtml += 'padding: 15px; ';
                previewHtml += 'border-radius: 4px; ';
                previewHtml += 'margin-bottom: 20px; ';
                // previewHtml += 'border: 1px solid #ddd; ';
                previewHtml += 'display: block !important; ';
                previewHtml += '">';
                
                // Add fields if available
                if (this.calculatorData.fields && this.calculatorData.fields.length > 0) {
                    console.log('Rendering', this.calculatorData.fields.length, 'fields in stacked layout');
                    
                    // Sort fields by position
                    const sortedFields = [...this.calculatorData.fields].sort((a, b) => {
                        return (a.position || 0) - (b.position || 0);
                    });
                    
                    sortedFields.forEach(function(field, index) {
                        if (field) {
                            console.log(`Rendering field ${index + 1}/${sortedFields.length}: ${field.name} (${field.type}) in stacked layout`);
                            previewHtml += TemplateEditor.renderPreviewField(field, templateData);
                        }
                    });
                } else {
                    console.warn('No fields found for calculator in stacked layout');
                    previewHtml += '<p style="font-style: italic; color: #666;">' + 
                        'No fields available for this calculator' + 
                        '</p>';
                }
                
                previewHtml += '</div>'; // End fields container
                
                // Add text elements below fields
                if (this.textElements && this.textElements.length > 0) {
                    const belowFieldsElements = this.textElements.filter(el => el.position === 'below_fields');
                    belowFieldsElements.forEach(element => {
                        previewHtml += this.renderTextElement(element, false);
                    });
                }
                
                // Add text elements above formulas
                if (this.textElements && this.textElements.length > 0) {
                    const aboveFormulasElements = this.textElements.filter(el => el.position === 'above_formulas');
                    aboveFormulasElements.forEach(element => {
                        previewHtml += this.renderTextElement(element, false);
                    });
                }
                
                // Formula container
                previewHtml += '<div class="rgcc-preview-formula-container" style="';
                previewHtml += 'background-color: ' + templateData.formula_container_bg_color + '; ';
                previewHtml += 'padding: 15px; ';
                previewHtml += 'border-radius: 4px; ';
                // previewHtml += 'border: 1px solid #ddd; ';
                previewHtml += 'display: block !important; ';
                previewHtml += '">';
                
                // Add Summary header
                previewHtml += '<div class="rgcc-preview-summary-header" style="';
                previewHtml += 'background-color: ' + templateData.summary_bg_color + '; ';
                previewHtml += 'color: ' + templateData.summary_text_color + '; ';
                previewHtml += 'padding: 10px 15px; ';
                previewHtml += 'font-size: 18px; ';
                previewHtml += 'font-weight: bold; ';
                previewHtml += 'margin-bottom: 15px; ';
                previewHtml += 'border-radius: 4px; ';
                previewHtml += '">Summary</div>';
                
                // Add field values (Name-Value table)
                if (this.calculatorData.fields && this.calculatorData.fields.length > 0) {
                    console.log('Adding field summary table to stacked layout');
                    previewHtml += '<div class="rgcc-preview-summary-table" style="margin-bottom: 20px; padding: 10px; color: ' + templateData.selected_field_label_color + '; background-color: ' + templateData.selected_fields_container_bg_color + ';">';

                    previewHtml += '<div class="rgcc-preview-summary-header-row" style="';
                    previewHtml += 'display: flex; ';
                    previewHtml += 'justify-content: space-between; ';
                    previewHtml += 'padding: 8px 10px; ';
                    previewHtml += 'border-bottom: 2px solid #ccc; ';
                    previewHtml += 'font-weight: bold; ';
                    previewHtml +=   'background-color: ' + templateData.selected_fields_container_bg_color + '; ';
                    previewHtml += '">';
                    previewHtml += '<div class="rgcc-preview-summary-cell" style="flex: 1; font-weight: bold; color: ' + templateData.selected_field_label_color + ';">Name</div>';
                    previewHtml += '<div class="rgcc-preview-summary-cell" style="flex: 1; text-align: right; font-weight: bold; color: ' + templateData.selected_field_label_color + ';">Value</div>';
                    previewHtml += '</div>';
                    
                    // Sort fields for summary
                    const sortedFieldsForSummary = [...this.calculatorData.fields].sort((a, b) => {
                        return (a.position || 0) - (b.position || 0);
                    });
                    
                    sortedFieldsForSummary.forEach(function(field, index) {
                        if (!field) return;
                        
                        let fieldValue = "0";
                        if (field.type === 'number' && field.id === 1) {
                            fieldValue = "23333.00";
                        } else if (field.type === 'dropdown' || field.type === 'radio') {
                            fieldValue = "Option 1";
                        } else if (field.type === 'checkbox') {
                            fieldValue = "Selected";
                        }
                        
                        console.log(`Adding summary row ${index + 1}: ${field.name} = ${fieldValue} in stacked layout`);
                        
                        previewHtml += '<div class="rgcc-preview-summary-row" style="';
                        previewHtml += 'display: flex; ';
                        previewHtml += 'justify-content: space-between; ';
                        previewHtml += 'padding: 8px 10px; ';
                        previewHtml += 'border-bottom: 1px solid #eee; ';
                        previewHtml += '">';
                        previewHtml += `<div class="rgcc-preview-summary-cell" style="flex: 1;">${field.name}</div>`;
                        previewHtml += `<div class="rgcc-preview-summary-cell" style="flex: 1; text-align: right; font-weight: bold;">${fieldValue}</div>`;
                        previewHtml += '</div>';
                    });
                    
                    previewHtml += '</div>'; // End summary table
                }
                
                // Add formulas if available
                if (this.calculatorData.formulas && this.calculatorData.formulas.length > 0) {
                    let visibleFormulasCount = 0;
                    console.log('Rendering formulas in stacked layout');
                    
                    this.calculatorData.formulas.forEach(function(formula, index) {
                        // Skip hidden formulas
                        if (formula.hidden === true) {
                            console.log(`Formula ${index + 1} (${formula.name}) is hidden and will not be displayed in stacked layout`);
                            return;
                        }
                        
                        if (formula && formula.id) {
                            console.log(`Rendering formula ${index + 1}: ${formula.name} in stacked layout`);
                            previewHtml += TemplateEditor.renderPreviewFormula(formula, templateData);
                            visibleFormulasCount++;
                        }
                    });
                    
                    if (visibleFormulasCount === 0) {
                        previewHtml += '<p style="font-style: italic; color: #666;">' + 
                            'All formulas are currently hidden. Enable visibility in the Formulas tab to see them here.' + 
                            '</p>';
                    }
                } else {
                    previewHtml += '<p style="font-style: italic; color: #666;">' + 
                        'No formulas available for this calculator' + 
                        '</p>';
                }
                
                // Add download PDF button
                previewHtml += '<div class="rgcc-preview-actions" style="margin-top: 20px;">';
                previewHtml += '<button class="rgcc-preview-button" style="';
                previewHtml += 'background-color: ' + templateData.button_bg_color + '; ';
                previewHtml += 'color: ' + templateData.button_text_color + '; ';
                previewHtml += 'border: none; ';
                previewHtml += 'padding: 10px 20px; ';
                previewHtml += 'border-radius: 4px; ';
                previewHtml += 'cursor: pointer; ';
                previewHtml += 'font-weight: 600; ';
                previewHtml += 'width: 100%; ';
                previewHtml += 'display: flex; ';
                previewHtml += 'align-items: center; ';
                previewHtml += 'justify-content: center; ';
                previewHtml += '">';
                
                // PDF icon
                previewHtml += '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" style="width: 16px; height: 16px; margin-right: 8px; fill: ' + templateData.button_text_color + ';">';
                previewHtml += '<path d="M0 64C0 28.7 28.7 0 64 0H224V128c0 17.7 14.3 32 32 32H384V304H176c-35.3 0-64 28.7-64 64V512H64c-35.3 0-64-28.7-64-64V64zm384 64H256V0L384 128zM176 352h32c30.9 0 56 25.1 56 56s-25.1 56-56 56H192v32c0 8.8-7.2 16-16 16s-16-7.2-16-16V448 368c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24H192v48h16zm96-80h32c26.5 0 48 21.5 48 48v64c0 26.5-21.5 48-48 48H304c-8.8 0-16-7.2-16-16V368c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16V400c0-8.8-7.2-16-16-16H320v96h16zm80-112c0-8.8 7.2-16 16-16h48c8.8 0 16 7.2 16 16s-7.2 16-16 16H448v32h32c8.8 0 16 7.2 16 16s-7.2 16-16 16H448v48c0 8.8-7.2 16-16 16s-16-7.2-16-16V432 368z"/>';
                previewHtml += '</svg>';
                
                previewHtml += 'Download PDF</button>';
                previewHtml += '</div>'; // End actions
                
                previewHtml += '</div>'; // End formula container
                
                // Add text elements below formulas
                if (this.textElements && this.textElements.length > 0) {
                    const belowFormulasElements = this.textElements.filter(el => el.position === 'below_formulas');
                    belowFormulasElements.forEach(element => {
                        previewHtml += this.renderTextElement(element, false);
                    });
                }
                
                previewHtml += '</div>'; // End stacked layout
            }
            
            // Add custom text elements
            if (this.textElements && this.textElements.length > 0) {
                const customPositionElements = this.textElements.filter(el => el.position === 'custom');
                customPositionElements.forEach(element => {
                    previewHtml += this.renderTextElement(element, true);
                });
            }
            
            previewHtml += '</div>'; // End calculator container
            
            // Set the preview HTML
            $('#preview_container').html(previewHtml);
            
            // Force a reflow to ensure CSS is applied correctly
            const forceReflow = $('#preview_container')[0].offsetHeight;
            
            // Re-initialize plugins if needed
            // this.initializeColorPickers();
            
            // Reattach draggable to custom position text elements
            this.initDraggableElements();
        },
        
        // Render a single text element
        renderTextElement: function(element, isCustom) {
            console.log('Rendering text element:', element);
            
            if (!element) {
                console.warn('Invalid text element passed to renderTextElement');
                    return '';
                }
                
                // Build styles
                const styles = [
                    `font-size: ${element.font_size}px`,
                    `color: ${element.color}`,
                    `text-align: ${element.align}`,
                    `font-weight: ${element.weight}`,
                    `background-color: ${element.bg_color}`,
                    `padding: ${element.padding}px`
                ];
                
                // Add border if not none
                if (element.border !== 'none') {
                // Check if border_position is specified
                if (element.border_position && element.border_position !== 'all') {
                    styles.push(`border-${element.border_position}: ${element.border_width}px ${element.border} ${element.border_color}`);
                } else {
                    styles.push(`border: ${element.border_width}px ${element.border} ${element.border_color}`);
                }
                    styles.push(`border-radius: ${element.border_radius}px`);
                }
            
            // Add box shadow if enabled
            if (element.box_shadow === 'yes') {
                styles.push(`box-shadow: ${element.box_shadow_horizontal || 0}px ${element.box_shadow_vertical || 2}px ${element.box_shadow_blur || 5}px ${element.box_shadow_spread || 0}px ${element.box_shadow_color || 'rgba(0,0,0,0.1)'}`);
                }
                
                // Add custom position styles
                if (isCustom && element.custom_position) {
                    styles.push('position: absolute');
                    styles.push(`top: ${element.custom_position.top}px`);
                    styles.push(`left: ${element.custom_position.left}px`);
                }
                
                // Create class with draggable if custom position
                const classes = ['rgcc-preview-text-element'];
                if (isCustom) {
                    classes.push('draggable');
                    classes.push(`text-element-${element.index}`);
                }
                
                // Build HTML
                const html = `
                <div class="${classes.join(' ')}" 
                     style="${styles.join('; ')}" 
                     data-element-index="${element.index}">
                    ${element.content}
                </div>
                `;
                
                return html;
            },
            
            // Initialize draggable functionality
            initDraggableElements: function() {
                if (typeof $.fn.draggable === 'undefined') {
                    console.warn('jQuery UI Draggable not available, drag and drop disabled');
                    return;
                }
            
            // Initialize textElements array if it doesn't exist
            if (!this.textElements) {
                console.log('Initializing empty textElements array in initDraggableElements');
                this.textElements = [];
                return; // No need to continue if there are no text elements
            }
            
            console.log('Found ' + this.textElements.length + ' text elements to check for draggable elements');
                
                // First, ensure all existing text elements have valid custom_position values
                for (let i = 0; i < this.textElements.length; i++) {
                    if (this.textElements[i].position === 'custom') {
                        // Make sure custom_position exists and has valid integer values
                        if (!this.textElements[i].custom_position) {
                            this.textElements[i].custom_position = { top: 0, left: 0 };
                        } else {
                            // Ensure top and left are integers
                            this.textElements[i].custom_position = {
                                top: parseInt(this.textElements[i].custom_position.top || 0),
                                left: parseInt(this.textElements[i].custom_position.left || 0)
                            };
                        }
                    }
                }
                
                // Make elements draggable
                $('.rgcc-preview-text-element.draggable').draggable({
                    containment: '#preview_container',
                    cursor: 'move',
                    stop: function(event, ui) {
                        // Get element index
                        const index = parseInt($(this).data('element-index'));
                        
                        // Ensure we get clean integer values instead of objects
                        // Force conversion to integers to avoid any object references or string values
                        const topPosition = parseInt(ui.position.top || 0);
                        const leftPosition = parseInt(ui.position.left || 0);
                        
                        // Update position in array
                        for (let i = 0; i < TemplateEditor.textElements.length; i++) {
                            if (TemplateEditor.textElements[i].index === index) {
                                // Store pure number values, not objects
                                TemplateEditor.textElements[i].custom_position = {
                                    top: topPosition,
                                    left: leftPosition
                                };
                                
                                // Verify the values are actually numbers
                                if (isNaN(TemplateEditor.textElements[i].custom_position.top)) {
                                    TemplateEditor.textElements[i].custom_position.top = 0;
                                }
                                if (isNaN(TemplateEditor.textElements[i].custom_position.left)) {
                                    TemplateEditor.textElements[i].custom_position.left = 0;
                                }
                                
                                console.log('Updated position for element ' + index + ':', 
                                    JSON.stringify(TemplateEditor.textElements[i].custom_position));
                                break;
                            }
                        }
                    }
                });
            },

        // Render preview formula
        renderPreviewFormula: function(formula, templateData) {
            if (!formula || !formula.id) {
                console.warn('Invalid formula passed to renderPreviewFormula');
                return '';
            }
            
            // Get formula styles from settings if available
            const styles = formula.styles || {};
            
            // Create default styling if not specified
            const labelColor = styles.labelColor || templateData.formula_label_color || '#333333';
            const resultColor = styles.resultColor || templateData.formula_result_color || '#000000';
            const fontWeight = styles.fontWeight || 'normal';
            const fontFamily = styles.fontFamily || 'inherit';
            const fontSize = styles.fontSize ? styles.fontSize + 'px' : '16px';
            
            // Border styles
            const borderStyle = styles.borderStyle || 'none';
            const borderWidth = styles.borderWidth || '1';
            const borderColor = styles.borderColor || '#dddddd';
            const borderPosition = styles.borderPosition || 'all';
            
            // Generate border CSS based on position
            let borderCSS = '';
            if (borderStyle !== 'none') {
                if (borderPosition === 'all') {
                    borderCSS = `border: ${borderWidth}px ${borderStyle} ${borderColor};`;
                } else {
                    borderCSS = `border-${borderPosition}: ${borderWidth}px ${borderStyle} ${borderColor};`;
                }
            }
            
            // Generate sample value based on formula name (for preview purposes)
            let sampleValue = "$ 0.00";
            if (formula.name && formula.name.toLowerCase().includes("formula 1")) {
                sampleValue = "$ 0.00";
            } else if (formula.name && formula.name.toLowerCase().includes("formula 2")) {
                sampleValue = "$ 0.00";
            } else if (formula.name && formula.name.toLowerCase().includes("formula 5")) {
                sampleValue = "$ 0.00";
            } else if (formula.name && formula.name.toLowerCase().includes("total")) {
                sampleValue = "$ 0.00";
            } else if (formula.name && formula.name.toLowerCase().includes("tax")) {
                sampleValue = "$ 0.00";
            } else if (formula.name && formula.name.toLowerCase().includes("discount")) {
                sampleValue = "$ 0.00";
            }
            
            // Build HTML for the formula preview with proper styling to match the screenshot
            // Make the layout inline with display: flex to align label and result
            let html = `
            <div class="rgcc-preview-formula-row" data-formula-id="${formula.id}" style="${borderCSS} padding: 8px 0; margin-bottom: 5px;">
                <div style="display: flex; justify-content: space-between; align-items: center; width: 100%; font-family: ${fontFamily}; font-size: ${fontSize};">
                    <div class="rgcc-preview-formula-label" style="color: ${labelColor}; font-weight: ${fontWeight};">${formula.name}</div>
                    <div class="rgcc-preview-formula-result" style="color: ${resultColor}; font-weight: ${fontWeight}; text-align: right;">${sampleValue}</div>
                </div>
            </div>
            `;
            
            return html;
            },

            // Render fields
            renderFields: function(fields) {
                let html = '';
                const templateData = this.getTemplateData();
                const fieldInlineDisplay = templateData.field_inline_display;
                
                if (!fields || fields.length === 0) {
                    return html + '<p>No fields available</p>';
                }
                
                // If using inline display, wrap fields in a container
                if (fieldInlineDisplay) {
                    html += '<div class="rgcc-preview-fields-wrapper">';
                }
                
                fields.forEach(function(field) {
                    html += '<div class="rgcc-preview-field">';
                    html += `<label class="rgcc-preview-field-label">${field.name}</label>`;
                    
                    // Different input based on field type
                    switch (field.type) {
                        case 'text':
                            html += '<input type="text" class="rgcc-preview-field-input" placeholder="Text input">';
                            break;
                        case 'number':
                            html += '<input type="number" class="rgcc-preview-field-input" placeholder="0">';
                            break;
                        case 'dropdown':
                            html += '<select class="rgcc-preview-field-input">';
                            // Get options from settings if available
                            const options = field.settings_parsed && field.settings_parsed.options ? field.settings_parsed.options : [];
                            if (options.length > 0) {
                                options.forEach(function(option) {
                                    html += `<option value="${option.value}">${option.label}</option>`;
                                });
                            } else {
                                html += '<option>Select Dropdown List</option>';
                                html += '<option>Option 1</option>';
                                html += '<option>Option 2</option>';
                            }
                            html += '</select>';
                            break;
                        case 'checkbox':
                            // Get options from settings if available
                            const checkboxOptions = field.settings_parsed && field.settings_parsed.options ? field.settings_parsed.options : [];
                            if (checkboxOptions.length > 0) {
                                checkboxOptions.forEach(function(option) {
                                    html += '<div class="rgcc-preview-field-checkbox-item">';
                                    html += `<input type="checkbox" id="${field.name}_${option.value}" class="rgcc-preview-field-checkbox"> `;
                                    html += `<label for="${field.name}_${option.value}">${option.label}</label>`;
                                    html += '</div>';
                                });
                            } else {
                                html += '<div class="rgcc-preview-field-checkbox-item">';
                                html += '<input type="checkbox" class="rgcc-preview-field-checkbox"> ';
                                html += `<label>${field.label}</label>`;
                                html += '</div>';
                            }
                            break;
                        case 'radio':
                            html += '<div class="rgcc-preview-field-radio-group">';
                            // Get options from settings if available
                            const radioOptions = field.settings_parsed && field.settings_parsed.options ? field.settings_parsed.options : [];
                            if (radioOptions.length > 0) {
                                radioOptions.forEach(function(option) {
                                    html += `<label><input type="radio" name="${field.name}" value="${option.value}"> ${option.label}</label>`;
                                });
                            } else {
                                html += `<label><input type="radio" name="${field.name}" checked> Option 1</label>`;
                                html += `<label><input type="radio" name="${field.name}"> Option 2</label>`;
                            }
                            html += '</div>';
                            break;
                        case 'slider':
                            const min = field.settings_parsed && field.settings_parsed.min ? field.settings_parsed.min : 0;
                            const max = field.settings_parsed && field.settings_parsed.max ? field.settings_parsed.max : 100;
                            html += `<input type="range" class="rgcc-preview-field-slider" min="${min}" max="${max}" value="${min}">`;
                            break;
                        case 'switch':
                            html += '<label class="rgcc-preview-field-switch">';
                            html += '<input type="checkbox">';
                            html += '<span class="rgcc-preview-field-slider round"></span>';
                            html += '</label>';
                            break;
                        case 'date':
                            html += '<input type="date" class="rgcc-preview-field-input">';
                            break;
                        case 'result':
                            html += '<div class="rgcc-preview-field-result">Result Placeholder</div>';
                            break;
                        default:
                            html += '<input type="text" class="rgcc-preview-field-input" placeholder="Input">';
                    }
                    
                    // Add description if available
                    if (field.description) {
                        html += `<div class="rgcc-preview-field-description">${field.description}</div>`;
                    }
                    
                    html += '</div>'; // End field
                });
                
                // Close wrapper if using inline display
                if (fieldInlineDisplay) {
                    html += '</div>';
                }
                
                return html;
            },
            
            // Render formulas
            renderFormulas: function(formulas) {
                let html = '';
                
                if (!formulas || formulas.length === 0) {
                    return html;
                }
                
                // Add divider between summary and formulas
                html += '<div class="rgcc-preview-formula-divider"></div>';
                
                // Get between_formulas text elements
                const betweenFormulaElements = this.textElements.filter(el => el.position === 'between_formulas');
                
                // Create table-like layout for formulas
                formulas.forEach(function(formula, index) {
                    // Skip hidden formulas but leave them in DOM with display:none
                    const isHidden = formula.hidden === true || formula.hidden === "1" || formula.hidden === 1;
                    const displayStyle = isHidden ? ' style="display: none;"' : '';
                    
                    // Get formula styles
                    const styles = formula.styles || {};
                    const labelStyle = 'style="' +
                        (styles.labelColor ? 'color: ' + styles.labelColor + ';' : '') +
                        (styles.fontWeight ? 'font-weight: ' + styles.fontWeight + ';' : '') +
                        '"';
                    
                    const resultStyle = 'style="' +
                        (styles.resultColor ? 'color: ' + styles.resultColor + ';' : '') +
                        (styles.fontWeight ? 'font-weight: ' + styles.fontWeight + ';' : '') +
                        '"';
                    
                    html += '<div class="rgcc-preview-formula-row"' + displayStyle + '>';
                    html += `<div class="rgcc-preview-formula-label" ${labelStyle}>${formula.name}</div>`;
                    
                    // Generate sample value based on formula name (for demo purposes)
                    let sampleValue = "";
                    if (formula.name.toLowerCase().includes("formula 1")) {
                        sampleValue = "PKR -33,750.00";
                    } else {
                        sampleValue = "$ 0.00";
                    }
                    
                    html += `<div class="rgcc-preview-formula-result" ${resultStyle}>${sampleValue}</div>`;
                    html += '</div>'; // End formula row
                    
                    // Add text elements that should appear between formulas
                    // But only add if this is not the last formula
                    if (betweenFormulaElements.length > 0 && index < formulas.length - 1) {
                        betweenFormulaElements.forEach(element => {
                            html += this.renderTextElement(element, false);
                        });
                    }
                }, this);
                
                return html;
            },

            // Initialize save template function
            initSaveTemplate: function() {
                $('#save_template_btn').on('click', function() {
                    TemplateEditor.saveTemplate();
                });
            },

            // Save template
            saveTemplate: function() {
                // Validate template name
                const templateName = $('#template_name').val();
                if (!templateName) {
                    alert('Please enter a template name');
                    $('#template_name').focus();
                    return;
                }
                
                // Get calculator ID - either from dropdown or from hidden input when in edit mode
                let calculatorId = $('#calculator_selector').val();
                if ($('#calculator_selector').is(':disabled')) {
                    calculatorId = $('#calculator_id').val();
                }
                
                if (!calculatorId) {
                    alert('Please select a calculator');
                    $('#calculator_selector').focus();
                    return;
                }
                
                // Get the selected calculator ID
                const calculatorIdSelected = $('#calculator_selector').val();
                
                // Get the preview HTML for thumbnail - but don't include it in the JSON data
                let previewHtml = $('#preview_container').html();
                
                // Check for template_id in case we're editing
                const templateId = $('#template_id').val();
                
                // Debug: Test if the JSON can be properly stringified
                try {
                    // Create a clean version of text elements data suitable for storage
                    // Explicitly convert all values to primitive types to avoid circular references
                    const cleanTextElements = this.getTemplateData().text_elements.map(function(el) {
                        return {
                            title: String(el.title || ''),
                            content: String(el.content || ''),
                            font_size: parseInt(el.font_size || 16),
                            color: String(el.color || '#333333'),
                            align: String(el.align || 'left'),
                            weight: String(el.weight || 'normal'),
                            position: String(el.position || 'above_calculator'),
                            bg_color: String(el.bg_color || 'transparent'),
                            padding: parseInt(el.padding || 0),
                            border: String(el.border || 'none'),
                            border_color: String(el.border_color || '#dddddd'),
                            border_width: parseInt(el.border_width || 1),
                            border_radius: parseInt(el.border_radius || 0),
                            custom_position: {
                                top: parseInt(el.custom_position && el.custom_position.top ? el.custom_position.top : 0),
                                left: parseInt(el.custom_position && el.custom_position.left ? el.custom_position.left : 0)
                            }
                        };
                    });
                    
                    // Replace the original text_elements with cleaned version
                    this.getTemplateData().text_elements = cleanTextElements;
                    
                    // IMPORTANT: Don't add preview HTML to the template data object
                    // It will be sent separately in the AJAX request
                    
                    // Test JSON conversion
                    const testJson = JSON.stringify(this.getTemplateData());
                    console.log('Template data successfully converted to JSON');
                } catch (e) {
                    console.error('JSON stringify error:', e);
                    console.error('Error details:', e.message);
                    
                    // Log the specific content that might be causing issues
                    if (this.getTemplateData().text_elements && this.getTemplateData().text_elements.length > 0) {
                        console.log('Text elements that might be causing issues:', 
                            JSON.stringify(this.getTemplateData().text_elements));
                    }
                    
                    alert('There was an error processing your template data. Please try again or remove any special characters from text fields.');
                    return;
                }
                
                // Prepare data for AJAX request
                const ajaxData = {
                    action: 'rgcc_save_custom_template',
                    nonce: rgccTemplateEditorData.nonce,
                    template_name: templateName,
                    template_description: $('#template_description').val(),
                    calculator_id: calculatorId,
                    template_data: JSON.stringify(this.getTemplateData())
                };
                
                // Add preview HTML separately to avoid JSON issues
                if (previewHtml) {
                    ajaxData.preview_html = previewHtml;
                }
                
                // If editing an existing template, include template_id
                if (templateId && templateId.length > 0) {
                    ajaxData.template_id = templateId;
                    console.log('Editing template ID: ' + templateId);
                } else {
                    console.log('Creating new template');
                }
                
                // Debug: Log the data being sent (without the full content to keep console clean)
                console.log('Saving template with data:', {
                    action: ajaxData.action,
                    nonce: ajaxData.nonce,
                    template_name: ajaxData.template_name,
                    template_description: ajaxData.template_description,
                    calculator_id: ajaxData.calculator_id,
                    template_id: ajaxData.template_id,
                    template_data_length: ajaxData.template_data ? ajaxData.template_data.length : 0,
                    preview_html_length: ajaxData.preview_html ? ajaxData.preview_html.length : 0
                });
                
                // Save via AJAX
                $.ajax({
                    url: rgccTemplateEditorData.ajaxUrl,
                    type: 'POST',
                    data: ajaxData,
                    beforeSend: function() {
                        $('#save_template_btn').prop('disabled', true).text('Saving...');
                    },
                    success: function(response) {
                        $('#save_template_btn').prop('disabled', false).text('Save Template');
                        
                        console.log('Server response:', response);
                        
                        if (response.success) {
                            alert(rgccTemplateEditorData.i18n.saveSuccess);
                            // Redirect to templates listing page after success
                            window.location.href = rgccTemplateEditorData.templatesUrl;
                        } else {
                            alert(response.data.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        $('#save_template_btn').prop('disabled', false).text('Save Template');
                        console.error('AJAX error:', error);
                        console.error('Status:', status);
                        console.error('Response:', xhr.responseText);
                        alert(rgccTemplateEditorData.i18n.serverError + ': ' + error);
                    }
                });
            },

            // Initialize box shadow toggle
            initBoxShadowToggle: function() {
                // Main calculator box shadow
                $('#box_shadow_enable').on('change', function() {
                    if ($(this).is(':checked')) {
                        $('.rgcc-box-shadow-settings').slideDown();
                    } else {
                        $('.rgcc-box-shadow-settings').slideUp();
                    }
                    
                    // Update preview
                    TemplateEditor.updatePreview();
                });
                
                // Fields container box shadow
                $('#fields_box_shadow_enable').on('change', function() {
                    if ($(this).is(':checked')) {
                        $('.rgcc-fields-box-shadow-settings').slideDown();
                    } else {
                        $('.rgcc-fields-box-shadow-settings').slideUp();
                    }
                    
                    // Update preview
                    TemplateEditor.updatePreview();
                });
                
                // Formula container box shadow
                $('#formula_box_shadow_enable').on('change', function() {
                    if ($(this).is(':checked')) {
                        $('.rgcc-formula-box-shadow-settings').slideDown();
                    } else {
                        $('.rgcc-formula-box-shadow-settings').slideUp();
                    }
                    
                    // Update preview
                    TemplateEditor.updatePreview();
                });
                
                // Add event handlers for all box shadow inputs to update preview
                $('#tab-shadows input[type="number"], #tab-shadows .rgcc-color-picker').on('change', function() {
                    TemplateEditor.updatePreview();
                });
            },
            
            // Initialize container width toggle
            initContainerWidthToggle: function() {
                $('#container_width').on('change', function() {
                    if ($(this).val() === 'custom') {
                        $('.custom-width-field').slideDown();
                    } else {
                        $('.custom-width-field').slideUp();
                    }
                    
                    // Update preview
                    TemplateEditor.updatePreview();
                });
            },

        // Initialize border toggles
        initBorderToggles: function() {
            $('#border_enable').on('change', function() {
                if ($(this).is(':checked')) {
                    $('.rgcc-border-settings').slideDown();
                } else {
                    $('.rgcc-border-settings').slideUp();
                }
                
                // Update preview
                window.TemplateEditor.updatePreview();
            });
        },

        // Initialize field width toggle
        initFieldWidthToggle: function() {
            $('#field_width').on('change', function() {
                if ($(this).val() === 'custom') {
                    $('.custom-field-width').slideDown();
                } else {
                    $('.custom-field-width').slideUp();
                }
                
                // Update preview
                window.TemplateEditor.updatePreview();
                });
            },

            // Update formula visibility
            updateFormulaVisibility: function(formulaId, isHidden) {
                if (!this.calculatorData || !this.calculatorData.formulas) {
                    console.error('Cannot update formula visibility: Calculator data missing');
                    return;
                }
                
                console.log(`Updating formula ${formulaId} visibility: ${isHidden ? 'Hidden' : 'Visible'}`);
                
                let formulaFound = false;
                
                // Update the hidden property of the matching formula
                for (let i = 0; i < this.calculatorData.formulas.length; i++) {
                    const formula = this.calculatorData.formulas[i];
                    if (formula && formula.id == formulaId) {
                        formula.hidden = isHidden;
                        formulaFound = true;
                        console.log(`Formula ${formulaId} visibility updated:`, formula);
                        break;
                    }
                }
                
                if (!formulaFound) {
                    console.error(`Formula ${formulaId} not found in calculator data`);
                }
            },

            // Update formula style
            updateFormulaStyle: function(formulaId, property, value) {
                if (!this.calculatorData || !this.calculatorData.formulas) {
                    console.error('Cannot update formula style: Calculator data missing');
                    return;
                }
                
                console.log(`Updating formula ${formulaId} style: ${property} = ${value}`);
                
                this.calculatorData.formulas.forEach(function(formula) {
                    if (formula.id == formulaId) {
                        if (!formula.styles) {
                            formula.styles = {};
                        }
                        formula.styles[property] = value;
                        console.log(`Formula ${formulaId} style updated:`, formula.styles);
                    }
                });
        },

        // Add renderPreviewField function which is missing but referenced in updatePreview
        renderPreviewField: function(field, templateData) {
            if (!field || !field.type) {
                console.warn('Invalid field passed to renderPreviewField');
                return '';
            }
            
            // Create field container
            let html = '<div class="rgcc-preview-field">';
            
            // Add label
            html += `<label class="rgcc-preview-field-label" style="color: ${templateData.field_label_color}; font-size: ${templateData.field_label_font_size}px;">${field.name}</label>`;
            
            // Add field input based on type
            switch (field.type) {
                case 'text':
                    html += `<input type="text" class="rgcc-preview-field-input" placeholder="Text input" style="color: ${templateData.field_input_text_color}; font-size: ${templateData.field_input_font_size}px;">`;
                    break;
                case 'number':
                    html += `<input type="text" class="rgcc-preview-field-input" placeholder="0" value="${field.id === 1 ? '23333' : '0'}" style="color: ${templateData.field_input_text_color}; font-size: ${templateData.field_input_font_size}px;">`;
                    break;
                case 'dropdown':
                    html += `<select class="rgcc-preview-field-input" style="color: ${templateData.field_input_text_color}; font-size: ${templateData.field_input_font_size}px;">`;
                    
                    // Get options from settings if available
                    if (field.settings_parsed && field.settings_parsed.options && field.settings_parsed.options.length > 0) {
                        field.settings_parsed.options.forEach(function(option) {
                            const selected = option.value === '0' ? 'selected' : '';
                            html += `<option value="${option.value}" ${selected}>${option.label}</option>`;
                        });
                    } else {
                        html += '<option value="0" selected>0</option>';
                        html += '<option value="1">1</option>';
                        html += '<option value="2">2</option>';
                    }
                    
                    html += '</select>';
                    break;
                case 'checkbox':
                    if (field.settings_parsed && field.settings_parsed.options && field.settings_parsed.options.length > 0) {
                        field.settings_parsed.options.forEach(function(option) {
                            html += `<div class="rgcc-preview-field-checkbox-item">
                                <input type="checkbox" id="preview_${field.id}_${option.value}" class="rgcc-preview-field-checkbox"> 
                                <label for="preview_${field.id}_${option.value}" style="color: ${templateData.field_label_color};">${option.label}</label>
                            </div>`;
                        });
                    } else {
                        html += `<div class="rgcc-preview-field-checkbox-item">
                            <input type="checkbox" id="preview_${field.id}" class="rgcc-preview-field-checkbox"> 
                            <label for="preview_${field.id}" style="color: ${templateData.field_label_color};">${field.label}</label>
                        </div>`;
                    }
                    break;
                case 'radio':
                    html += '<div class="rgcc-preview-field-radio-group">';
                    if (field.settings_parsed && field.settings_parsed.options && field.settings_parsed.options.length > 0) {
                        field.settings_parsed.options.forEach(function(option, i) {
                            const checked = i === 0 ? 'checked' : '';
                            html += `<label style="color: ${templateData.field_label_color};"><input type="radio" name="preview_${field.id}" value="${option.value}" ${checked}> ${option.label}</label>`;
                        });
                    } else {
                        html += `<label style="color: ${templateData.field_label_color};"><input type="radio" name="preview_${field.id}" checked> Option 1</label>`;
                        html += `<label style="color: ${templateData.field_label_color};"><input type="radio" name="preview_${field.id}"> Option 2</label>`;
                    }
                    html += '</div>';
                    break;
                case 'slider':
                    const min = field.settings_parsed && field.settings_parsed.min !== undefined ? field.settings_parsed.min : 0;
                    const max = field.settings_parsed && field.settings_parsed.max !== undefined ? field.settings_parsed.max : 100;
                    html += `<input type="range" class="rgcc-preview-field-slider" min="${min}" max="${max}" value="${min}">`;
                    break;
                case 'date':
                    html += `<input type="date" class="rgcc-preview-field-input" style="color: ${templateData.field_input_text_color}; font-size: ${templateData.field_input_font_size}px;">`;
                    break;
                default:
                    html += `<input type="text" class="rgcc-preview-field-input" placeholder="Input" style="color: ${templateData.field_input_text_color}; font-size: ${templateData.field_input_font_size}px;">`;
            }
            
            // Add description if available
            if (field.description) {
                html += `<div class="rgcc-preview-field-description" style="color: ${templateData.field_label_color}; font-size: ${parseInt(templateData.field_label_font_size) - 2}px;">${field.description}</div>`;
            }
            
            html += '</div>'; // End field
            
            return html;
        },

        initTextElements: function() {
            // Initialize the text elements array if it doesn't exist
            if (!this.textElements) {
                this.textElements = [];
            }
            
            console.log('Initializing text elements. Current count:', this.textElements.length);
            
            // Handle the add text element button click using event delegation
            $(document).on('click', '#add_text_element', function(e) {
                e.preventDefault();
                console.log('Add text element button clicked');
                TemplateEditor.openTextElementModal();
            });
            
            // Initialize the text elements tab
            this.updateTextElementsList();
            
            // Handle text element delete
            $(document).on('click', '.delete-text-element', function() {
                const index = $(this).data('index');
                console.log('Delete text element clicked for index:', index);
                TemplateEditor.deleteTextElement(index);
            });
            
            // Handle text element edit
            $(document).on('click', '.edit-text-element', function() {
                const index = $(this).data('index');
                console.log('Edit text element clicked for index:', index);
                TemplateEditor.editTextElement(index);
            });
            
            // Handle modal close button
            $(document).on('click', '.rgcc-modal-close, .rgcc-modal-cancel', function() {
                console.log('Modal close clicked');
                $('#text_element_modal').hide();
            });
            
            // Handle save button in modal
            $(document).on('click', '#save_text_element_btn', function() {
                console.log('Save text element button clicked');
                TemplateEditor.saveTextElement();
            });
            
            // Toggle custom position fields based on position selection
            $(document).on('change', '#text_element_position', function() {
                console.log('Text element position changed');
                TemplateEditor.toggleCustomPositionFields();
            });
            
            // Add event handler for border style changes
            $(document).on('change', '#text_element_border', function() {
                // Show/hide border position field based on border style
                if ($(this).val() === 'none') {
                    $('.text-element-border-position-field').slideUp(200);
                } else {
                    $('.text-element-border-position-field').slideDown(200);
                }
            });
            
            // Add event handler for box shadow toggle
            $(document).on('change', '#text_element_box_shadow', function() {
                // Show/hide box shadow settings based on toggle
                if ($(this).is(':checked')) {
                    $('.text-element-box-shadow-settings').slideDown(200);
                } else {
                    $('.text-element-box-shadow-settings').slideUp(200);
                }
            });
        },

        // Open the text element modal for adding a new element
        openTextElementModal: function() {
            console.log('Opening text element modal');
            
            // Reset form fields
            $('#text_element_modal_title').text('Add Text Element');
            $('#text_element_index').val('');
            $('#text_element_title').val('Text Element ' + (this.textElements.length + 1));
            $('#text_element_content').val('New text element content. Edit this in the text elements tab.');
            $('#text_element_font_size').val('16');
            $('#text_element_color').val('#333333');
            $('#text_element_align').val('left');
            $('#text_element_weight').val('normal');
            $('#text_element_position').val('above_calculator');
            $('#text_element_bg_color').val('transparent');
            $('#text_element_padding').val('10');
            $('#text_element_border').val('none');
            $('#text_element_border_color').val('#dddddd');
            $('#text_element_border_width').val('1');
            $('#text_element_border_radius').val('0');
            $('#text_element_border_position').val('all');
            
            // Box shadow defaults
            $('#text_element_box_shadow').prop('checked', false);
            $('#text_element_box_shadow_horizontal').val('0');
            $('#text_element_box_shadow_vertical').val('2');
            $('#text_element_box_shadow_blur').val('5');
            $('#text_element_box_shadow_spread').val('0');
            $('#text_element_box_shadow_color').val('rgba(0,0,0,0.1)');
            
            // Hide custom position fields and box shadow settings
            $('.custom-position-field').hide();
            $('.text-element-box-shadow-settings').hide();
            $('.text-element-border-position-field').hide();
            
            // Show border position field only if border is not none
            if ($('#text_element_border').val() !== 'none') {
                $('.text-element-border-position-field').show();
            }
            
            // Initialize color pickers
            if ($.fn.wpColorPicker) {
                // Destroy any existing color pickers to prevent duplicates
                $('#text_element_color, #text_element_bg_color, #text_element_border_color, #text_element_box_shadow_color').each(function() {
                    if ($(this).hasClass('wp-color-picker')) {
                        $(this).wpColorPicker('close');
                        $(this).removeClass('wp-color-picker');
                    }
                });
                
                // Initialize new color pickers
                $('#text_element_color').wpColorPicker();
                $('#text_element_bg_color').wpColorPicker();
                $('#text_element_border_color').wpColorPicker();
                $('#text_element_box_shadow_color').wpColorPicker();
                
                console.log('Color pickers initialized');
            } else {
                console.warn('WordPress color picker not available');
            }
            
            // Show modal
            $('#text_element_modal').fadeIn(300);
            console.log('Text element modal opened');
        },

        // Save text element from modal
        saveTextElement: function() {
            const index = $('#text_element_index').val();
            
            // Create element data from form
            const elementData = {
                index: index ? parseInt(index) : this.textElements.length > 0 ? Math.max(...this.textElements.map(el => el.index)) + 1 : 1,
                title: $('#text_element_title').val(),
                content: $('#text_element_content').val(),
                font_size: parseInt($('#text_element_font_size').val()),
                color: $('#text_element_color').val(),
                align: $('#text_element_align').val(),
                weight: $('#text_element_weight').val(),
                position: $('#text_element_position').val(),
                bg_color: $('#text_element_bg_color').val(),
                padding: parseInt($('#text_element_padding').val()),
                border: $('#text_element_border').val(),
                border_color: $('#text_element_border_color').val(),
                border_width: parseInt($('#text_element_border_width').val()),
                border_radius: parseInt($('#text_element_border_radius').val()),
                border_position: $('#text_element_border_position').val(),
                box_shadow: $('#text_element_box_shadow').is(':checked') ? 'yes' : 'no',
                box_shadow_horizontal: parseInt($('#text_element_box_shadow_horizontal').val() || 0),
                box_shadow_vertical: parseInt($('#text_element_box_shadow_vertical').val() || 2),
                box_shadow_blur: parseInt($('#text_element_box_shadow_blur').val() || 5),
                box_shadow_spread: parseInt($('#text_element_box_shadow_spread').val() || 0),
                box_shadow_color: $('#text_element_box_shadow_color').val() || 'rgba(0,0,0,0.1)',
                custom_position: {
                    top: parseInt($('#text_element_top').val() || 0),
                    left: parseInt($('#text_element_left').val() || 0)
                }
            };
            
            // If editing existing element, update it
            if (index) {
                // Find the element to update
                for (let i = 0; i < this.textElements.length; i++) {
                    if (this.textElements[i].index == index) {
                        this.textElements[i] = elementData;
                        break;
                    }
                }
            } else {
                // Add new element
                this.textElements.push(elementData);
            }
            
            // Update UI
            this.updateTextElementsList();
            
            // Update preview
            this.updatePreview();
            
            // Hide modal
            $('#text_element_modal').hide();
            
            console.log('Text element saved:', elementData);
        },
        
        // Update the text elements list in the UI
        updateTextElementsList: function() {
            const $container = $('#text_elements_container');
            $container.empty();
            
            if (!this.textElements || this.textElements.length === 0) {
                $container.html('<p>No text elements added yet. Click "Add Text Element" to add one.</p>');
                return;
            }
            
            // Create the list of text elements
            this.textElements.forEach((element) => {
                const $item = $('<div class="text-element-item">');
                $item.html(`
                    <div class="text-element-header">
                        <span class="text-element-title">${element.title}</span>
                        <div class="text-element-actions">
                            <button type="button" class="edit-text-element button-secondary" data-index="${element.index}">Edit</button>
                            <button type="button" class="delete-text-element button-secondary" data-index="${element.index}">Delete</button>
                        </div>
                    </div>
                    <div class="text-element-preview">
                        <div style="font-size: ${element.font_size}px; color: ${element.color}; text-align: ${element.align}; font-weight: ${element.weight}; background-color: ${element.bg_color}; padding: ${element.padding}px;">
                            ${element.content}
                        </div>
                        <div class="text-element-position">Position: ${this.getPositionLabel(element.position)}</div>
                    </div>
                `);
                $container.append($item);
            });
        },
        
        // Get a readable label for the position
        getPositionLabel: function(position) {
            const positions = {
                'above_calculator': 'Above Calculator',
                'below_title': 'Below Title',
                'above_fields': 'Above Fields',
                'below_fields': 'Below Fields',
                'above_formulas': 'Above Formulas',
                'between_formulas': 'Between Formulas',
                'below_formulas': 'Below Formulas',
                'custom': 'Custom Position'
            };
            return positions[position] || position;
        },
        
        // Delete a text element
        deleteTextElement: function(index) {
            if (!confirm('Are you sure you want to delete this text element?')) {
                return;
            }
            
            this.textElements = this.textElements.filter(el => el.index !== index);
            this.updateTextElementsList();
            this.updatePreview();
        },
        
        // Edit a text element - opens the edit modal
        editTextElement: function(index) {
            const element = this.textElements.find(el => el.index === index);
            if (!element) {
                console.error('Text element not found with index:', index);
                return;
            }
            
            // Populate the edit form
            $('#text_element_modal_title').text('Edit Text Element');
            $('#text_element_index').val(element.index);
            $('#text_element_title').val(element.title || '');
            $('#text_element_content').val(element.content || '');
            $('#text_element_font_size').val(element.font_size || 16);
            $('#text_element_color').val(element.color || '#333333');
            $('#text_element_align').val(element.align || 'left');
            $('#text_element_weight').val(element.weight || 'normal');
            $('#text_element_position').val(element.position || 'above_calculator');
            $('#text_element_bg_color').val(element.bg_color || 'transparent');
            $('#text_element_padding').val(element.padding || 10);
            $('#text_element_border').val(element.border || 'none');
            $('#text_element_border_color').val(element.border_color || '#dddddd');
            $('#text_element_border_width').val(element.border_width || 1);
            $('#text_element_border_radius').val(element.border_radius || 0);
            $('#text_element_border_position').val(element.border_position || 'all');
            
            // Set box shadow values if available
            $('#text_element_box_shadow').prop('checked', element.box_shadow === 'yes');
            $('#text_element_box_shadow_horizontal').val(element.box_shadow_horizontal || 0);
            $('#text_element_box_shadow_vertical').val(element.box_shadow_vertical || 2);
            $('#text_element_box_shadow_blur').val(element.box_shadow_blur || 5);
            $('#text_element_box_shadow_spread').val(element.box_shadow_spread || 0);
            $('#text_element_box_shadow_color').val(element.box_shadow_color || 'rgba(0,0,0,0.1)');
            
            // Set custom position values if available
            if (element.custom_position) {
                $('#text_element_top').val(element.custom_position.top || 0);
                $('#text_element_left').val(element.custom_position.left || 0);
            }
            
            // Initialize color pickers
            if ($.fn.wpColorPicker) {
                $('#text_element_color, #text_element_bg_color, #text_element_border_color, #text_element_box_shadow_color').wpColorPicker();
            }
            
            // Toggle custom position fields based on position
            this.toggleCustomPositionFields();
            
            // Show/hide border position field based on border style
            if (element.border === 'none') {
                $('.text-element-border-position-field').hide();
            } else {
                $('.text-element-border-position-field').show();
            }
            
            // Show/hide box shadow settings based on toggle
            if (element.box_shadow === 'yes') {
                $('.text-element-box-shadow-settings').show();
            } else {
                $('.text-element-box-shadow-settings').hide();
            }
            
            // Show the modal
            $('#text_element_modal').show();
        },

        // Toggle custom position fields based on position
        toggleCustomPositionFields: function() {
            const position = $('#text_element_position').val();
            
            if (position === 'custom') {
                $('.custom-position-field').slideDown(200);
            } else {
                $('.custom-position-field').slideUp(200);
            }
            
            console.log('Position changed to: ' + position + ', toggled custom position fields');
        },
        
        // Get all template data from form fields
        getTemplateData: function() {
            // Create template data object
            const templateData = {
                // Basic template info
                template_name: $('#template_name').val(),
                template_description: $('#template_description').val(),
                
                // Layout settings
                layout_style: $('#layout_style').val() || 'stacked',
                
                // Colors and styling
                main_bg_color: $('#main_bg_color').val() || '#ffffff',
                header_bg_color: $('#header_bg_color').val() || '#1e3c5c',
                title_text_color: $('#title_text_color').val() || '#ffffff',
                title_font_size: parseInt($('#title_font_size').val()) || 24,
                
                // Fields styling
                fields_container_bg_color: $('#fields_container_bg_color').val() || '#f5f5f5',
                field_label_color: $('#field_label_color').val() || '#333333',
                field_label_font_size: parseInt($('#field_label_font_size').val()) || 14,
                field_input_text_color: $('#field_input_text_color').val() || '#333333',
                field_input_font_size: parseInt($('#field_input_font_size').val()) || 14,
                field_width: $('#field_width').val() || 'full',
                field_inline_display: $('#field_inline_display').is(':checked'),
                selected_fields_container_bg_color: $('#selected_fields_container_bg_color').val() || '#f5f5f5',
                selected_field_label_color: $('#selected_field_label_color').val() || '#f5f5f5',
                
                // Formula styling
                formula_container_bg_color: $('#formula_container_bg_color').val() || '#f5f5f5',
                formula_label_color: $('#formula_label_color').val() || '#333333',
                formula_result_color: $('#formula_result_color').val() || '#333333',
                summary_bg_color: $('#summary_bg_color').val() || '#1e3c5c',
                summary_text_color: $('#summary_text_color').val() || '#ffffff',
                
                // Button styling
                button_bg_color: $('#button_bg_color').val() || '#1e3c5c',
                button_text_color: $('#button_text_color').val() || '#ffffff',
                
                // Font settings
                font_family: $('#font_family').val() || 'Arial, sans-serif',
                
                // Container settings
                container_width: $('#container_width').val() || 'full',
                custom_width: parseInt($('#custom_width').val()) || 800,
                
                // Main Box shadow settings
                box_shadow_enable: $('#box_shadow_enable').is(':checked') ? 'yes' : 'no',
                box_shadow_horizontal: parseInt($('#box_shadow_horizontal').val()) || 0,
                box_shadow_vertical: parseInt($('#box_shadow_vertical').val()) || 2,
                box_shadow_blur: parseInt($('#box_shadow_blur').val()) || 5,
                box_shadow_spread: parseInt($('#box_shadow_spread').val()) || 0,
                box_shadow_color: $('#box_shadow_color').val() || 'rgba(0,0,0,0.1)',
                box_corner_radius: parseInt($('#box_corner_radius').val()) || 4,
                
                // Fields Container Box Shadow
                fields_box_shadow_enable: $('#fields_box_shadow_enable').is(':checked') ? 'yes' : 'no',
                fields_box_shadow_horizontal: parseInt($('#fields_box_shadow_horizontal').val()) || 0,
                fields_box_shadow_vertical: parseInt($('#fields_box_shadow_vertical').val()) || 2,
                fields_box_shadow_blur: parseInt($('#fields_box_shadow_blur').val()) || 5,
                fields_box_shadow_spread: parseInt($('#fields_box_shadow_spread').val()) || 0,
                fields_box_shadow_color: $('#fields_box_shadow_color').val() || 'rgba(0,0,0,0.1)',
                
                // Formula Container Box Shadow
                formula_box_shadow_enable: $('#formula_box_shadow_enable').is(':checked') ? 'yes' : 'no',
                formula_box_shadow_horizontal: parseInt($('#formula_box_shadow_horizontal').val()) || 0,
                formula_box_shadow_vertical: parseInt($('#formula_box_shadow_vertical').val()) || 2,
                formula_box_shadow_blur: parseInt($('#formula_box_shadow_blur').val()) || 5,
                formula_box_shadow_spread: parseInt($('#formula_box_shadow_spread').val()) || 0,
                formula_box_shadow_color: $('#formula_box_shadow_color').val() || 'rgba(0,0,0,0.1)',
                
                // Border settings
                border_enable: $('#border_enable').is(':checked') ? 'yes' : 'no',
                border_color: $('#border_color').val() || '#dddddd',
                border_width: parseInt($('#border_width').val()) || 1,
                border_style: $('#border_style').val() || 'solid',
                
                // Text elements
                text_elements: this.textElements || [],
                
                // Formula settings - create a map of formula settings by ID
                formula_settings: {}
            };
            
            // Add formula settings if formulas exist
            if (this.calculatorData && this.calculatorData.formulas) {
                this.calculatorData.formulas.forEach(function(formula) {
                    if (formula && formula.id) {
                        templateData.formula_settings[formula.id] = {
                            hidden: formula.hidden || false,
                            styles: formula.styles || {}
                        };
                    }
                });
            }
            
            return templateData;
        }
    };

    // Initialize the template editor when document is ready
    $(document).ready(function() {
        // Initialize the template editor
        window.TemplateEditor.init();
        
        console.log('Template Editor initialized and exposed to window scope');
    });

    // Event handler for saving the template
    $(document).on('click', '#save_template_btn', function(e) {
        e.preventDefault();
        
        // Check if template name is provided
        if (!$('#template_name').val()) {
            alert(rgccTemplateEditorData.i18n.emptyName);
            return;
        }
        
        // Check if calculator is selected
        const calculatorId = $('#calculator_id').length ? $('#calculator_id').val() : $('#calculator_selector').val();
        if (!calculatorId) {
            alert(rgccTemplateEditorData.i18n.selectCalculator);
            return;
        }
        
        console.log('Saving template...');
        console.log('Formula visibility status before save:');
        
        // Log the current formula visibility status
        if (window.TemplateEditor.calculatorData && window.TemplateEditor.calculatorData.formulas) {
            window.TemplateEditor.calculatorData.formulas.forEach(function(formula) {
                if (formula && formula.id) {
                    console.log(`Formula ${formula.id} (${formula.name}): ${formula.hidden ? 'Hidden' : 'Visible'}`);
                }
            });
        }
        
        // Get template data
        const templateData = window.TemplateEditor.getTemplateData();
        
        // Verify formula settings
        if (templateData.formula_settings) {
            console.log('Formula settings to be saved:', templateData.formula_settings);
        } else {
            console.warn('No formula settings found in template data');
        }
        
        // Show loading overlay
        $('.rgcc-ajax-overlay').fadeIn();
        
        // Send AJAX request to save template
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'rgcc_save_custom_template',
                nonce: rgccTemplateEditorData.nonce,
                template_data: JSON.stringify(templateData)
            },
            success: function(response) {
                $('.rgcc-ajax-overlay').fadeOut();
                
                if (response.success) {
                    // Show success message
                    alert(response.data.message);
                    
                    // Redirect to templates page
                    window.location.href = response.data.redirect_url;
                } else {
                    // Show error message
                    alert(response.data.message || rgccTemplateEditorData.i18n.saveError);
                }
            },
            error: function(xhr, status, error) {
                $('.rgcc-ajax-overlay').fadeOut();
                console.error('AJAX error:', error);
                console.error('Status:', status);
                console.error('Response:', xhr.responseText);
                alert(rgccTemplateEditorData.i18n.saveError);
            }
        });
    });
    
    // Independent check for the add_text_element button
    $(document).ready(function() {
        console.log('DOM Ready: Checking for add_text_element button:', $('#add_text_element').length ? 'FOUND' : 'NOT FOUND');
        console.log('Is TemplateEditor available globally?', window.TemplateEditor ? 'YES' : 'NO');
        console.log('Is openTextElementModal function available?', window.TemplateEditor && typeof window.TemplateEditor.openTextElementModal === 'function' ? 'YES' : 'NO');
        
        // Try to attach a direct click handler as a fallback
        $('#add_text_element').on('click', function(e) {
            console.log('Direct click handler triggered for add_text_element');
            e.preventDefault();
            if (window.TemplateEditor && typeof window.TemplateEditor.openTextElementModal === 'function') {
                window.TemplateEditor.openTextElementModal();
            } else {
                console.error('TemplateEditor.openTextElementModal is not available');
                // Try to fix the issue by fetching the latest definition
                tryToFixTemplateEditor();
            }
        });
        
        function tryToFixTemplateEditor() {
            console.log('Attempting to fix TemplateEditor access...');
            if (typeof window.TemplateEditor === 'undefined') {
                alert('Error: TemplateEditor object is not available. Please refresh the page and try again.');
                return;
            }
            
            // Check if the functions exist on the object but just aren't accessible
            console.dir(window.TemplateEditor);
            
            // Try redefining the openTextElementModal function if it exists in the prototype
            if (window.TemplateEditor && !window.TemplateEditor.openTextElementModal) {
                alert('The Text Element modal functionality is not properly initialized. Please refresh the page and try again.');
            } else {
                // If the function exists but something else is wrong
                alert('Error: The text element modal function cannot be called. Please refresh the page and try again.');
            }
        }
        
        // Force a check after a short delay to make sure the element is properly loaded
        setTimeout(function() {
            console.log('Delayed check: add_text_element button:', $('#add_text_element').length ? 'FOUND' : 'NOT FOUND');
            console.log('Is TemplateEditor still available globally?', window.TemplateEditor ? 'YES' : 'NO');
            
            // Add a click handler to the document body for debugging
            $(document.body).on('click', function(e) {
                console.log('Document body clicked, target:', e.target.id, e.target.className);
            });
            
            // Try another approach - add a click handler to the closest stable parent
            $('.rgcc-tab-content').on('click', '#add_text_element', function(e) {
                console.log('Parent delegation click handler triggered for add_text_element');
                e.preventDefault();
                if (window.TemplateEditor && typeof window.TemplateEditor.openTextElementModal === 'function') {
                    window.TemplateEditor.openTextElementModal();
                } else {
                    console.error('TemplateEditor.openTextElementModal is still not available');
                    tryToFixTemplateEditor();
                }
            });
        }, 1000);
    });
})(jQuery); 
