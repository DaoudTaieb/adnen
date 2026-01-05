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
        Schema::create('cloture_caisses', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('montant_theorique_especes', 10, 2)->default(0);
            $table->decimal('montant_theorique_carte', 10, 2)->default(0);
            $table->decimal('montant_reel_especes', 10, 2)->default(0);
            $table->decimal('montant_reel_carte', 10, 2)->default(0);
            $table->decimal('ecart_especes', 10, 2)->default(0);
            $table->decimal('ecart_carte', 10, 2)->default(0);
            $table->integer('nombre_ventes')->default(0);
            $table->decimal('total_depenses', 10, 2)->default(0);
            $table->text('observations')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cloture_caisses');
    }
};
