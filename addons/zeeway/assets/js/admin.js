/**
 * ZeeWay Admin JavaScript Functions
 * Handles interactive functionality for the admin interface
 */

var ZeeWayAdmin = {
    
    // Configuration
    config: {
        apiEndpoint: 'addonmodules.php?module=zeeway&action=ajax',
        loadingClass: 'zeeway-loading',
        fadeSpeed: 300
    },
    
    // Initialize admin interface
    init: function() {
        this.bindEvents();
        this.initializeCharts();
        this.setupTooltips();
        this.setupKeyboardShortcuts();
        this.setupSearch();
        this.setupMobileResponsiveness();
        this.setupRealTimeUpdates();
        this.setupContextualHelp();
        this.autoRefreshHealthChecks();
    },
    
    // Bind event handlers
    bindEvents: function() {
        var self = this;
        
        // Global AJAX error handler
        $(document).ajaxError(function(event, xhr, settings, error) {
            if (xhr.status !== 0) { // Ignore aborted requests
                self.showAlert('AJAX Error: ' + error, 'danger');
            }
        });
        
        // Form validation
        $('form').on('submit', function(e) {
            if (!self.validateForm($(this))) {
                e.preventDefault();
                return false;
            }
        });
        
        // Confirm buttons
        $('[data-confirm]').on('click', function(e) {
            var message = $(this).data('confirm');
            if (!confirm(message)) {
                e.preventDefault();
                return false;
            }
        });
        
        // Auto-save forms
        $('[data-autosave]').on('change', function() {
            self.autoSaveForm($(this).closest('form'));
        });
    },
    
    // Initialize Chart.js charts
    initializeCharts: function() {
        // Health overview chart
        var healthChart = $('#healthOverviewChart');
        if (healthChart.length) {
            this.createHealthChart(healthChart[0]);
        }
        
        // Performance charts
        $('.health-chart').each(function() {
            ZeeWayAdmin.createPerformanceChart(this);
        });
    },
    
    // Setup Bootstrap tooltips
    setupTooltips: function() {
        // Tooltips are initialized at the bottom of the file
        // This method kept for compatibility
    },
    
    // Auto-refresh health checks every 5 minutes
    autoRefreshHealthChecks: function() {
        if ($('.health-check-card').length > 0) {
            setInterval(function() {
                ZeeWayAdmin.refreshHealthStatus();
            }, 300000); // 5 minutes
        }
    },
    
    // AJAX Functions
    ajax: function(method, data, callback, errorCallback) {
        var self = this;
        
        $.ajax({
            url: this.config.apiEndpoint + '&method=' + method,
            type: 'POST',
            data: data || {},
            dataType: 'json',
            beforeSend: function() {
                self.showLoading();
            },
            success: function(response) {
                self.hideLoading();
                if (typeof callback === 'function') {
                    callback(response);
                }
            },
            error: function(xhr, status, error) {
                self.hideLoading();
                if (typeof errorCallback === 'function') {
                    errorCallback(error);
                } else {
                    self.showAlert('Request failed: ' + error, 'danger');
                }
            }
        });
    },
    
    // Health Check Functions
    refreshHealthStatus: function() {
        var self = this;
        
        this.ajax('get_health_status', {}, function(response) {
            if (response.success) {
                self.updateHealthDisplay(response.data);
            }
        });
    },
    
    updateHealthDisplay: function(healthData) {
        $.each(healthData, function(accountId, checks) {
            $.each(checks, function(checkType, result) {
                var elementId = checkType.replace('_', '-') + '-status-' + accountId;
                var element = $('#' + elementId);
                
                if (element.length) {
                    var statusClass = 'status-' + result.status;
                    var labelClass = result.status === 'ok' ? 'success' : 
                                   (result.status === 'warn' ? 'warning' : 'danger');
                    
                    element.removeClass('status-ok status-warn status-fail')
                           .addClass(statusClass);
                    
                    var html = '<span class="label label-' + labelClass + '">' + 
                              result.status.toUpperCase() + '</span><br>';
                    html += '<small>' + (result.latency_ms ? result.latency_ms + 'ms' : '') + 
                           (result.message ? ' - ' + result.message : '') + '</small>';
                    
                    element.html(html).addClass('fadeIn');
                }
            });
        });
    },
    
    runHealthCheck: function(accountId, checkType) {
        var self = this;
        var button = event.target;
        var originalText = button.innerHTML;
        
        button.disabled = true;
        button.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Testing...';
        
        this.ajax('run_health_check', {
            account_id: accountId,
            check_type: checkType
        }, function(response) {
            button.disabled = false;
            button.innerHTML = originalText;
            
            if (response.success) {
                self.refreshHealthStatus();
                self.showAlert('Health check completed', 'success');
            } else {
                self.showAlert('Health check failed: ' + response.error, 'danger');
            }
        });
    },
    
    // Pricing Functions
    fetchPrices: function(accountId) {
        var self = this;
        
        this.ajax('fetch_prices', {
            account_id: accountId
        }, function(response) {
            if (response.success) {
                self.showAlert('Prices fetched successfully', 'success');
                setTimeout(function() {
                    location.reload();
                }, 1500);
            } else {
                self.showAlert('Failed to fetch prices: ' + response.error, 'danger');
            }
        });
    },
    
    simulatePricing: function(ruleId) {
        var self = this;
        this.lastSimulation = { ruleId: ruleId || null, results: [] };

        this.ajax('simulate_pricing', {
            rule_id: ruleId
        }, function(response) {
            if (response && response.success) {
                // Controller may return results under `simulation` or `data`
                var payload = response.simulation || response.data || response.result || {};

                // payload may be an object keyed by rule id -> [items]
                var flat = [];
                if (Array.isArray(payload)) {
                    flat = payload;
                } else {
                    Object.keys(payload).forEach(function(key) {
                        var entries = payload[key] || [];
                        entries.forEach(function(e) {
                            // Normalize shape: if e.simulation exists, merge fields
                            var item = Object.assign({}, e);
                            if (e.simulation) {
                                item.new_price = e.simulation.new_price;
                                item.margin = e.simulation.new_margin || 0;
                                item.within_bounds = e.simulation.within_bounds;
                            }
                            // Ensure old_price present
                            item.old_price = item.old_price || 0;
                            flat.push(item);
                        });
                    });
                }

                self.lastSimulation.results = flat;
                self.showSimulationResults(flat);
            } else {
                self.showAlert('Simulation failed: ' + (response && response.error ? response.error : 'Unknown error'), 'danger');
            }
        });
    },
    
    showSimulationResults: function(results) {
        var modal = $('#simulationModal');
        var container = $('#simulation-results');
        var self = this;
        if (!results || results.length === 0) {
            container.html('<div class="alert alert-info">No price changes would be made.</div>');
            modal.modal('show');
            return;
        }

        // Normalize rows
        var rows = results.map(function(r) {
            var oldPrice = parseFloat(r.old_price || 0) || 0;
            var newPrice = 0;
            if (!isNaN(parseFloat(r.new_price))) newPrice = parseFloat(r.new_price);
            else if (r.simulation && !isNaN(parseFloat(r.simulation.new_price))) newPrice = parseFloat(r.simulation.new_price);
            var margin = parseFloat(r.margin || (r.simulation && r.simulation.new_margin) || 0) || 0;
            var status = r.status || (r.within_bounds === false ? 'skipped' : 'would_update');
            if (r.status === 'updated') status = 'updated';
            return {
                rule_id: r.rule_id || null,
                product_id: r.product_id || null,
                product_name: r.product_name || r.product || ('Product ' + (r.product_id || '')),
                term: r.term || '',
                old_price: oldPrice,
                new_price: newPrice,
                change: newPrice - oldPrice,
                margin: margin,
                status: status
            };
        });

        // Support grouping by rule id
        var grouped = {};
        rows.forEach(function(r) {
            var key = r.rule_id || 'global';
            grouped[key] = grouped[key] || [];
            grouped[key].push(r);
        });

        // Store for pagination/filtering
        this._simulationRows = rows;
        this._simulationGrouped = grouped;
        this._simulationPage = 0;

        // Render first page
        this._renderSimulationTable();
        modal.modal('show');
    },

    _renderSimulationTable: function() {
        var self = this;
        var container = $('#simulation-results');
        var search = $('#simulation-search').val() || '';
        var pageSize = parseInt($('#simulation-page-size').val() || '25', 10);
        var page = this._simulationPage || 0;

        var filtered = this._simulationRows.filter(function(r) {
            if (!search) return true;
            var s = search.toLowerCase();
            return (r.product_name && r.product_name.toLowerCase().indexOf(s) !== -1) || (r.term && r.term.toLowerCase().indexOf(s) !== -1);
        });

        var total = filtered.length;
        var pages = Math.max(1, Math.ceil(total / pageSize));
        if (page >= pages) page = pages - 1;
        if (page < 0) page = 0;
        this._simulationPage = page;

        var start = page * pageSize;
        var slice = filtered.slice(start, start + pageSize);

        var html = '<div class="table-responsive"><table class="table table-condensed table-striped">';
        html += '<thead><tr><th>Product</th><th>Term</th><th>Old</th><th>New</th><th>Change</th><th>Margin</th><th>Status</th></tr></thead><tbody>';
        slice.forEach(function(r) {
            var changeClass = r.change > 0 ? 'text-success' : (r.change < 0 ? 'text-danger' : '');
            html += '<tr>' +
                    '<td>' + self.htmlEscape(r.product_name) + '</td>' +
                    '<td>' + self.htmlEscape(r.term) + '</td>' +
                    '<td>$' + r.old_price.toFixed(2) + '</td>' +
                    '<td>$' + r.new_price.toFixed(2) + '</td>' +
                    '<td class="' + changeClass + '">$' + r.change.toFixed(2) + '</td>' +
                    '<td>' + r.margin.toFixed(2) + '%</td>' +
                    '<td>' + r.status + '</td>' +
                    '</tr>';
        });
        html += '</tbody></table></div>';

        html += '<div class="text-muted small">Showing ' + (start + 1) + ' - ' + (Math.min(start + pageSize, total)) + ' of ' + total + ' items</div>';

        container.html(html);

        // Update pagination UI
        $('#simulation-pagination').text('Page ' + (this._simulationPage + 1) + ' of ' + pages + '');
        $('#simulation-prev').off('click').on('click', function() {
            if (self._simulationPage > 0) { self._simulationPage--; self._renderSimulationTable(); }
        });
        $('#simulation-next').off('click').on('click', function() {
            if (self._simulationPage < pages - 1) { self._simulationPage++; self._renderSimulationTable(); }
        });

        // Wire search, page size and export
        $('#simulation-search').off('keyup').on('keyup', function() { self._simulationPage = 0; self._renderSimulationTable(); });
        $('#simulation-page-size').off('change').on('change', function() { self._simulationPage = 0; self._renderSimulationTable(); });
        $('#simulation-export').off('click').on('click', function() { self._exportSimulationCSV(filtered); });
    },

    _exportSimulationCSV: function(rows) {
        var csv = 'Product,Term,Old,New,Change,Margin,Status\n';
        rows.forEach(function(r) {
            csv += '"' + (r.product_name || '') + '","' + (r.term || '') + '",' + (r.old_price || 0).toFixed(2) + ',' + (r.new_price || 0).toFixed(2) + ',' + (r.change || 0).toFixed(2) + ',' + (r.margin || 0).toFixed(2) + ',' + (r.status || '') + '\n';
        });
        var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'zeeway_pricing_simulation.csv';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    },


    // Render apply results (similar to simulation results)
    showApplyResults: function(results) {
        // Reuse showSimulationResults for now but mark updated statuses
        this.showSimulationResults(results);
    },
    
    applyPricing: function(ruleId) {
        var self = this;
        var proceed = function(dryRun) {
            self.ajax('apply_pricing', {
                rule_id: ruleId,
                dry_run: dryRun ? 1 : 0
            }, function(response) {
                if (response && response.success) {
                    self.showAlert(response.message || 'Pricing changes applied', 'success');
                    setTimeout(function() { location.reload(); }, 1500);
                } else {
                    self.showAlert('Failed to apply pricing: ' + (response && response.error ? response.error : 'Unknown error'), 'danger');
                }
            });
        };

        // Confirm with dry-run option
        var dryRunChecked = $('#dry-run-toggle').is(':checked');
        var prompt = dryRunChecked ? 'Execute dry-run and record simulated audits? (no WHMCS changes will be made)' : 'Apply pricing changes? This will update WHMCS product prices immediately.';
        if (!confirm(prompt)) return;
        proceed(dryRunChecked);
    },
    
    // Secret Management Functions
    revealSecret: function(secretId, reason) {
        var self = this;
        
        this.ajax('reveal_secret', {
            secret_id: secretId,
            reason: reason || ''
        }, function(response) {
            if (response.success) {
                $('#secret-value').text(response.value);
                $('#revealed-secret').show();
                $('#reveal-btn').hide();
                
                // Auto-hide after 30 seconds
                setTimeout(function() {
                    $('#revealModal').modal('hide');
                }, 30000);
            } else {
                self.showAlert('Failed to reveal secret: ' + response.error, 'danger');
            }
        });
    },
    
    copyToClipboard: function(text) {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(text).then(function() {
                ZeeWayAdmin.showAlert('Copied to clipboard', 'success');
            });
        } else {
            // Fallback for older browsers
            var textArea = document.createElement('textarea');
            textArea.value = text;
            document.body.appendChild(textArea);
            textArea.select();
            document.execCommand('copy');
            document.body.removeChild(textArea);
            this.showAlert('Copied to clipboard', 'success');
        }
    },
    
    // Snippet Functions
    previewSnippet: function(slug, serviceId) {
        var self = this;
        
        this.ajax('preview_snippet', {
            slug: slug,
            service_id: serviceId || ''
        }, function(response) {
            if (response.success) {
                $('#snippet-preview').html('<pre>' + response.content + '</pre>');
                $('#previewModal').modal('show');
            } else {
                self.showAlert('Preview failed: ' + response.error, 'danger');
            }
        });
    },
    
    insertSnippetToken: function(token, targetSelector) {
        var textarea = $(targetSelector || 'textarea[name="template_markdown"]');
        var cursorPos = textarea.prop('selectionStart');
        var textBefore = textarea.val().substring(0, cursorPos);
        var textAfter = textarea.val().substring(cursorPos);
        var tokenText = '{' + token + '}';
        
        textarea.val(textBefore + tokenText + textAfter);
        textarea.focus();
        textarea.prop('selectionStart', cursorPos + tokenText.length);
        textarea.prop('selectionEnd', cursorPos + tokenText.length);
    },
    
    // Chart Functions
    createHealthChart: function(canvas) {
        var ctx = canvas.getContext('2d');
        
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Healthy', 'Warning', 'Failed'],
                datasets: [{
                    data: [0, 0, 0], // Will be updated via AJAX
                    backgroundColor: ['#28a745', '#ffc107', '#dc3545'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
        
        // Load actual data
        this.loadHealthChartData(canvas);
    },
    
    createPerformanceChart: function(canvas) {
        var ctx = canvas.getContext('2d');
        var accountId = $(canvas).data('account-id');
        
        var chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: [],
                datasets: [{
                    label: 'API Response Time',
                    data: [],
                    borderColor: '#007bff',
                    backgroundColor: 'rgba(0, 123, 255, 0.1)',
                    fill: true
                }, {
                    label: 'SSO Response Time',
                    data: [],
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Response Time (ms)'
                        }
                    }
                }
            }
        });
        
        // Load performance data
        this.loadPerformanceData(accountId, chart);
    },
    
    loadHealthChartData: function(canvas) {
        this.ajax('get_health_overview', {}, function(response) {
            if (response.success && response.data) {
                var chart = Chart.getChart(canvas);
                if (chart) {
                    chart.data.datasets[0].data = [
                        response.data.healthy,
                        response.data.warning,
                        response.data.failed
                    ];
                    chart.update();
                }
            }
        });
    },
    
    loadPerformanceData: function(accountId, chart) {
        this.ajax('get_performance_history', {
            account_id: accountId
        }, function(response) {
            if (response.success && response.data) {
                chart.data.labels = response.data.labels;
                chart.data.datasets[0].data = response.data.api_times;
                chart.data.datasets[1].data = response.data.sso_times;
                chart.update();
            }
        });
    },
    
    // UI Helper Functions
    showLoading: function(message) {
        var loading = $('#zeeway-loading');
        if (loading.length === 0) {
            var html = '<div id="zeeway-loading" class="' + this.config.loadingClass + '">' +
                      '<div class="zeeway-loading-content">' +
                      '<div class="zeeway-loading-spinner"><i class="fa fa-spinner fa-spin"></i></div>' +
                      '<div class="zeeway-loading-message">' + (message || 'Loading...') + '</div>' +
                      '</div></div>';
            $('body').append(html);
        } else {
            $('.zeeway-loading-message').text(message || 'Loading...');
            loading.show();
        }
    },
    
    hideLoading: function() {
        $('#zeeway-loading').fadeOut(this.config.fadeSpeed, function() {
            $(this).remove();
        });
    },
    
    showAlert: function(message, type, duration) {
        type = type || 'info';
        duration = duration || 5000;
        
        var alertClass = 'alert-' + type;
        var alertId = 'zeeway-alert-' + Date.now();
        
        var html = '<div id="' + alertId + '" class="alert ' + alertClass + ' alert-dismissible fadeIn" ' +
                  'style="position: fixed; top: 20px; right: 20px; z-index: 10000; min-width: 300px;">' +
                  '<button type="button" class="close" data-dismiss="alert">&times;</button>' +
                  message + '</div>';
        
        $('body').append(html);
        
        // Auto-remove after duration
        setTimeout(function() {
            $('#' + alertId).fadeOut(ZeeWayAdmin.config.fadeSpeed, function() {
                $(this).remove();
            });
        }, duration);
    },
    
    validateForm: function(form) {
        var isValid = true;
        
        // Check required fields
        form.find('[required]').each(function() {
            if (!$(this).val().trim()) {
                $(this).addClass('is-invalid');
                isValid = false;
            } else {
                $(this).removeClass('is-invalid');
            }
        });
        
        // Check email fields
        form.find('input[type="email"]').each(function() {
            var email = $(this).val().trim();
            if (email && !ZeeWayAdmin.isValidEmail(email)) {
                $(this).addClass('is-invalid');
                isValid = false;
            } else {
                $(this).removeClass('is-invalid');
            }
        });
        
        // Check URL fields
        form.find('input[type="url"]').each(function() {
            var url = $(this).val().trim();
            if (url && !ZeeWayAdmin.isValidUrl(url)) {
                $(this).addClass('is-invalid');
                isValid = false;
            } else {
                $(this).removeClass('is-invalid');
            }
        });
        
        if (!isValid) {
            this.showAlert('Please correct the highlighted fields', 'danger');
        }
        
        return isValid;
    },
    
    autoSaveForm: function(form) {
        var self = this;
        var formData = form.serialize();
        
        this.ajax('auto_save', formData, function(response) {
            if (response.success) {
                self.showAlert('Settings saved automatically', 'success', 2000);
            }
        });
    },
    
    // Utility Functions
    isValidEmail: function(email) {
        var regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    },

    htmlEscape: function(str) {
        if (!str && str !== 0) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    },
    
    isValidUrl: function(url) {
        try {
            new URL(url);
            return true;
        } catch (e) {
            return false;
        }
    },
    
    formatBytes: function(bytes, decimals) {
        if (bytes === 0) return '0 Bytes';
        var k = 1024;
        var dm = decimals || 2;
        var sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
        var i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
    },
    
    timeAgo: function(date) {
        var now = new Date();
        var diff = now - new Date(date);
        var seconds = Math.floor(diff / 1000);
        var minutes = Math.floor(seconds / 60);
        var hours = Math.floor(minutes / 60);
        var days = Math.floor(hours / 24);
        
        if (days > 0) return days + ' day' + (days > 1 ? 's' : '') + ' ago';
        if (hours > 0) return hours + ' hour' + (hours > 1 ? 's' : '') + ' ago';
        if (minutes > 0) return minutes + ' minute' + (minutes > 1 ? 's' : '') + ' ago';
        return 'Just now';
    }
};

// Export functions to global scope for inline event handlers
window.runHealthCheck = function(accountId, checkType) {
    ZeeWayAdmin.runHealthCheck(accountId, checkType);
};

window.fetchPrices = function(accountId) {
    ZeeWayAdmin.fetchPrices(accountId);
};

window.simulatePricing = function(ruleId) {
    ZeeWayAdmin.simulatePricing(ruleId);
};

window.applyPricing = function(ruleId) {
    ZeeWayAdmin.applyPricing(ruleId);
};

// Bind modal apply button when document ready
$(document).ready(function() {
    $('#apply-from-modal').off('click').on('click', function() {
        var ruleId = ZeeWayAdmin.lastSimulation && ZeeWayAdmin.lastSimulation.ruleId ? ZeeWayAdmin.lastSimulation.ruleId : null;
        ZeeWayAdmin.applyPricing(ruleId);
    });
});

window.revealSecret = function(secretId) {
    var reason = $('#reveal-reason').val();
    ZeeWayAdmin.revealSecret(secretId, reason);
};

window.previewSnippet = function(slug, serviceId) {
    ZeeWayAdmin.previewSnippet(slug, serviceId);
};

window.copyToClipboard = function(text) {
    ZeeWayAdmin.copyToClipboard(text);
};

// Add enhanced features to ZeeWayAdmin object
ZeeWayAdmin.setupKeyboardShortcuts = function() {
        var self = this;
        $(document).keydown(function(e) {
            // Ctrl+E for Export
            if (e.ctrlKey && e.which === 69) {
                e.preventDefault();
                if ($('#accounts-table').length) exportAccounts();
                else if ($('#snippets-table').length) exportSnippets();
                else if ($('#pricing-table').length) exportPricing();
            }
            
            // Ctrl+A for Select All
            if (e.ctrlKey && e.which === 65 && $('.bulk-actions').is(':visible')) {
                e.preventDefault();
                $('#select-all-accounts, #select-all-snippets').prop('checked', true).trigger('change');
            }
            
            // Escape to clear selections
            if (e.which === 27) {
                $('.bulk-actions').hide();
                $('input[type="checkbox"]').prop('checked', false);
            }
        });
};

ZeeWayAdmin.setupSearch = function() {
        var self = this;
        
        // Account search
        $('#account-search').on('keyup', function() {
            self.filterTable('accounts-table', $(this).val());
        });
        
        // Snippet search
        $('#snippet-search').on('keyup', function() {
            self.filterTable('snippets-table', $(this).val());
        });
        
        // Pricing search
        $('#pricing-search').on('keyup', function() {
            self.filterTable('pricing-table', $(this).val());
        });
};

ZeeWayAdmin.filterTable = function(tableId, searchTerm) {
        var $table = $('#' + tableId);
        var $rows = $table.find('tbody tr');
        
        if (!searchTerm) {
            $rows.show();
            return;
        }
        
        $rows.hide().filter(function() {
            return $(this).text().toLowerCase().indexOf(searchTerm.toLowerCase()) > -1;
        }).show();
};

ZeeWayAdmin.setupMobileResponsiveness = function() {
        // Convert action buttons to dropdown on mobile
        if (window.innerWidth < 768) {
            $('.btn-group').each(function() {
                var $group = $(this);
                if ($group.find('button').length > 3) {
                    var $dropdown = $('<div class="btn-group"><button class="btn btn-default dropdown-toggle" data-toggle="dropdown">Actions <span class="caret"></span></button><ul class="dropdown-menu"></ul></div>');
                    
                    $group.find('button').each(function() {
                        var $btn = $(this);
                        var $li = $('<li><a href="#" onclick="' + $btn.attr('onclick') + '">' + $btn.html() + '</a></li>');
                        $dropdown.find('ul').append($li);
                    });
                    
                    $group.replaceWith($dropdown);
                }
            });
        }
        
        // Mobile-friendly table scrolling
        $('.table-responsive').on('scroll', function() {
            if ($(this).scrollLeft() > 0) {
                $(this).addClass('scrolled');
            } else {
                $(this).removeClass('scrolled');
            }
        });
};

// Real-time updates system
ZeeWayAdmin.setupRealTimeUpdates = function() {
    var self = this;
    var updateInterval = 30000; // 30 seconds
    var isActive = true;
    
    // Only run on dashboard and health check pages
    if (!$('#health-dashboard, #accounts-table, #pricing-table').length) {
        return;
    }
    
    function pollForUpdates() {
        if (!isActive) return;
        
        $.ajax({
            url: 'addonmodules.php?module=zeeway&action=ajax',
            type: 'POST',
            data: {
                method: 'get_dashboard_updates'
            },
            success: function(response) {
                if (response && response.success) {
                    self.updateDashboardData(response.data);
                }
            },
            error: function() {
                // Silently handle errors to avoid spam
                console.log('Dashboard update failed - will retry next cycle');
            },
            complete: function() {
                if (isActive) {
                    setTimeout(pollForUpdates, updateInterval);
                }
            }
        });
    }
    
    // Start polling after initial page load
    setTimeout(pollForUpdates, 5000);
    
    // Pause updates when page is not visible
    document.addEventListener('visibilitychange', function() {
        isActive = !document.hidden;
        if (isActive) {
            pollForUpdates();
        }
    });
    
    // Show real-time indicator
    $('body').append('<div class="real-time-indicator" id="real-time-indicator">' +
                    '<i class="fa fa-circle text-success"></i> Live Updates</div>');
};

ZeeWayAdmin.updateDashboardData = function(data) {
    var self = this;
    
    // Update account statuses
    if (data.accounts) {
        data.accounts.forEach(function(account) {
            var $row = $('[data-account-id="' + account.id + '"]');
            if ($row.length) {
                // Update last IP check time if changed
                var $ipCell = $row.find('td:nth-child(6)');
                if (account.last_ip_check_at && $ipCell.text().trim() !== account.last_ip_check_at) {
                    $ipCell.html(account.last_ip_check_at).addClass('updated-cell');
                    setTimeout(function() {
                        $ipCell.removeClass('updated-cell');
                    }, 2000);
                }
            }
        });
    }
    
    // Update health check statuses
    if (data.health_checks) {
        data.health_checks.forEach(function(check) {
            var $indicator = $('.health-status[data-check-id="' + check.id + '"]');
            if ($indicator.length && $indicator.attr('data-status') !== check.status) {
                $indicator.removeClass('status-online status-error status-warning')
                         .addClass('status-' + check.status)
                         .attr('data-status', check.status)
                         .addClass('updated-indicator');
                         
                setTimeout(function() {
                    $indicator.removeClass('updated-indicator');
                }, 2000);
            }
        });
    }
    
    // Flash the real-time indicator
    $('#real-time-indicator').addClass('active');
    setTimeout(function() {
        $('#real-time-indicator').removeClass('active');
    }, 1000);
};

// Contextual Help System
ZeeWayAdmin.setupContextualHelp = function() {
    var self = this;
    
    // Create help overlay system
    self.createHelpOverlay();
    
    // Add guided tour functionality
    self.createGuidedTour();
    
    // Enhanced tooltips with rich content
    self.enhanceTooltips();
    
    // Setup help keyboard shortcut
    $(document).keydown(function(e) {
        if (e.which === 112) { // F1 key
            e.preventDefault();
            self.showContextualHelp();
        }
    });
};

ZeeWayAdmin.createHelpOverlay = function() {
    var helpOverlayHtml = 
        '<div class="zeeway-help-overlay" id="help-overlay" style="display: none;">' +
        '    <div class="help-overlay-backdrop"></div>' +
        '    <div class="help-overlay-content">' +
        '        <div class="help-overlay-header">' +
        '            <h4><i class="fa fa-question-circle"></i> ZeeWay Help</h4>' +
        '            <button type="button" class="close" onclick="ZeeWayAdmin.hideHelpOverlay()">&times;</button>' +
        '        </div>' +
        '        <div class="help-overlay-body" id="help-overlay-body">' +
        '            <div class="help-section">' +
        '                <h5><i class="fa fa-cog"></i> Account Management</h5>' +
        '                <ul>' +
        '                    <li><strong>Adding Accounts:</strong> Enter your LogicBoxes reseller credentials to connect</li>' +
        '                    <li><strong>IP Checking:</strong> Verifies your server IP is allowlisted with LogicBoxes</li>' +
        '                    <li><strong>Test Mode:</strong> Use for sandbox environments - clearly labeled and restricted</li>' +
        '                </ul>' +
        '            </div>' +
        '            <div class="help-section">' +
        '                <h5><i class="fa fa-chart-line"></i> Pricing & Margins</h5>' +
        '                <ul>' +
        '                    <li><strong>Target Margin:</strong> Your desired profit percentage</li>' +
        '                    <li><strong>Guardrails:</strong> Min/max margins to prevent pricing errors</li>' +
        '                    <li><strong>Floor/Ceiling:</strong> Absolute price limits for safety</li>' +
        '                </ul>' +
        '            </div>' +
        '            <div class="help-section">' +
        '                <h5><i class="fa fa-keyboard-o"></i> Keyboard Shortcuts</h5>' +
        '                <ul>' +
        '                    <li><kbd>Ctrl+E</kbd> Export current data to CSV</li>' +
        '                    <li><kbd>Ctrl+A</kbd> Select all items when bulk actions available</li>' +
        '                    <li><kbd>Esc</kbd> Clear selections and close dialogs</li>' +
        '                    <li><kbd>F1</kbd> Show this help overlay</li>' +
        '                    <li><kbd>Shift+?</kbd> Toggle keyboard shortcuts reminder</li>' +
        '                </ul>' +
        '            </div>' +
        '        </div>' +
        '        <div class="help-overlay-footer">' +
        '            <button type="button" class="btn btn-primary" onclick="ZeeWayAdmin.startGuidedTour()">' +
        '                <i class="fa fa-play"></i> Start Guided Tour' +
        '            </button>' +
        '            <button type="button" class="btn btn-default" onclick="ZeeWayAdmin.hideHelpOverlay()">Close</button>' +
        '        </div>' +
        '    </div>' +
        '</div>';
    
    $('body').append(helpOverlayHtml);
};

ZeeWayAdmin.showContextualHelp = function() {
    $('#help-overlay').fadeIn(300);
};

ZeeWayAdmin.hideHelpOverlay = function() {
    $('#help-overlay').fadeOut(300);
};

ZeeWayAdmin.createGuidedTour = function() {
    this.tourSteps = [
        {
            element: '#accounts-table',
            title: 'Account Management',
            content: 'This is where you manage your LogicBoxes reseller accounts. Each account represents a connection to LogicBoxes services.',
            position: 'bottom'
        },
        {
            element: '.btn[onclick*="testAccount"]',
            title: 'Test Connections',
            content: 'Click here to verify the connection to LogicBoxes. This checks your API credentials and network connectivity.',
            position: 'top'
        },
        {
            element: '.btn[onclick*="checkIP"]',
            title: 'IP Verification',
            content: 'Use this to check if your server IP is allowlisted with LogicBoxes. Required for API access.',
            position: 'top'
        }
    ];
};

ZeeWayAdmin.startGuidedTour = function() {
    var self = this;
    self.currentTourStep = 0;
    self.hideHelpOverlay();
    self.showTourStep(0);
};

ZeeWayAdmin.showTourStep = function(stepIndex) {
    var self = this;
    var step = self.tourSteps[stepIndex];
    
    if (!step) return;
    
    var $element = $(step.element);
    if (!$element.length) {
        // Skip this step if element not found
        self.nextTourStep();
        return;
    }
    
    // Create tour tooltip
    var tourTooltipHtml = 
        '<div class="tour-tooltip" id="tour-tooltip">' +
        '    <div class="tour-tooltip-header">' +
        '        <h5>' + step.title + '</h5>' +
        '        <span class="tour-step-counter">' + (stepIndex + 1) + ' of ' + self.tourSteps.length + '</span>' +
        '    </div>' +
        '    <div class="tour-tooltip-content">' + step.content + '</div>' +
        '    <div class="tour-tooltip-footer">' +
        '        <button class="btn btn-sm btn-default" onclick="ZeeWayAdmin.endTour()">End Tour</button>' +
        '        <button class="btn btn-sm btn-primary" onclick="ZeeWayAdmin.nextTourStep()">Next</button>' +
        '    </div>' +
        '</div>';
    
    $('.tour-tooltip').remove();
    $('body').append(tourTooltipHtml);
    
    // Position tooltip
    var $tooltip = $('#tour-tooltip');
    var elementPos = $element.offset();
    var tooltipPos = {};
    
    switch (step.position) {
        case 'top':
            tooltipPos.top = elementPos.top - $tooltip.outerHeight() - 10;
            tooltipPos.left = elementPos.left + ($element.outerWidth() / 2) - ($tooltip.outerWidth() / 2);
            break;
        case 'bottom':
        default:
            tooltipPos.top = elementPos.top + $element.outerHeight() + 10;
            tooltipPos.left = elementPos.left + ($element.outerWidth() / 2) - ($tooltip.outerWidth() / 2);
            break;
    }
    
    $tooltip.css(tooltipPos).fadeIn(300);
    
    // Highlight element
    $element.addClass('tour-highlight');
    
    // Scroll to element
    $('html, body').animate({
        scrollTop: elementPos.top - 100
    }, 500);
};

ZeeWayAdmin.nextTourStep = function() {
    $('.tour-highlight').removeClass('tour-highlight');
    $('.tour-tooltip').remove();
    
    this.currentTourStep++;
    if (this.currentTourStep < this.tourSteps.length) {
        this.showTourStep(this.currentTourStep);
    } else {
        this.endTour();
    }
};

ZeeWayAdmin.endTour = function() {
    $('.tour-highlight').removeClass('tour-highlight');
    $('.tour-tooltip').remove();
    this.currentTourStep = 0;
    
    this.showAlert('Tour completed! You can start the tour again anytime from the help menu.', 'info');
};

ZeeWayAdmin.enhanceTooltips = function() {
    // Replace simple tooltips with rich content ones
    $('[data-toggle="tooltip"]').each(function() {
        var $this = $(this);
        var title = $this.attr('title') || $this.data('original-title');
        
        if (title && title.length > 100) {
            $this.popover({
                content: title,
                html: true,
                placement: 'auto',
                trigger: 'hover',
                container: 'body',
                delay: { show: 500, hide: 100 }
            }).removeAttr('title').removeData('original-title');
        }
    });
};

// Progress modal functions
ZeeWayAdmin.showProgressModal = function(message) {
    var modalHtml = '<div class="modal fade" id="progress-modal" tabindex="-1">' +
                   '<div class="modal-dialog modal-sm">' +
                   '<div class="modal-content">' +
                   '<div class="modal-body text-center">' +
                   '<div class="progress" style="margin-bottom: 15px;">' +
                   '<div class="progress-bar progress-bar-striped active" role="progressbar" style="width: 0%">' +
                   '</div></div>' +
                   '<p id="progress-message">' + message + '</p>' +
                   '</div></div></div></div>';
    
    $('body').append(modalHtml);
    $('#progress-modal').modal({backdrop: 'static', keyboard: false});
};

ZeeWayAdmin.updateProgressModal = function(message, percent) {
    $('#progress-message').text(message);
    $('#progress-modal .progress-bar').css('width', percent + '%');
};

ZeeWayAdmin.hideProgressModal = function() {
    $('#progress-modal').modal('hide');
    setTimeout(function() {
        $('#progress-modal').remove();
    }, 500);
};

// ====================================================================
// BULK OPERATIONS FUNCTIONS
// ====================================================================

function toggleAllAccounts(checkbox) {
    $('.account-checkbox').prop('checked', checkbox.checked);
    updateBulkActions();
}

function updateBulkActions() {
    var selected = $('.account-checkbox:checked').length;
    $('#selected-count').text(selected);
    
    if (selected > 0) {
        $('#bulk-actions').slideDown(200);
    } else {
        $('#bulk-actions').slideUp(200);
    }
}

function bulkTestAccounts() {
    var selectedIds = $('.account-checkbox:checked').map(function() {
        return $(this).val();
    }).get();
    
    if (selectedIds.length === 0) {
        ZeeWayAdmin.showAlert('Please select accounts to test', 'warning');
        return;
    }
    
    ZeeWayAdmin.showProgressModal('Testing ' + selectedIds.length + ' accounts...');
    
    // Process accounts one by one with progress updates
    processAccountsSequentially(selectedIds, 'test', function(results) {
        ZeeWayAdmin.hideProgressModal();
        var successCount = results.filter(r => r.success).length;
        ZeeWayAdmin.showAlert(successCount + ' of ' + selectedIds.length + ' accounts tested successfully', 'success');
        setTimeout(function() { location.reload(); }, 1500);
    });
}

function bulkCheckIPs() {
    var selectedIds = $('.account-checkbox:checked').map(function() {
        return $(this).val();
    }).get();
    
    if (selectedIds.length === 0) {
        ZeeWayAdmin.showAlert('Please select accounts to check', 'warning');
        return;
    }
    
    ZeeWayAdmin.showProgressModal('Checking IPs for ' + selectedIds.length + ' accounts...');
    
    processAccountsSequentially(selectedIds, 'checkip', function(results) {
        ZeeWayAdmin.hideProgressModal();
        var successCount = results.filter(r => r.success).length;
        ZeeWayAdmin.showAlert('IP checks completed for ' + successCount + ' of ' + selectedIds.length + ' accounts', 'info');
        setTimeout(function() { location.reload(); }, 1500);
    });
}

function bulkDeleteAccounts() {
    var selectedIds = $('.account-checkbox:checked').map(function() {
        return $(this).val();
    }).get();
    
    if (selectedIds.length === 0) {
        ZeeWayAdmin.showAlert('Please select accounts to delete', 'warning');
        return;
    }
    
    if (!confirm('Are you sure you want to delete ' + selectedIds.length + ' accounts? This action cannot be undone.')) {
        return;
    }
    
    ZeeWayAdmin.showProgressModal('Deleting ' + selectedIds.length + ' accounts...');
    
    processAccountsSequentially(selectedIds, 'delete', function(results) {
        ZeeWayAdmin.hideProgressModal();
        var successCount = results.filter(r => r.success).length;
        ZeeWayAdmin.showAlert(successCount + ' accounts deleted successfully', 'success');
        setTimeout(function() { location.reload(); }, 1500);
    });
}

// Process accounts sequentially with progress updates
function processAccountsSequentially(accountIds, action, callback) {
    var results = [];
    var currentIndex = 0;
    
    function processNext() {
        if (currentIndex >= accountIds.length) {
            callback(results);
            return;
        }
        
        var accountId = accountIds[currentIndex];
        var progress = Math.round((currentIndex / accountIds.length) * 100);
        
        ZeeWayAdmin.updateProgressModal('Processing account ' + (currentIndex + 1) + ' of ' + accountIds.length + '...', progress);
        
        $.ajax({
            url: 'addonmodules.php?module=zeeway&action=ajax',
            type: 'POST',
            data: {
                method: 'bulk_account_action',
                account_id: accountId,
                bulk_action: action
            },
            success: function(response) {
                results.push({accountId: accountId, success: true, response: response});
            },
            error: function() {
                results.push({accountId: accountId, success: false, error: 'Request failed'});
            },
            complete: function() {
                currentIndex++;
                setTimeout(processNext, 500); // Small delay between requests
            }
        });
    }
    
    processNext();
}

// ====================================================================
// EXPORT FUNCTIONS
// ====================================================================

function exportAccounts() {
    var csvContent = "Label,Reseller ID,Egress IP,Default,Last IP Check,Status\n";
    
    $('#accounts-table tbody tr:visible').each(function() {
        var row = [];
        $(this).find('td').slice(1, -1).each(function() { // Skip checkbox and actions columns
            var text = $(this).text().replace(/"/g, '""').replace(/\s+/g, ' ').trim();
            row.push('"' + text + '"');
        });
        csvContent += row.join(',') + '\n';
    });
    
    downloadCSV(csvContent, 'zeeway-accounts-' + new Date().toISOString().slice(0, 10) + '.csv');
}

function exportSnippets() {
    var csvContent = "Slug,Label,Category,Usage Count,Last Used,Enabled\n";
    
    $('#snippets-table tbody tr:visible').each(function() {
        var row = [];
        $(this).find('td').slice(1, -1).each(function() { // Skip checkbox and actions columns
            var text = $(this).text().replace(/"/g, '""').replace(/\s+/g, ' ').trim();
            row.push('"' + text + '"');
        });
        csvContent += row.join(',') + '\n';
    });
    
    downloadCSV(csvContent, 'zeeway-snippets-' + new Date().toISOString().slice(0, 10) + '.csv');
}

function exportPricing() {
    var csvContent = "Product Group,Account,Target Margin,Min Margin,Max Margin,Floor Price,Ceil Price,Enabled\n";
    
    $('#pricing-table tbody tr:visible').each(function() {
        var row = [];
        $(this).find('td').slice(1, -1).each(function() { // Skip checkbox and actions columns
            var text = $(this).text().replace(/"/g, '""').replace(/\s+/g, ' ').trim();
            row.push('"' + text + '"');
        });
        csvContent += row.join(',') + '\n';
    });
    
    downloadCSV(csvContent, 'zeeway-pricing-' + new Date().toISOString().slice(0, 10) + '.csv');
}

function downloadCSV(csvContent, filename) {
    var blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    var link = document.createElement('a');
    
    if (link.download !== undefined) {
        var url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', filename);
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
    
    ZeeWayAdmin.showAlert('CSV file downloaded: ' + filename, 'success');
}

// ====================================================================
// ENHANCED UI FUNCTIONS
// ====================================================================

function togglePasswordVisibility(inputId, button) {
    var input = document.getElementById(inputId);
    var icon = button.querySelector('i');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

function sortTable(tableId, columnIndex) {
    var table = document.getElementById(tableId);
    var tbody = table.getElementsByTagName('tbody')[0];
    var rows = Array.from(tbody.getElementsByTagName('tr'));
    var ascending = table.getAttribute('data-sort-dir') !== 'asc';
    
    rows.sort(function(a, b) {
        var aText = a.getElementsByTagName('td')[columnIndex].textContent.trim();
        var bText = b.getElementsByTagName('td')[columnIndex].textContent.trim();
        
        // Try to parse as numbers first
        var aNum = parseFloat(aText);
        var bNum = parseFloat(bText);
        
        if (!isNaN(aNum) && !isNaN(bNum)) {
            return ascending ? (aNum - bNum) : (bNum - aNum);
        }
        
        // Sort as strings
        return ascending ? aText.localeCompare(bText) : bText.localeCompare(aText);
    });
    
    // Clear tbody and re-add sorted rows
    tbody.innerHTML = '';
    rows.forEach(function(row) {
        tbody.appendChild(row);
    });
    
    // Update sort direction
    table.setAttribute('data-sort-dir', ascending ? 'asc' : 'desc');
    
    // Update sort icon
    var icon = table.querySelector('th:nth-child(' + (columnIndex + 1) + ') i');
    icon.classList.remove('fa-sort', 'fa-sort-up', 'fa-sort-down');
    icon.classList.add(ascending ? 'fa-sort-up' : 'fa-sort-down');
}

// Initialize when document is ready
$(document).ready(function() {
    ZeeWayAdmin.init();
    
    // Enhanced tooltip initialization
    $('[data-toggle="tooltip"]').tooltip({
        html: true,
        placement: 'auto',
        container: 'body',
        delay: { show: 500, hide: 100 }
    });
    
    // Form enhancements
    $('form').on('submit', function() {
        var $btn = $(this).find('button[type="submit"]');
        var $spinner = $btn.find('.loading-spinner');
        
        if ($spinner.length) {
            $btn.prop('disabled', true);
            $spinner.show();
            
            // Re-enable button after 10 seconds as failsafe
            setTimeout(function() {
                $btn.prop('disabled', false);
                $spinner.hide();
            }, 10000);
        }
    });
    
    // Mobile menu toggle
    $('.navbar-toggle').on('click', function() {
        $('.zeeway-mobile-menu').slideToggle();
    });
});
