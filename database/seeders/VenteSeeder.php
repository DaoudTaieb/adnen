<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Vente;
use App\Models\VenteArticle;
use App\Models\User;
use App\Models\Client;
use App\Models\Article;

class VenteSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::first();
        $clients = Client::all();
        $articles = Article::all();

        if (!$user || $clients->isEmpty() || $articles->isEmpty()) {
            $this->command->warn('Assurez-vous que des utilisateurs, clients et articles existent avant de lancer ce seeder.');
            return;
        }

        // Vente 1: Espèces
        $vente1 = Vente::create([
            'numero' => 'TKT000001',
            'user_id' => $user->id,
            'client_id' => $clients[0]->id,
            'montant_total' => 775.00,
            'montant_ht' => 645.83,
            'tva_total' => 129.17,
            'montant_especes' => 775.00,
            'montant_carte' => 0,
            'mode_paiement' => 'especes',
            'annulee' => false,
        ]);

        VenteArticle::create([
            'vente_id' => $vente1->id,
            'article_id' => $articles[0]->id, // Ordinateur portable
            'quantite' => 1,
            'prix_unitaire' => 750.00,
            'montant_total' => 750.00,
        ]);

        VenteArticle::create([
            'vente_id' => $vente1->id,
            'article_id' => $articles[1]->id, // Souris sans fil
            'quantite' => 1,
            'prix_unitaire' => 25.00,
            'montant_total' => 25.00,
        ]);

        // Vente 2: Carte
        $vente2 = Vente::create([
            'numero' => 'TKT000002',
            'user_id' => $user->id,
            'client_id' => $clients[1]->id ?? $clients[0]->id,
            'montant_total' => 114.00,
            'montant_ht' => 95.00,
            'tva_total' => 19.00,
            'montant_especes' => 0,
            'montant_carte' => 114.00,
            'mode_paiement' => 'carte',
            'annulee' => false,
        ]);

        VenteArticle::create([
            'vente_id' => $vente2->id,
            'article_id' => $articles[1]->id, // Souris sans fil
            'quantite' => 2,
            'prix_unitaire' => 25.00,
            'montant_total' => 50.00,
        ]);

        VenteArticle::create([
            'vente_id' => $vente2->id,
            'article_id' => $articles[2]->id ?? $articles[0]->id, // Clavier mécanique
            'quantite' => 1,
            'prix_unitaire' => 70.00,
            'montant_total' => 70.00,
        ]);

        // Vente 3: Mixte
        $vente3 = Vente::create([
            'numero' => 'TKT000003',
            'user_id' => $user->id,
            'client_id' => $clients[2]->id ?? $clients[0]->id,
            'montant_total' => 750.00,
            'montant_ht' => 625.00,
            'tva_total' => 125.00,
            'montant_especes' => 500.00,
            'montant_carte' => 250.00,
            'mode_paiement' => 'mixte',
            'annulee' => false,
        ]);

        VenteArticle::create([
            'vente_id' => $vente3->id,
            'article_id' => $articles[0]->id, // Ordinateur portable
            'quantite' => 1,
            'prix_unitaire' => 750.00,
            'montant_total' => 750.00,
        ]);

        // Vente 4: Sans client (vente au comptoir)
        $vente4 = Vente::create([
            'numero' => 'TKT000004',
            'user_id' => $user->id,
            'client_id' => null,
            'montant_total' => 95.00,
            'montant_ht' => 79.17,
            'tva_total' => 15.83,
            'montant_especes' => 95.00,
            'montant_carte' => 0,
            'mode_paiement' => 'especes',
            'annulee' => false,
        ]);

        VenteArticle::create([
            'vente_id' => $vente4->id,
            'article_id' => $articles[1]->id, // Souris sans fil
            'quantite' => 2,
            'prix_unitaire' => 25.00,
            'montant_total' => 50.00,
        ]);

        VenteArticle::create([
            'vente_id' => $vente4->id,
            'article_id' => $articles[2]->id ?? $articles[0]->id, // Clavier mécanique
            'quantite' => 1,
            'prix_unitaire' => 70.00,
            'montant_total' => 70.00,
        ]);

        $this->command->info('4 ventes créées avec succès!');
    }
}

