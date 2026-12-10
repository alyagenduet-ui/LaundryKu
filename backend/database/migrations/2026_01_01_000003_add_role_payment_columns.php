<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $t) {
            $t->enum('role', ['pelanggan', 'pegawai', 'kurir'])->default('pelanggan');
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('courier_id')->nullable()->constrained('users')->nullOnDelete();
            $t->enum('payment_status', ['belum_bayar', 'lunas', 'gagal'])->default('belum_bayar');
            $t->string('snap_token')->nullable();
        });
    }
    public function down(): void {}
};
