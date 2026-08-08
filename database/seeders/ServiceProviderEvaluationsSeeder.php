<?php

namespace Database\Seeders;

use App\Models\ServiceProviderEvaluation;
use Illuminate\Database\Seeder;

/**
 * Seeds Form-3 evaluations from نموذج معايرة 3.doc (2 providers, 5 rows).
 * Idempotent — wipes the table first since the source doc is the authority.
 */
class ServiceProviderEvaluationsSeeder extends Seeder
{
    public function run(): void
    {
        // Only seed if empty so we don't clobber admin edits on re-run.
        if (ServiceProviderEvaluation::count() > 0) {
            return;
        }

        $rows = [
            // التوريدات الحديثة - 013859288
            ['التوريدات الحديثة', '013859288', '2026-03-03', 'معايرة(HPLC)',  '2026-03-03'],
            ['التوريدات الحديثة', '013859288', '2026-03-03', 'معايرة (GCMS)', '2026-03-03'],
            ['التوريدات الحديثة', '013859288', '2026-03-03', 'معايرة(FTIR)',  '2026-03-03'],

            // دارالزهراوي - 0112305533
            ['دارالزهراوي', '0112305533', '2026-03-03', 'معايرة(LC-MS/MS)', '2026-03-03'],
            ['دارالزهراوي', '0112305533', '2026-03-03', 'معايرة (GCMS)',    '2026-03-03'],
        ];

        foreach ($rows as [$name, $phone, $date, $type, $perfDate]) {
            ServiceProviderEvaluation::create([
                'provider_name'    => $name,
                'provider_phone'   => $phone,
                'record_date'      => $date,
                'service_type'     => $type,
                'performance_date' => $perfDate,
                'score_dealing'    => 25,
                'score_quality'    => 25,
                'score_followup'   => 25,
                'score_commitment' => 25,
            ]);
        }
    }
}
