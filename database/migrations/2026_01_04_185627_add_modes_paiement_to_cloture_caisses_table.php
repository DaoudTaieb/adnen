<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cloture_caisses', function (Blueprint $table) {
            // Ajouter date d'ouverture
            $table->datetime('date_ouverture')->nullable()->after('date');
            
            // Ajouter les nouveaux modes de paiement
            $table->decimal('font_caisse', 10, 3)->default(0)->after('date_ouverture');
            
            // Ajouter les montants théoriques pour les nouveaux modes
            $table->decimal('montant_theorique_cheque', 10, 3)->default(0)->after('montant_theorique_carte');
            $table->decimal('montant_theorique_cheque_cadeaux', 10, 3)->default(0)->after('montant_theorique_cheque');
            $table->decimal('montant_theorique_ticket_resto', 10, 3)->default(0)->after('montant_theorique_cheque_cadeaux');
            $table->decimal('montant_theorique_avoir', 10, 3)->default(0)->after('montant_theorique_ticket_resto');
            
            // Ajouter les montants réels pour les nouveaux modes
            $table->decimal('montant_reel_cheque', 10, 3)->default(0)->after('montant_reel_carte');
            $table->decimal('montant_reel_cheque_cadeaux', 10, 3)->default(0)->after('montant_reel_cheque');
            $table->decimal('montant_reel_ticket_resto', 10, 3)->default(0)->after('montant_reel_cheque_cadeaux');
            $table->decimal('montant_reel_avoir', 10, 3)->default(0)->after('montant_reel_ticket_resto');
            
            // Ajouter les écarts
            $table->decimal('ecart_cheque', 10, 3)->default(0)->after('ecart_carte');
            $table->decimal('ecart_cheque_cadeaux', 10, 3)->default(0)->after('ecart_cheque');
            $table->decimal('ecart_ticket_resto', 10, 3)->default(0)->after('ecart_cheque_cadeaux');
            $table->decimal('ecart_avoir', 10, 3)->default(0)->after('ecart_ticket_resto');
        });
        
        // Modifier les colonnes existantes pour avoir 3 décimales (PostgreSQL)
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE cloture_caisses ALTER COLUMN montant_theorique_especes TYPE NUMERIC(10,3)');
            DB::statement('ALTER TABLE cloture_caisses ALTER COLUMN montant_theorique_carte TYPE NUMERIC(10,3)');
            DB::statement('ALTER TABLE cloture_caisses ALTER COLUMN montant_reel_especes TYPE NUMERIC(10,3)');
            DB::statement('ALTER TABLE cloture_caisses ALTER COLUMN montant_reel_carte TYPE NUMERIC(10,3)');
            DB::statement('ALTER TABLE cloture_caisses ALTER COLUMN ecart_especes TYPE NUMERIC(10,3)');
            DB::statement('ALTER TABLE cloture_caisses ALTER COLUMN ecart_carte TYPE NUMERIC(10,3)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cloture_caisses', function (Blueprint $table) {
            $table->dropColumn([
                'font_caisse',
                'montant_reel_cheque',
                'montant_reel_cheque_cadeaux',
                'montant_reel_ticket_resto',
                'montant_reel_avoir',
                'montant_theorique_cheque',
                'montant_theorique_cheque_cadeaux',
                'montant_theorique_ticket_resto',
                'montant_theorique_avoir',
                'ecart_cheque',
                'ecart_cheque_cadeaux',
                'ecart_ticket_resto',
                'ecart_avoir',
                'date_ouverture'
            ]);
        });
        
        // Revenir à 2 décimales pour les colonnes existantes (PostgreSQL)
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE cloture_caisses ALTER COLUMN montant_theorique_especes TYPE NUMERIC(10,2)');
            DB::statement('ALTER TABLE cloture_caisses ALTER COLUMN montant_theorique_carte TYPE NUMERIC(10,2)');
            DB::statement('ALTER TABLE cloture_caisses ALTER COLUMN montant_reel_especes TYPE NUMERIC(10,2)');
            DB::statement('ALTER TABLE cloture_caisses ALTER COLUMN montant_reel_carte TYPE NUMERIC(10,2)');
            DB::statement('ALTER TABLE cloture_caisses ALTER COLUMN ecart_especes TYPE NUMERIC(10,2)');
            DB::statement('ALTER TABLE cloture_caisses ALTER COLUMN ecart_carte TYPE NUMERIC(10,2)');
        }
    }
};
