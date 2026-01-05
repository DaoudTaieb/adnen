<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Fournisseur;
use App\Models\BonReception;
use Illuminate\Http\Request;

class FournisseurArchiveController extends Controller
{
    /**
     * Récupérer l'archive complète d'un fournisseur
     * Inclut tous les bons de réception
     */
    public function index($id)
    {
        $fournisseur = Fournisseur::findOrFail($id);
        
        // Récupérer tous les bons de réception du fournisseur
        $bonsReception = BonReception::where('fournisseur_id', $id)
            ->with(['bonReceptionArticles.article', 'user'])
            ->orderBy('date_reception', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Calculer les statistiques
        $totalBons = $bonsReception->sum('montant_total');
        $nombreBons = $bonsReception->count();
        
        // Le solde est la somme des bons de réception (dette envers le fournisseur)
        $solde = $totalBons;
        
        // Créer un historique chronologique
        $historique = collect();
        
        foreach ($bonsReception as $bon) {
            $historique->push([
                'type' => 'bon_reception',
                'id' => $bon->id,
                'date' => $bon->date_reception,
                'numero' => $bon->numero,
                'montant' => $bon->montant_total,
                'description' => 'Bon de réception #' . $bon->numero,
                'details' => $bon,
                'user' => $bon->user,
                'notes' => $bon->notes,
                'nombre_articles' => $bon->bonReceptionArticles->count(),
            ]);
        }
        
        // Trier par date décroissante
        $historique = $historique->sortByDesc(function ($item) {
            return $item['date'];
        })->values();
        
        // Calculer le solde après chaque transaction
        $soldeActuel = 0;
        $historique = $historique->map(function ($item) use (&$soldeActuel) {
            $soldeActuel += $item['montant']; // Les bons de réception augmentent la dette
            $item['solde_apres'] = $soldeActuel;
            return $item;
        });
        
        return response()->json([
            'fournisseur' => $fournisseur,
            'historique' => $historique,
            'statistiques' => [
                'total_bons' => $totalBons,
                'solde_actuel' => $solde,
                'nombre_bons' => $nombreBons,
            ]
        ]);
    }
}

