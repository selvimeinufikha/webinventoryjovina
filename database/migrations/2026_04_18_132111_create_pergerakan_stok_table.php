<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pergerakan_stok', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('barang_id');
            $table->unsignedBigInteger('transaksi_id')->nullable();

            $table->enum('jenis', ['masuk', 'keluar']);
            $table->integer('qty');

            $table->string('keterangan')->nullable();
            $table->date('tanggal')->nullable();

            $table->timestamps();

            $table->foreign('barang_id')
                ->references('id')
                ->on('barang')
                ->onDelete('cascade');

            $table->foreign('transaksi_id')
                ->references('id')
                ->on('transaksi')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pergerakan_stok');
    }
};