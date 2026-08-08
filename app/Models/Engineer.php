<?php
namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

class Engineer extends Model
{
    use HasFactory, LogsActivity;
    protected $guarded = [];

    /**
     * An engineer's Region and their user account's Site are the SAME fact
     * stored twice: `users.site_id` came first and is what every scope reads
     * (equipment, work orders, dashboards, the Central-Lab section filter),
     * while `engineers.site_id` was added later for the engineer directory
     * (region + mobile + per-region backup) without being tied to it.
     *
     * Rather than leave two columns that can silently disagree, they are kept
     * identical: edit the region from the Engineers screen or the site from the
     * Users screen and the other follows.
     *
     * The mirror is written with the query builder on purpose — a model save
     * here would fire the User's own sync and bounce back into this one.
     */
    protected static function booted(): void
    {
        static::saved(function (Engineer $engineer) {
            if (! $engineer->user_id) {
                return;
            }

            // Newly linked to a user and no region of its own yet: adopt the
            // user's site instead of blanking it.
            if ($engineer->wasChanged('user_id') && $engineer->site_id === null) {
                $siteId = User::whereKey($engineer->user_id)->value('site_id');

                if ($siteId !== null) {
                    static::withoutEvents(fn () => $engineer->forceFill(['site_id' => $siteId])->saveQuietly());
                }

                return;
            }

            if ($engineer->wasChanged('site_id') || $engineer->wasChanged('user_id')) {
                DB::table('users')
                    ->where('id', $engineer->user_id)
                    ->update(['site_id' => $engineer->site_id, 'updated_at' => now()]);
            }
        });
    }

    public function enggroup(): BelongsTo
    {
        return $this->belongsTo(Enggroup::class);
    }

    public function workorders(): HasMany
    {
        return $this->hasMany(Workorder::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function equipments(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

     public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function engineerManagers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'engineer_manager_engineer', 'engineer_id', 'engineer_manager_id');
    }
}
