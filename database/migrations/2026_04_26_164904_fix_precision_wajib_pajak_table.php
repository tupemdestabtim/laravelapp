<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wajib_pajak', function (Blueprint $table) {
            $table->decimal('nominal_pajak', 20, 2)->change();
            $table->decimal('denda', 20, 2)->default(0)->change();
            $table->decimal('total', 20, 2)->default(0)->change();
        });
    }

    public function down(): void
    {
        //
    }
};
