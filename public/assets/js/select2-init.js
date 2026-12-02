/**
 * Select2 Initialization for ICT-IOMS
 * Automatically enhances select elements with search functionality
 */

(function() {
    'use strict';

    // Track initialized elements to prevent re-initialization
    const initializedElements = new WeakSet();
    let initTimeout = null;

    // Wait for jQuery to be available
    function waitForJQuery(callback, attempts = 0) {
        if (typeof jQuery !== 'undefined' && typeof jQuery.fn.select2 !== 'undefined') {
            callback();
            return;
        }

        if (attempts >= 80) {
            console.warn('Select2 is unavailable; native select controls will remain enabled.');
            return;
        }

        setTimeout(function() { waitForJQuery(callback, attempts + 1); }, 50);
    }

    // Default Select2 configuration
    const defaultConfig = {
        theme: 'default',
        width: '100%',
        placeholder: 'Select an option...',
        allowClear: true,
        minimumResultsForSearch: 1 // Always show search
    };

    // Completely clean up Select2 artifacts
    function completeCleanup($element) {
        const element = $element[0];
        
        // First, properly destroy Select2 if it exists
        try {
            if ($element.hasClass('select2-hidden-accessible')) {
                // Check if select2 instance exists
                const data = $element.data('select2');
                if (data && typeof data.destroy === 'function') {
                    $element.select2('destroy');
                }
            }
        } catch (e) {
            // Ignore errors during destroy
        }
        
        // Store the container ID before removing data
        const containerId = $element.attr('data-select2-id');
        
        // Remove Select2 data
        try {
            $element.removeData('select2');
            // Set to null so jQuery's .data() does not fall back to the
            // data-select2 HTML attribute on the next read. Select2's GetData
            // treats any non-null value (including an empty string from the
            // attribute) as an existing instance and calls .destroy() on it,
            // which throws "destroy is not a function" on a string.
            $element.data('select2', null);
        } catch (e) {}
        
        // Remove attributes
        $element.removeClass('select2-hidden-accessible');
        $element.removeAttr('data-select2-id');
        $element.removeAttr('aria-hidden');
        $element.removeAttr('tabindex');
        
        // Find and remove the Select2 container by ID
        if (containerId) {
            $(`[data-select2-id="${containerId}"]`).not(element).remove();
        }
        
        // Remove any sibling .select2-container
        $element.siblings('.select2-container').remove();
        
        // Also check parent for containers
        $element.parent().find('.select2-container').each(function() {
            const $container = $(this);
            // Only remove if it references our select
            if ($container.prev('select')[0] === element || 
                $container.next('select')[0] === element) {
                $container.remove();
            }
        });
    }

    // Initialize a single select element
    function initializeSelect($select, config) {
        const element = $select[0];
        
        // Skip if already properly initialized
        if (initializedElements.has(element)) {
            return;
        }

        // Skip if Select2 is already properly initialized on this element
        try {
            if ($select.hasClass('select2-hidden-accessible')) {
                const existingData = $select.data('select2');
                if (existingData && typeof existingData.destroy === 'function') {
                    initializedElements.add(element);
                    return;
                }
            }
        } catch (e) {}

        // Complete cleanup before initialization
        completeCleanup($select);

        try {
            // Initialize Select2
            $select.select2(config);
            
            // Mark as initialized
            initializedElements.add(element);
            
            // Force hide the original select to prevent duplication
            $select.hide();
            
            // Ensure the Select2 container is properly positioned
            const $container = $select.next('.select2-container');
            if ($container.length) {
                $container.css({
                    'display': 'inline-block',
                    'width': '100%',
                    'position': 'relative'
                });
            }
        } catch (error) {
            console.error('Select2 init error:', error, element);
            // Try one more time with complete cleanup
            try {
                completeCleanup($select);
                setTimeout(function() {
                    try {
                        // Force cleanup once more right before retrying
                        completeCleanup($select);
                        $select.select2(config);
                        initializedElements.add(element);
                        $select.hide();
                    } catch (retryError) {
                        console.error('Select2 retry failed:', retryError, element);
                    }
                }, 100);
            } catch (cleanupError) {
                console.error('Cleanup failed:', cleanupError);
            }
        }
    }

    // Initialize Select2 on page load
    function initSelect2() {
        if (typeof jQuery === 'undefined' || typeof jQuery.fn.select2 === 'undefined') {
            console.warn('Select2: jQuery or Select2 not loaded yet');
            return;
        }

        // Clear the initialization timeout
        if (initTimeout) {
            clearTimeout(initTimeout);
            initTimeout = null;
        }

        // Initialize all select elements with data-select2 attribute
        // Skip selects inside closed dialogs — they are initialized when the dialog opens
        document.querySelectorAll('select[data-select2]').forEach(select => {
            const $select = $(select);
            const $dialog = $select.closest('dialog, .modal');
            if ($dialog.length && !$dialog[0].open) {
                return;
            }

            const customConfig = {
                ...defaultConfig,
                placeholder: select.getAttribute('data-placeholder') || select.options[0]?.text || defaultConfig.placeholder,
                allowClear: select.getAttribute('data-allow-clear') !== 'false',
                minimumResultsForSearch: 1
            };

            // Don't set dropdownParent for filter bar selects - let them append to body
            if ($dialog.length && !$select.closest('.filter-bar').length) {
                customConfig.dropdownParent = $dialog;
            }

            initializeSelect($select, customConfig);
        });

        // Auto-initialize filter bar selects
        document.querySelectorAll('.filter-bar select').forEach(select => {
            const $select = $(select);
            const config = {
                theme: 'default',
                width: '100%',
                minimumResultsForSearch: 1,
                placeholder: select.options[0]?.text || 'Select...',
                allowClear: true,
                dropdownAutoWidth: false,
                // Let dropdown append to body for better positioning
                dropdownParent: $(document.body)
            };
            initializeSelect($select, config);
        });

        // Workspace filters
        document.querySelectorAll('.workspace-filters select').forEach(select => {
            // Respect data-no-select2 so native filter selects keep their intended styling
            if (select.getAttribute('data-no-select2')) {
                return;
            }
            const $select = $(select);
            const config = {
                theme: 'default',
                width: '100%',
                minimumResultsForSearch: 1,
                placeholder: select.options[0]?.text || 'Select...',
                allowClear: true
            };
            initializeSelect($select, config);
        });
    }

    // Debounced init function to prevent rapid re-initialization
    function debouncedInit(delay) {
        if (initTimeout) {
            clearTimeout(initTimeout);
        }
        initTimeout = setTimeout(initSelect2, delay || 100);
    }

    // Initialize when everything is ready
    function initialize() {
        waitForJQuery(function() {
            // Dialog lifecycle management: init Select2 when dialog opens, destroy when closed
            document.querySelectorAll('dialog.modal').forEach(dialog => {
                dialog.addEventListener('toggle', function(e) {
                    const $dialog = $(this);

                    if (e.newState === 'open') {
                        // Dialog opened — initialize Select2 on selects within
                        $dialog.find('select[data-select2]').each(function() {
                            const $select = $(this);
                            if (initializedElements.has(this)) {
                                return;
                            }

                            const config = {
                                ...defaultConfig,
                                placeholder: this.getAttribute('data-placeholder') || this.options[0]?.text || defaultConfig.placeholder,
                                allowClear: this.getAttribute('data-allow-clear') !== 'false',
                                minimumResultsForSearch: 1,
                                dropdownParent: $dialog
                            };
                            initializeSelect($select, config);
                        });
                    } else if (e.newState === 'closed') {
                        // Dialog closed — destroy Select2 instances within to prevent stale state
                        $dialog.find('select.select2-hidden-accessible').each(function() {
                            completeCleanup($(this));
                            initializedElements.delete(this);
                        });
                    }
                });
            });

            // Run immediately if DOM is ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initSelect2);
            } else {
                // DOM already loaded, init immediately
                initSelect2();
            }
        });
    }

    // Start initialization (only once)
    initialize();

    // Re-initialize when modals open (for dynamic content)
    document.addEventListener('click', function(e) {
        const modalTrigger = e.target.closest('[data-modal-open]');
        if (modalTrigger) {
            debouncedInit(150);
        }
    });

    // Expose function globally for manual initialization
    window.initICTSelect2 = function() {
        console.log('Manual Select2 initialization triggered');
        debouncedInit(0);
    };

    // Also expose a reset function
    window.resetICTSelect2 = function() {
        console.log('Resetting all Select2 instances');
        initializedElements.clear();
        
        // Clean up all select2 instances
        $('select').each(function() {
            completeCleanup($(this));
        });
        
        initSelect2();
    };

    // MutationObserver to handle dynamically added selects
    const observer = new MutationObserver(function(mutations) {
        let shouldInit = false;
        
        mutations.forEach(function(mutation) {
            mutation.addedNodes.forEach(function(node) {
                if (node.nodeType === 1) { // Element node
                    if (node.tagName === 'SELECT' || node.querySelector('select')) {
                        shouldInit = true;
                    }
                }
            });
        });

        if (shouldInit) {
            debouncedInit(100);
        }
    });

    // Start observing after jQuery is ready
    waitForJQuery(function() {
        if (document.body) {
            observer.observe(document.body, {
                childList: true,
                subtree: true
            });
        }
    });
})();
