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
    protected $description = 'Build API vs cities diff into api_ecarts without changing cities/sales';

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

        $rowsCount = $this->syncApiEcarts($apiCities, $dryRun);

        $this->info($dryRun ? 'Dry-run completed (no DB writes).' : 'Sync completed.');
        $this->line('API cities: ' . count($apiCities));
        $this->line(($dryRun ? 'Would fill' : 'Filled') . ' api_ecarts rows: ' . $rowsCount);
        $this->line('Cities table: unchanged');
        $this->line('Sales table: unchanged');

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
     * @return int
     */
    protected function syncApiEcarts(array $apiCities, $dryRun)
    {
        if (!Schema::hasTable('api_ecarts')) {
            $this->warn('Table api_ecarts is missing. Run migrations to enable diff export.');
            return 0;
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
        return count($rows);
    }
}
