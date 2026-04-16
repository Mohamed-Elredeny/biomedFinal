<?php

namespace App\Console\Commands;

use App\Models\Equipment;
use App\Models\Workorder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AnalyzeEquipmentPatterns extends Command
{
    protected $signature = 'ai:analyze-equipment';
    protected $description = 'Analyze equipment failure patterns and generate recommendations (On-Premise AI)';

    public function handle()
    {
        $this->info('Starting equipment analysis...');

        $this->analyzeRecurringFailures();
        $this->analyzeConsumptionPatterns();
        $this->analyzePredictiveMaintenance();

        $this->info("\nAnalysis complete.");
    }

    protected function analyzeRecurringFailures()
    {
        $this->info("\n--- Recurring Failure Analysis ---");

        $recurringFailures = Workorder::where('type', 'Corrective')
            ->whereYear('wo_date', now()->year)
            ->groupBy('equipment_id')
            ->havingRaw('COUNT(*) >= 3')
            ->select('equipment_id', DB::raw('COUNT(*) as failure_count'))
            ->get();

        foreach ($recurringFailures as $item) {
            $equip = Equipment::find($item->equipment_id);
            if (!$equip) continue;

            $this->warn("CRITICAL: Equipment {$equip->code} has {$item->failure_count} failures this year.");

            if ($equip->class !== 'A') {
                $this->line("  -> Recommendation: Consider upgrading to Class A (Critical Asset)");
            }

            if ($equip->install_date) {
                $age = now()->diffInYears($equip->install_date);
                if ($age > 10) {
                    $this->line("  -> Recommendation: Equipment is {$age} years old. Consider replacement.");
                }
            }

            $ppmCount = Workorder::where('equipment_id', $item->equipment_id)
                ->where('type', 'PPM')
                ->whereYear('wo_date', now()->year)
                ->count();
            if ($ppmCount < 2) {
                $this->line("  -> Recommendation: Increase PPM frequency (currently {$ppmCount} this year).");
            }
        }
    }

    protected function analyzeConsumptionPatterns()
    {
        $this->info("\n--- Consumption Analysis ---");

        $highConsumption = DB::table('ink_requests')
            ->whereYear('created_at', now()->year)
            ->where('ink_type', 'device')
            ->groupBy('equipment_id')
            ->havingRaw('COUNT(*) > 6')
            ->select('equipment_id', DB::raw('COUNT(*) as request_count'))
            ->get();

        foreach ($highConsumption as $item) {
            $equip = Equipment::find($item->equipment_id);
            if ($equip) {
                $this->warn("HIGH CONSUMPTION: Equipment {$equip->code} has {$item->request_count} ink requests this year.");
            }
        }
    }

    protected function analyzePredictiveMaintenance()
    {
        $this->info("\n--- Predictive Maintenance ---");

        $allEquipment = Equipment::where('retire', false)
            ->where('eq_status', true)
            ->get();

        foreach ($allEquipment as $equip) {
            $failures = Workorder::where('equipment_id', $equip->id)
                ->where('type', 'Corrective')
                ->orderBy('wo_date', 'desc')
                ->take(5)
                ->get();

            if ($failures->count() < 3) continue;

            $intervals = [];
            for ($i = 0; $i < $failures->count() - 1; $i++) {
                if ($failures[$i]->wo_date && $failures[$i + 1]->wo_date) {
                    $intervals[] = $failures[$i + 1]->wo_date->diffInDays($failures[$i]->wo_date);
                }
            }

            if (count($intervals) < 2) continue;

            $avgRecent = array_sum(array_slice($intervals, 0, 2)) / 2;
            $avgOlder = array_sum(array_slice($intervals, -2)) / 2;

            if ($avgOlder > 0 && $avgRecent < $avgOlder * 0.7) {
                $this->error("PREDICT: Equipment {$equip->code} failure frequency is INCREASING. Avg interval dropped from {$avgOlder} to {$avgRecent} days.");
                $this->line("  -> Recommendation: Schedule immediate preventive maintenance.");
            }
        }
    }
}
