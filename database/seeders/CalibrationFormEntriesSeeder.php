<?php

namespace Database\Seeders;

use App\Models\CalibrationFormEntry;
use Illuminate\Database\Seeder;

/**
 * Seeds the default Form-2 rows from public/nmazg el m3aira/*.doc.
 * Idempotent — uses updateOrCreate keyed on (specialty, equipment_code, equipment_name).
 */
class CalibrationFormEntriesSeeder extends Seeder
{
    public function run(): void
    {
        $rows = array_merge(
            $this->chemistry(),
            $this->toxicology(),
            $this->dnaCasework(),
            $this->dnaDatabase(),
        );

        foreach ($rows as $i => $row) {
            CalibrationFormEntry::updateOrCreate(
                [
                    'specialty'       => $row['specialty'],
                    'equipment_code'  => $row['equipment_code'],
                    'equipment_name'  => $row['equipment_name'],
                ],
                [
                    'contact_officer' => $row['contact_officer'],
                    'contact_number'  => $row['contact_number'],
                    'sort_order'      => $row['sort_order'],
                ]
            );
        }
    }

    /** الكيمياء الجنائية — نموذج معاير 2 للكيمياء.doc */
    private function chemistry(): array
    {
        $officer = 'نقيب/ تركي بن إبراهيم القاسم';
        $phone   = '0505333849';
        $devices = [
            ['GC/MS',      'RUH-CT-24'],
            ['GC/HS',      'RUH-CT-29'],
            ['Haz Mat-ID', 'RUH-CT-42'],
            ['Ion Scan',   'RUH-CT-44'],
            ['Balance',    'RUH-CT-69'],
            ['LC/MSMS',    'RUH-CT-02'],
            ['SEM',        'RUH-CT-34'],
            ['Grim-3',     'RUH-CT-22'],
            ['HPLC',       'RUH-CT-40'],
        ];
        return $this->expand('chemistry', $devices, $officer, $phone);
    }

    /** السموم والمخدرات — نموذج معايرة 2 السموم.doc */
    private function toxicology(): array
    {
        $officer = 'مقدم/ متعب بن عبدالعزيز المطيري';
        $phone   = '0554999976';
        $devices = [
            ['GC/MS',        'RUH-CT-24'],
            ['GC/HS',        'RUH-CT-79'],
            ['FTIR',         'RUH-CT-41'],
            ['Water DI',     'RUH-CT-1'],
            ['Balance',      'RUH-CT-69'],
            ['Oven',         'RUH-CT-02'],
            ['Vortex Mixer', 'RUH-CT-52'],
        ];
        return $this->expand('toxicology', $devices, $officer, $phone);
    }

    /** الفحوص الوراثية — نموذج معايرة 2 الفحوص.doc — 3 contact groups */
    private function dnaCasework(): array
    {
        $rows = [];

        $group1Officer = 'المقـدم/ محمد الثبيتي';
        $group1Phone   = '0555009079';
        $group1 = [
            ['جهاز استخلاص الحمض النووي هاميلتون ستار',         'RUH-DNA-18'],
            ['جهاز استخلاص الحمض النووي هاميلتون ستار',         'RUH-DNA-20'],
            ['جهاز استخلاص الحمض النووي هاميلتون ستار',         'RUH-DNA-77'],
            ['جهاز استخلاص الحمض النووي هاميلتون ستار',         'RUH-DNA-78'],
            ['جهاز تنقية الحمض النووي الوراثي هاميلتون ستارليت', 'RUH-DNA-22'],
            ['جهاز استخلاص آلـي سريع',                          'RUH-DNA-23'],
            ['جهاز استخلاص آلـي سريع',                          'RUH-DNA-80'],
        ];
        $rows = array_merge($rows, $this->expand('dna_casework', $group1, $group1Officer, $group1Phone, count($rows) + 1));

        $group2Officer = 'المقـدم/ سعد الأحمري';
        $group2Phone   = '0501011025';
        $group2 = [
            ['جهاز تحضير مرحلة تقدير الكمية هاميلتون ستارليت',  'RUH-DNA-31'],
            ['جهاز تحضير مرحلة المكاثرة هاميلتون ستارليت',      'RUH-DNA-32'],
            ['جهاز تجهيز راك حفظ العينات هاميلتون',             'RUH-DNA-75'],
            ['جهاز تقدير كمية الحمض النووي الوراثي 7500',       'RUH-DNA-24'],
            ['جهاز تقدير كمية الحمض النووي الوراثي 7500',       'RUH-DNA-25'],
            ['جهاز تقدير كمية الحمض النووي الوراثي 7500',       'RUH-DNA-26'],
        ];
        $rows = array_merge($rows, $this->expand('dna_casework', $group2, $group2Officer, $group2Phone, count($rows) + 1));

        $group3Officer = 'الرائـد/ محمد جارالله';
        $group3Phone   = '0555467641';
        $group3 = [
            ['جهاز مكاثره الحمض النووي الوراثي فيرتي',           'RUH-DNA-33'],
            ['جهاز مكاثره الحمض النووي الوراثي فيرتي',           'RUH-DNA-34'],
            ['جهاز مكاثرة الحمض النووي الوراثي 9700',            'RUH-DNA-35'],
            ['جهاز مكاثرة الحمض النووي الوراثي 9700',            'RUH-DNA-36'],
            ['جهاز مكاثرة الحمض النووي الوراثي 9700',            'RUH-DNA-37'],
            ['جهاز التحليل الجيني 3500XL',                       'RUH-DNA-45'],
            ['جهاز التحليل الجيني 3500XL',                       'RUH-DNA-46'],
            ['جهاز تحضير مرحلة إظهار النتائج بيوميك',            'RUH-DNA-44'],
        ];
        $rows = array_merge($rows, $this->expand('dna_casework', $group3, $group3Officer, $group3Phone, count($rows) + 1));

        return $rows;
    }

    /** قواعد المعلومات الوراثية — نموذج معايرة 2 القواعد.doc */
    private function dnaDatabase(): array
    {
        $officer = 'عقيد/ خالد الزهراني';
        $phone   = '0545549464';
        $devices = [
            ['Hamilton Micro Lab STAR',          'RUH-DNA-65'],
            ['Hamilton Micro Lab STAR',          'RUH-DNA-86'],
            ['Hamilton Micro Lab STAR',          'RUH-DNA-63'],
            ['Hamilton Micro Lab STAR',          'RUH-DNA-64'],
            ['Hamilton Micro Lab STARlet',       'RUH-DNA-87'],
            ['Genetic Analyzer 3500XL',          'RUH-DNA-60'],
            ['Genetic Analyzer 3500XL',          'RUH-DNA-83'],
            ['Genetic Analyzer 3500XL',          'RUH-DNA-84'],
            ['Genetic Analyzer 3500XL',          'RUH-DNA-54'],
            ['Hamilton Micro Lab STAR',          'RUH-DNA-43'],
            ['Veriti 96 well Thermal Cycler',    'RUH-DNA-56'],
            ['Veriti 96 well Thermal Cycler',    'RUH-DNA-70'],
            ['Veriti 96 well Thermal Cycler',    'RUH-DNA-71'],
            ['Veriti 96 well Thermal Cycler',    'RUH-DNA-72'],
            ['Veriti 96 well Thermal Cycler',    'RUH-DNA-88'],
            ['Veriti 96 well Thermal Cycler',    'RUH-DNA-81'],
            ['Veriti 96 well Thermal Cycler',    'RUH-DNA-82'],
            ['BECKMAN COULTER',                  'RUH-DNA-61'],
            ['Centrifuge',                       'RUH-DNA-57'],
            ['BECKMAN COULTER',                  'RUH-DNA-44'],
            ['BSD',                              'RUH-DNA-62'],
        ];
        return $this->expand('dna_database', $devices, $officer, $phone);
    }

    /** Expand a (name, code) list into seed rows with shared contact info. */
    private function expand(string $specialty, array $devices, string $officer, string $phone, int $startOrder = 1): array
    {
        $out = [];
        $i = $startOrder;
        foreach ($devices as [$name, $code]) {
            $out[] = [
                'specialty'       => $specialty,
                'equipment_name'  => $name,
                'equipment_code'  => $code,
                'contact_officer' => $officer,
                'contact_number'  => $phone,
                'sort_order'      => $i++,
            ];
        }
        return $out;
    }
}
