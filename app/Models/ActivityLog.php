<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
                protected $fillable = [
                                'user_id',
                                'action',
                                'model_type',
                                'model_id',
                                'old_values',
                                'new_values',
                ];

                protected $casts = [
                                'old_values' => 'array',
                                'new_values' => 'array',
                ];


                /**
                 * The user who performed the action.
                 */
                public function user()
                {
                                return $this->belongsTo(User::class);
                }

                /**
                 * Get the related model (polymorphic).
                 */
                public function subject()
                {
                                return $this->morphTo('subject', 'model_type', 'model_id');
                }
}
