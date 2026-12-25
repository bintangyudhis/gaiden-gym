<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('category')->default('Umum');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->string('status')->default('available');
            $table->string('location')->nullable();
            $table->date('purchased_at')->nullable();
            $table->date('last_maintained_at')->nullable();
            $table->unsignedSmallInteger('maintenance_interval_days')->default(90);
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['status', 'last_maintained_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment');
    }
};
