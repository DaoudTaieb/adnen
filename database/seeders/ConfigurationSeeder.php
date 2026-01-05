<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Configuration;

class ConfigurationSeeder extends Seeder
{
    public function run(): void
    {
        // Informations du magasin
        Configuration::set('nom_magasin', 'LEXPERT', 'string', 'Nom du magasin');
        Configuration::set('adresse', '123 Rue de la Commerce, 75001 Paris', 'string', 'Adresse du magasin');
        Configuration::set('telephone', '+33 1 23 45 67 89', 'string', 'Numéro de téléphone');
        Configuration::set('email', 'contact@lexpert.com', 'string', 'Adresse email');

        // Paramètres généraux
        Configuration::set('tva_defaut', 20, 'number', 'Taux de TVA par défaut en pourcentage');
        Configuration::set('devise', 'TND', 'string', 'Devise utilisée');

        $this->command->info('Configuration initialisée avec succès!');
    }
}

