<?php

namespace ZeeWay\Database\Migrations;

use WHMCS\Database\Capsule;

class CreateSlaThresholdsTable
{
    public function up()
    {
        if (!Capsule::schema()->hasTable('mod_zw_sla_thresholds')) {
            Capsule::schema()->create('mod_zw_sla_thresholds', function ($table) {
                $table->increments('id');
                $table->integer('account_id')->nullable()->index();
                $table->string('check_type', 50)->index(); // lb_api, panel_sso, wordpress
                $table->string('name', 100);
                $table->text('description')->nullable();
                
                // Threshold values
                $table->decimal('ok_threshold', 10, 2)->default(800); // milliseconds
                $table->decimal('warning_threshold', 10, 2)->default(2000); // milliseconds  
                $table->decimal('critical_threshold', 10, 2)->default(5000); // milliseconds
                $table->decimal('uptime_threshold', 5, 2)->nullable(); // percentage (99.9)
                
                // Metric configuration
                $table->string('metric_unit', 20)->default('milliseconds'); // milliseconds, percentage, count
                $table->boolean('enabled')->default(true);
                
                $table->timestamps();
                
                // Indexes
                $table->index(['check_type', 'account_id']);
                $table->index(['enabled', 'check_type']);
            });
        }
    }

    public function down()
    {
        Capsule::schema()->dropIfExists('mod_zw_sla_thresholds');
    }
}
