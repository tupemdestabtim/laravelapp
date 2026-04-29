<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('wajib_pajak', function (Blueprint $table) {
            // P2-1 Fix: Allow multiple years for the same NOP
            $table->dropUnique(['nop']);
            $table->unique(['nop', 'tahun']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wajib_pajak', function (Blueprint $table) {
            $table->dropUnique(['nop', 'tahun']);
            $table->unique('nop');
        });
    }
};
