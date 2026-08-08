<?php

namespace Database\Seeders;

use App\Models\AuxiliaryInstrument;
use Illuminate\Database\Seeder;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Seed the auxiliary_instruments table from
 * "public/nmazg el m3aira/LPD Calibration list MIS.xlsx".
 *
 * Sheet columns: Instrument Name | Chemistry | Tox | DNA Case work | DNA Data base | Total Qty
 *
 * We create one row per (instrument, section) where qty > 0. Idempotent —
 * uses updateOrCreate so re-running just refreshes quantities.
 */
class AuxiliaryInstrumentsSeeder extends Seeder
{
    public function run(): void
    {
        $path = base_path('public/nmazg el m3aira/LPD Calibration list MIS.xlsx');
        if (!file_exists($path)) {
            $this->command->error('LPD Calibration list not found at: ' . $path);
            return;
        }

        $sheet = IOFactory::createReader('Xlsx')->load($path)->getActiveSheet();
        $rows  = $sheet->toArray(null, true, true, true);

        // Header → column-letter map
        $header = $rows[1] ?? [];
        $colMap = [];
        foreach ($header as $col => $value) {
            $name = trim((string) $value);
            if ($name === 'Instrument Name')  $colMap['name']       = $col;
            if ($name === 'Chemistry')        $colMap['chemistry']  = $col;
            if ($name === 'Tox')              $colMap['toxicology'] = $col;
            if ($name === 'DNA Case work')    $colMap['dna_casework']= $col;
            if ($name === 'DNA Data base')    $colMap['dna_database']= $col;
        }

        $created = 0;
        $skipped = 0;

        foreach ($rows as $i => $row) {
            if ($i === 1) continue;  // header row
            $name = trim((string) ($row[$colMap['name']] ?? ''));
            if ($name === '' || strcasecmp($name, 'Total') === 0) continue;

            foreach (['chemistry', 'toxicology', 'dna_casework', 'dna_database'] as $section) {
                $qty = (int) ($row[$colMap[$section] ?? null] ?? 0);
                if ($qty <= 0) {
                    $skipped++;
                    continue;
                }

                AuxiliaryInstrument::updateOrCreate(
                    ['instrument_name' => $name, 'section' => $section],
                    ['quantity' => $qty]
                );
                $created++;
            }
        }

        $this->command->info("Auxiliary instruments seeded: {$created} rows, {$skipped} skipped (qty=0).");
    }
}
