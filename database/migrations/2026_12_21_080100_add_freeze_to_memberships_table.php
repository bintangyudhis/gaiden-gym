<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->date('frozen_at')->nullable()->after('status');
            $table->unsignedInteger('freeze_days_total')->default(0)->after('frozen_at');
        });
    }

    public function down(): void
    {
        Schema::table('memberships', fn (Blueprint $table) => $table->dropColumn(['frozen_at', 'freeze_days_total']));
    }
};
