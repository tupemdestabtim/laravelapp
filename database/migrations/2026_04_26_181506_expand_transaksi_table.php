<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->decimal('nominal_bayar', 20, 2)->after('wajib_pajak_id');
            $table->string('tanda_tangan_wp')->nullable()->after('foto_bukti');
            $table->string('tanda_tangan_kadus')->nullable()->after('tanda_tangan_wp');
            $table->enum('status_setoran', ['di_kadus', 'disetor'])->default('di_kadus')->after('status');
            $table->timestamp('disetor_at')->nullable()->after('status_setoran');
        });
    }

    public function down(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropColumn(['nominal_bayar', 'tanda_tangan_wp', 'tanda_tangan_kadus', 'status_setoran', 'disetor_at']);
        });
    }
};
