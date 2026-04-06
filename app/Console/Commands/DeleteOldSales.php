<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Sale;

class DeleteOldSales extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'oldsales';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete old sales';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $datetodelete = Carbon::now()->format('Y-m-d h:m:i') . ' 00:00:00';
        $dateNow = Carbon::now();
        $dateNowStart = Carbon::now()->startOfDay();
        $dateNowStart_1 = Carbon::now()->startOfDay()->subDays(1);
        
        $totalDeleted = Sale::where('is_valide', 0)
                                    ->whereNull('delivery_status')
                                    ->whereNull('exported')
                                    ->whereNull('export')
                                    ->whereDate('created_at', '<', $dateNowStart_1)
                                    ->count();
        Sale::where('is_valide', 0)
                    ->whereNull('delivery_status')
                    ->whereNull('exported')
                    ->whereNull('export')
                    ->whereDate('created_at', '<', $dateNowStart_1)
                    ->delete();
                                    
        Log::info('Number of sales to be deleted : {totalDeleted}', ['totalDeleted' => $totalDeleted]);
        Log::info('===================================================');
    }
}
