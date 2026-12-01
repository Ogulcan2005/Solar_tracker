<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solar_measurements', function (Blueprint $table) {
            $table->id();
            $table->timestamp('measurement_time')->index();
            $table->string('status');
            $table->double('position');
            $table->double('angle');
            $table->double('power_watt');
            $table->double('energy_wh');
            $table->double('motor_power_watt');
            $table->double('net_power_watt');
            $table->double('actuator_1_power_watt');
            $table->double('actuator_2_power_watt');
            $table->double('wind_speed_kmh');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solar_measurements');
    }
};
