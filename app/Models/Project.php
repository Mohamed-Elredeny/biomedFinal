<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    // Money, stock requests and settings are audited like work orders are.
    use \App\Traits\LogsActivity;

    use HasFactory;
    protected $guarded = [];

    public function getImagePathAttribute()
    {
        return asset('uploads/project/' . $this->image);

    }
}
