<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->text('admin_cancel_reason')->nullable()->after('rejection_reason');
            $table->foreignId('cancelled_by_admin_id')->nullable()->after('admin_cancel_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable()->after('cancelled_by_admin_id');
            $table->decimal('refund_amount', 12, 2)->nullable()->after('cancelled_at');
            $table->string('refund_proof_url')->nullable()->after('refund_amount');
            $table->text('refund_notes')->nullable()->after('refund_proof_url');
            $table->foreignId('refunded_by_admin_id')->nullable()->after('refund_notes')->constrained('users')->nullOnDelete();
            $table->timestamp('refunded_at')->nullable()->after('refunded_by_admin_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancelled_by_admin_id');
            $table->dropConstrainedForeignId('refunded_by_admin_id');
            $table->dropColumn([
                'admin_cancel_reason',
                'cancelled_at',
                'refund_amount',
                'refund_proof_url',
                'refund_notes',
                'refunded_at',
            ]);
        });
    }
};
