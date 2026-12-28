<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use PhpMqtt\Client\Facades\MQTT;

class ListenForSolarTrackerStatus extends Command
{
    protected $signature = 'solartracker:listen';

    protected $description = 'Luistert naar de status van de Solar Tracker';

    /**
     * Ontvangt MQTT-statusberichten van de tracker en bewaart de modus in de cache.
     */
    public function handle()
    {
        $this->info('Verbinden met EMQX...');

        try {
            $mqtt = MQTT::connection('listener');

            $mqtt->subscribe('solartracker/status', function ($topic, $message) {
                $this->info('Ontvangen status: '.$message);

                // Bewaar de ontvangen status in Laravel.
                Cache::put('solartracker_status', $message);
            }, 0);

            $this->info('Luisteren naar solartracker/status...');

            // Blijf luisteren naar nieuwe berichten.
            $mqtt->loop(true);

        } catch (\Throwable $e) {
            $this->error('MQTT fout: '.$e->getMessage());

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
