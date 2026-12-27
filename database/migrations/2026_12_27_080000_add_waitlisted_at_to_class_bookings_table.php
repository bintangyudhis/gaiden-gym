<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_bookings', function (Blueprint $table) {
            // Urutan antrean memakai waktu masuk daftar tunggu,
            // bukan id, supaya booking lama yang dibatalkan lalu
            // diaktifkan lagi tidak melompat ke depan antrean.
            $table->timestamp('waitlisted_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('class_bookings', function (Blueprint $table) {
            $table->dropColumn('waitlisted_at');
        });
    }
};
