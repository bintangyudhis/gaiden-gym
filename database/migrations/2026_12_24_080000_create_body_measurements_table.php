<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('body_measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->date('measured_on');
            $table->decimal('weight_kg', 5, 2);
            $table->decimal('height_cm', 5, 1)->nullable();
            $table->decimal('body_fat_percent', 4, 1)->nullable();
            $table->decimal('muscle_mass_kg', 5, 2)->nullable();
            $table->decimal('waist_cm', 5, 1)->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
            // Satu catatan per member per hari, koreksi menimpa catatan hari itu.
            $table->unique(['member_id', 'measured_on']);
            $table->index(['member_id', 'measured_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('body_measurements');
    }
};
