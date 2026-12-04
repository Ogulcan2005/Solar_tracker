<?php

use App\Models\SolarMeasurement;
use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users see the ESG dashboard after logging in', function () {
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

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->get(route('dashboard', absolute: false))
        ->assertOk()
        ->assertViewIs('dashboard')
        ->assertSee('Welkom bij je Solar Tracker')
        ->assertSee('Uitloggen');
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});
