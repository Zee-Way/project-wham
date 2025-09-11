<?php

namespace ZeeWay\Database\Migrations;

use WHMCS\Database\Capsule;

class CreateSlaMetricsTable
{
    public function up()
    {
        if (!Capsule::schema()->hasTable('mod_zw_sla_metrics')) {
            Capsule::schema()->create('mod_zw_sla_metrics', function ($table) {
                $table->increments('id');
                $table->integer('account_id')->nullable()->index();
                $table->string('check_type', 50)->index(); // lb_api, panel_sso, wordpress
                $table->string('metric_name', 50)->index(); // uptime, latency_avg, latency_p95, error_rate
                
                // Metric data
                $table->decimal('metric_value', 10, 3);
                $table->integer('sample_count')->default(0);
                
                // Time period
                $table->timestamp('period_start');
                $table->timestamp('period_end');
                $table->enum('period_type', ['hourly', 'daily', 'weekly', 'monthly'])->default('hourly');
                
                // Additional metadata
                $table->json('metadata')->nullable();
                
                $table->timestamps();
                
                // Indexes
                $table->index(['check_type', 'metric_name', 'period_start']);
                $table->index(['account_id', 'check_type', 'period_type']);
                $table->index(['period_start', 'period_end']);
                
                // Unique constraint to prevent duplicate metrics for same period
                $table->unique(['account_id', 'check_type', 'metric_name', 'period_start', 'period_end'], 'unique_metric_period');
            });
        }
    }

    public function down()
    {
        Capsule::schema()->dropIfExists('mod_zw_sla_metrics');
    }
}
