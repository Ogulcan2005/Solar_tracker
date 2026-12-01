<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SolarMeasurementSeeder extends Seeder
{
    private const BATCH_SIZE = 500;

    private const CSV_FILE = 'zonvolgend_zonnepaneel_1week.csv';

    private const REQUIRED_COLUMNS = [
        'Datum_Tijd',
        'Opbrengst_Watt',
        'Positie_Actuator_1',
        'Positie_Actuator_2',
        'Status',
        'Verbruik_Actuator_1_Watt',
        'Verbruik_Actuator_2_Watt',
        'Windsnelheid_kmh',
    ];

    public function run(): void
    {
        $path = database_path('seeders/'.self::CSV_FILE);
        $file = fopen($path, 'r');

        if ($file === false) {
            throw new RuntimeException("CSV-bestand kon niet worden geopend: {$path}");
        }

        try {
            $this->importCsv($file);
        } finally {
            fclose($file);
        }
    }

    /**
     * @param resource $file
     */
    private function importCsv($file): void
    {
        DB::transaction(function () use ($file): void {
            $header = fgetcsv($file, 0, ',', '"', '');

            if ($header === false) {
                throw new RuntimeException('Het CSV-bestand is leeg.');
            }

            $columns = array_flip(array_map('trim', $header));
            foreach (self::REQUIRED_COLUMNS as $column) {
                if (! array_key_exists($column, $columns)) {
                    throw new RuntimeException("Verplichte CSV-kolom ontbreekt: {$column}");
                }
            }

            DB::table('solar_measurements')->delete();

            $batch = [];
            $line = 1;
            $imported = 0;
            $timestamp = now()->toDateTimeString();

            while (($values = fgetcsv($file, 0, ',', '"', '')) !== false) {
                $line++;
                if (count($values) !== count($header)) {
                    throw new RuntimeException("Ongeldige CSV-regel: {$line}");
                }

                $measurement = fn (string $column): string => trim($values[$columns[$column]]);
                $yield = $this->number($measurement('Opbrengst_Watt'), $line, 'Opbrengst_Watt');
                $actuator1Position = $this->number($measurement('Positie_Actuator_1'), $line, 'Positie_Actuator_1');
                $actuator2Position = $this->number($measurement('Positie_Actuator_2'), $line, 'Positie_Actuator_2');
                $actuator1Power = $this->number($measurement('Verbruik_Actuator_1_Watt'), $line, 'Verbruik_Actuator_1_Watt');
                $actuator2Power = $this->number($measurement('Verbruik_Actuator_2_Watt'), $line, 'Verbruik_Actuator_2_Watt');
                $windSpeed = $this->number($measurement('Windsnelheid_kmh'), $line, 'Windsnelheid_kmh');
                $measurementTime = $measurement('Datum_Tijd');
                $status = $measurement('Status');

                if ($measurementTime === '' || $status === '') {
                    throw new RuntimeException("Tijdstip of status ontbreekt op CSV-regel {$line}.");
                }

                $position = ($actuator1Position + $actuator2Position) / 2;
                $motorPower = $actuator1Power + $actuator2Power;

                $batch[] = [
                    'measurement_time' => $measurementTime,
                    'status' => $status,
                    'position' => $position,
                    'angle' => $position,
                    'power_watt' => $yield,
                    'energy_wh' => $yield / 120,
                    'motor_power_watt' => $motorPower,
                    'net_power_watt' => $yield - $motorPower,
                    'actuator_1_power_watt' => $actuator1Power,
                    'actuator_2_power_watt' => $actuator2Power,
                    'wind_speed_kmh' => $windSpeed,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];

                if (count($batch) === self::BATCH_SIZE) {
                    DB::table('solar_measurements')->insert($batch);
                    $imported += count($batch);
                    $batch = [];
                }
            }

            if ($batch !== []) {
                DB::table('solar_measurements')->insert($batch);
                $imported += count($batch);
            }

            if ($imported === 0) {
                throw new RuntimeException('Het CSV-bestand bevat geen meetgegevens.');
            }
        });
    }

    private function number(string $value, int $line, string $column): float
    {
        if (! is_numeric($value)) {
            throw new RuntimeException("Ongeldige numerieke waarde voor {$column} op CSV-regel {$line}.");
        }

        return (float) $value;
    }
}
