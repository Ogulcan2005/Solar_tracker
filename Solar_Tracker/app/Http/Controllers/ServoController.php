<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

class ServoController extends Controller
{
    public function index()
    {
        return view('servo');
    }

    public function move(Request $request)
    {
        $servo = $request->input('servo');
        $maxHoek = $servo === 'servo1' ? 35 : 180;

        $validated = $request->validate([
            'servo' => ['required', 'in:servo1,servo2'],
            'hoek' => ['required', 'numeric', 'min:0', 'max:' . $maxHoek],
        ]);

        $hoek = (int) round((float) $validated['hoek']);
        $topic = 'mijnproject/pico/' . $validated['servo'];

        $broker = config('services.mqtt.servo');
        $clientId = 'laravel-servo-' . uniqid();

        try {
            $connectionSettings = (new ConnectionSettings)
                ->setUsername($broker['username'])
                ->setPassword($broker['password'])
                ->setUseTls(true)
                ->setTlsSelfSignedAllowed(true)
                ->setTlsVerifyPeer(false);

            $mqtt = new MqttClient($broker['host'], (int) $broker['port'], $clientId);
            $mqtt->connect($connectionSettings, true);
            $mqtt->publish($topic, (string) $hoek, 0);
            $mqtt->disconnect();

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