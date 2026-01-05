<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Categorie;
use App\Models\Article;
use App\Models\Client;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Créer un administrateur
        User::create([
            'name' => 'Administrateur',
            'email' => 'admin@lexpert.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // Créer un vendeur
        User::create([
            'name' => 'Vendeur Test',
            'email' => 'vendeur@lexpert.com',
            'password' => Hash::make('password'),
            'role' => 'vendeur',
        ]);

        // Créer des catégories
        $categorie1 = Categorie::create([
            'nom' => 'Électronique',
            'description' => 'Articles électroniques',
            'actif' => true,
        ]);

        $categorie2 = Categorie::create([
            'nom' => 'Alimentaire',
            'description' => 'Produits alimentaires',
            'actif' => true,
        ]);

        // Créer des articles
        Article::create([
            'code' => 'ART001',
            'code_barre' => '1234567890123',
            'designation' => 'Ordinateur portable',
            'description' => 'Ordinateur portable 15 pouces',
            'categorie_id' => $categorie1->id,
            'prix_achat' => 500.00,
            'prix_vente' => 750.00,
            'stock_actuel' => 10,
            'stock_minimum' => 2,
            'unite' => 'unité',
            'tva' => 20.00,
            'actif' => true,
        ]);

        Article::create([
            'code' => 'ART002',
            'code_barre' => '1234567890124',
            'designation' => 'Souris sans fil',
            'description' => 'Souris sans fil ergonomique',
            'categorie_id' => $categorie1->id,
            'prix_achat' => 15.00,
            'prix_vente' => 25.00,
            'stock_actuel' => 50,
            'stock_minimum' => 10,
            'unite' => 'unité',
            'tva' => 20.00,
            'actif' => true,
        ]);

        Article::create([
            'code' => 'ART003',
            'code_barre' => '1234567890125',
            'designation' => 'Clavier mécanique',
            'description' => 'Clavier mécanique RGB',
            'categorie_id' => $categorie1->id,
            'prix_achat' => 40.00,
            'prix_vente' => 70.00,
            'stock_actuel' => 20,
            'stock_minimum' => 5,
            'unite' => 'unité',
            'tva' => 20.00,
            'actif' => true,
        ]);

        // Créer des clients
        Client::create([
            'nom' => 'Dupont',
            'prenom' => 'Jean',
            'telephone' => '0123456789',
            'email' => 'jean.dupont@example.com',
            'adresse' => '123 Rue de la Paix, 75001 Paris',
            'solde' => 0.00,
            'actif' => true,
        ]);

        Client::create([
            'nom' => 'Martin',
            'prenom' => 'Marie',
            'telephone' => '0987654321',
            'email' => 'marie.martin@example.com',
            'adresse' => '456 Avenue des Champs, 69000 Lyon',
            'solde' => 150.50,
            'actif' => true,
        ]);

        Client::create([
            'nom' => 'Bernard',
            'prenom' => 'Pierre',
            'telephone' => '0147258369',
            'email' => 'pierre.bernard@example.com',
            'adresse' => '789 Boulevard Saint-Michel, 13000 Marseille',
            'solde' => -75.25,
            'actif' => true,
        ]);

        Client::create([
            'nom' => 'Dubois',
            'prenom' => 'Sophie',
            'telephone' => '0369852147',
            'email' => 'sophie.dubois@example.com',
            'adresse' => '321 Rue de la République, 33000 Bordeaux',
            'solde' => 0.00,
            'actif' => false,
        ]);
    }
}
