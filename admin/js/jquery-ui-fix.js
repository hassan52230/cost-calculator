/**
 * jQuery UI Fix
 * 
 * This script checks if jQuery UI is properly loaded and loads it if necessary
 * It also provides fallback functions for droppable and draggable functionality
 */
(function($) {
    'use strict';

    console.log('jQuery UI Fix: Starting to check jQuery UI status...');
    
    // Check if jQuery UI is loaded
    function checkJQueryUI() {
        console.log('jQuery UI status check:');
        console.log('- jQuery version:', $.fn.jquery);
        
        // Check for UI core
        var hasUICore = typeof $.ui !== 'undefined';
        console.log('- jQuery UI Core:', hasUICore ? 'Loaded' : 'Not loaded');
        
        // Check for draggable
        var hasDraggable = hasUICore && typeof $.fn.draggable === 'function';
        console.log('- jQuery UI Draggable:', hasDraggable ? 'Loaded' : 'Not loaded');
        
        // Check for droppable
        var hasDroppable = hasUICore && typeof $.fn.droppable === 'function';
        console.log('- jQuery UI Droppable:', hasDroppable ? 'Loaded' : 'Not loaded');
        
        // Check for CSS (more difficult, but we can check if a test element has jQuery UI styles)
        var hasCSS = false;
        var $testEl = $('<div class="ui-draggable ui-draggable-handle" style="position:absolute;left:-9999px;top:-9999px;"></div>').appendTo('body');
        var computedStyles = window.getComputedStyle($testEl[0]);
        hasCSS = computedStyles.cursor === 'move' || computedStyles.cursor === 'grab';
        $testEl.remove();
        console.log('- jQuery UI CSS:', hasCSS ? 'Loaded' : 'Not detected');
        
        return {
            core: hasUICore,
            draggable: hasDraggable,
            droppable: hasDroppable,
            css: hasCSS
        };
    }
    
    // Attempt to load jQuery UI if not present
    function loadJQueryUI(callback) {
        console.log('Attempting to load jQuery UI dynamically...');
        
        // Array of jQuery UI components needed
        var components = [
            'core',
            'widget',
            'mouse',
            'draggable',
            'droppable',
            'sortable'
        ];
        
        var componentsToLoad = components.length;
        var componentsLoaded = 0;
        
        // Check if styling needs to be loaded too
        var uiStatus = checkJQueryUI();
        if (!uiStatus.css) {
            console.log('Loading jQuery UI CSS...');
            loadCSS('//code.jquery.com/ui/1.13.2/themes/smoothness/jquery-ui.css');
            
            // Also load our custom styles
            var pluginUrl = window.location.pathname.indexOf('/wp-admin') > -1 
                ? window.location.pathname.substring(0, window.location.pathname.indexOf('/wp-admin'))
                : '';
                
            loadCSS(pluginUrl + '/wp-content/plugins/cost-calculator/admin/css/jquery-ui-custom.css');
        }
        
        // Function to load CSS
        function loadCSS(url) {
            var link = document.createElement('link');
            link.rel = 'stylesheet';
            link.type = 'text/css';
            link.href = url;
            document.head.appendChild(link);
            console.log('- Loaded CSS:', url);
        }
        
        // Function to check if all components are loaded
        function checkAllLoaded() {
            componentsLoaded++;
            if (componentsLoaded === componentsToLoad) {
                console.log('All jQuery UI components loaded successfully');
                if (typeof callback === 'function') {
                    callback();
                }
            }
        }
        
        // Load each component
        components.forEach(function(component) {
            // Create script element
            var script = document.createElement('script');
            script.type = 'text/javascript';
            
            // Set the source to WordPress's included jQuery UI components
            script.src = '/wp-includes/js/jquery/ui/'+component+'.min.js';
            
            // Handle the load event
            script.onload = function() {
                console.log('- Loaded jQuery UI ' + component);
                checkAllLoaded();
            };
            
            // Handle errors
            script.onerror = function() {
                console.error('Failed to load jQuery UI ' + component);
                checkAllLoaded();
            };
            
            // Append to the head
            document.head.appendChild(script);
        });
    }
    
    // Initialize function to fix jQuery UI issues
    function initialize() {
        // First check the status
        var uiStatus = checkJQueryUI();
        
        // If any component is missing, try to load it
        if (!uiStatus.core || !uiStatus.draggable || !uiStatus.droppable || !uiStatus.css) {
            console.log('Some jQuery UI components are missing. Attempting to fix...');
            
            loadJQueryUI(function() {
                // After loading, check status again
                var newStatus = checkJQueryUI();
                
                if (!newStatus.core || !newStatus.draggable || !newStatus.droppable) {
                    console.warn('Still missing some jQuery UI components after loading attempt.');
                    provideFallbacks();
                } else {
                    console.log('jQuery UI fix successful!');
                    // Re-initialize any components that rely on jQuery UI
                    reinitializeComponents();
                }
            });
        } else {
            console.log('jQuery UI is fully loaded. No fixes needed.');
        }
    }
    
    // Provide fallbacks for critical jQuery UI functions
    function provideFallbacks() {
        console.log('Providing fallbacks for missing jQuery UI functionality...');
        
        // Simple fallback for draggable if it's missing
        if (typeof $.fn.draggable !== 'function') {
            $.fn.draggable = function(options) {
                console.warn('Using fallback draggable implementation');
                return this.each(function() {
                    $(this).addClass('ui-draggable');
                    $(this).on('mousedown', function(e) {
                        console.log('Fallback draggable: mousedown event captured');
                        // Add dragging class
                        $(this).addClass('ui-draggable-dragging');
                        
                        // Call start callback if provided
                        if (options && typeof options.start === 'function') {
                            options.start.call(this, e, { helper: $(this) });
                        }
                        
                        // Simple visual feedback
                        $(this).css('opacity', 0.8);
                    });
                    
                    $(this).on('mouseup', function(e) {
                        console.log('Fallback draggable: mouseup event captured');
                        // Remove dragging class
                        $(this).removeClass('ui-draggable-dragging');
                        
                        // Call stop callback if provided
                        if (options && typeof options.stop === 'function') {
                            options.stop.call(this, e, { helper: $(this) });
                        }
                        
                        // Restore original appearance
                        $(this).css('opacity', 1);
                    });
                });
            };
        }
        
        // Simple fallback for droppable if it's missing
        if (typeof $.fn.droppable !== 'function') {
            $.fn.droppable = function(options) {
                console.warn('Using fallback droppable implementation');
                return this.each(function() {
                    $(this).addClass('ui-droppable');
                    
                    // Add a click handler as a very basic fallback
                    $(this).on('click', function(e) {
                        console.log('Fallback droppable: click event captured');
                        
                        // Look for any draggable element that might be active
                        var $dragging = $('.ui-draggable-dragging');
                        if ($dragging.length) {
                            console.log('Fallback droppable: found dragging element');
                            
                            // Call drop callback if provided
                            if (options && typeof options.drop === 'function') {
                                options.drop.call(this, e, { draggable: $dragging[0] });
                            }
                            
                            // Basic visual feedback
                            $(this).addClass('ui-droppable-active').delay(300).removeClass('ui-droppable-active');
                        }
                    });
                });
            };
        }
        
        // Simple fallback for sortable if it's missing
        if (typeof $.fn.sortable !== 'function') {
            $.fn.sortable = function(options) {
                console.warn('Using fallback sortable implementation');
                return this.each(function() {
                    $(this).addClass('ui-sortable');
                    
                    // We can't really implement complex sorting in a fallback,
                    // but we can at least add the visual styles and prevent errors
                    $(this).children().addClass('ui-sortable-handle');
                    
                    // Call create callback if provided
                    if (options && typeof options.create === 'function') {
                        options.create.call(this);
                    }
                });
            };
        }
        
        console.log('Fallbacks provided for missing jQuery UI functionality');
    }
    
    // Reinitialize components that depend on jQuery UI
    function reinitializeComponents() {
        console.log('Reinitializing components that depend on jQuery UI...');
        
        // Trigger custom event that other scripts can listen for
        $(document).trigger('jqueryUIFixed');
        
        // If initializeFormulas function exists, call it
        if (typeof window.initializeFormulas === 'function') {
            console.log('Calling initializeFormulas()...');
            window.initializeFormulas();
        }
        
        // Check for and initialize other components that might depend on jQuery UI
        if (typeof window.initializeFieldDragging === 'function') {
            console.log('Calling initializeFieldDragging()...');
            window.initializeFieldDragging();
        }
        
        // Also try to force refresh the admin UI if there's a jQuery UI issue
        if ($('.rgcc-field-item').length) {
            console.log('Refreshing draggable field items...');
            try {
                $('.rgcc-field-item').draggable({
                    helper: 'clone',
                    appendTo: 'body',
                    zIndex: 1000,
                    revert: 'invalid'
                });
            } catch (e) {
                console.error('Failed to refresh draggable:', e);
            }
        }
    }
    
    // Run on document ready
    $(document).ready(function() {
        console.log('jQuery UI Fix: Document ready');
        setTimeout(initialize, 500); // Short delay to ensure other scripts have had a chance to load
    });
    
    // Also run once more when window is fully loaded
    $(window).on('load', function() {
        console.log('jQuery UI Fix: Window loaded');
        setTimeout(function() {
            var status = checkJQueryUI();
            if (!status.core || !status.draggable || !status.droppable || !status.css) {
                console.log('Still missing jQuery UI components after window load. Trying once more...');
                initialize();
            }
        }, 1000);
    });
    
    // Make functions available globally
    window.jQueryUIFix = {
        check: checkJQueryUI,
        load: loadJQueryUI,
        fix: initialize,
        reinitialize: reinitializeComponents
    };
    
})(jQuery); 