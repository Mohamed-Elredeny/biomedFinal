<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * The authoritative Central-Lab section assignment, as a snapshot in code.
 *
 * WHY A SNAPSHOT AND NOT THE SPREADSHEET: this has to apply itself on a host
 * where nobody runs artisan — deployment is a file upload, and deploy.yml never
 * calls `migrate`. EnsureLabSectionsSynced picks it up on the first web request
 * after the files land (see that middleware). Reading the .xlsx on a web request
 * would mean loading PhpSpreadsheet and trusting the sheet to have been uploaded
 * to exactly the right path; a plain array needs neither.
 *
 * Generated from public/CentralLabInstruments (1)Final.xlsx (222 rows).
 * `null` is a real value — the sheet's «NA» / «IT SERVICE» rows are the
 * laboratory's SHARED kit (fume hoods, freezers, ovens, pH meters) and every
 * section sees them; see Equipment::scopeVisibleTo().
 *
 * WHEN A CORRECTED SHEET ARRIVES: `equipment:sync-lab-sections` is still the
 * Excel-driven path and stays the source of truth for reviewing a change
 * (dry-run first). Regenerate MAP from the new sheet in the same commit, and
 * bump VERSION — the middleware keys its "already done" marker off VERSION, so
 * without a bump the new mapping is never picked up.
 *
 * Devices NOT listed here are left alone: a code the sheet does not mention is
 * never silently cleared or moved.
 */
class CentralLabSections
{
    /**
     * Bump on every MAP edit. The marker EnsureLabSectionsSynced writes is keyed
     * off this, so a stale value silently skips the new mapping.
     */
    public const VERSION = '2026-08-08';

    /** Central Lab site id (mirrors Site::CENTRAL_LAB_SITE_ID). */
    private const CENTRAL_LAB_SITE_ID = 5;

    /** equipment.code => lab_specialty (null = shared across every section). */
    public const MAP = [
        'RUH-200'            => null,
        'RUH-201'            => null,
        'RUH-202'            => null,
        'RUH-203'            => null,
        'RUH-204'            => null,
        'RUH-205'            => null,
        'RUH-206'            => null,
        'RUH-207'            => null,
        'RUH-208'            => null,
        'RUH-209'            => null,
        'RUH-210'            => null,
        'RUH-211'            => null,
        'RUH-212'            => null,
        'RUH-213'            => null,
        'RUH-214'            => null,
        'RUH-215'            => null,
        'RUH-216'            => null,
        'RUH-217'            => null,
        'RUH-218'            => null,
        'RUH-CT-01'          => 'toxicology',
        'RUH-CT-02'          => 'chemistry',
        'RUH-CT-03'          => 'chemistry',
        'RUH-CT-04'          => 'chemistry',
        'RUH-CT-05'          => 'chemistry',
        'RUH-CT-06'          => 'chemistry',
        'RUH-CT-07'          => 'toxicology',
        'RUH-CT-08'          => 'chemistry',
        'RUH-CT-09'          => 'chemistry',
        'RUH-CT-10'          => 'chemistry',
        'RUH-CT-100'         => 'chemistry',
        'RUH-CT-101'         => 'chemistry',
        'RUH-CT-102'         => 'toxicology',
        'RUH-CT-103'         => 'chemistry',
        'RUH-CT-104'         => 'toxicology',
        'RUH-CT-105'         => 'chemistry',
        'RUH-CT-106'         => 'toxicology',
        'RUH-CT-107'         => 'toxicology',
        'RUH-CT-108'         => 'toxicology',
        'RUH-CT-109'         => 'toxicology',
        'RUH-CT-11'          => 'chemistry',
        'RUH-CT-110'         => 'chemistry',
        'RUH-CT-12'          => 'chemistry',
        'RUH-CT-13'          => 'chemistry',
        'RUH-CT-137'         => 'chemistry',
        'RUH-CT-14'          => 'chemistry',
        'RUH-CT-15'          => 'toxicology',
        'RUH-CT-17'          => 'chemistry',
        'RUH-CT-18'          => 'chemistry',
        'RUH-CT-19'          => 'chemistry',
        'RUH-CT-20'          => 'chemistry',
        'RUH-CT-22'          => 'chemistry',
        'RUH-CT-24'          => 'toxicology',
        'RUH-CT-27'          => 'toxicology',
        'RUH-CT-29'          => 'chemistry',
        'RUH-CT-30'          => 'chemistry',
        'RUH-CT-32'          => 'toxicology',
        'RUH-CT-36'          => 'toxicology',
        'RUH-CT-38'          => 'chemistry',
        'RUH-CT-40'          => 'toxicology',
        'RUH-CT-41'          => 'toxicology',
        'RUH-CT-42'          => 'chemistry',
        'RUH-CT-44'          => 'chemistry',
        'RUH-CT-45'          => 'chemistry',
        'RUH-CT-47'          => 'chemistry',
        'RUH-CT-48'          => 'toxicology',
        'RUH-CT-49'          => 'chemistry',
        'RUH-CT-52'          => 'chemistry',
        'RUH-CT-53'          => 'chemistry',
        'RUH-CT-55'          => 'chemistry',
        'RUH-CT-56'          => 'toxicology',
        'RUH-CT-59'          => 'toxicology',
        'RUH-CT-60'          => 'toxicology',
        'RUH-CT-61'          => 'chemistry',
        'RUH-CT-62'          => 'chemistry',
        'RUH-CT-63'          => 'chemistry',
        'RUH-CT-64'          => 'toxicology',
        'RUH-CT-65'          => 'chemistry',
        'RUH-CT-66'          => 'toxicology',
        'RUH-CT-67'          => 'chemistry',
        'RUH-CT-68'          => 'chemistry',
        'RUH-CT-69'          => 'chemistry',
        'RUH-CT-70'          => 'chemistry',
        'RUH-CT-71'          => 'chemistry',
        'RUH-CT-72'          => 'chemistry',
        'RUH-CT-73'          => 'chemistry',
        'RUH-CT-74'          => 'chemistry',
        'RUH-CT-75'          => 'chemistry',
        'RUH-CT-77'          => 'chemistry',
        'RUH-CT-78'          => 'chemistry',
        'RUH-CT-79'          => 'toxicology',
        'RUH-CT-80'          => 'chemistry',
        'RUH-CT-81'          => 'toxicology',
        'RUH-CT-82'          => 'chemistry',
        'RUH-CT-83'          => 'chemistry',
        'RUH-CT-84'          => 'chemistry',
        'RUH-CT-86'          => 'chemistry',
        'RUH-CT-87'          => 'chemistry',
        'RUH-CT-88'          => 'chemistry',
        'RUH-CT-89'          => 'chemistry',
        'RUH-CT-90'          => 'chemistry',
        'RUH-CT-91'          => 'toxicology',
        'RUH-CT-92'          => 'toxicology',
        'RUH-CT-93'          => 'chemistry',
        'RUH-CT-93Duplicate' => null,
        'RUH-CT-94'          => 'toxicology',
        'RUH-CT-95'          => 'chemistry',
        'RUH-CT-96'          => 'toxicology',
        'RUH-CT-97'          => 'toxicology',
        'RUH-CT-98'          => 'chemistry',
        'RUH-CT-99'          => 'toxicology',
        'RUH-DNA-1'          => 'dna_casework',
        'RUH-DNA-10'         => null,
        'RUH-DNA-102'        => 'dna_casework',
        'RUH-DNA-103'        => 'dna_casework',
        'RUH-DNA-107'        => 'dna_casework',
        'RUH-DNA-11'         => 'dna_casework',
        'RUH-DNA-113'        => 'dna_casework',
        'RUH-DNA-114'        => 'dna_casework',
        'RUH-DNA-115'        => 'dna_casework',
        'RUH-DNA-116'        => 'dna_casework',
        'RUH-DNA-117'        => 'dna_casework',
        'RUH-DNA-118'        => 'dna_casework',
        'RUH-DNA-119'        => 'dna_casework',
        'RUH-DNA-12'         => 'dna_casework',
        'RUH-DNA-121'        => 'dna_casework',
        'RUH-DNA-122'        => null,
        'RUH-DNA-123'        => null,
        'RUH-DNA-124'        => null,
        'RUH-DNA-125'        => null,
        'RUH-DNA-126'        => null,
        'RUH-DNA-127'        => null,
        'RUH-DNA-128'        => null,
        'RUH-DNA-129'        => null,
        'RUH-DNA-13'         => null,
        'RUH-DNA-133'        => 'dna_casework',
        'RUH-DNA-134'        => null,
        'RUH-DNA-135'        => 'dna_database',
        'RUH-DNA-14'         => 'dna_casework',
        'RUH-DNA-15'         => 'dna_casework',
        'RUH-DNA-16'         => 'dna_casework',
        'RUH-DNA-17'         => null,
        'RUH-DNA-18'         => 'dna_casework',
        'RUH-DNA-19'         => 'dna_casework',
        'RUH-DNA-2'          => 'dna_casework',
        'RUH-DNA-20'         => 'dna_casework',
        'RUH-DNA-21'         => null,
        'RUH-DNA-22'         => 'dna_casework',
        'RUH-DNA-23'         => 'dna_casework',
        'RUH-DNA-24'         => 'dna_casework',
        'RUH-DNA-25'         => 'dna_casework',
        'RUH-DNA-26'         => 'dna_casework',
        'RUH-DNA-27'         => null,
        'RUH-DNA-28'         => 'dna_casework',
        'RUH-DNA-29'         => null,
        'RUH-DNA-3'          => null,
        'RUH-DNA-30'         => 'dna_casework',
        'RUH-DNA-31'         => 'dna_casework',
        'RUH-DNA-32'         => 'dna_casework',
        'RUH-DNA-33'         => 'dna_casework',
        'RUH-DNA-34'         => 'dna_casework',
        'RUH-DNA-35'         => 'dna_casework',
        'RUH-DNA-36'         => 'dna_casework',
        'RUH-DNA-37'         => 'dna_casework',
        'RUH-DNA-4'          => 'dna_casework',
        'RUH-DNA-43'         => 'dna_database',
        'RUH-DNA-44'         => 'dna_casework',
        'RUH-DNA-45'         => 'dna_casework',
        'RUH-DNA-46'         => 'dna_casework',
        'RUH-DNA-47'         => 'dna_casework',
        'RUH-DNA-48'         => 'dna_casework',
        'RUH-DNA-49'         => 'dna_casework',
        'RUH-DNA-5'          => 'dna_casework',
        'RUH-DNA-50'         => 'dna_casework',
        'RUH-DNA-51'         => null,
        'RUH-DNA-52'         => 'dna_casework',
        'RUH-DNA-53'         => 'dna_casework',
        'RUH-DNA-54'         => 'dna_database',
        'RUH-DNA-55'         => 'dna_database',
        'RUH-DNA-56'         => 'dna_database',
        'RUH-DNA-57'         => 'dna_database',
        'RUH-DNA-58'         => 'dna_database',
        'RUH-DNA-59'         => null,
        'RUH-DNA-6'          => 'dna_casework',
        'RUH-DNA-60'         => 'dna_database',
        'RUH-DNA-61'         => 'dna_database',
        'RUH-DNA-62'         => 'dna_database',
        'RUH-DNA-63'         => 'dna_database',
        'RUH-DNA-64'         => 'dna_database',
        'RUH-DNA-65'         => 'dna_database',
        'RUH-DNA-66'         => null,
        'RUH-DNA-69'         => 'dna_database',
        'RUH-DNA-7'          => 'dna_casework',
        'RUH-DNA-70'         => 'dna_database',
        'RUH-DNA-71'         => 'dna_database',
        'RUH-DNA-72'         => 'dna_database',
        'RUH-DNA-73'         => 'dna_database',
        'RUH-DNA-74'         => 'dna_database',
        'RUH-DNA-75'         => 'dna_database',
        'RUH-DNA-76'         => 'dna_database',
        'RUH-DNA-77'         => 'dna_casework',
        'RUH-DNA-78'         => 'dna_casework',
        'RUH-DNA-79'         => 'dna_casework',
        'RUH-DNA-8'          => 'dna_casework',
        'RUH-DNA-80'         => null,
        'RUH-DNA-81'         => 'dna_database',
        'RUH-DNA-82'         => 'dna_database',
        'RUH-DNA-83'         => 'dna_database',
        'RUH-DNA-84'         => 'dna_database',
        'RUH-DNA-85'         => 'dna_database',
        'RUH-DNA-86'         => 'dna_database',
        'RUH-DNA-87'         => 'dna_database',
        'RUH-DNA-88'         => 'dna_database',
        'RUH-DNA-9'          => 'dna_casework',
        'RUH-DNA-93'         => 'dna_database',
        'RUH-DNA-94'         => 'dna_database',
        'RUH-DNA-95'         => 'dna_database',
        'RUH-DNA-96'         => 'dna_database',
        'RUH-DNA-97'         => 'dna_database',
        'RUH-DNA-99'         => 'dna_casework',
        'RUH-DNA101-SUPPLY'  => null,
        'RUH-DNA102'         => null,
        'RUH-IT-100'         => null,    ];

    /**
     * Bring the database in line with MAP. Idempotent — writes only the rows
     * that actually differ, and returns what it changed so the caller can log it.
     *
     * Uses the query builder on purpose: the Equipment `updating` hook rewrites
     * created_at from install_date and re-runs retire/transfer validation, which
     * has no business firing on a section correction.
     *
     * @return array{checked:int,moved:int,flagged:int,missing:int}
     */
    public static function apply(): array
    {
        $current = DB::table('equipment')
            ->whereIn('code', array_keys(self::MAP))
            ->get(['id', 'code', 'lab_specialty', 'is_central_lab', 'site_id'])
            ->keyBy(fn ($e) => self::key($e->code));

        $now = now();
        $moved = $flagged = 0;

        foreach (self::MAP as $code => $section) {
            $eq = $current[self::key($code)] ?? null;
            if (! $eq) {
                continue;
            }

            $sectionWrong = ($eq->lab_specialty ?: null) !== $section;
            $flagWrong = ! $eq->is_central_lab || (int) $eq->site_id !== self::CENTRAL_LAB_SITE_ID;

            if (! $sectionWrong && ! $flagWrong) {
                continue;
            }

            DB::table('equipment')->where('id', $eq->id)->update([
                'lab_specialty'  => $section,
                'is_central_lab' => 1,
                'site_id'        => self::CENTRAL_LAB_SITE_ID,
                'updated_at'     => $now,
            ]);

            $sectionWrong ? $moved++ : $flagged++;
        }

        return [
            'checked' => count(self::MAP),
            'moved'   => $moved,
            'flagged' => $flagged,
            'missing' => count(self::MAP) - $current->count(),
        ];
    }

    /** Codes are compared case-insensitively, with whitespace collapsed. */
    private static function key(string $code): string
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim($code)));
    }
}
