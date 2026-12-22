<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('membership_id')->constrained()->cascadeOnDelete();
            $table->date('reminded_on');
            $table->string('channel', 30)->default('manual');
            $table->timestamps();
            // Satu membership hanya diingatkan sekali per hari per kanal.
            $table->unique(['membership_id', 'reminded_on', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_reminders');
    }
};
