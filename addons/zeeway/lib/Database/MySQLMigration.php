<?php

namespace ZeeWay\Database;

use WHMCS\Database\Capsule;

class MySQLMigration
{
    public function up()
    {
        $this->createAccountsTable();
        $this->createSecretsTable();
        $this->createPricingRulesTable();
        $this->createWordPressConnectionsTable();
        $this->createDiagnosticRunsTable();
        $this->createAclRolesTable();
        $this->createHealthChecksTable();
        $this->createSnippetsTable();
        $this->createBackupStatusTable();
        $this->createPriceCacheTable();
        $this->createPriceAuditTable();
        $this->createWpMetricsTable();
        $this->createWpEventsTable();
        $this->insertSampleData();
    }
    
    public function down()
    {
        $tables = [
            'mod_zw_wp_events',
            'mod_zw_wp_metrics',
            'mod_zw_price_audit',
            'mod_zw_price_cache',
            'mod_zw_backups_status',
            'mod_zw_snippets',
            'mod_zw_health_checks',
            'mod_zw_diagnose_runs',
            'mod_zw_wp_connections',
            'mod_zw_price_rules',
            'mod_zw_acl_roles',
            'mod_zw_secrets',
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
                $table->timestamps();
                
                $table->foreign('api_key_secret_id')->references('id')->on('mod_zw_secrets');
                $table->index(['is_default', 'created_at']);
            });
        }
    }
    
    private function createSecretsTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_secrets')) {
            Capsule::schema()->create('mod_zw_secrets', function ($table) {
                $table->increments('id');
                $table->string('name')->unique();
                $table->text('value_encrypted');
                $table->timestamp('last_rotated_at')->nullable();
                $table->integer('rotation_days')->default(90);
                $table->timestamps();
            });
        }
    }
    
    private function createPricingRulesTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_price_rules')) {
            Capsule::schema()->create('mod_zw_price_rules', function ($table) {
                $table->increments('id');
                $table->integer('account_id')->unsigned();
                $table->string('product_group');
                $table->decimal('target_margin_pct', 5, 2);
                $table->decimal('min_margin_pct', 5, 2);
                $table->decimal('max_margin_pct', 5, 2);
                $table->enum('rounding_mode', ['none', 'up', 'down', 'nearest'])->default('none');
                $table->decimal('floor_price', 10, 2)->nullable();
                $table->decimal('ceil_price', 10, 2)->nullable();
                $table->tinyInteger('enabled')->default(1);
                $table->timestamps();
                
                $table->foreign('account_id')->references('id')->on('mod_zw_lb_accounts')->onDelete('cascade');
                $table->index(['account_id', 'product_group', 'enabled']);
            });
        }
    }
    
    private function createWordPressConnectionsTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_wp_connections')) {
            Capsule::schema()->create('mod_zw_wp_connections', function ($table) {
                $table->increments('id');
                $table->integer('service_id')->unique();
                $table->string('site_url', 500);
                $table->enum('auth_type', ['app_pass', 'connector'])->default('app_pass');
                $table->text('token_encrypted')->nullable();
                $table->string('token_hint', 100)->nullable();
                $table->enum('status', ['connected', 'needs_auth', 'revoked'])->default('needs_auth');
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamps();
                
                $table->index(['status', 'last_seen_at']);
            });
        }
    }
    
    private function createDiagnosticRunsTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_diagnose_runs')) {
            Capsule::schema()->create('mod_zw_diagnose_runs', function ($table) {
                $table->increments('id');
                $table->integer('service_id');
                $table->integer('client_id');
                $table->enum('ran_by', ['client', 'admin']);
                $table->json('result_json');
                $table->timestamp('created_at')->default(Capsule::raw('CURRENT_TIMESTAMP'));
                
                $table->index(['service_id', 'created_at']);
            });
        }
    }
    
    private function createAclRolesTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_acl_roles')) {
            Capsule::schema()->create('mod_zw_acl_roles', function ($table) {
                $table->increments('id');
                $table->string('perm_key')->unique();
                $table->string('label');
                $table->tinyInteger('default_enabled')->default(0);
                $table->timestamps();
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
                $table->string('message', 500)->nullable();
                $table->timestamp('checked_at')->default(Capsule::raw('CURRENT_TIMESTAMP'));
                
                $table->foreign('account_id')->references('id')->on('mod_zw_lb_accounts')->onDelete('cascade');
                $table->index(['account_id', 'check_type', 'checked_at']);
            });
        }
    }
    
    private function createSnippetsTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_snippets')) {
            Capsule::schema()->create('mod_zw_snippets', function ($table) {
                $table->increments('id');
                $table->string('slug')->unique();
                $table->string('label');
                $table->text('template_markdown');
                $table->tinyInteger('enabled')->default(1);
                $table->timestamps();
                
                $table->index(['enabled', 'label']);
            });
        }
    }
    
    private function createBackupStatusTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_backups_status')) {
            Capsule::schema()->create('mod_zw_backups_status', function ($table) {
                $table->increments('id');
                $table->integer('service_id')->unique();
                $table->string('domain');
                $table->tinyInteger('has_backup')->default(0);
                $table->enum('provider', ['codeguard', 'native', 'none']);
                $table->timestamp('last_snapshot_at')->nullable();
                $table->timestamp('last_checked_at')->nullable();
                $table->text('details')->nullable();
                $table->timestamps();
            });
        }
    }
    
    private function insertSampleData()
    {
        // Insert default secret
        if (!Capsule::table('mod_zw_secrets')->where('name', 'default_api_key')->exists()) {
            Capsule::table('mod_zw_secrets')->insert([
                'name' => 'default_api_key',
                'value_encrypted' => base64_encode('your_api_key_here|zeeway_salt'),
                'rotation_days' => 90,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
        
        // Insert demo account
        $secretId = Capsule::table('mod_zw_secrets')->where('name', 'default_api_key')->first()->id ?? 1;
        
        if (!Capsule::table('mod_zw_lb_accounts')->where('label', 'Demo Account')->exists()) {
            Capsule::table('mod_zw_lb_accounts')->insert([
                'label' => 'Demo Account',
                'reseller_id' => '12345',
                'api_key_secret_id' => $secretId,
                'is_default' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
        
        // Insert default ACL roles
        $defaultRoles = [
            ['perm_key' => 'zeeway.manageAccounts', 'label' => 'Manage LB Accounts', 'default_enabled' => 1],
            ['perm_key' => 'zeeway.managePricing', 'label' => 'Manage Pricing Rules', 'default_enabled' => 1],
            ['perm_key' => 'zeeway.runImports', 'label' => 'Run Order Imports', 'default_enabled' => 0],
            ['perm_key' => 'zeeway.runHealth', 'label' => 'Run Health Checks', 'default_enabled' => 1],
            ['perm_key' => 'zeeway.viewSecrets', 'label' => 'View Secrets', 'default_enabled' => 0],
        ];
        
        foreach ($defaultRoles as $role) {
            if (!Capsule::table('mod_zw_acl_roles')->where('perm_key', $role['perm_key'])->exists()) {
                $role['created_at'] = now();
                $role['updated_at'] = now();
                Capsule::table('mod_zw_acl_roles')->insert($role);
            }
        }
        
        // Insert sample snippets
        $sampleSnippets = [
            [
                'slug' => 'wordpress_setup',
                'label' => 'WordPress Setup Instructions',
                'template_markdown' => "Hi {client_name},\n\nYour WordPress hosting service ({service_id}) is now ready!\n\nDomain: {domain}\nPlan: {plan_name}\nNext billing: {renewal_date}\n\nAccess your control panel: {panel_login_link}\nBackup status: {backup_status}\n\nBest regards,\nSupport Team"
            ],
            [
                'slug' => 'backup_reminder',
                'label' => 'Backup Service Reminder',
                'template_markdown' => "Hello {client_name},\n\nWe noticed your WordPress site {domain} doesn't have backup protection enabled.\n\nFor just $9.99/month, our automated backup service will:\n- Create daily backups of your entire site\n- Store backups securely in the cloud\n- Allow one-click restoration\n\nWould you like to add backup protection to your account?\n\nBest regards,\nSupport Team"
            ]
        ];
        
        foreach ($sampleSnippets as $snippet) {
            if (!Capsule::table('mod_zw_snippets')->where('slug', $snippet['slug'])->exists()) {
                $snippet['enabled'] = 1;
                $snippet['created_at'] = now();
                $snippet['updated_at'] = now();
                Capsule::table('mod_zw_snippets')->insert($snippet);
            }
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
                $table->char('currency', 3)->default('USD');
                $table->timestamp('fetched_at');
                
                $table->foreign('account_id')->references('id')->on('mod_zw_lb_accounts')->onDelete('cascade');
                $table->index(['account_id', 'plan_code', 'term_months']);
                $table->index(['fetched_at']);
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
                $table->timestamp('changed_at')->default(Capsule::raw('CURRENT_TIMESTAMP'));
                
                $table->foreign('rule_id')->references('id')->on('mod_zw_price_rules')->onDelete('set null');
                $table->index(['whmcs_product_id', 'changed_at']);
                $table->index(['changed_by', 'changed_at']);
            });
        }
    }
    
    private function createWpMetricsTable()
    {
        if (!Capsule::schema()->hasTable('mod_zw_wp_metrics')) {
            Capsule::schema()->create('mod_zw_wp_metrics', function ($table) {
                $table->increments('id');
                $table->integer('connection_id')->unsigned();
                $table->string('core_version', 20)->nullable();
                $table->string('php_version', 20)->nullable();
                $table->integer('updates_core')->default(0);
                $table->integer('updates_plugins')->default(0);
                $table->integer('updates_themes')->default(0);
                $table->integer('vuln_count_high')->default(0);
                $table->timestamp('cron_last_run_at')->nullable();
                $table->tinyInteger('search_visible')->default(1);
                $table->tinyInteger('cache_detected')->default(0);
                $table->tinyInteger('xmlrpc_enabled')->default(0);
                $table->integer('tls_days_left')->nullable();
                $table->timestamp('last_check_at')->default(Capsule::raw('CURRENT_TIMESTAMP'));
                
                $table->foreign('connection_id')->references('id')->on('mod_zw_wp_connections')->onDelete('cascade');
                $table->index(['connection_id', 'last_check_at']);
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
                $table->json('payload_json');
                $table->timestamp('created_at')->default(Capsule::raw('CURRENT_TIMESTAMP'));
                
                $table->foreign('connection_id')->references('id')->on('mod_zw_wp_connections')->onDelete('cascade');
                $table->index(['connection_id', 'created_at']);
                $table->index(['event_type', 'severity']);
            });
        }
    }
}