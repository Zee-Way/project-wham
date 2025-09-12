/**
 * ZeeWay Settings JavaScript
 * Handles settings form validation, AJAX saving, and dynamic configuration
 */

(function($) {
    'use strict';

    const ZeeWaySettings = {
        // Configuration
        config: {
            baseUrl: window.ZeeWayConfig ? window.ZeeWayConfig.moduleUrl : this.detectModuleUrl(),
            endpoints: {
                save: 'ajax/save_settings.php',
                test: 'ajax/test_connection.php',
                validate: 'ajax/validate_settings.php'
            }
        },

        // Initialize settings page
        init: function() {
            this.bindEvents();
            this.initializeValidation();
            this.initializeTooltips();
            this.setupFormWatchers();
        },

        // Bind events
        bindEvents: function() {
            // Save settings
            $(document).on('click', '.save-settings-btn', this.saveSettings.bind(this));
            $(document).on('submit', '#zeeway-settings-form', this.handleFormSubmit.bind(this));
            
            // Test connection
            $(document).on('click', '.test-connection-btn', this.testConnection.bind(this));
            
            // Reset to defaults
            $(document).on('click', '.reset-defaults-btn', this.resetToDefaults.bind(this));
            
            // Tab switching
            $(document).on('click', '.nav-tabs a', this.handleTabSwitch.bind(this));
            
            // Dynamic field toggles
            $(document).on('change', '.toggle-field', this.handleFieldToggle.bind(this));
            
            // Validation frequency change
            $(document).on('change', 'select[name="validation_frequency"]', this.updateValidationSchedule.bind(this));
            
            // API endpoint changes
            $(document).on('blur', 'input[name="api_endpoint"]', this.validateApiEndpoint.bind(this));
        },

        // Handle form submission
        handleFormSubmit: function(e) {
            e.preventDefault();
            this.saveSettings();
        },

        // Save settings
        saveSettings: function() {
            const $form = $('#zeeway-settings-form');
            const $button = $('.save-settings-btn');
            
            // Validate form first
            if (!this.validateForm($form)) {
                this.showNotification('Please correct the validation errors before saving', 'error');
                return;
            }

            this.setButtonLoading($button, true);
            
            const formData = new FormData($form[0]);
            
            $.ajax({
                url: this.config.baseUrl + this.config.endpoints.save,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                timeout: 15000,
                dataType: 'json',
                success: (response) => {
                    if (response.success) {
                        this.showNotification('Settings saved successfully', 'success');
                        this.markFormClean();
                        
                        // Update any dependent UI elements
                        this.updateDependentFields(response.data);
                    } else {
                        this.showNotification(response.message || 'Failed to save settings', 'error');
                        if (response.errors) {
                            this.displayValidationErrors(response.errors);
                        }
                    }
                },
                error: (xhr, status, error) => {
                    this.showNotification('Error saving settings: ' + error, 'error');
                },
                complete: () => {
                    this.setButtonLoading($button, false);
                }
            });
        },

        // Test connection
        testConnection: function(e) {
            e.preventDefault();
            const $button = $(e.currentTarget);
            
            // Get connection settings
            const settings = {
                api_endpoint: $('input[name="api_endpoint"]').val(),
                api_key: $('input[name="api_key"]').val(),
                timeout: $('input[name="request_timeout"]').val()
            };

            if (!settings.api_endpoint || !settings.api_key) {
                this.showNotification('Please enter API endpoint and key before testing', 'warning');
                return;
            }

            this.setButtonLoading($button, true);
            
            $.ajax({
                url: this.config.baseUrl + this.config.endpoints.test,
                method: 'POST',
                data: settings,
                timeout: 30000,
                dataType: 'json',
                success: (response) => {
                    if (response.success) {
                        this.showNotification('Connection test successful', 'success');
                        this.updateConnectionStatus(true, response.data);
                    } else {
                        this.showNotification('Connection test failed: ' + (response.message || 'Unknown error'), 'error');
                        this.updateConnectionStatus(false, response.data);
                    }
                },
                error: (xhr, status, error) => {
                    this.showNotification('Connection test error: ' + error, 'error');
                    this.updateConnectionStatus(false, null);
                },
                complete: () => {
                    this.setButtonLoading($button, false);
                }
            });
        },

        // Reset to defaults
        resetToDefaults: function(e) {
            e.preventDefault();
            
            if (!confirm('Are you sure you want to reset all settings to defaults? This action cannot be undone.')) {
                return;
            }

            const $button = $(e.currentTarget);
            this.setButtonLoading($button, true);
            
            // Reset form fields to default values
            this.resetFormToDefaults();
            this.markFormDirty();
            
            setTimeout(() => {
                this.setButtonLoading($button, false);
                this.showNotification('Settings reset to defaults. Click Save to apply changes.', 'info');
            }, 1000);
        },

        // Handle tab switching
        handleTabSwitch: function(e) {
            e.preventDefault();
            const $tab = $(e.currentTarget);
            const targetId = $tab.attr('href');
            
            // Update active tab
            $('.nav-tabs a').removeClass('active');
            $tab.addClass('active');
            
            // Show target content
            $('.tab-pane').removeClass('active show');
            $(targetId).addClass('active show');
            
            // Trigger tab-specific initialization
            this.initializeTabContent(targetId);
        },

        // Handle field toggles
        handleFieldToggle: function(e) {
            const $field = $(e.currentTarget);
            const target = $field.data('toggle-target');
            const $target = $(target);
            
            if ($field.is(':checked') || $field.val()) {
                $target.show();
            } else {
                $target.hide();
            }
        },

        // Update validation schedule display
        updateValidationSchedule: function(e) {
            const frequency = $(e.currentTarget).val();
            const $schedule = $('.validation-schedule-display');
            
            let scheduleText = '';
            switch (frequency) {
                case '5':
                    scheduleText = 'Every 5 minutes';
                    break;
                case '15':
                    scheduleText = 'Every 15 minutes';
                    break;
                case '30':
                    scheduleText = 'Every 30 minutes';
                    break;
                case '60':
                    scheduleText = 'Every hour';
                    break;
                case '720':
                    scheduleText = 'Every 12 hours';
                    break;
                case '1440':
                    scheduleText = 'Daily';
                    break;
                default:
                    scheduleText = 'Custom interval';
            }
            
            $schedule.text(scheduleText);
        },

        // Validate API endpoint
        validateApiEndpoint: function(e) {
            const $field = $(e.currentTarget);
            const endpoint = $field.val();
            
            if (!endpoint) {
                return;
            }

            // Basic URL validation
            try {
                new URL(endpoint);
                this.clearFieldError($field);
            } catch (error) {
                this.setFieldError($field, 'Please enter a valid URL');
            }
        },

        // Initialize form validation
        initializeValidation: function() {
            // Add validation rules here
            const rules = {
                'api_endpoint': {
                    required: true,
                    url: true
                },
                'api_key': {
                    required: true,
                    minlength: 10
                },
                'request_timeout': {
                    required: true,
                    min: 5,
                    max: 300
                },
                'cache_ttl': {
                    required: true,
                    min: 60,
                    max: 86400
                }
            };

            // Apply validation rules
            this.applyValidationRules(rules);
        },

        // Apply validation rules
        applyValidationRules: function(rules) {
            Object.keys(rules).forEach(fieldName => {
                const $field = $(`[name="${fieldName}"]`);
                const fieldRules = rules[fieldName];
                
                $field.on('blur change', () => {
                    this.validateField($field, fieldRules);
                });
            });
        },

        // Validate individual field
        validateField: function($field, rules) {
            const value = $field.val();
            const errors = [];

            if (rules.required && !value) {
                errors.push('This field is required');
            }

            if (value && rules.url && !this.isValidUrl(value)) {
                errors.push('Please enter a valid URL');
            }

            if (value && rules.minlength && value.length < rules.minlength) {
                errors.push(`Minimum length is ${rules.minlength} characters`);
            }

            if (value && rules.min && parseFloat(value) < rules.min) {
                errors.push(`Minimum value is ${rules.min}`);
            }

            if (value && rules.max && parseFloat(value) > rules.max) {
                errors.push(`Maximum value is ${rules.max}`);
            }

            if (errors.length > 0) {
                this.setFieldError($field, errors[0]);
                return false;
            } else {
                this.clearFieldError($field);
                return true;
            }
        },

        // Validate entire form
        validateForm: function($form) {
            let isValid = true;
            const requiredFields = $form.find('[required]');
            
            requiredFields.each((index, field) => {
                const $field = $(field);
                const rules = { required: true };
                
                // Add additional rules based on field type/name
                if ($field.attr('name') === 'api_endpoint') {
                    rules.url = true;
                }
                
                if (!this.validateField($field, rules)) {
                    isValid = false;
                }
            });

            return isValid;
        },

        // Set field error
        setFieldError: function($field, message) {
            $field.addClass('is-invalid');
            
            let $feedback = $field.siblings('.invalid-feedback');
            if ($feedback.length === 0) {
                $feedback = $('<div class="invalid-feedback"></div>');
                $field.after($feedback);
            }
            
            $feedback.text(message);
        },

        // Clear field error
        clearFieldError: function($field) {
            $field.removeClass('is-invalid');
            $field.siblings('.invalid-feedback').remove();
        },

        // Display validation errors
        displayValidationErrors: function(errors) {
            Object.keys(errors).forEach(fieldName => {
                const $field = $(`[name="${fieldName}"]`);
                if ($field.length) {
                    this.setFieldError($field, errors[fieldName]);
                }
            });
        },

        // Update connection status
        updateConnectionStatus: function(success, data) {
            const $status = $('.connection-status');
            const $indicator = $status.find('.status-indicator');
            const $text = $status.find('.status-text');
            
            if (success) {
                $indicator.removeClass('text-danger text-warning').addClass('text-success');
                $indicator.find('i').removeClass('fa-times fa-exclamation-triangle').addClass('fa-check-circle');
                $text.text('Connection successful');
                
                if (data && data.server_info) {
                    $status.find('.server-info').html(`
                        <small class="text-muted">
                            Server: ${data.server_info.name || 'Unknown'} | 
                            Version: ${data.server_info.version || 'Unknown'}
                        </small>
                    `);
                }
            } else {
                $indicator.removeClass('text-success text-warning').addClass('text-danger');
                $indicator.find('i').removeClass('fa-check-circle fa-exclamation-triangle').addClass('fa-times');
                $text.text('Connection failed');
                $status.find('.server-info').empty();
            }
        },

        // Setup form watchers for unsaved changes
        setupFormWatchers: function() {
            let formOriginalData = $('#zeeway-settings-form').serialize();
            
            $('#zeeway-settings-form').on('change input', () => {
                const currentData = $('#zeeway-settings-form').serialize();
                if (currentData !== formOriginalData) {
                    this.markFormDirty();
                } else {
                    this.markFormClean();
                }
            });

            // Warn about unsaved changes
            $(window).on('beforeunload', () => {
                if (this.hasUnsavedChanges()) {
                    return 'You have unsaved changes. Are you sure you want to leave?';
                }
            });
        },

        // Mark form as dirty
        markFormDirty: function() {
            $('.save-settings-btn').removeClass('btn-secondary').addClass('btn-primary');
            $('.unsaved-changes-indicator').show();
        },

        // Mark form as clean
        markFormClean: function() {
            $('.save-settings-btn').removeClass('btn-primary').addClass('btn-secondary');
            $('.unsaved-changes-indicator').hide();
        },

        // Check for unsaved changes
        hasUnsavedChanges: function() {
            return $('.unsaved-changes-indicator').is(':visible');
        },

        // Reset form to defaults
        resetFormToDefaults: function() {
            const defaults = {
                'api_endpoint': '',
                'api_key': '',
                'request_timeout': '30',
                'validation_frequency': '15',
                'cache_ttl': '300',
                'debug_mode': false,
                'log_level': 'info',
                'enable_notifications': true,
                'notification_email': '',
                'max_retries': '3',
                'retry_delay': '5'
            };

            Object.keys(defaults).forEach(name => {
                const $field = $(`[name="${name}"]`);
                if ($field.is(':checkbox')) {
                    $field.prop('checked', defaults[name]);
                } else {
                    $field.val(defaults[name]);
                }
            });
        },

        // Update dependent fields after save
        updateDependentFields: function(data) {
            // Update any UI elements that depend on saved settings
            if (data.validation_frequency) {
                this.updateValidationSchedule({ currentTarget: $('select[name="validation_frequency"]')[0] });
            }
        },

        // Initialize tab content
        initializeTabContent: function(tabId) {
            switch (tabId) {
                case '#api-settings':
                    // Initialize API-specific content
                    break;
                case '#validation-settings':
                    // Initialize validation-specific content
                    this.updateValidationSchedule({ currentTarget: $('select[name="validation_frequency"]')[0] });
                    break;
                case '#notification-settings':
                    // Initialize notification-specific content
                    break;
                case '#advanced-settings':
                    // Initialize advanced settings
                    break;
            }
        },

        // Initialize tooltips
        initializeTooltips: function() {
            $('[data-toggle="tooltip"]').tooltip();
        },

        // Utility: Validate URL
        isValidUrl: function(string) {
            try {
                new URL(string);
                return true;
            } catch (_) {
                return false;
            }
        },

        // Utility: Set button loading state
        setButtonLoading: function($button, loading) {
            if (loading) {
                $button.prop('disabled', true);
                $button.find('i').removeClass().addClass('fas fa-spinner fa-spin');
                $button.data('original-text', $button.text());
                $button.find('.btn-text').text('Saving...');
            } else {
                $button.prop('disabled', false);
                $button.find('i').removeClass('fa-spinner fa-spin');
                const originalText = $button.data('original-text');
                if (originalText) {
                    $button.find('.btn-text').text(originalText);
                }
                setTimeout(() => {
                    $button.find('i').removeClass().addClass($button.data('icon-class') || 'fas fa-save');
                }, 100);
            }
        },

        // Utility: Show notification
        showNotification: function(message, type = 'info') {
            // Use WHMCS notification system if available
            if (typeof WHMCS !== 'undefined' && WHMCS.utils && WHMCS.utils.showMessage) {
                WHMCS.utils.showMessage(message, type);
                return;
            }

            // Fallback to custom notification
            const alertClass = type === 'success' ? 'alert-success' : 
                              type === 'error' ? 'alert-danger' : 
                              type === 'warning' ? 'alert-warning' : 'alert-info';
            
            const $notification = $(`
                <div class="alert ${alertClass} alert-dismissible fade show zeeway-notification" role="alert">
                    ${message}
                    <button type="button" class="close" data-dismiss="alert">
                        <span>&times;</span>
                    </button>
                </div>
            `);

            $('.main-content').prepend($notification);
            
            setTimeout(() => {
                $notification.fadeOut(() => $notification.remove());
            }, 5000);
        },

        // Detect module URL when ZeeWayConfig is not available
        detectModuleUrl: function() {
            // Extract admin directory from current path
            const pathname = window.location.pathname;
            const adminDirMatch = pathname.match(/\/([^\/]+)\/addonmodules\.php/);
            const adminDir = adminDirMatch ? adminDirMatch[1] : 'admin';
            
            return pathname.replace('/' + adminDir + '/', '/modules/addons/zeeway/');
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        if ($('body').hasClass('zeeway-settings-page')) {
            ZeeWaySettings.init();
        }
    });

    // Export for global access
    window.ZeeWaySettings = ZeeWaySettings;

})(jQuery);
