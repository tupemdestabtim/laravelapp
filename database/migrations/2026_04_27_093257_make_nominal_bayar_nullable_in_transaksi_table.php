<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            // Make nullable so partial/edge-case submissions don't crash the DB
            $table->decimal('nominal_bayar', 20, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->decimal('nominal_bayar', 20, 2)->nullable(false)->change();
        });
    }
};

