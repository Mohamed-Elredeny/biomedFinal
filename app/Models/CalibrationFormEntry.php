<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Static-default rows for Form 2 (سجل ضباط الاتصال للأجهزة - 1027/2).
 * Seeded from the original .doc templates under public/nmazg el m3aira/.
 * Admin edits contact_officer + contact_number from the form's edit page;
 * the equipment_name + equipment_code list itself is fixed per specialty.
 */
class CalibrationFormEntry extends Model
{
    use HasFactory;

    protected $guarded = [];
}
