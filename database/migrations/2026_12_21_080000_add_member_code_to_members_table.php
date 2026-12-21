<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->string('member_code', 20)->nullable()->unique()->after('id');
        });
        // Isi kode untuk member lama supaya kartu member lama tetap bisa dipakai check-in.
        DB::table('members')->orderBy('id')->each(function ($member) {
            DB::table('members')->where('id', $member->id)
                ->update(['member_code' => 'GG-'.str_pad((string) $member->id, 6, '0', STR_PAD_LEFT)]);
        });
    }

    public function down(): void
    {
        Schema::table('members', fn (Blueprint $table) => $table->dropColumn('member_code'));
    }
};
