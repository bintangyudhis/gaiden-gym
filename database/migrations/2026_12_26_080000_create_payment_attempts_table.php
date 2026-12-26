<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('gateway', 40)->default('midtrans');
            // order_id unik per percobaan, kunci pencocokan notifikasi gateway.
            $table->string('order_id', 80)->unique();
            $table->unsignedBigInteger('amount');
            $table->string('snap_token', 255)->nullable();
            $table->string('redirect_url', 500)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->string('payment_type', 40)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('payment_attempts'); }
};
