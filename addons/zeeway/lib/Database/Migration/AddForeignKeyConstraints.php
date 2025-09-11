<?php

namespace ZeeWay\Database\Migrations;

use WHMCS\Database\Capsule;
use Exception;

class AddForeignKeyConstraints
{
    public function run()
    {
        try {
            // First make sure all tables use InnoDB engine
            $this->convertTablesToInnoDB();
            
            // Add foreign key constraints
            $this->addConstraints();
            
            return [
                'success' => true,
                'message' => 'Foreign key constraints added successfully'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error adding foreign key constraints: ' . $e->getMessage()
            ];
        }
    }
    
    private function convertTablesToInnoDB()
    {
        $tables = [
            'mod_zw_lb_accounts',
            'mod_zw_price_rules',
            'mod_zw_price_audit',
            'mod_zw_health_checks',
            'mod_zw_wp_connections',
            'mod_zw_wp_metrics',
            'mod_zw_wp_events',
            'mod_zw_backups_status'
        ];
        
        foreach ($tables as $table) {
            Capsule::statement("ALTER TABLE {$table} ENGINE = InnoDB");
        }
    }
    
    private function addConstraints()
    {
        // LB Accounts -> Secrets
        Capsule::statement("
            ALTER TABLE mod_zw_lb_accounts
            ADD CONSTRAINT fk_lb_accounts_secret
            FOREIGN KEY (api_key_secret_id)
            REFERENCES mod_zw_secrets(id)
            ON DELETE RESTRICT
            ON UPDATE CASCADE
        ");
        
        // Price Rules -> LB Accounts
        Capsule::statement("
            ALTER TABLE mod_zw_price_rules
            ADD CONSTRAINT fk_price_rules_account
            FOREIGN KEY (account_id)
            REFERENCES mod_zw_lb_accounts(id)
            ON DELETE CASCADE
            ON UPDATE CASCADE
        ");
        
        // Price Audit -> Price Rules
        Capsule::statement("
            ALTER TABLE mod_zw_price_audit
            ADD CONSTRAINT fk_price_audit_rule
            FOREIGN KEY (rule_id)
            REFERENCES mod_zw_price_rules(id)
            ON DELETE SET NULL
            ON UPDATE CASCADE
        ");
        
        // Health Checks -> LB Accounts
        Capsule::statement("
            ALTER TABLE mod_zw_health_checks
            ADD CONSTRAINT fk_health_checks_account
            FOREIGN KEY (account_id)
            REFERENCES mod_zw_lb_accounts(id)
            ON DELETE CASCADE
            ON UPDATE CASCADE
        ");
        
        // WP Metrics -> WP Connections
        Capsule::statement("
            ALTER TABLE mod_zw_wp_metrics
            ADD CONSTRAINT fk_wp_metrics_connection
            FOREIGN KEY (connection_id)
            REFERENCES mod_zw_wp_connections(id)
            ON DELETE CASCADE
            ON UPDATE CASCADE
        ");
        
        // WP Events -> WP Connections
        Capsule::statement("
            ALTER TABLE mod_zw_wp_events
            ADD CONSTRAINT fk_wp_events_connection
            FOREIGN KEY (connection_id)
            REFERENCES mod_zw_wp_connections(id)
            ON DELETE CASCADE
            ON UPDATE CASCADE
        ");
        
        // Price Cache -> LB Accounts
        Capsule::statement("
            ALTER TABLE mod_zw_price_cache
            ADD CONSTRAINT fk_price_cache_account
            FOREIGN KEY (account_id)
            REFERENCES mod_zw_lb_accounts(id)
            ON DELETE CASCADE
            ON UPDATE CASCADE
        ");
        
        // Backups Status -> WHMCS Services (optional, if tblhosting exists)
        Capsule::statement("
            ALTER TABLE mod_zw_backups_status
            ADD CONSTRAINT fk_backups_status_service
            FOREIGN KEY (service_id)
            REFERENCES tblhosting(id)
            ON DELETE CASCADE
            ON UPDATE CASCADE
        ");
    }
}
