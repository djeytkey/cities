<?php

namespace App\Console\Commands;

use App\City;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class SyncOzoneCities extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ozone:cities-sync {--dry-run : Simulate sync without writing to database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync cities from Ozone API using exact uppercase name matching';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $dryRun = (bool) $this->option('dry-run');

        $response = Http::timeout(30)->get('https://api.ozonexpress.ma/cities');

        if (!$response->successful()) {
            $this->error('Ozone API request failed with status: ' . $response->status());
            return 1;
        }

        $payload = $response->json();
        $apiCities = data_get($payload, 'CITIES', []);

        if (!is_array($apiCities) || empty($apiCities)) {
            $this->error('Invalid Ozone API payload: missing CITIES data.');
            return 1;
        }

        $existingCities = City::all();
        $existingByName = [];

        foreach ($existingCities as $city) {
            $existingByName[$this->normalizeName($city->name)] = $city;
        }

        $apiNames = [];
        $created = 0;
        $updated = 0;
        $unchanged = 0;

        $syncClosure = function () use (
            $apiCities,
            $dryRun,
            &$existingByName,
            &$apiNames,
            &$created,
            &$updated,
            &$unchanged
        ) {
            foreach ($apiCities as $apiCity) {
                $name = $this->normalizeName((string) data_get($apiCity, 'NAME', ''));
                $livraison = (string) data_get($apiCity, 'DELIVERED-PRICE', '');

                if ($name === '') {
                    continue;
                }

                $apiNames[] = $name;
                $localCity = $existingByName[$name] ?? null;

                if (!$localCity) {
                    $localCity = new City();
                    $localCity->name = $name;
                    $localCity->livraison = $livraison;
                    $created++;

                    if (!$dryRun) {
                        $localCity->save();
                        $existingByName[$name] = $localCity;
                    }
                    continue;
                }

                $hasChanged = ((string) $localCity->name !== $name)
                    || ((string) $localCity->livraison !== $livraison);

                if ($hasChanged) {
                    $updated++;
                    if (!$dryRun) {
                        $localCity->name = $name;
                        $localCity->livraison = $livraison;
                        $localCity->save();
                    }
                } else {
                    $unchanged++;
                }
            }
        };

        if ($dryRun) {
            $syncClosure();
        } else {
            DB::transaction($syncClosure);
        }

        $this->syncApiEcarts($apiCities, $dryRun);

        $apiNames = array_unique($apiNames);
        $localNormalizedNames = $existingCities->map(function ($city) {
            return $this->normalizeName($city->name);
        })->all();
        $notFoundInApi = array_values(array_diff($localNormalizedNames, $apiNames));

        $this->info($dryRun ? 'Ozone cities dry-run completed (no DB writes).' : 'Ozone cities sync completed.');
        $this->line('API cities: ' . count($apiCities));
        $this->line(($dryRun ? 'Would create: ' : 'Created: ') . $created);
        $this->line(($dryRun ? 'Would update: ' : 'Updated: ') . $updated);
        $this->line('Unchanged: ' . $unchanged);
        $this->line('Local cities not found in API (kept as-is): ' . count($notFoundInApi));

        return 0;
    }

    /**
     * Normalize city name to strict uppercase key/value.
     *
     * @param string $value
     * @return string
     */
    protected function normalizeName($value)
    {
        $value = trim((string) $value);
        return mb_strtoupper($value, 'UTF-8');
    }

    /**
     * Fill api_ecarts table with API vs local cities diff.
     *
     * @param array $apiCities
     * @param bool $dryRun
     * @return void
     */
    protected function syncApiEcarts(array $apiCities, $dryRun)
    {
        if (!Schema::hasTable('api_ecarts')) {
            $this->warn('Table api_ecarts is missing. Run migrations to enable diff export.');
            return;
        }

        $apiByName = [];
        foreach ($apiCities as $apiCity) {
            $apiName = $this->normalizeName((string) data_get($apiCity, 'NAME', ''));
            $apiId = data_get($apiCity, 'ID');

            if ($apiName === '') {
                continue;
            }

            $apiByName[$apiName] = [
                'id_api' => is_null($apiId) ? null : (int) $apiId,
                'name_api' => $apiName,
            ];
        }

        $citiesByName = [];
        foreach (City::all() as $city) {
            $cityName = $this->normalizeName((string) $city->name);
            if ($cityName === '') {
                continue;
            }

            $citiesByName[$cityName] = [
                'id_cities' => (int) $city->id,
                'name_cities' => $cityName,
            ];
        }

        $allNames = array_unique(array_merge(array_keys($apiByName), array_keys($citiesByName)));
        $rows = [];
        $now = now();

        foreach ($allNames as $name) {
            $inApi = isset($apiByName[$name]);
            $inCities = isset($citiesByName[$name]);

            if ($inApi && $inCities) {
                $source = 'api+cities';
            } elseif ($inApi) {
                $source = 'api';
            } else {
                $source = 'cities';
            }

            $rows[] = [
                'id_cities' => $inCities ? $citiesByName[$name]['id_cities'] : null,
                'name_cities' => $inCities ? $citiesByName[$name]['name_cities'] : null,
                'id_api' => $inApi ? $apiByName[$name]['id_api'] : null,
                'name_api' => $inApi ? $apiByName[$name]['name_api'] : null,
                'source' => $source,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (!$dryRun) {
            DB::table('api_ecarts')->truncate();
            if (!empty($rows)) {
                DB::table('api_ecarts')->insert($rows);
            }
        }

        $this->line(($dryRun ? 'Would fill' : 'Filled') . ' api_ecarts rows: ' . count($rows));
    }
}
