<?php

namespace ZeeWay\Database\Migrations;

use WHMCS\Database\Capsule;

class CreateSlaViolationsTable
{
    public function up()
    {
        if (!Capsule::schema()->hasTable('mod_zw_sla_violations')) {
            Capsule::schema()->create('mod_zw_sla_violations', function ($table) {
                $table->increments('id');
                $table->integer('threshold_id')->index();
                $table->integer('check_id')->nullable()->index();
                $table->integer('account_id')->nullable()->index();
                
                // Violation details
                $table->decimal('metric_value', 10, 2);
                $table->enum('severity', ['warning', 'critical'])->default('warning');
                $table->enum('status', ['active', 'acknowledged', 'resolved'])->default('active');
                
                // Acknowledgment tracking
                $table->boolean('acknowledged')->default(false);
                $table->integer('acknowledged_by')->nullable();
                $table->timestamp('acknowledged_at')->nullable();
                
                // Timing
                $table->timestamp('started_at');
                $table->timestamp('resolved_at')->nullable();
                
                // Additional data
                $table->json('details')->nullable();
                
                $table->timestamps();
                
                // Indexes
                $table->index(['threshold_id', 'account_id']);
                $table->index(['status', 'severity']);
                $table->index(['started_at', 'resolved_at']);
                
                // Foreign key constraints would be added if using proper migrations
                // $table->foreign('threshold_id')->references('id')->on('mod_zw_sla_thresholds');
                // $table->foreign('check_id')->references('id')->on('mod_zw_health_checks');
            });
        }
    }

    public function down()
    {
        Capsule::schema()->dropIfExists('mod_zw_sla_violations');
    }
}
