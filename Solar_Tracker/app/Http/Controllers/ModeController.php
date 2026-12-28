<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\Facades\MQTT;

class ModeController extends Controller
{
    /**
     * Valideert de gekozen modus, verstuurt deze via MQTT en bewaart de geslaagde opdracht in de sessie.
     */
    public function setMode(Request $request): RedirectResponse
    {
        // Controleer of de gekozen modus geldig is.
        $gegevens = $request->validate([
            'mode' => 'required|in:manual,digital,automatic,stop',
        ]);

        try {
            // Verstuur de gekozen modus naar de Pico via EMQX.
            MQTT::publish(
                'solartracker/mode',
                $gegevens['mode']
            );

            session(['solartracker_requested_mode' => $gegevens['mode']]);

            return back()->with(
                'success',
                'De modus is verstuurd: '.$gegevens['mode']
            );

        } catch (\Throwable $e) {
            Log::error('MQTT verzenden mislukt: '.$e->getMessage());

            return back()->with(
                'error',
                'Versturen naar de Solar Tracker is mislukt. Controleer de MQTT-instellingen.'
            );
        }
    }
}
