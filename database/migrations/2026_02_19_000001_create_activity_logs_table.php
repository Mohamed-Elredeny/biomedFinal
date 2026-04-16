<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
                /**
                 * Run the migrations.
                 */
                public function up(): void
                {
                                Schema::create('activity_logs', function (Blueprint $table) {
                                                $table->id();
                                                $table->unsignedBigInteger('user_id')->nullable();
                                                $table->string('action'); // created, updated, deleted
                                                $table->string('model_type'); // App\Models\Workorder, etc.
                                                $table->unsignedBigInteger('model_id');
                                                $table->json('old_values')->nullable();
                                                $table->json('new_values')->nullable();
                                                $table->timestamps();

                                                $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
                                                $table->index(['model_type', 'model_id']);
                                });
                }

                /**
                 * Reverse the migrations.
                 */
                public function down(): void
                {
                                Schema::dropIfExists('activity_logs');
                }
};
