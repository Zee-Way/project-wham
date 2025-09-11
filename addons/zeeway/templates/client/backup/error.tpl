<div class="backup-error-container">
    <div class="alert alert-danger">
        <div class="row">
            <div class="col-md-2 text-center">
                <i class="fa fa-exclamation-triangle fa-3x"></i>
            </div>
            <div class="col-md-10">
                <h4>Backup System Error</h4>
                <p><strong>We're sorry, but there was an issue accessing your backup information.</strong></p>
                
                {if $error}
                <div class="error-details">
                    <small><strong>Technical Details:</strong> {$error}</small>
                </div>
                {/if}
                
                <div class="error-actions mt-3">
                    <h6>What you can do:</h6>
                    <ul>
                        <li>Try refreshing the page in a few minutes</li>
                        <li>Check if your service is active and properly configured</li>
                        <li>Contact our support team if the problem persists</li>
                    </ul>
                </div>
                
                <div class="error-support mt-3">
                    <a href="mailto:support@example.com?subject=Backup System Error" class="btn btn-primary btn-sm">
                        <i class="fa fa-envelope"></i> Contact Support
                    </a>
                    <button type="button" class="btn btn-default btn-sm" onclick="window.location.reload()">
                        <i class="fa fa-refresh"></i> Try Again
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Help Section -->
    <div class="backup-help">
        <div class="panel panel-info">
            <div class="panel-heading">
                <h4 class="panel-title">
                    <i class="fa fa-question-circle"></i> Backup System Help
                </h4>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Common Issues:</h6>
                        <ul class="help-list">
                            <li>Service still being provisioned</li>
                            <li>Temporary system maintenance</li>
                            <li>Network connectivity issues</li>
                            <li>Recent configuration changes</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6>Next Steps:</h6>
                        <ul class="help-list">
                            <li>Wait 5-10 minutes and try again</li>
                            <li>Check your service status</li>
                            <li>Contact support with error details</li>
                            <li>Monitor your email for updates</li>
                        </ul>
                    </div>
                </div>
                
                <div class="support-contact mt-3">
                    <div class="alert alert-info">
                        <strong>Need immediate assistance?</strong> 
                        Our support team is available 24/7 to help resolve backup-related issues.
                        <br>
                        <small class="text-muted">
                            Email: support@example.com | 
                            Phone: 1-800-SUPPORT |
                            Live Chat: Available in your client area
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Navigation -->
    <div class="error-navigation text-center">
        <a href="javascript:history.back()" class="btn btn-default">
            <i class="fa fa-arrow-left"></i> Go Back
        </a>
        <a href="?action=service_dashboard" class="btn btn-primary">
            <i class="fa fa-home"></i> Service Dashboard
        </a>
    </div>
</div>

<style>
.backup-error-container {
    margin: 20px 0;
}

.error-details {
    padding: 10px;
    background-color: #f8f8f8;
    border-left: 3px solid #d9534f;
    margin-top: 15px;
    border-radius: 0 4px 4px 0;
}

.error-actions ul,
.help-list {
    margin-bottom: 0;
}

.error-actions li,
.help-list li {
    margin-bottom: 5px;
}

.error-support {
    margin-top: 15px;
}

.error-support .btn {
    margin-right: 10px;
}

.backup-help {
    margin-top: 30px;
}

.backup-help h6 {
    margin-bottom: 10px;
    color: #337ab7;
    font-weight: bold;
}

.support-contact {
    border-top: 1px solid #ddd;
    padding-top: 15px;
}

.error-navigation {
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.error-navigation .btn {
    margin: 0 5px;
}

@media (max-width: 768px) {
    .backup-error-container .col-md-2,
    .backup-error-container .col-md-10 {
        text-align: center;
    }
    
    .backup-error-container .col-md-2 {
        margin-bottom: 15px;
    }
    
    .error-support .btn {
        display: block;
        margin: 5px 0;
        width: 100%;
    }
    
    .error-navigation .btn {
        display: block;
        margin: 10px auto;
        width: 80%;
    }
}
</style>
