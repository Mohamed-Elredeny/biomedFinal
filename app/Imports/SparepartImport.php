<?php
namespace App\Imports;

use App\Models\Sparepart;
// use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SparepartImport implements ToModel, WithHeadingRow
{
    /**
     * @param Collection $collection
     */
    public function model(array $row)
    {
        $sparepart = Sparepart::firstOrCreate([

            "name_ar"     => $row["partar"],
            "name_en"     => $row["parten"],
            "part_number" => $row["pnumber"],
            "part_code"   => $row["pcode"],
            "qty"         => $row["qty"],
            "unit"        => 'Each',

            "min_qty"     => $row["mqty"],
            "price"       => $row["price"],
            // "price"=> 0,

            "location"    => $row["location"],
            "note"        => $row["note"],

        ]);
    }
}
