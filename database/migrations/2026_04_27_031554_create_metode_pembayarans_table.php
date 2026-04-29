<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('metode_pembayaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama'); // Nama Bank / E-Wallet
            $table->enum('jenis', ['Transfer', 'E-Wallet']);
            $table->string('nomor'); // No Rekening / No HP
            $table->string('pemilik'); // Atas Nama
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('metode_pembayaran');
    }
};
