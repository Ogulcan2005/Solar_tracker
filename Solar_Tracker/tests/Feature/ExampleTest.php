<?php

it('returns a successful response', function () {
    $response = $this->get('/');

use App\Models\SolarMeasurement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        SolarMeasurement::create([
            'measurement_time' => now(),
            'status' => 'actief',
            'position' => 45,
            'angle' => 45,
            'power_watt' => 600,
            'energy_wh' => 5,
            'motor_power_watt' => 20,
            'net_power_watt' => 580,
            'actuator_1_power_watt' => 10,
            'actuator_2_power_watt' => 10,
            'wind_speed_kmh' => 5,
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertViewIs('dashboard')
            ->assertSee('Solar Tracker')
            ->assertSee('Opbrengst');
    }
}
    $response->assertStatus(200);
});
