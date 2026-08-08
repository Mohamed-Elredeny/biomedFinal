<?php
namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Site extends Model
{
    use HasFactory, LogsActivity;
    protected $guarded = [];

    /** The Central Laboratory site (الإدارة العامة للأدلة الجنائية). */
    public const CENTRAL_LAB_SITE_ID = 5;

    public function equipments(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

    /** The region's backup engineer — covers when the region's engineer is on leave. */
    public function backupEngineer(): BelongsTo
    {
        return $this->belongsTo(Engineer::class, 'backup_engineer_id');
    }

    /**
     * Formal forensic-entity name ("الجهة") used on official printed forms.
     *
     *   Central Lab (id 5)            → الإدارة العامة للأدلة الجنائية
     *   Governorates (Jeddah, Taif)   → شعبة الأدلة الجنائية بشرطة محافظة {name}
     *   Administrative regions (rest) → إدارة الأدلة الجنائية بشرطة منطقة {region}
     *
     * The DB stores English transliterations (Abha, Dammam, …) and some are
     * cities, not regions — so the proper Arabic region name is mapped by id.
     */
    public function forensicEntityName(): string
    {
        // Central laboratory — the general administration itself.
        if ((int) $this->id === self::CENTRAL_LAB_SITE_ID) {
            return 'الإدارة العامة للأدلة الجنائية';
        }

        // Governorates (محافظة): a "شعبة" reporting to the governorate police.
        $governorates = [
            8  => 'جدة',
            16 => 'الطائف',
        ];
        if (isset($governorates[$this->id])) {
            return 'شعبة الأدلة الجنائية بشرطة محافظة ' . $governorates[$this->id];
        }

        // Administrative regions (منطقة): an "إدارة" reporting to the region police.
        $regions = [
            1  => 'عسير',
            2  => 'الباحة',
            3  => 'الجوف',
            4  => 'الحدود الشمالية',
            6  => 'الشرقية',
            7  => 'حائل',
            9  => 'جازان',
            10 => 'المدينة المنورة',
            11 => 'مكة المكرمة',
            12 => 'نجران',
            13 => 'القصيم',
            14 => 'الرياض',
            15 => 'تبوك',
        ];
        if (isset($regions[$this->id])) {
            return 'إدارة الأدلة الجنائية بشرطة منطقة ' . $regions[$this->id];
        }

        // Unknown / unmapped site — fall back to the general administration name.
        return 'الإدارة العامة للأدلة الجنائية';
    }

    // public function userdetails()
    // {

    //     return $this->hasMany(Userdetail::class);
    // }

    public function departments()
    {
        return $this->hasMany(Department::class);
    }

    public function workorders()
    {
        return $this->hasMany(Workorder::class);
    }

     public function engineers()
    {
        return $this->hasMany(Engineer::class);
    }

     public function equipment()
    {
        return $this->hasMany(Equipment::class);
    }

}
