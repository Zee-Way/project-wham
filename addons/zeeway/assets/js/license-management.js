/**
 * ZeeWay License Management JavaScript
 * Handles license listing, filtering, bulk operations, and form interactions
 */

class ZeeWayLicenseManager {
    constructor() {
        this.selectedLicenses = new Set();
        this.currentFilters = {};
        this.sortConfig = { field: null, direction: 'asc' };
        this.bulkOperationInProgress = false;
        
        this.init();
    }

    init() {
        this.setupDataTable();
        this.setupFilters();
        this.setupBulkOperations();
        this.setupLicenseActions();
        this.setupSearch();
        this.setupSorting();
        this.bindEvents();
    }

    setupDataTable() {
        const self = this;
        
        // Setup checkbox selection
        this.setupCheckboxSelection();
        
        // Setup row click handlers
        $('#licensesTable tbody').on('click', 'tr', function(e) {
            if (!$(e.target).is('input[type="checkbox"], button, a, .btn-group *')) {
                const licenseId = $(this).data('license-id');
                if (licenseId) {
                    window.location.href = `addonmodules.php?module=zeeway&page=licenses&action=view&id=${licenseId}`;
                }
            }
        });

        // Setup responsive behavior
        this.setupResponsiveTable();
    }

    setupCheckboxSelection() {
        const self = this;
        
        // Select all checkbox
        $('#selectAll').on('change', function() {
            const isChecked = $(this).is(':checked');
            $('.license-checkbox').prop('checked', isChecked);
            
            if (isChecked) {
                $('.license-checkbox').each(function() {
                    self.selectedLicenses.add($(this).val());
                });
            } else {
                self.selectedLicenses.clear();
            }
            
            self.updateBulkActionsState();
        });
        
        // Individual checkboxes
        $(document).on('change', '.license-checkbox', function() {
            const licenseId = $(this).val();
            const isChecked = $(this).is(':checked');
            
            if (isChecked) {
                self.selectedLicenses.add(licenseId);
            } else {
                self.selectedLicenses.delete(licenseId);
            }
            
            // Update select all checkbox state
            const totalCheckboxes = $('.license-checkbox').length;
            const checkedCheckboxes = $('.license-checkbox:checked').length;
            
            $('#selectAll').prop('indeterminate', checkedCheckboxes > 0 && checkedCheckboxes < totalCheckboxes);
            $('#selectAll').prop('checked', checkedCheckboxes === totalCheckboxes);
            
            self.updateBulkActionsState();
        });
    }

    setupFilters() {
        const self = this;
        
        // Apply filters button
        $('#applyFilters').on('click', function() {
            self.applyFilters();
        });
        
        // Clear filters button
        $('#clearFilters').on('click', function() {
            self.clearFilters();
        });
        
        // Filter inputs - apply on Enter key
        $('.filters-form input, .filters-form select').on('keypress', function(e) {
            if (e.which === 13) { // Enter key
                self.applyFilters();
            }
        });
        
        // Auto-apply certain filters
        $('#statusFilter, #serviceFilter, #dateFilter').on('change', function() {
            self.applyFilters();
        });
    }

    setupBulkOperations() {
        const self = this;
        
        // Bulk action dropdown items
        $('[data-action]').on('click', function(e) {
            e.preventDefault();
            const action = $(this).data('action');
            self.performBulkAction(action);
        });
    }

    setupLicenseActions() {
        const self = this;
        
        // Validate license buttons
        $(document).on('click', '.validate-license', function(e) {
            e.preventDefault();
            const licenseId = $(this).data('license-id');
            self.validateLicense(licenseId);
        });
        
        // Suspend/Activate license
        $(document).on('click', '.suspend-license', function(e) {
            e.preventDefault();
            const licenseId = $(this).data('license-id');
            self.suspendLicense(licenseId);
        });
        
        $(document).on('click', '.activate-license', function(e) {
            e.preventDefault();
            const licenseId = $(this).data('license-id');
            self.activateLicense(licenseId);
        });
        
        // Extend license
        $(document).on('click', '.extend-license', function(e) {
            e.preventDefault();
            const licenseId = $(this).data('license-id');
            self.showExtendLicenseModal(licenseId);
        });
        
        // Duplicate license
        $(document).on('click', '.duplicate-license', function(e) {
            e.preventDefault();
            const licenseId = $(this).data('license-id');
            self.duplicateLicense(licenseId);
        });
        
        // Delete license
        $(document).on('click', '.delete-license', function(e) {
            e.preventDefault();
            const licenseId = $(this).data('license-id');
            self.showDeleteConfirmation(licenseId);
        });
    }

    setupSearch() {
        const self = this;
        let searchTimeout;
        
        $('#searchLicense').on('input', function() {
            clearTimeout(searchTimeout);
            const query = $(this).val();
            
            searchTimeout = setTimeout(() => {
                self.performSearch(query);
            }, 500); // Debounce search
        });
        
        $('#searchBtn').on('click', function() {
            const query = $('#searchLicense').val();
            self.performSearch(query);
        });
    }

    setupSorting() {
        const self = this;
        
        $('.sortable').on('click', function() {
            const field = $(this).data('sort');
            
            // Toggle sort direction
            if (self.sortConfig.field === field) {
                self.sortConfig.direction = self.sortConfig.direction === 'asc' ? 'desc' : 'asc';
            } else {
                self.sortConfig.field = field;
                self.sortConfig.direction = 'asc';
            }
            
            // Update sort indicators
            $('.sortable').removeClass('sort-asc sort-desc');
            $(this).addClass(`sort-${self.sortConfig.direction}`);
            
            // Apply sort
            self.applySorting();
        });
    }

    setupResponsiveTable() {
        // Hide/show columns based on screen size
        $(window).on('resize', () => {
            this.adjustTableColumns();
        });
        
        this.adjustTableColumns();
    }

    bindEvents() {
        // Refresh button
        $('#refreshLicenses').on('click', () => {
            this.refreshLicenseList();
        });
        
        // Export functions
        $('.export-btn').on('click', function(e) {
            e.preventDefault();
            const format = $(this).data('format');
            this.exportLicenses(format);
        });
    }

    applyFilters() {
        const filters = {
            search: $('#searchLicense').val(),
            status: $('#statusFilter').val(),
            service: $('#serviceFilter').val(),
            date: $('#dateFilter').val()
        };

        this.currentFilters = filters;
        this.loadLicenseData();
    }

    clearFilters() {
        $('#searchLicense').val('');
        $('#statusFilter').val('');
        $('#serviceFilter').val('');
        $('#dateFilter').val('');
        
        this.currentFilters = {};
        this.loadLicenseData();
    }

    performSearch(query) {
        this.currentFilters.search = query;
        this.loadLicenseData();
    }

    applySorting() {
        this.loadLicenseData();
    }

    loadLicenseData() {
        const $table = $('#licensesTable tbody');
        const $loading = $('#tableLoading');
        
        // Show loading indicator
        $loading.show();
        $table.addClass('loading');

        const requestData = {
            action: 'get_licenses',
            filters: this.currentFilters,
            sort: this.sortConfig,
            page: this.getCurrentPage(),
            per_page: this.getPerPage(),
            csrf_token: ZeeWayConfig.csrf_token
        };

        $.ajax({
            url: ZeeWayConfig.endpoints.licenses,
            type: 'POST',
            data: requestData,
            dataType: 'json',
            success: (response) => {
                this.handleLicenseDataSuccess(response);
            },
            error: (xhr, status, error) => {
                this.handleLicenseDataError(xhr, status, error);
            },
            complete: () => {
                $loading.hide();
                $table.removeClass('loading');
            }
        });
    }

    handleLicenseDataSuccess(response) {
        if (response.success) {
            // Update table content
            $('#licensesTable tbody').html(response.html);
            
            // Update pagination
            if (response.pagination) {
                this.updatePagination(response.pagination);
            }
            
            // Update selected licenses (clear selection)
            this.selectedLicenses.clear();
            this.updateBulkActionsState();
            
            // Re-setup checkbox handlers for new content
            this.setupCheckboxSelection();
            
        } else {
            this.showError(response.message || 'Failed to load license data');
        }
    }

    handleLicenseDataError(xhr, status, error) {
        console.error('License data loading error:', error);
        this.showError('Failed to load license data. Please try again.');
    }

    updateBulkActionsState() {
        const selectedCount = this.selectedLicenses.size;
        const $bulkActions = $('#bulkActions');
        const $selectedCount = $('#selectedCount');
        
        if (selectedCount > 0) {
            $bulkActions.prop('disabled', false);
            $selectedCount.text(`${selectedCount} selected`).show();
        } else {
            $bulkActions.prop('disabled', true);
            $selectedCount.hide();
        }
    }

    performBulkAction(action) {
        if (this.selectedLicenses.size === 0) {
            this.showWarning('Please select licenses first');
            return;
        }

        if (this.bulkOperationInProgress) {
            return;
        }

        const actionMessages = {
            'bulk-validate': 'validate the selected licenses',
            'bulk-suspend': 'suspend the selected licenses',
            'bulk-extend': 'extend the selected licenses',
            'bulk-export': 'export the selected licenses'
        };

        const message = actionMessages[action] || 'perform this action on the selected licenses';
        
        if (!confirm(`Are you sure you want to ${message}?`)) {
            return;
        }

        this.executeBulkAction(action);
    }

    executeBulkAction(action) {
        this.bulkOperationInProgress = true;
        const selectedIds = Array.from(this.selectedLicenses);
        
        // Show progress indicator
        this.showBulkProgress(action, selectedIds.length);

        const requestData = {
            action: action,
            license_ids: selectedIds,
            csrf_token: ZeeWayConfig.csrf_token
        };

        $.ajax({
            url: ZeeWayConfig.endpoints.bulk_operations,
            type: 'POST',
            data: requestData,
            dataType: 'json',
            success: (response) => {
                this.handleBulkActionSuccess(action, response);
            },
            error: (xhr, status, error) => {
                this.handleBulkActionError(action, xhr, status, error);
            },
            complete: () => {
                this.bulkOperationInProgress = false;
                this.hideBulkProgress();
            }
        });
    }

    handleBulkActionSuccess(action, response) {
        if (response.success) {
            this.showSuccess(response.message);
            
            // Refresh the license list
            this.refreshLicenseList();
            
            // Clear selection
            this.selectedLicenses.clear();
            this.updateBulkActionsState();
            
        } else {
            this.showError(response.message || 'Bulk operation failed');
        }
    }

    handleBulkActionError(action, xhr, status, error) {
        console.error('Bulk action error:', error);
        this.showError('Bulk operation failed. Please try again.');
    }

    validateLicense(licenseId) {
        const $button = $(`.validate-license[data-license-id="${licenseId}"]`);
        
        if ($button.hasClass('loading')) {
            return;
        }

        $button.addClass('loading').prop('disabled', true);

        $.ajax({
            url: ZeeWayConfig.endpoints.validate_license,
            type: 'POST',
            data: {
                action: 'validate_license',
                license_id: licenseId,
                csrf_token: ZeeWayConfig.csrf_token
            },
            dataType: 'json',
            success: (response) => {
                if (response.success) {
                    this.showSuccess('License validated successfully');
                    this.updateLicenseRow(licenseId, response.license_data);
                } else {
                    this.showError(response.message || 'License validation failed');
                }
            },
            error: (xhr, status, error) => {
                this.showError('License validation failed');
            },
            complete: () => {
                $button.removeClass('loading').prop('disabled', false);
            }
        });
    }

    suspendLicense(licenseId) {
        if (!confirm('Are you sure you want to suspend this license?')) {
            return;
        }

        this.changeLicenseStatus(licenseId, 'suspended');
    }

    activateLicense(licenseId) {
        this.changeLicenseStatus(licenseId, 'active');
    }

    changeLicenseStatus(licenseId, status) {
        $.ajax({
            url: ZeeWayConfig.endpoints.change_status,
            type: 'POST',
            data: {
                action: 'change_status',
                license_id: licenseId,
                status: status,
                csrf_token: ZeeWayConfig.csrf_token
            },
            dataType: 'json',
            success: (response) => {
                if (response.success) {
                    this.showSuccess(`License ${status} successfully`);
                    this.updateLicenseRow(licenseId, response.license_data);
                } else {
                    this.showError(response.message || `Failed to ${status} license`);
                }
            },
            error: (xhr, status, error) => {
                this.showError(`Failed to change license status`);
            }
        });
    }

    showExtendLicenseModal(licenseId) {
        // Implementation for extend license modal
        const modalHtml = `
            <div class="modal fade" id="extendLicenseModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Extend License</h5>
                            <button type="button" class="close" data-dismiss="modal">
                                <span>&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <form id="extendLicenseForm">
                                <input type="hidden" name="license_id" value="${licenseId}">
                                <div class="form-group">
                                    <label>Extension Period</label>
                                    <select name="extension_period" class="form-control" required>
                                        <option value="">Select period...</option>
                                        <option value="30">30 days</option>
                                        <option value="60">60 days</option>
                                        <option value="90">90 days</option>
                                        <option value="365">1 year</option>
                                        <option value="custom">Custom...</option>
                                    </select>
                                </div>
                                <div class="form-group custom-period" style="display: none;">
                                    <label>Custom Period (days)</label>
                                    <input type="number" name="custom_days" class="form-control" min="1" max="3650">
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-primary" id="confirmExtend">Extend License</button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Remove existing modal and add new one
        $('#extendLicenseModal').remove();
        $('body').append(modalHtml);
        
        // Setup modal events
        $('#extendLicenseModal').modal('show');
        
        $('#extendLicenseModal select[name="extension_period"]').on('change', function() {
            if ($(this).val() === 'custom') {
                $('.custom-period').show();
            } else {
                $('.custom-period').hide();
            }
        });
        
        $('#confirmExtend').on('click', () => {
            this.executeExtendLicense(licenseId);
        });
    }

    executeExtendLicense(licenseId) {
        const $form = $('#extendLicenseForm');
        const period = $form.find('[name="extension_period"]').val();
        const customDays = $form.find('[name="custom_days"]').val();
        
        let days = period;
        if (period === 'custom') {
            days = customDays;
        }
        
        if (!days) {
            this.showWarning('Please select an extension period');
            return;
        }

        $.ajax({
            url: ZeeWayConfig.endpoints.extend_license,
            type: 'POST',
            data: {
                action: 'extend_license',
                license_id: licenseId,
                days: days,
                csrf_token: ZeeWayConfig.csrf_token
            },
            dataType: 'json',
            success: (response) => {
                if (response.success) {
                    this.showSuccess('License extended successfully');
                    this.updateLicenseRow(licenseId, response.license_data);
                    $('#extendLicenseModal').modal('hide');
                } else {
                    this.showError(response.message || 'Failed to extend license');
                }
            },
            error: (xhr, status, error) => {
                this.showError('Failed to extend license');
            }
        });
    }

    duplicateLicense(licenseId) {
        if (!confirm('Create a duplicate of this license?')) {
            return;
        }

        $.ajax({
            url: ZeeWayConfig.endpoints.duplicate_license,
            type: 'POST',
            data: {
                action: 'duplicate_license',
                license_id: licenseId,
                csrf_token: ZeeWayConfig.csrf_token
            },
            dataType: 'json',
            success: (response) => {
                if (response.success) {
                    this.showSuccess('License duplicated successfully');
                    this.refreshLicenseList();
                } else {
                    this.showError(response.message || 'Failed to duplicate license');
                }
            },
            error: (xhr, status, error) => {
                this.showError('Failed to duplicate license');
            }
        });
    }

    showDeleteConfirmation(licenseId) {
        const confirmHtml = `
            <div class="modal fade" id="deleteLicenseModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title text-danger">Delete License</h5>
                            <button type="button" class="close" data-dismiss="modal">
                                <span>&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>Warning:</strong> This action cannot be undone!
                            </div>
                            <p>Are you sure you want to permanently delete this license?</p>
                            <p>This will remove all associated data including validation history.</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-danger" id="confirmDelete">Delete License</button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        $('#deleteLicenseModal').remove();
        $('body').append(confirmHtml);
        $('#deleteLicenseModal').modal('show');
        
        $('#confirmDelete').on('click', () => {
            this.executeDeleteLicense(licenseId);
        });
    }

    executeDeleteLicense(licenseId) {
        $.ajax({
            url: ZeeWayConfig.endpoints.delete_license,
            type: 'POST',
            data: {
                action: 'delete_license',
                license_id: licenseId,
                csrf_token: ZeeWayConfig.csrf_token
            },
            dataType: 'json',
            success: (response) => {
                if (response.success) {
                    this.showSuccess('License deleted successfully');
                    this.refreshLicenseList();
                    $('#deleteLicenseModal').modal('hide');
                } else {
                    this.showError(response.message || 'Failed to delete license');
                }
            },
            error: (xhr, status, error) => {
                this.showError('Failed to delete license');
            }
        });
    }

    updateLicenseRow(licenseId, licenseData) {
        const $row = $(`.license-row[data-license-id="${licenseId}"]`);
        if ($row.length && licenseData) {
            // Update status badge
            const $statusBadge = $row.find('.status-badge');
            $statusBadge.removeClass('status-active status-suspended status-expired status-pending')
                       .addClass(`status-${licenseData.status}`)
                       .html(this.getStatusHTML(licenseData.status));
            
            // Update last validation
            if (licenseData.last_validated) {
                $row.find('.validation-date').text(licenseData.last_validated);
            }
            
            // Update expiry date if changed
            if (licenseData.expires_at) {
                $row.find('.expiry-date').text(licenseData.expires_at);
            }
        }
    }

    getStatusHTML(status) {
        const statusMap = {
            active: '<i class="fas fa-check-circle"></i> Active',
            suspended: '<i class="fas fa-pause-circle"></i> Suspended',
            expired: '<i class="fas fa-times-circle"></i> Expired',
            pending: '<i class="fas fa-clock"></i> Pending'
        };
        return statusMap[status] || status;
    }

    refreshLicenseList() {
        this.loadLicenseData();
    }

    adjustTableColumns() {
        const width = $(window).width();
        const $table = $('#licensesTable');
        
        if (width < 768) {
            // Hide less important columns on mobile
            $table.find('th:nth-child(5), td:nth-child(5)').hide(); // Server IP
            $table.find('th:nth-child(7), td:nth-child(7)').hide(); // Expires
            $table.find('th:nth-child(8), td:nth-child(8)').hide(); // Last Validation
        } else if (width < 992) {
            // Hide some columns on tablet
            $table.find('th:nth-child(8), td:nth-child(8)').hide(); // Last Validation
        } else {
            // Show all columns on desktop
            $table.find('th, td').show();
        }
    }

    showBulkProgress(action, count) {
        // Implementation for bulk progress modal
    }

    hideBulkProgress() {
        $('#bulkProgressModal').modal('hide');
    }

    getCurrentPage() {
        return parseInt($('.pagination .active a').text()) || 1;
    }

    getPerPage() {
        return parseInt($('#perPage').val()) || 25;
    }

    updatePagination(paginationData) {
        // Update pagination controls based on server response
        $('.pagination-container').html(paginationData.html);
    }

    exportLicenses(format) {
        const selectedIds = this.selectedLicenses.size > 0 ? Array.from(this.selectedLicenses) : 'all';
        
        window.location.href = `${ZeeWayConfig.endpoints.export}?format=${format}&licenses=${selectedIds}&csrf_token=${ZeeWayConfig.csrf_token}`;
    }

    // Notification methods
    showSuccess(message) {
        this.showNotification(message, 'success');
    }

    showError(message) {
        this.showNotification(message, 'error');
    }

    showWarning(message) {
        this.showNotification(message, 'warning');
    }

    showNotification(message, type) {
        // Use the dashboard notification system if available
        if (window.zeeWayDashboard) {
            window.zeeWayDashboard.showNotification(message, type);
        } else {
            // Fallback notification
            alert(message);
        }
    }
}

// Initialize license manager when DOM is ready
$(document).ready(function() {
    if ($('.zeeway-licenses').length) {
        window.zeeWayLicenseManager = new ZeeWayLicenseManager();
    }
});

// Export for use in other modules
window.ZeeWayLicenseManager = ZeeWayLicenseManager;
