<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaksi_id')->unique();

            $table->string('kode_pembayaran')->unique();
            $table->date('tanggal_pembayaran')->nullable();

            $table->decimal('jumlah_bayar', 15, 2)->default(0);

            $table->enum('metode_pembayaran', [
                'transfer',
                'tunai',
                'qris',
                'virtual_account'
            ])->nullable();

            $table->enum('status_pembayaran', [
                'pending',
                'berhasil',
                'gagal',
                'dibatalkan'
            ])->default('pending');

            $table->text('keterangan')->nullable();

            $table->timestamps();

            $table->foreign('transaksi_id')
                ->references('id')
                ->on('transaksi')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};