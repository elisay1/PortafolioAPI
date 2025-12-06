<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('technologies', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // e.g., HTML, CSS, Flutter
            $table->foreignId('category_id')->constrained()->onDelete('cascade'); 
            $table->unsignedTinyInteger('proficiency')->default(0); 
            $table->enum('expertise', ['Principiante', 'Intermedio', 'Avanzado']); 
            $table->string('icon')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('technologies');
    }
};
