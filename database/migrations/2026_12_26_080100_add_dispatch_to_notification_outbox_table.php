<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('notification_outbox', function (Blueprint $table) {
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('last_error', 500)->nullable();
            $table->timestamp('next_retry_at')->nullable()->index();
        });
    }
    public function down(): void {
        Schema::table('notification_outbox', function (Blueprint $table) {
            $table->dropColumn(['attempts', 'last_error', 'next_retry_at']);
        });
    }
};
