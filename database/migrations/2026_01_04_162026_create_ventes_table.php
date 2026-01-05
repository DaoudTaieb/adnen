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
        Schema::create('ventes', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('montant_total', 10, 2)->default(0);
            $table->decimal('remise', 10, 2)->default(0);
            $table->decimal('tva_total', 10, 2)->default(0);
            $table->decimal('montant_ht', 10, 2)->default(0);
            $table->string('mode_paiement'); // especes, carte, mixte
            $table->decimal('montant_especes', 10, 2)->nullable();
            $table->decimal('montant_carte', 10, 2)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('annulee')->default(false);
            $table->foreignId('annulee_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('date_annulation')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ventes');
    }
};
