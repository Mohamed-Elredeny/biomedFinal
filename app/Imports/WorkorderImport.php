<?php
namespace App\Imports;

use App\Models\Workorder;
use Carbon\Carbon;
// use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class WorkorderImport implements ToModel, WithHeadingRow
{
    /**
     * @param Collection $collection
     */
    public function model(array $row)
    {

        $wdate = $row["wdate"] ? (Date::excelToDateTimeObject($row["wdate"])->format('Y-m-d')) : null;
        $wtime = $row["wtime"] ? (Date::excelToDateTimeObject($row["wtime"])->format('H:i:s')) : null;

        $sdate = $row["sdate"] ? (Date::excelToDateTimeObject($row["sdate"])->format('Y-m-d')) : null;
        $stime = $row["stime"] ? (Date::excelToDateTimeObject($row["stime"])->format('H:i:s')) : null;

        $fdate = $row["fdate"] ? (Date::excelToDateTimeObject($row["fdate"])->format('Y-m-d')) : null;
        $ftime = $row["ftime"] ? (Date::excelToDateTimeObject($row["ftime"])->format('H:i:s')) : null;

        $workorder = Workorder::firstOrCreate([

            "id"           => $row["id"],

            //  "wo_date" => $wo_date ,

            "wo_start"     => Carbon::parse("$sdate $stime"),

            "wo_date"      => Carbon::parse("$wdate $wtime"),
            "wo_finish"    => Carbon::parse("$fdate $ftime"),

            "type"         => $row["type"],
            "user_id"      => $row["user_id"],
            "equipment_id" => $row["equipment_id"],

            "engineer_id"  => $row["engineer_id"],
            "complain"     => $row["complain"],
            "wo_status"    => $row["status"],
            // "wo_start"=>$row["wsd"] ? (Date::excelToDateTimeObject($row["wsd"])->format('Y-m-d')):Null,
            // "wo_finish"=>$row["wsd"] ? (Date::excelToDateTimeObject($row["wsd"])->format('Y-m-d')):Null,
            "repair"       => $row["repair"],

        ]);
    }
}
