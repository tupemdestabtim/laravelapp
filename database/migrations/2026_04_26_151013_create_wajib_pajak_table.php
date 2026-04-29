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
        Schema::create('wajib_pajak', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('nop')->unique();
            $table->text('alamat');
            $table->decimal('luas_tanah', 12, 2);
            $table->decimal('nominal_pajak', 15, 2);
            $table->foreignId('dusun_id')->constrained('dusun')->onDelete('cascade');
            $table->year('tahun');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wajib_pajak');
    }
};
