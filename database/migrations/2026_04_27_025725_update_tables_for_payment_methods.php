<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah no_hp di wajib_pajak
        Schema::table('wajib_pajak', function (Blueprint $table) {
            $table->string('no_hp')->nullable()->after('nama');
        });

        // 2. Tambah metode pembayaran di transaksi
        Schema::table('transaksi', function (Blueprint $table) {
            $table->string('metode_pembayaran')->default('Tunai')->after('nominal_bayar'); // Tunai, Transfer Bank, E-Wallet
            $table->string('bukti_transfer')->nullable()->after('foto_bukti');
            $table->boolean('is_kurang_bayar')->default(false)->after('nominal_bayar');
        });
    }

    public function down(): void
    {
        Schema::table('wajib_pajak', function (Blueprint $table) {
            $table->dropColumn('no_hp');
        });
        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropColumn(['metode_pembayaran', 'bukti_transfer', 'is_kurang_bayar']);
        });
    }
};
