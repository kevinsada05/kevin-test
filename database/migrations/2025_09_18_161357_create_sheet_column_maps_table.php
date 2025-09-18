<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sheet_column_maps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sheet_mapping_id')->constrained()->cascadeOnDelete();
            $table->string('source_header');
            $table->string('dest_column');
            $table->string('type')->default('string');
            $table->boolean('nullable')->default(true);
            $table->string('default_value')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sheet_column_maps');
    }
};
