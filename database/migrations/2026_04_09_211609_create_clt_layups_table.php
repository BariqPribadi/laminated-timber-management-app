<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clt_layups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('species')->nullable();
            $table->enum('status', ['active', 'draft', 'archived'])->default('active');
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['supplier_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clt_layups');
    }
};
