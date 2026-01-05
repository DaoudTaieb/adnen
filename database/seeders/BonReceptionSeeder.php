<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\BonReception;
use App\Models\BonReceptionArticle;
use App\Models\User;
use App\Models\Fournisseur;
use App\Models\Article;
use App\Models\MouvementStock;

class BonReceptionSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::first();
        $fournisseurs = Fournisseur::all();
        $articles = Article::all();

        if (!$user || $fournisseurs->isEmpty() || $articles->isEmpty()) {
            $this->command->warn('Assurez-vous que des utilisateurs, fournisseurs et articles existent avant de lancer ce seeder.');
            return;
        }

        // Bon de réception 1
        $bon1 = BonReception::create([
            'numero' => 'BR000001',
            'fournisseur_id' => $fournisseurs[0]->id,
            'user_id' => $user->id,
            'date_reception' => now()->subDays(5),
            'montant_total' => 1500.00,
            'notes' => 'Livraison complète',
        ]);

        BonReceptionArticle::create([
            'bon_reception_id' => $bon1->id,
            'article_id' => $articles[0]->id,
            'quantite' => 2,
            'prix_unitaire' => 500.00,
            'montant_total' => 1000.00,
        ]);

        BonReceptionArticle::create([
            'bon_reception_id' => $bon1->id,
            'article_id' => $articles[1]->id,
            'quantite' => 20,
            'prix_unitaire' => 15.00,
            'montant_total' => 300.00,
        ]);

        BonReceptionArticle::create([
            'bon_reception_id' => $bon1->id,
            'article_id' => $articles[2]->id ?? $articles[0]->id,
            'quantite' => 5,
            'prix_unitaire' => 40.00,
            'montant_total' => 200.00,
        ]);

        // Bon de réception 2
        $bon2 = BonReception::create([
            'numero' => 'BR000002',
            'fournisseur_id' => $fournisseurs[1]->id ?? $fournisseurs[0]->id,
            'user_id' => $user->id,
            'date_reception' => now()->subDays(2),
            'montant_total' => 750.00,
            'notes' => 'Commande urgente',
        ]);

        BonReceptionArticle::create([
            'bon_reception_id' => $bon2->id,
            'article_id' => $articles[0]->id,
            'quantite' => 1,
            'prix_unitaire' => 500.00,
            'montant_total' => 500.00,
        ]);

        BonReceptionArticle::create([
            'bon_reception_id' => $bon2->id,
            'article_id' => $articles[2]->id ?? $articles[0]->id,
            'quantite' => 5,
            'prix_unitaire' => 50.00,
            'montant_total' => 250.00,
        ]);

        // Bon de réception 3
        $bon3 = BonReception::create([
            'numero' => 'BR000003',
            'fournisseur_id' => $fournisseurs[2]->id ?? $fournisseurs[0]->id,
            'user_id' => $user->id,
            'date_reception' => now(),
            'montant_total' => 300.00,
            'notes' => null,
        ]);

        BonReceptionArticle::create([
            'bon_reception_id' => $bon3->id,
            'article_id' => $articles[1]->id,
            'quantite' => 10,
            'prix_unitaire' => 15.00,
            'montant_total' => 150.00,
        ]);

        BonReceptionArticle::create([
            'bon_reception_id' => $bon3->id,
            'article_id' => $articles[2]->id ?? $articles[0]->id,
            'quantite' => 3,
            'prix_unitaire' => 50.00,
            'montant_total' => 150.00,
        ]);

        $this->command->info('3 bons de réception créés avec succès!');
    }
}

