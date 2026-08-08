<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-request quantity on each calibration_devices row. The requester now
 * picks devices via checkboxes and, for auxiliary instruments, can override
 * the default quantity (e.g. send 3 thermometers for calibration instead of
 * all 5 from the lab inventory). NULL means "use the AuxiliaryInstrument
 * default qty"; analysis rows always represent a single equipment and ignore
 * this column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calibration_devices', function (Blueprint $table) {
            if (!Schema::hasColumn('calibration_devices', 'quantity')) {
                $table->unsignedInteger('quantity')->nullable()->after('auxiliary_instrument_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('calibration_devices', function (Blueprint $table) {
            if (Schema::hasColumn('calibration_devices', 'quantity')) {
                $table->dropColumn('quantity');
            }
        });
    }
};
