<?php

use App\Models\SolarMeasurement;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use PhpMqtt\Client\Facades\MQTT;

test('dashboard highlights the mode confirmed by the Pico', function (string $mode, string $label) {
    Cache::put('solartracker_status', $mode);

    $user = User::factory()->create();

    SolarMeasurement::query()->create([
        'measurement_time' => now(),
        'status' => 'Actief',
        'position' => 25,
        'angle' => 25,
        'power_watt' => 120,
        'energy_wh' => 1,
        'motor_power_watt' => 10,
        'net_power_watt' => 110,
        'actuator_1_power_watt' => 5,
        'actuator_2_power_watt' => 5,
        'wind_speed_kmh' => 2,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard', absolute: false))
        ->assertOk()
        ->assertViewHas('confirmedMode', $mode)
        ->assertSee('aria-pressed="true"', false)
        ->assertSee('✓')
        ->assertSee($label);
})->with([
    'automatic mode' => ['automatic', 'Actief'],
    'manual mode' => ['manual', 'Handmatig'],
    'digital mode' => ['digital', 'Digitaal'],
    'stop mode' => ['stop', 'Stop'],
]);

test('dashboard has no active mode without a valid Pico status', function (?string $status) {
    if ($status === null) {
        Cache::forget('solartracker_status');
    } else {
        Cache::put('solartracker_status', $status);
    }

    $user = User::factory()->create();

    SolarMeasurement::query()->create([
        'measurement_time' => now(),
        'status' => 'Actief',
        'position' => 25,
        'angle' => 25,
        'power_watt' => 120,
        'energy_wh' => 1,
        'motor_power_watt' => 10,
        'net_power_watt' => 110,
        'actuator_1_power_watt' => 5,
        'actuator_2_power_watt' => 5,
        'wind_speed_kmh' => 2,
    ]);

    $response = $this->actingAs($user)
        ->get(route('dashboard', absolute: false))
        ->assertOk()
        ->assertViewHas('confirmedMode', null)
        ->assertDontSee('aria-pressed="true"', false)
        ->assertSee('action="'.route('dashboard.mode').'"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('name="mode" value="automatic"', false)
        ->assertSee('name="mode" value="manual"', false)
        ->assertSee('name="mode" value="digital"', false)
        ->assertSee('name="mode" value="stop"', false)
        ->assertDontSee('name="mode" value="storing"', false)
        ->assertDontSee('name="mode" value="veilige_stand"', false)
        ->assertDontSee('Solar Tracker bediening');

    $this->assertSame(4, substr_count($response->getContent(), 'name="mode" value='));
})->with([
    'no status received' => [null],
    'unrecognized status' => ['fault'],
]);

test('a successfully sent mode remains selected until the tracker confirms it', function () {
    Cache::forget('solartracker_status');
    MQTT::shouldReceive('publish')
        ->once()
        ->with('solartracker/mode', 'manual');

    $user = User::factory()->create();

    SolarMeasurement::query()->create([
        'measurement_time' => now(),
        'status' => 'Actief',
        'position' => 25,
        'angle' => 25,
        'power_watt' => 120,
        'energy_wh' => 1,
        'motor_power_watt' => 10,
        'net_power_watt' => 110,
        'actuator_1_power_watt' => 5,
        'actuator_2_power_watt' => 5,
        'wind_speed_kmh' => 2,
    ]);

    $this->actingAs($user)
        ->withHeader('Sec-Fetch-Site', 'same-origin')
        ->from(route('dashboard', absolute: false))
        ->post(route('dashboard.mode', absolute: false), ['mode' => 'manual'])
        ->assertRedirect()
        ->assertSessionHas('solartracker_requested_mode', 'manual');

    $this->get(route('dashboard', absolute: false))
        ->assertOk()
        ->assertViewHas('confirmedMode', null)
        ->assertViewHas('selectedMode', 'manual')
        ->assertSee('aria-pressed="true"', false)
        ->assertSee('De gekozen modus is verstuurd, maar nog niet bevestigd door de tracker.');
});
