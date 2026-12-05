<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A printer model and the ink cartridge it takes — feeds the ink request form. */
class PrinterModel extends Model
{
    use \App\Traits\LogsActivity;

    protected $guarded = [];

    protected $casts = [
        'is_set' => 'boolean',
        'active' => 'boolean',
    ];
}
