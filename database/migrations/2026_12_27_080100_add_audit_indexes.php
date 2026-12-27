<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu akun hanya boleh menunjuk satu member. Duplikat lama
        // dilepas tautannya, baris pertamanya yang dipertahankan.
        $duplicates = DB::table('members')
            ->whereNotNull('user_id')
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('user_id');
        foreach ($duplicates as $userId) {
            $keep = DB::table('members')->where('user_id', $userId)->min('id');
            DB::table('members')
                ->where('user_id', $userId)
                ->where('id', '!=', $keep)
                ->update(['user_id' => null]);
        }

        Schema::table('members', function (Blueprint $table) {
            $table->unique('user_id');
        });
        Schema::table('memberships', function (Blueprint $table) {
            $table->index(['member_id', 'status', 'ends_at'], 'memberships_member_status_ends_idx');
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->index(['member_id', 'status'], 'invoices_member_status_idx');
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->index(['invoice_id', 'status'], 'payments_invoice_status_idx');
            $table->index(['member_id', 'id'], 'payments_member_idx');
        });
        Schema::table('payment_attempts', function (Blueprint $table) {
            $table->index(['invoice_id', 'status'], 'payment_attempts_invoice_status_idx');
        });
        Schema::table('check_ins', function (Blueprint $table) {
            $table->index(['member_id', 'checked_out_at'], 'check_ins_member_open_idx');
        });
        Schema::table('class_bookings', function (Blueprint $table) {
            $table->index(['gym_class_id', 'booking_date', 'status'], 'class_bookings_class_date_status_idx');
        });
        Schema::table('notification_outbox', function (Blueprint $table) {
            $table->index(['status', 'next_retry_at'], 'notification_outbox_due_idx');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
        });
        Schema::table('memberships', function (Blueprint $table) {
            $table->dropIndex('memberships_member_status_ends_idx');
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex('invoices_member_status_idx');
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('payments_invoice_status_idx');
            $table->dropIndex('payments_member_idx');
        });
        Schema::table('payment_attempts', function (Blueprint $table) {
            $table->dropIndex('payment_attempts_invoice_status_idx');
        });
        Schema::table('check_ins', function (Blueprint $table) {
            $table->dropIndex('check_ins_member_open_idx');
        });
        Schema::table('class_bookings', function (Blueprint $table) {
            $table->dropIndex('class_bookings_class_date_status_idx');
        });
        Schema::table('notification_outbox', function (Blueprint $table) {
            $table->dropIndex('notification_outbox_due_idx');
        });
    }
};
