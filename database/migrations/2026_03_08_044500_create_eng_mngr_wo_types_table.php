<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
                public function up(): void
                {
                                Schema::create('eng_mngr_wo_types', function (Blueprint $table) {
                                                $table->id();
                                                $table->foreignId('engineer_manager_id')->constrained('users')->cascadeOnDelete();
                                                $table->string('workorder_type'); // Corrective, PPM, Supply, Services
                                                $table->boolean('can_view')->default(true);
                                                $table->boolean('can_approve')->default(false);
                                                $table->timestamps();

                                                $table->unique(['engineer_manager_id', 'workorder_type']);
                                });
                }

                public function down(): void
                {
                                Schema::dropIfExists('eng_mngr_wo_types');
                }
};
