<?php
namespace App\Imports;

use App\Models\Company;
use App\Models\Department;
use App\Models\Equipment;
use App\Models\Equipname;
use App\Models\Manufacturer;
use App\Models\Site;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date;

// class CombinedImport implements WithMultipleSheets
class DataImport implements ToModel, WithHeadingRow
{

    public function model(array $row)
    {

        $site = Site::firstOrCreate([

            "name_ar" => trim($row["site"]),
            "name_en" => trim($row["site"]),
        ]
        );

        // $company = Company::firstOrCreate([
        //     "name_ar" => $row["company"],
        //     "name_en" => $row["company"],
        // ]

        // );

        $department = Department::firstOrCreate([

            "name_ar" => trim($row["department"]),
            "name_en" => trim($row["department"]),
        ]
        );

        $equipname = Equipname::firstOrCreate([

            "name_ar" => $row["equipname"],
            "name_en" => $row["equipname"],
        ]
        );

        $manufacturer = Manufacturer::firstOrCreate([
            "name_ar" => $row["manufacturer"],
            "name_en" => $row["manufacturer"],
        ]

        );

        //  $building = Building::firstOrCreate([
        //     "name_ar"=>$row["building"],
        //     "name_en"=>$row["building"],
        // ]

        // );

        // $floor = Floor::firstOrCreate([
        //     "name_ar"=>$row["floor"],
        //     "name_en"=>$row["floor"],
        // ]

        // );
        $equipment = Equipment::firstOrCreate([
            "code"              => $row["code"],
            //  "site_id" => 1,
            "site_id"           => $site->id,

            "model"             => $row["model"],
            "serial_number"     => $row["sn"],
            "class"             => $row["class"],
            // "category_id" => 1,
            // "functiongroup_id" => 1,
            // "retire" => false,
            //  "equipment_lifetime" => "10 Years",
           //  "room"              => $row["room"],
            //    "ascend_id" => $row["ascend_id"],

            "equipname_id"      => $equipname->id,
            "manufacturer_id"   => $manufacturer->id,

            // "department_id"     => $department->id,
            "department_id"     => 1 ,

            // "building_id" =>  $building->id,
            // "floor_id" =>  $floor->id,

            // "building_id" =>  1,
            // "floor_id" =>  1,

            // "company_id"        => $company->id,
            "company_id" =>  1 ,

            //Dates
            // "install_date"      => $row["wsd"] ? (Date::excelToDateTimeObject($row["wsd"])->format('Y-m-d')) : null,
            // "warranty_end_date" => ($row["wed"]) ? (Date::excelToDateTimeObject($row["wed"])->format('Y-m-d')) : null,
            // "created_at"        => $row["wsd"] ? (Date::excelToDateTimeObject($row["wsd"])->format('Y-m-d')) : null,



            // //    "warranty_start_date" => Date::excelToDateTimeObject($row["wsd"])->format('Y-m-d'),

            // //  "purchase_date" => $row["pd"] ? (Date::excelToDateTimeObject($row["pd"])->format('Y-m-d')):Null,
            // //  "price"=>$row["price"],

            'checklist_id'      => 1,
            //   'ppm_no' => $row["ppm_no"],
            // 'jan' => $row["jan"],
            // 'feb' => $row["feb"],
            // 'march' => $row["march"],
            // 'april' => $row["april"],
            // 'may' => $row["may"],
            // 'june' => $row["june"],
            // 'july' => $row["july"],
            // 'aug' => $row["aug"],
            // 'sep' => $row["sep"],
            // 'oct' => $row["oct"],
            // 'nov' => $row["nov"],
            // 'dec' => $row["dec"],

            // "install_date" => Date::excelToDateTimeObject($row["sd"])->format('d-m-Y'),
            // "warranty_end_date" => Date::excelToDateTimeObject($row["wd"])->format('d-m-Y'),

            // "install_date" => Date::excelToDateTimeObject($row["sd"])->format('d/m/Y'),
            // "warranty_end_date" => Date::excelToDateTimeObject($row["wd"])->format('d/m/Y'),

            //    "install_date" => Date::excelToDateTimeObject($row["sd"])->format('Y-m-d'),
            // "warranty_end_date" => Date::excelToDateTimeObject($row["wd"])->format('Y-m-d'),

            //    "ppm_frequency" => $row["ppm_frequency"],
            //    "ppm_done_by" => $row["ppm_done_by"],

        ]

        );

    }
}
