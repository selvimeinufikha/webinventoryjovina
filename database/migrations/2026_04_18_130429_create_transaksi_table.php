<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi', function (Blueprint $table) {
            $table->id();
            $table->string('kode_transaksi')->unique();
            $table->date('tanggal_transaksi')->nullable();

            // kalau nanti kamu punya tabel supplier, bisa dipakai
            $table->unsignedBigInteger('supplier_id')->nullable();

            // kalau mau simpan siapa admin/user yang buat transaksi
            $table->unsignedBigInteger('user_id')->nullable();

            $table->decimal('total_harga', 15, 2)->default(0);
            $table->text('catatan')->nullable();

            $table->enum('status', [
                'draft',
                'pending',
                'dibayar',
                'dibatalkan'
            ])->default('draft');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};