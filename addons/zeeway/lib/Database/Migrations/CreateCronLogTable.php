<?php

namespace ZeeWay\Database\Migrations;

use WHMCS\Database\Capsule;

class CreateCronLogTable 
{
    public function up()
    {
        if (!Capsule::schema()->hasTable('mod_zw_cron_log')) {
            Capsule::schema()->create('mod_zw_cron_log', function($table) {
                $table->increments('id');
                $table->string('job', 64);
                $table->dateTime('run_at');
                $table->boolean('success')->default(1);
                $table->text('output')->nullable();
                $table->index('job');
                $table->index('run_at');
            });
        }
    }

    public function down()
    {
        Capsule::schema()->dropIfExists('mod_zw_cron_log');
    }
}
