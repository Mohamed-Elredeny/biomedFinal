<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QualityForm extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'form_data' => 'array',
        'approved_at' => 'datetime',
    ];

    public static function boot()
    {
        parent::boot();
        static::creating(function ($form) {
            $prefix = $form->form_type === 'calibration' ? 'QF-CAL-' : 'QF-MNT-';
            $form->form_no = $prefix . (static::where('form_type', $form->form_type)->count() + 1);
            $form->created_by = auth()->id();
        });
    }

    public function equipment()
    {
        return $this->belongsTo(Equipment::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
