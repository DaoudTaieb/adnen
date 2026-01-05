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
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('code_barre')->nullable()->unique();
            $table->string('designation');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('categorie_id')->nullable();
            $table->decimal('prix_achat', 10, 2)->default(0);
            $table->decimal('prix_vente', 10, 2)->default(0);
            $table->integer('stock_actuel')->default(0);
            $table->integer('stock_minimum')->default(0);
            $table->string('unite')->default('unité');
            $table->decimal('tva', 5, 2)->default(0);
            $table->boolean('actif')->default(true);
            $table->string('image')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
