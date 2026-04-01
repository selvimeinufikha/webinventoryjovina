<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('retur', function (Blueprint $table) {
            $table->id();

            $table->foreignId('barang_id')->constrained('barang')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreignId('gudang_id')->constrained('gudang')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->date('tanggal_retur');
            $table->date('tanggal_masuk_retur');
            $table->unsignedInteger('jumlah');
            $table->string('keterangan', 255)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retur');
    }
};
