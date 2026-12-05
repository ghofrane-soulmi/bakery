<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cake_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('occasion', 100);
            $table->unsignedSmallInteger('servings');
            $table->string('flavors', 255)->nullable();
            $table->date('desired_date');
            $table->decimal('budget', 8, 2)->nullable();
            $table->string('reference_image')->nullable(); // private disk path
            $table->string('status', 20)->default('new');
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'desired_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cake_requests');
    }
};
