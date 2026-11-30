<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Corrective work orders: extra documents that can be attached at any time —
 * also after the order is closed — and a value deduction (حسم) with its reason.
 * Plus the contract payment claims (المستخلصات) and the contract value they
 * are measured against.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('workorder_documents')) {
            Schema::create('workorder_documents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workorder_id')->index();
                $table->string('title');
                $table->string('file');
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('workorders', function (Blueprint $table) {
            if (! Schema::hasColumn('workorders', 'deduction_value')) {
                $table->decimal('deduction_value', 12, 2)->nullable();
            }
            if (! Schema::hasColumn('workorders', 'deduction_reason')) {
                $table->string('deduction_reason', 500)->nullable();
            }
        });

        if (! Schema::hasTable('contract_payments')) {
            Schema::create('contract_payments', function (Blueprint $table) {
                $table->id();
                $table->string('claim_no')->nullable();          // رقم المستخلص
                $table->date('period_month');                    // the month the claim covers
                $table->decimal('amount_claimed', 14, 2)->default(0);
                $table->decimal('amount_deducted', 14, 2)->default(0);
                $table->decimal('amount_received', 14, 2)->default(0);
                $table->date('received_at')->nullable();
                // pending | submitted | paid
                $table->string('status', 20)->default('pending');
                $table->string('attachment')->nullable();
                $table->text('note')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('projects', 'contract_value')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->decimal('contract_value', 14, 2)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('workorder_documents');
        Schema::dropIfExists('contract_payments');

        Schema::table('workorders', function (Blueprint $table) {
            foreach (['deduction_value', 'deduction_reason'] as $column) {
                if (Schema::hasColumn('workorders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        if (Schema::hasColumn('projects', 'contract_value')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->dropColumn('contract_value');
            });
        }
    }
};
