<?php

namespace App\Traits;

use App\Models\ActivityLog;

/**
 * V1-018: Trait to log all CRUD operations.
 * Apply this trait to any Eloquent model that needs activity logging.
 */
trait LogsActivity
{
                public static function bootLogsActivity()
                {
                                static::created(function ($model) {
                                                self::logActivity('created', $model, null, $model->getAttributes());
                                });

                                static::updated(function ($model) {
                                                $dirty = $model->getDirty();
                                                if (!empty($dirty)) {
                                                                $oldValues = [];
                                                                foreach ($dirty as $key => $value) {
                                                                                $oldValues[$key] = $model->getOriginal($key);
                                                                }
                                                                self::logActivity('updated', $model, $oldValues, $dirty);
                                                }
                                });

                                static::deleted(function ($model) {
                                                self::logActivity('deleted', $model, $model->getAttributes(), null);
                                });
                }

                /**
                 * Record the activity log entry.
                 */
                protected static function logActivity(string $action, $model, ?array $oldValues, ?array $newValues): void
                {
                                try {
                                                ActivityLog::create([
                                                                'user_id' => auth()->id(),
                                                                'action' => $action,
                                                                'model_type' => get_class($model),
                                                                'model_id' => $model->getKey(),
                                                                'old_values' => $oldValues,
                                                                'new_values' => $newValues,
                                                ]);
                                } catch (\Exception $e) {
                                                // Silently fail to avoid breaking the main operation
                                                \Illuminate\Support\Facades\Log::warning('Activity log failed: ' . $e->getMessage());
                                }
                }
}
