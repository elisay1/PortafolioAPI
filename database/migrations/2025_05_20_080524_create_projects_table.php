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
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('title'); // e.g., Página web corporativa
            $table->string('slug')->unique(); // URL amigable
            $table->text('description'); // Project description
            $table->string('image')->nullable(); // Imagen principal del proyecto
            $table->text('content')->nullable(); // Contenido tipo README
            $table->string('demo_link')->nullable(); // Optional demo link
            $table->string('repo_link')->nullable(); // Optional repository link
            $table->boolean('featured')->default(false); // Proyecto destacado
            $table->date('created_at_date'); 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
