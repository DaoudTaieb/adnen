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
        Schema::table('clients', function (Blueprint $table) {
            $table->string('code')->unique()->nullable()->after('id');
            $table->string('raison_social')->nullable()->after('nom');
            $table->decimal('en_cours', 10, 2)->default(0)->after('solde');
            $table->decimal('solde_dep', 10, 2)->default(0)->after('en_cours');
            $table->string('tarif')->nullable()->after('solde_dep');
            $table->string('famille')->nullable()->after('tarif');
            $table->boolean('bloquer')->default(false)->after('famille');
            $table->decimal('pourcentage_rcm', 5, 2)->default(0)->after('bloquer');
            $table->integer('fidelite')->default(0)->after('pourcentage_rcm');
            $table->string('code_tva')->nullable()->after('fidelite');
            $table->date('date_sd')->nullable()->after('code_tva');
            $table->string('ville')->nullable()->after('date_sd');
            $table->text('adresse_facturation')->nullable()->after('ville');
            $table->text('adresse_livraison')->nullable()->after('adresse_facturation');
            $table->string('registre_commerce')->nullable()->after('adresse_livraison');
            $table->string('fax')->nullable()->after('telephone');
            $table->integer('cumul_fidelite')->default(0)->after('fidelite');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn([
                'code',
                'raison_social',
                'en_cours',
                'solde_dep',
                'tarif',
                'famille',
                'bloquer',
                'pourcentage_rcm',
                'fidelite',
                'code_tva',
                'date_sd',
                'ville',
                'adresse_facturation',
                'adresse_livraison',
                'registre_commerce',
                'fax',
                'cumul_fidelite'
            ]);
        });
    }
};
