<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

// Controller die de bediening van de servo's via MQTT afhandelt
class ServoController extends Controller
{
    // Toont de hoofdpagina met de bediening voor de servo's
    public function index()
    {
        return view('servo');
    }

    // Verwerkt een verzoek om een servo naar een opgegeven hoek te draaien via EMQX (MQTT)
    public function move(Request $request)
    {
        // Bepaalt de maximale hoek op basis van welke servo is gekozen
        $servo = $request->input('servo');
        $maxHoek = $servo === 'servo1' ? 35 : 180;

        // Valideert of de servo en hoek binnen de toegestane grenzen vallen
        $validated = $request->validate([
            'servo' => ['required', 'in:servo1,servo2'],
            'hoek' => ['required', 'numeric', 'min:0', 'max:' . $maxHoek],
        ]);

        // Rondt de hoek af naar een heel getal en bouwt het MQTT-topic en broker-instellingen op
        $hoek = (int) round((float) $validated['hoek']);
        $topic = 'mijnproject/pico/' . $validated['servo'];
        $broker = config('services.mqtt.servo');
        $clientId = 'laravel-servo-' . uniqid();

        try {
            // Configureert de beveiligde MQTT-verbinding met inloggegevens
            $connectionSettings = (new ConnectionSettings)
                ->setUsername($broker['username'])
                ->setPassword($broker['password'])
                ->setUseTls(true)
                ->setTlsSelfSignedAllowed(true)
                ->setTlsVerifyPeer(false);

            // Maakt verbinding, publiceert de hoek als signaal en sluit de verbinding netjes af
            $mqtt = new MqttClient($broker['host'], (int) $broker['port'], $clientId);
            $mqtt->connect($connectionSettings, true);
            $mqtt->publish($topic, (string) $hoek, 0);
            $mqtt->disconnect();

            // Stuurt een succesmelding terug als JSON
            $message = "Signaal voor {$validated['servo']} verzonden naar EMQX: {$hoek} graden!";

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'ok' => true,
                    'servo' => $validated['servo'],
                    'hoek' => $hoek,
                    'message' => $message,
                ]);
            }

            return back()->with('status', $message);
        } catch (\Exception $e) {
            // Vangt verbindings- of MQTT-fouten op en geeft een foutmelding terug
            $errorMessage = 'EMQX Fout: ' . $e->getMessage();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'ok' => false,
                    'message' => $errorMessage,
                ], 500);
            }

            return back()->with('error', $errorMessage);
        }
    }
}
