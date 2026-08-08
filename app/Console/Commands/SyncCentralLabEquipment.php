<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\Site;
use App\Models\Equipname;
use App\Models\Manufacturer;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Imports / updates Central-Lab equipment from an Excel workbook
 * (default: public/CentralLabInstruments.xlsx).
 *
 * Each row is matched to equipment by its `ID` column:
 *   - existing id  -> UPDATE the central-lab metadata
 *   - missing id   -> INSERT a new device with that explicit id
 *
 * The "Department" column drives `lab_specialty` (chemistry | toxicology |
 * dna_casework | dna_database) which, together with is_central_lab = 1, is
 * what makes a device appear in the Calibration analysis / Form-2 pickers.
 *
 * Writes go through the query builder on purpose, to bypass the Equipment
 * `updating` model hook (which would rewrite created_at from install_date
 * and re-run retire/transfer validation on unrelated metadata edits).
 *
 * Dry-run by default; pass --apply to write inside a transaction.
 */
class SyncCentralLabEquipment extends Command
{
    protected $signature = 'equipment:sync-central-lab
                            {file? : Path to the .xlsx (default public/CentralLabInstruments.xlsx)}
                            {--apply : Actually write to the database (otherwise dry-run)}';

    protected $description = 'Sync/insert Central-Lab equipment from an Excel sheet (is_central_lab + lab_specialty + identity fields)';

    /** Excel "Department" -> equipment.lab_specialty enum. Unmapped -> null. */
    private const SPECIALTY_MAP = [
        'CHEMISTRY'    => 'chemistry',
        'TOXICOLOGY'   => 'toxicology',
        'DNA CASEWORK' => 'dna_casework',
        'DNA DATABASE' => 'dna_database',
    ];

    public function handle(): int
    {
        $path = $this->argument('file') ?: public_path('CentralLabInstruments.xlsx');
        if (!is_file($path)) {
            $this->error("File not found: {$path}");
            return self::FAILURE;
        }
        $apply = (bool) $this->option('apply');

        $rows = $this->readRows($path);
        $this->info('Read ' . count($rows) . " data rows from " . basename($path));

        // Central Lab site
        $site = Site::where('name_en', 'Central Lab')->orWhere('name_ar', 'Central Lab')->first();
        if (!$site) {
            $this->error('No site named "Central Lab" found. Aborting.');
            return self::FAILURE;
        }
        $siteId = $site->id;
        $this->line("Central Lab site_id = {$siteId}");

        // Case-insensitive lookup maps for relational fields.
        $equipMap = $this->lookupMap(Equipname::all());
        $manufMap = $this->lookupMap(Manufacturer::all());

        $existingIds = DB::table('equipment')->pluck('id')->flip(); // id => key

        $plan = [
            'update' => [], 'insert' => [],
            'newEquipnames' => [], 'newManufacturers' => [],
            'specialty' => [],
        ];

        foreach ($rows as $i => $r) {
            $id    = (int) $r['ID'];
            $code  = trim((string) $r['Code']);
            $ename = trim((string) $r['Equip Name']);
            $mname = trim((string) $r['Manufacturer']);
            $model = $this->nz($r['Model']);
            $sn    = $this->nz($r['SN']);
            $class = trim((string) $r['Class']) ?: 'C';
            $specialty = $this->specialty($r['Department']);

            // resolve / queue lookups (case-insensitive by name_en or name_ar)
            $eid = $equipMap[$this->k($ename)] ?? null;
            if ($eid === null) { $plan['newEquipnames'][$this->k($ename)] = $ename; }
            $mid = $manufMap[$this->k($mname)] ?? null;
            if ($mid === null) { $plan['newManufacturers'][$this->k($mname)] = $mname; }

            $attrs = [
                'code'           => $code,
                'model'          => $model ?: 'NA',
                'serial_number'  => $sn ?: 'NA',
                'class'          => $class,
                'site_id'        => $siteId,
                'is_central_lab' => 1,
                'lab_specialty'  => $specialty,
                // equipname_id / manufacturer_id resolved at write time
            ];

            $plan['specialty'][$specialty ?? '(none)'] = ($plan['specialty'][$specialty ?? '(none)'] ?? 0) + 1;

            $entry = compact('id', 'code', 'ename', 'mname', 'attrs') + ['eid' => $eid, 'mid' => $mid];
            if ($existingIds->has($id)) {
                $plan['update'][] = $entry;
            } else {
                $plan['insert'][] = $entry;
            }
        }

        $this->report($plan);

        if (!$apply) {
            $this->newLine();
            $this->warn('DRY-RUN. No changes written. Re-run with --apply to commit.');
            return self::SUCCESS;
        }

        return $this->apply($plan, $siteId);
    }

    private function apply(array $plan, int $siteId): int
    {
        $now = now();
        DB::beginTransaction();
        try {
            // 1) create missing lookups, then re-resolve ids
            foreach ($plan['newEquipnames'] as $name) {
                Equipname::create(['name_en' => $name, 'name_ar' => $name, 'created_by' => 1]);
            }
            foreach ($plan['newManufacturers'] as $name) {
                Manufacturer::create(['name_en' => $name, 'name_ar' => $name, 'created_by' => 1]);
            }
            $equipMap = $this->lookupMap(Equipname::all());
            $manufMap = $this->lookupMap(Manufacturer::all());

            $upd = 0;
            foreach ($plan['update'] as $e) {
                $attrs = $e['attrs'];
                $attrs['equipname_id']   = $equipMap[$this->k($e['ename'])];
                $attrs['manufacturer_id'] = $manufMap[$this->k($e['mname'])];
                $attrs['updated_at'] = $now;
                DB::table('equipment')->where('id', $e['id'])->update($attrs);
                $upd++;
            }

            $ins = 0;
            foreach ($plan['insert'] as $e) {
                $attrs = $e['attrs'];
                $attrs['id'] = $e['id'];
                $attrs['equipname_id']   = $equipMap[$this->k($e['ename'])];
                $attrs['manufacturer_id'] = $manufMap[$this->k($e['mname'])];
                $attrs['created_at'] = $now;
                $attrs['updated_at'] = $now;
                DB::table('equipment')->insert($attrs);
                $ins++;
            }

            DB::commit();
            $this->newLine();
            $this->info("APPLIED: {$upd} updated, {$ins} inserted, "
                . count($plan['newEquipnames']) . ' equipnames + '
                . count($plan['newManufacturers']) . ' manufacturers created.');
            return self::SUCCESS;
        } catch (\Throwable $ex) {
            DB::rollBack();
            $this->error('Rolled back. ' . $ex->getMessage());
            return self::FAILURE;
        }
    }

    private function report(array $plan): void
    {
        $this->newLine();
        $this->line('<info>Plan:</info>');
        $this->table(['Action', 'Count'], [
            ['Update existing equipment', count($plan['update'])],
            ['Insert new equipment',      count($plan['insert'])],
            ['Create equipnames',         count($plan['newEquipnames'])],
            ['Create manufacturers',      count($plan['newManufacturers'])],
        ]);
        if ($plan['newEquipnames']) {
            $this->line('New equipnames: ' . implode(' | ', $plan['newEquipnames']));
        }
        if ($plan['newManufacturers']) {
            $this->line('New manufacturers: ' . implode(' | ', $plan['newManufacturers']));
        }
        $this->line('lab_specialty distribution: ' . json_encode($plan['specialty']));
        if ($plan['insert']) {
            $this->newLine();
            $this->line('<info>New devices to insert:</info>');
            $this->table(
                ['id', 'code', 'equip name', 'specialty'],
                array_map(fn($e) => [$e['id'], $e['code'], $e['ename'], $e['attrs']['lab_specialty'] ?? '-'], $plan['insert'])
            );
        }
    }

    /** Build lower(name)=>id map from name_en and name_ar. */
    private function lookupMap($collection): array
    {
        $map = [];
        foreach ($collection as $m) {
            if ($m->name_en !== null && trim((string) $m->name_en) !== '') $map[$this->k($m->name_en)] = $m->id;
            if ($m->name_ar !== null && trim((string) $m->name_ar) !== '') $map[$this->k($m->name_ar)] = $m->id;
        }
        return $map;
    }

    private function specialty($dept): ?string
    {
        $key = strtoupper(preg_replace('/\s+/', ' ', trim((string) $dept)));
        return self::SPECIALTY_MAP[$key] ?? null;
    }

    /** normalise a lookup key (trim + collapse spaces + lower) */
    private function k($s): string
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $s)));
    }

    /** null/blank/"NA" -> '' */
    private function nz($v): string
    {
        $v = trim((string) $v);
        return $v;
    }

    private function readRows(string $path): array
    {
        $sheet = IOFactory::load($path)->getActiveSheet();
        $matrix = $sheet->toArray(null, true, true, false); // 0-indexed cols
        $header = array_map(fn($h) => trim((string) $h), array_shift($matrix));
        $rows = [];
        foreach ($matrix as $line) {
            $assoc = [];
            $blank = true;
            foreach ($header as $ci => $h) {
                $val = $line[$ci] ?? null;
                if ($val !== null && trim((string) $val) !== '') $blank = false;
                $assoc[$h] = $val;
            }
            if (!$blank && isset($assoc['ID']) && trim((string) $assoc['ID']) !== '') {
                $rows[] = $assoc;
            }
        }
        return $rows;
    }
}
