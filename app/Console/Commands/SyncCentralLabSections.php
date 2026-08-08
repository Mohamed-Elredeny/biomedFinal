<?php

namespace App\Console\Commands;

use App\Models\Equipment;
use App\Models\Site;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Assigns every Central-Lab device to its laboratory section, from the
 * engineer's department sheet (default: public/CentralLabInstruments (1)Final.xlsx).
 *
 * This is the "which section owns which device" list. Rows are matched to
 * equipment by the **Code** column (= equipment.code; older sheets spell it
 * "MOI Code"), and the **Department** column drives `equipment.lab_specialty` —
 * the field every central-lab picker and the per-specialty visibility rule read
 * (see Equipment::LAB_SECTIONS and Equipment::scopeVisibleTo()).
 *
 * A department of «NA» or «IT SERVICE» is not a gap in the sheet: it means the
 * device belongs to the laboratory as a whole rather than to one section, and
 * it is stored as a null `lab_specialty` that EVERY section can see. See
 * self::NO_SECTION.
 *
 * Complements `equipment:sync-central-lab`, which imports the full instrument
 * inventory keyed by ID. This one only (re)assigns sections + the central-lab
 * flag, so it is safe to re-run whenever a corrected sheet arrives.
 *
 * Devices that are central-lab in the database but absent from the sheet are
 * REPORTED and left untouched — never silently unflagged or deleted.
 *
 * Dry-run by default; pass --apply to write inside a transaction.
 *
 * NOTE: this command needs a shell, and the production host is deployed by
 * uploading files — nobody runs artisan there. So the same assignment also
 * exists as a snapshot in {@see \App\Support\CentralLabSections}, which
 * EnsureLabSectionsSynced applies on the first web request after a deploy. This
 * command stays the reviewable, Excel-driven path: run it here to see the plan,
 * then regenerate that snapshot and bump its VERSION in the same commit.
 */
class SyncCentralLabSections extends Command
{
    protected $signature = 'equipment:sync-lab-sections
                            {file? : Path to the .xlsx (default public/CentralLabInstruments (1)Final.xlsx)}
                            {--sheet= : Worksheet name (defaults to the first sheet holding the expected columns)}
                            {--apply : Actually write to the database (otherwise dry-run)}';

    protected $description = 'Assign Central-Lab devices to their laboratory section from the department sheet (Code -> Department)';

    private const DEFAULT_FILE = 'CentralLabInstruments (1)Final.xlsx';

    /**
     * Sheet "Dept." -> equipment.lab_specialty.
     *
     * Keys are upper-cased with whitespace collapsed, so "DNA  DATABASE" and
     * "Data Base" both land on the same section. Unmapped -> reported, skipped.
     */
    private const SECTION_MAP = [
        'CHEMISTRY'    => 'chemistry',
        'TOXICOLOGY'   => 'toxicology',
        'CASE WORK'    => 'dna_casework',
        'CASEWORK'     => 'dna_casework',
        'DNA CASE WORK' => 'dna_casework',
        'DNA CASEWORK' => 'dna_casework',
        'DATA BASE'    => 'dna_database',
        'DATABASE'     => 'dna_database',
        'DNA DATA BASE' => 'dna_database',
        'DNA DATABASE' => 'dna_database',
        'NGS'          => 'ngs',
    ];

    /**
     * Departments that mean "this device belongs to no single section".
     *
     * The sheet's «NA» rows are the laboratory's SHARED kit — fume hoods,
     * freezers, refrigerators, ovens, pH meters, centrifuges — and «IT SERVICE»
     * is the IT placeholder device. They are stored with a null `lab_specialty`,
     * which Equipment::scopeVisibleTo() reads as "every section sees this".
     *
     * Distinct from an UNMAPPED department, which is a spelling the sheet author
     * and this map disagree on: those are reported and left untouched, because
     * guessing would silently move a device out of its section.
     */
    private const NO_SECTION = ['NA', 'N/A', 'NONE', 'IT SERVICE', '-'];

    /** Accepted header spellings for the two columns we need. */
    private const CODE_HEADERS = ['MOI Code', 'MOI CODE', 'Code'];
    private const DEPT_HEADERS = ['Dept.', 'Dept', 'Department'];

    public function handle(): int
    {
        $path = $this->argument('file') ?: public_path(self::DEFAULT_FILE);
        if (! is_file($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        [$rows, $sheetName] = $this->readRows($path);
        if ($rows === null) {
            $this->error('No worksheet with both a code column (' . implode(' / ', self::CODE_HEADERS)
                . ') and a department column (' . implode(' / ', self::DEPT_HEADERS) . ').');

            return self::FAILURE;
        }

        $this->info('Read ' . count($rows) . ' rows from ' . basename($path) . " [{$sheetName}]");

        // Resolve the Central Lab site so imported devices land on it.
        $siteId = Site::where('name_en', 'Central Lab')->orWhere('name_ar', 'Central Lab')->value('id')
            ?: Site::CENTRAL_LAB_SITE_ID;

        // code (normalised) => [id, lab_specialty, is_central_lab, site_id]
        $byCode = [];
        foreach (DB::table('equipment')->select('id', 'code', 'lab_specialty', 'is_central_lab', 'site_id')->get() as $e) {
            $byCode[$this->k($e->code)] = $e;
        }

        $plan = [
            'change'    => [],   // section differs -> update
            'flagOnly'  => [],   // section already right, but not flagged central-lab / wrong site
            'unchanged' => 0,
            'unmapped'  => [],   // Dept. neither in SECTION_MAP nor NO_SECTION
            'missing'   => [],   // code not in the equipment table
            'dist'      => [],
        ];

        foreach ($rows as $r) {
            $code = trim((string) $r['code']);
            if ($code === '') {
                continue;
            }

            $section = $this->section($r['dept']);
            if ($section === false) {
                $plan['unmapped'][] = $code . ' (' . trim((string) $r['dept']) . ')';

                continue;
            }

            // null is a real answer here — the shared, section-less lab kit.
            $plan['dist'][$section ?? '(shared)'] = ($plan['dist'][$section ?? '(shared)'] ?? 0) + 1;

            $eq = $byCode[$this->k($code)] ?? null;
            if (! $eq) {
                $plan['missing'][] = $code;

                continue;
            }

            $needsFlag = ! $eq->is_central_lab || (int) $eq->site_id !== (int) $siteId;

            if (($eq->lab_specialty ?: null) !== $section) {
                $plan['change'][] = [
                    'id'   => $eq->id,
                    'code' => $code,
                    'from' => $eq->lab_specialty ?: '(shared)',
                    'to'   => $section,
                ];
            } elseif ($needsFlag) {
                $plan['flagOnly'][] = ['id' => $eq->id, 'code' => $code, 'to' => $section];
            } else {
                $plan['unchanged']++;
            }
        }

        // Central-lab devices the sheet does not mention — reported, never touched.
        $sheetCodes = array_flip(array_map(fn($r) => $this->k((string) $r['code']), $rows));
        $orphans = [];
        foreach ($byCode as $key => $e) {
            if ($e->is_central_lab && ! isset($sheetCodes[$key])) {
                $orphans[] = $e->code . ' [' . ($e->lab_specialty ?: 'no section') . ']';
            }
        }

        $this->report($plan, $orphans);

        if (! $this->option('apply')) {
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
            // Query builder on purpose: bypasses the Equipment `updating` hook,
            // which rewrites created_at from install_date and re-runs
            // retire/transfer validation on unrelated metadata edits.
            $touched = 0;
            foreach (array_merge($plan['change'], $plan['flagOnly']) as $e) {
                DB::table('equipment')->where('id', $e['id'])->update([
                    'lab_specialty'  => $e['to'],
                    'is_central_lab' => 1,
                    'site_id'        => $siteId,
                    'updated_at'     => $now,
                ]);
                $touched++;
            }

            DB::commit();
            $this->newLine();
            $this->info("APPLIED: {$touched} devices assigned to their section.");

            return self::SUCCESS;
        } catch (\Throwable $ex) {
            DB::rollBack();
            $this->error('Rolled back. ' . $ex->getMessage());

            return self::FAILURE;
        }
    }

    private function report(array $plan, array $orphans): void
    {
        $this->newLine();
        $this->line('<info>Plan:</info>');
        $this->table(['Action', 'Count'], [
            ['Section changed',            count($plan['change'])],
            ['Central-lab flag / site fix', count($plan['flagOnly'])],
            ['Already correct',            $plan['unchanged']],
            ['Unmapped department',        count($plan['unmapped'])],
            ['Code not found in system',   count($plan['missing'])],
        ]);

        $dist = [];
        foreach ($plan['dist'] as $section => $count) {
            $label = $section === '(shared)'
                ? 'مشترك — كل الشعب / shared across every section'
                : (Equipment::LAB_SECTIONS[$section] ?? '?');
            $dist[] = [$section, $label, $count];
        }
        if ($dist) {
            $this->line('<info>Devices per section (from the sheet):</info>');
            $this->table(['key', 'section', 'count'], $dist);
        }

        if ($plan['change']) {
            $this->newLine();
            $this->line('<info>Section changes:</info>');
            $this->table(
                ['id', 'code', 'from', 'to'],
                array_map(fn($e) => [$e['id'], $e['code'], $e['from'], $e['to'] ?? '(shared)'], $plan['change'])
            );
        }
        if ($plan['unmapped']) {
            $this->warn('Unmapped departments (left untouched): ' . implode(' | ', $plan['unmapped']));
        }
        if ($plan['missing']) {
            $this->warn('Codes in the sheet with no matching device: ' . implode(' | ', $plan['missing']));
        }
        if ($orphans) {
            $this->newLine();
            $this->warn('Central-lab devices NOT in the sheet (' . count($orphans) . ', left untouched — add them to the sheet, or retire them in Nova if they are not real devices):');
            $this->line('  ' . implode(' | ', $orphans));
        }
    }

    /** Read the first worksheet that carries both required columns. */
    private function readRows(string $path): array
    {
        $book = IOFactory::load($path);
        $names = $this->option('sheet') ? [$this->option('sheet')] : $book->getSheetNames();

        foreach ($names as $name) {
            $sheet = $book->getSheetByName($name);
            if (! $sheet) {
                continue;
            }

            $matrix = $sheet->toArray(null, true, true, false);
            if (! $matrix) {
                continue;
            }

            $header = array_map(fn($h) => trim((string) $h), array_shift($matrix));
            $codeIdx = $this->headerIndex($header, self::CODE_HEADERS);
            $deptIdx = $this->headerIndex($header, self::DEPT_HEADERS);

            if ($codeIdx === null || $deptIdx === null) {
                continue;
            }

            $rows = [];
            foreach ($matrix as $line) {
                $code = trim((string) ($line[$codeIdx] ?? ''));
                if ($code === '') {
                    continue;
                }
                $rows[] = ['code' => $code, 'dept' => $line[$deptIdx] ?? null];
            }

            return [$rows, $name];
        }

        return [null, null];
    }

    private function headerIndex(array $header, array $candidates): ?int
    {
        foreach ($candidates as $want) {
            foreach ($header as $i => $h) {
                if ($this->k($h) === $this->k($want)) {
                    return $i;
                }
            }
        }

        return null;
    }

    /**
     * A section key, null for the shared/no-section kit, or FALSE when the sheet
     * spells a department this map does not know.
     *
     * Three outcomes, not two: "no section" is an instruction to clear the
     * field, while "unrecognised" must leave the device exactly as it is.
     *
     * @return string|null|false
     */
    private function section($dept)
    {
        $key = strtoupper(preg_replace('/\s+/', ' ', trim((string) $dept)));

        if ($key === '' || in_array($key, self::NO_SECTION, true)) {
            return null;
        }

        return self::SECTION_MAP[$key] ?? false;
    }

    /** normalise a lookup key (trim + collapse spaces + lower) */
    private function k($s): string
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $s)));
    }
}
