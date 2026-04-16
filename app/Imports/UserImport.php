<?php
namespace App\Imports;

use App\Models\User;
// use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class UserImport implements ToModel, WithHeadingRow
{
    /**
     * @param Collection $collection
     */
    public function model(array $row)
    {
        $user = User::firstOrCreate([
            "id"       => $row["id"],
            "name"     => $row["name"],
            "email"    => $row["email"],
            "password" => $row["password"],

        ]);
    }
}
