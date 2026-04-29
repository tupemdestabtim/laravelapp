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
        Schema::table('transaksi', function (Blueprint $table) {
            // P2-2 & Audit Improvement: Tambahkan catatan verifikasi dan status ditolak
            $table->text('catatan_verifikasi')->nullable()->after('status');
            $table->timestamp('rejected_at')->nullable()->after('verified_at');
            $table->unsignedBigInteger('rejected_by')->nullable()->after('verified_by');
            
            $table->foreign('rejected_by')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropForeign(['rejected_by']);
            $table->dropColumn(['catatan_verifikasi', 'rejected_at', 'rejected_by']);
        });
    }
};
