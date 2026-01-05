<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Vente;
use App\Models\PaiementClient;
use App\Models\Configuration;
use Illuminate\Http\Request;

class ReleveClientController extends Controller
{
    /**
     * Générer et afficher le relevé d'un client
     */
    public function imprimer($id, Request $request)
    {
        $client = Client::findOrFail($id);
        
        // Récupérer les dates de filtrage (optionnel)
        $dateDebut = $request->input('date_debut');
        $dateFin = $request->input('date_fin');
        
        // Récupérer toutes les ventes du client
        $ventesQuery = Vente::where('client_id', $id)
            ->with(['venteArticles.article', 'user']);
            
        if ($dateDebut) {
            $ventesQuery->whereDate('created_at', '>=', $dateDebut);
        }
        if ($dateFin) {
            $ventesQuery->whereDate('created_at', '<=', $dateFin);
        }
        
        $ventes = $ventesQuery->orderBy('created_at', 'asc')->get();
        
        // Récupérer tous les paiements du client
        $paiementsQuery = PaiementClient::where('client_id', $id)
            ->with('user');
            
        if ($dateDebut) {
            $paiementsQuery->whereDate('date', '>=', $dateDebut);
        }
        if ($dateFin) {
            $paiementsQuery->whereDate('date', '<=', $dateFin);
        }
        
        $paiements = $paiementsQuery->orderBy('date', 'asc')->get();
        
        // Calculer le solde avant la période (si filtrage par dates)
        $soldeInitial = 0;
        if ($dateDebut) {
            $ventesAvant = Vente::where('client_id', $id)
                ->where('annulee', false)
                ->whereDate('created_at', '<', $dateDebut)
                ->sum('montant_total');
            $paiementsAvant = PaiementClient::where('client_id', $id)
                ->whereDate('date', '<', $dateDebut)
                ->sum('montant');
            $soldeInitial = $ventesAvant - $paiementsAvant;
        }
        
        // Créer un historique chronologique combiné
        $historique = collect();
        
        // Ajouter les ventes
        foreach ($ventes as $vente) {
            $historique->push([
                'type' => 'vente',
                'id' => $vente->id,
                'date' => $vente->created_at,
                'numero' => $vente->numero,
                'montant' => $vente->montant_total,
                'montant_negatif' => false,
                'description' => 'Vente #' . $vente->numero,
                'details' => $vente,
                'user' => $vente->user,
                'annulee' => $vente->annulee,
            ]);
        }
        
        // Ajouter les paiements
        foreach ($paiements as $paiement) {
            $historique->push([
                'type' => 'paiement',
                'id' => $paiement->id,
                'date' => $paiement->date,
                'montant' => $paiement->montant,
                'montant_negatif' => true,
                'description' => 'Paiement - ' . $this->formatModePaiement($paiement->mode_paiement),
                'details' => $paiement,
                'user' => $paiement->user,
                'notes' => $paiement->notes,
            ]);
        }
        
        // Trier par date croissante
        $historique = $historique->sortBy(function ($item) {
            return $item['date'];
        })->values();
        
        // Calculer le solde après chaque transaction
        $soldeActuel = $soldeInitial;
        $historique = $historique->map(function ($item) use (&$soldeActuel) {
            if ($item['type'] === 'vente' && !$item['annulee']) {
                $soldeActuel += $item['montant'];
            } elseif ($item['type'] === 'paiement') {
                $soldeActuel -= $item['montant'];
            }
            $item['solde_apres'] = $soldeActuel;
            return $item;
        });
        
        // Calculer les totaux
        $totalVentes = $ventes->where('annulee', false)->sum('montant_total');
        $totalPaiements = $paiements->sum('montant');
        $soldeFinal = $soldeInitial + $totalVentes - $totalPaiements;
        
        // Récupérer les informations du magasin
        $nomMagasin = Configuration::getNomMagasin();
        $adresseMagasin = Configuration::getAdresseMagasin();
        $telephoneMagasin = Configuration::getTelephoneMagasin();
        $emailMagasin = Configuration::getEmailMagasin();
        
        return view('releve-client-print', [
            'client' => $client,
            'historique' => $historique,
            'soldeInitial' => $soldeInitial,
            'soldeFinal' => $soldeFinal,
            'totalVentes' => $totalVentes,
            'totalPaiements' => $totalPaiements,
            'dateDebut' => $dateDebut,
            'dateFin' => $dateFin,
            'nomMagasin' => $nomMagasin,
            'adresseMagasin' => $adresseMagasin,
            'telephoneMagasin' => $telephoneMagasin,
            'emailMagasin' => $emailMagasin,
        ]);
    }
    
    private function formatModePaiement($mode)
    {
        $modes = [
            'especes' => 'Espèces',
            'carte' => 'Carte bancaire',
            'cheque' => 'Chèque',
            'virement' => 'Virement',
        ];
        
        return $modes[$mode] ?? $mode;
    }
}
