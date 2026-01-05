<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\DepenseVendeur;
use App\Models\User;

class DepenseVendeurSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();

        if ($users->isEmpty()) {
            $this->command->warn('Assurez-vous que des utilisateurs existent avant de lancer ce seeder.');
            return;
        }

        // Dépenses pour différents jours
        DepenseVendeur::create([
            'user_id' => $users[0]->id,
            'date' => now()->subDays(3),
            'montant' => 25.50,
            'motif' => 'Transport client',
            'justification' => 'Taxi pour livraison urgente',
            'piece_jointe' => null,
        ]);

        DepenseVendeur::create([
            'user_id' => $users[0]->id,
            'date' => now()->subDays(2),
            'montant' => 15.00,
            'motif' => 'Repas d\'affaires',
            'justification' => 'Déjeuner avec client important',
            'piece_jointe' => null,
        ]);

        DepenseVendeur::create([
            'user_id' => $users[0]->id,
            'date' => now()->subDays(1),
            'montant' => 45.00,
            'motif' => 'Fournitures bureau',
            'justification' => 'Achat de stylos et papiers',
            'piece_jointe' => null,
        ]);

        DepenseVendeur::create([
            'user_id' => $users[0]->id,
            'date' => now(),
            'montant' => 30.00,
            'motif' => 'Parking',
            'justification' => 'Parking pour visite client',
            'piece_jointe' => null,
        ]);

        if ($users->count() > 1) {
            DepenseVendeur::create([
                'user_id' => $users[1]->id,
                'date' => now()->subDays(2),
                'montant' => 20.00,
                'motif' => 'Transport',
                'justification' => 'Essence pour déplacement',
                'piece_jointe' => null,
            ]);
        }

        $this->command->info('5 dépenses vendeur créées avec succès!');
    }
}

