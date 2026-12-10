<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('laundries', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('address');
            $t->string('phone')->nullable();
            $t->decimal('latitude', 10, 7);
            $t->decimal('longitude', 10, 7);
            $t->unsignedInteger('price_per_kg')->default(7000);
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('laundries'); }
};
