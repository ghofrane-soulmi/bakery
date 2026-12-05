<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique(); // CMD-2026-0042
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->dateTime('pickup_slot_start');
            $table->string('status', 20)->default('new');
            $table->decimal('total', 8, 2);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['pickup_slot_start', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('quantity');
            $table->decimal('unit_price', 8, 2);
            $table->timestamps();

            $table->index(['product_id', 'order_id']);
        });

        // Weekly opening hours, split into pickup slots of `slot_minutes`.
        Schema::create('pickup_slots', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('weekday'); // 0 = dimanche … 6 = samedi
            $table->time('opens_at');
            $table->time('closes_at');
            $table->unsignedSmallInteger('slot_minutes')->default(30);
            $table->unsignedSmallInteger('capacity')->default(8);
            $table->timestamps();

            $table->index('weekday');
        });

        Schema::create('closures', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('reason', 150)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('closures');
        Schema::dropIfExists('pickup_slots');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
