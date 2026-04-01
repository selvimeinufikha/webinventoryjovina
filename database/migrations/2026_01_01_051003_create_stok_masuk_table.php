<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('stok_masuk', function (Blueprint $table) {
            $table->id();

            $table->foreignId('barang_id')->constrained('barang')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            // gudang tujuan masuk (biasanya Gudang Masuk / Penjualan dll)
            $table->foreignId('gudang_id')->constrained('gudang')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->date('tanggal');
            $table->unsignedInteger('jumlah');
            $table->string('keterangan', 255)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_masuk');
    }
};

