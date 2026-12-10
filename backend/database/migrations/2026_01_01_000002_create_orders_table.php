<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->foreignId('laundry_id')->constrained()->cascadeOnDelete();
            $t->string('customer_name');
            $t->string('customer_phone');
            $t->string('address');
            $t->enum('service', ['reguler', 'express'])->default('reguler');
            $t->boolean('delivery')->default(true);
            $t->decimal('weight', 5, 1);
            $t->unsignedInteger('total_price');
            $t->enum('status', ['menunggu', 'dijemput', 'dicuci', 'diantar', 'selesai'])->default('menunggu');
            $t->text('notes')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('orders'); }
};
