<?php

namespace ZeeWay\Database;

use WHMCS\Database\Capsule;

class Migration
{
    public function up()
    {
        $this->createAccountsTable();
        $this->createPriceRulesTable();
        $this->createPriceCacheTable();
        $this->createPriceAuditTable();
        $this->createBackupsStatusTable();
        $this->createHealthChecksTable();
        $this->createDiagnoseRunsTable();
        $this->createSnippetsTable();
        $this->createAclRolesTable();
        $this->createAclPermissionsTable();
        $this->createSecretsTable();
        $this->createSsoTokensTable();
        $this->createCronJobsTable();
        $this->createCronLogsTable();
        $this->createWpConnectionsTable();
        $this->createWpMetricsTable();
        $this->createWpEventsTable();
    }
    
    public function down()
    {
        $tables = [
            'mod_zw_wp_events',
            'mod_zw_wp_metrics',
            'mod_zw_wp_connections',
            'mod_zw_cron_logs',
            'mod_zw_cron_jobs',
            'mod_zw_sso_tokens',
            'mod_zw_secrets',
            'mod_zw_acl_roles',
            'mod_zw_snippets',
            'mod_zw_diagnose_runs',
            'mod_zw_health_checks',
            'mod_zw_backups_status',
            'mod_zw_price_audit',
            'mod_zw_price_cache',
            'mod_zw_price_rules',
            'mod_zw_lb_accounts'
        ];
        
        foreach ($tables as $table) {
            Capsule::schema()->dropIfExists($table);
        }
    }
    
    private function createAccountsTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_lb_accounts')) {
            Capsule::schema()->create('mod_zw_lb_accounts', function ($table) {
                $table->increments('id');
                $table->string('label');
                $table->string('reseller_id');
                $table->integer('api_key_secret_id')->unsigned();
                $table->string('egress_ip')->nullable();
                $table->timestamp('last_ip_check_at')->nullable();
                $table->tinyInteger('is_default')->default(0);
                $table->enum('status', ['active', 'inactive', 'deleted'])->default('active');
                $table->timestamps();
                
                $table->foreign('api_key_secret_id', 'zw_accounts_secret_fk')->references('id')->on('mod_zw_secrets');
            });
        }
    }
    
    private function createPriceRulesTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_price_rules')) {
            Capsule::schema()->create('mod_zw_price_rules', function ($table) {
                $table->increments('id');
                $table->integer('account_id')->unsigned();
                $table->string('product_group');
                $table->decimal('target_margin_pct', 5, 2);
                $table->decimal('min_margin_pct', 5, 2);
                $table->decimal('max_margin_pct', 5, 2);
                $table->enum('rounding_mode', ['none', 'up', 'down', 'nearest']);
                $table->decimal('floor_price', 10, 2)->nullable();
                $table->decimal('ceil_price', 10, 2)->nullable();
                $table->tinyInteger('enabled')->default(1);
                $table->timestamps();
                
                $table->foreign('account_id', 'zw_price_rules_account_fk')->references('id')->on('mod_zw_lb_accounts');
            });
        }
    }
    
    private function createPriceCacheTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_price_cache')) {
            Capsule::schema()->create('mod_zw_price_cache', function ($table) {
                $table->increments('id');
                $table->integer('account_id')->unsigned();
                $table->string('plan_code');
                $table->integer('term_months');
                $table->decimal('cost_price', 10, 2);
                $table->char('currency', 3);
                $table->timestamp('fetched_at');
                
                $table->foreign('account_id', 'zw_price_cache_account_fk')->references('id')->on('mod_zw_lb_accounts');
                $table->unique(['account_id', 'plan_code', 'term_months'], 'zw_price_cache_unique');
            });
        }
    }
    
    private function createPriceAuditTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_price_audit')) {
            Capsule::schema()->create('mod_zw_price_audit', function ($table) {
                $table->increments('id');
                $table->integer('whmcs_product_id');
                $table->decimal('old_price', 10, 2);
                $table->decimal('new_price', 10, 2);
                $table->integer('rule_id')->unsigned()->nullable();
                $table->tinyInteger('simulated')->default(0);
                $table->integer('changed_by');
                $table->timestamp('changed_at');
                
                $table->foreign('rule_id', 'zw_price_audit_rule_fk')->references('id')->on('mod_zw_price_rules');
            });
        }
    }
    
    private function createBackupsStatusTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_backups_status')) {
            Capsule::schema()->create('mod_zw_backups_status', function ($table) {
                $table->increments('id');
                $table->integer('service_id');
                $table->string('domain');
                $table->tinyInteger('has_backup')->default(0);
                $table->enum('provider', ['codeguard', 'native', 'none']);
                $table->timestamp('last_snapshot_at')->nullable();
                $table->timestamp('last_checked_at')->nullable();
                $table->text('details')->nullable();
                $table->timestamps();
                
                $table->unique('service_id');
            });
        }
    }
    
    private function createHealthChecksTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_health_checks')) {
            Capsule::schema()->create('mod_zw_health_checks', function ($table) {
                $table->increments('id');
                $table->enum('check_type', ['lb_api', 'panel_sso']);
                $table->integer('account_id')->unsigned();
                $table->enum('status', ['ok', 'warn', 'fail']);
                $table->integer('latency_ms')->nullable();
                $table->string('message')->nullable();
                $table->timestamp('checked_at');
                
                $table->foreign('account_id', 'zw_health_checks_account_fk')->references('id')->on('mod_zw_lb_accounts');
            });
        }
    }
    
    private function createDiagnoseRunsTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_diagnose_runs')) {
            Capsule::schema()->create('mod_zw_diagnose_runs', function ($table) {
                $table->increments('id');
                $table->integer('service_id');
                $table->integer('client_id');
                $table->enum('ran_by', ['client', 'admin']);
                $table->json('result_json');
                $table->timestamp('created_at');
            });
        }
    }
    
    private function createSnippetsTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_snippets')) {
            Capsule::schema()->create('mod_zw_snippets', function ($table) {
                $table->increments('id');
                $table->string('name')->unique();
                $table->string('slug')->unique();
                $table->string('label');
                $table->text('template_markdown');
                $table->tinyInteger('enabled')->default(1);
                $table->timestamps();
            });
        }
    }
    
    public function createAclRolesTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_acl_roles')) {
            Capsule::schema()->create('mod_zw_acl_roles', function ($table) {
                $table->increments('id');
                $table->string('perm_key')->unique();
                $table->string('label');
                $table->string('category', 50)->default('general');
                $table->text('description')->nullable();
                $table->tinyInteger('default_enabled')->default(0);
                $table->tinyInteger('requires_super_admin')->default(0);
                $table->timestamps();
                
                // Add index for faster lookups
                $table->index(['perm_key']);
                $table->index(['category']);
            });
        }
    }
    
    public function createAclPermissionsTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_acl_permissions')) {
            Capsule::schema()->create('mod_zw_acl_permissions', function ($table) {
                $table->increments('id');
                $table->integer('admin_id')->unsigned();
                $table->integer('role_id')->unsigned()->nullable();
                $table->string('perm_key');
                $table->tinyInteger('granted')->default(1);
                $table->integer('granted_by')->unsigned()->nullable();
                $table->timestamp('granted_at')->useCurrent();
                $table->timestamps();
                
                // Foreign key relationships
                $table->foreign('admin_id')->references('id')->on('tbladmins')->onDelete('cascade');
                $table->foreign('granted_by')->references('id')->on('tbladmins')->onDelete('set null');
                
                // Unique constraint to prevent duplicate permissions
                $table->unique(['admin_id', 'perm_key']);
                
                // Indexes for performance
                $table->index(['admin_id']);
                $table->index(['perm_key']);
                $table->index(['role_id']);
            });
        }
    }
    
    private function createSecretsTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_secrets')) {
            Capsule::schema()->create('mod_zw_secrets', function ($table) {
                $table->increments('id');
                $table->string('name', 191);  // Limit length for utf8mb4_unicode_ci
                $table->text('value_encrypted');
                $table->timestamp('last_rotated_at')->nullable();
                $table->integer('rotation_days')->default(90);
                $table->timestamps();
                
                // Add unique index
                $table->unique('name', 'mod_zw_secrets_name_unique');
            });
        }
    }
    
    private function createWpConnectionsTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_wp_connections')) {
            Capsule::schema()->create('mod_zw_wp_connections', function ($table) {
                $table->increments('id');
                $table->integer('service_id');
                $table->string('site_url');
                $table->enum('auth_type', ['app_pass', 'connector']);
                $table->text('token_encrypted');
                $table->string('token_hint')->nullable();
                $table->enum('status', ['connected', 'needs_auth', 'revoked']);
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamps();
                
                $table->unique('service_id', 'zw_wp_conn_service_unique');
                $table->index(['status', 'last_seen_at'], 'zw_wp_conn_status_seen_idx');
            });
        }
    }
    
    private function createWpMetricsTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_wp_metrics')) {
            Capsule::schema()->create('mod_zw_wp_metrics', function ($table) {
                $table->increments('id');
                $table->integer('connection_id')->unsigned();
                $table->string('core_version')->nullable();
                $table->string('php_version')->nullable();
                $table->integer('updates_core')->default(0);
                $table->integer('updates_plugins')->default(0);
                $table->integer('updates_themes')->default(0);
                $table->integer('vuln_count_high')->default(0);
                $table->timestamp('cron_last_run_at')->nullable();
                $table->tinyInteger('search_visible')->default(0);
                $table->tinyInteger('cache_detected')->default(0);
                $table->tinyInteger('xmlrpc_enabled')->default(0);
                $table->integer('tls_days_left')->nullable();
                $table->timestamp('last_check_at')->nullable();
                
                $table->foreign('connection_id', 'zw_wp_metrics_conn_fk')->references('id')->on('mod_zw_wp_connections')->onDelete('cascade');
                $table->unique('connection_id', 'zw_wp_metrics_conn_unique');
                $table->index('last_check_at', 'zw_wp_metrics_check_idx');
            });
        }
    }
    
    private function createWpEventsTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_wp_events')) {
            Capsule::schema()->create('mod_zw_wp_events', function ($table) {
                $table->increments('id');
                $table->integer('connection_id')->unsigned();
                $table->string('event_type');
                $table->enum('severity', ['info', 'warn', 'high']);
                $table->json('payload_json')->nullable();
                $table->timestamp('created_at');
                
                $table->foreign('connection_id', 'zw_wp_events_conn_fk')->references('id')->on('mod_zw_wp_connections')->onDelete('cascade');
                $table->index(['connection_id', 'created_at'], 'zw_wp_events_conn_created_idx');
                $table->index(['event_type', 'severity'], 'zw_wp_events_type_sev_idx');
            });
        }
    }

    public function createSsoTokensTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_sso_tokens')) {
            Capsule::schema()->create('mod_zw_sso_tokens', function ($table) {
                $table->increments('id');
                $table->integer('service_id')->unsigned();
                $table->string('order_id');
                $table->string('token_hash');
                $table->enum('generated_by', ['client', 'admin']);
                $table->integer('admin_id')->nullable();
                $table->integer('client_id')->unsigned();
                $table->timestamp('expires_at');
                $table->timestamp('used_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
                
                $table->index(['service_id', 'expires_at'], 'zw_sso_service_expires_idx');
                $table->index(['token_hash'], 'zw_sso_token_hash_idx');
                $table->index(['generated_by', 'admin_id'], 'zw_sso_generated_admin_idx');
            });
        }
    }

    public function createCronJobsTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_cron_jobs')) {
            Capsule::schema()->create('mod_zw_cron_jobs', function ($table) {
                $table->increments('id');
                $table->string('job_name');
                $table->timestamp('last_run_at')->nullable();
                $table->timestamp('next_run_at')->nullable();
                $table->enum('status', ['running', 'completed', 'failed']);
                $table->integer('run_duration_ms')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamps();
                
                $table->unique('job_name', 'zw_cron_jobs_name_unique');
                $table->index(['status', 'next_run_at'], 'zw_cron_jobs_status_next_idx');
            });
        }
    }

    public function createCronLogsTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_cron_logs')) {
            Capsule::schema()->create('mod_zw_cron_logs', function ($table) {
                $table->increments('id');
                $table->string('job_name');
                $table->timestamp('started_at');
                $table->timestamp('completed_at')->nullable();
                $table->enum('status', ['success', 'error', 'timeout']);
                $table->integer('records_processed')->default(0);
                $table->json('error_details')->nullable();
                $table->json('performance_metrics')->nullable();
                $table->timestamps();
                
                $table->index(['job_name', 'started_at'], 'zw_cron_logs_job_started_idx');
                $table->index(['status', 'started_at'], 'zw_cron_logs_status_started_idx');
            });
        }
    }
}
