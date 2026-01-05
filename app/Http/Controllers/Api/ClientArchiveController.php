<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Vente;
use App\Models\PaiementClient;
use Illuminate\Http\Request;

class ClientArchiveController extends Controller
{
    /**
     * Récupérer l'archive complète d'un client
     * Inclut toutes les ventes et tous les paiements
     */
    public function index($id)
    {
        $client = Client::findOrFail($id);
        
        // Récupérer toutes les ventes du client
        $ventes = Vente::where('client_id', $id)
            ->with(['venteArticles.article', 'user'])
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Récupérer tous les paiements du client
        $paiements = PaiementClient::where('client_id', $id)
            ->with('user')
            ->orderBy('date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Calculer le solde total
        $totalVentes = $ventes->where('annulee', false)->sum('montant_total');
        $totalPaiements = $paiements->sum('montant');
        $solde = $totalVentes - $totalPaiements;
        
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
                'montant_negatif' => false, // Les ventes augmentent la dette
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
                'montant_negatif' => true, // Les paiements réduisent la dette
                'description' => 'Paiement - ' . $this->formatModePaiement($paiement->mode_paiement),
                'details' => $paiement,
                'user' => $paiement->user,
                'notes' => $paiement->notes,
            ]);
        }
        
        // Trier par date décroissante
        $historique = $historique->sortByDesc(function ($item) {
            return $item['date'];
        })->values();
        
        // Calculer le solde après chaque transaction (en partant du début)
        // On trie d'abord par date croissante pour calculer le solde progressif
        $historiqueTrie = $historique->sortBy(function ($item) {
            return $item['date'];
        })->values();
        
        $soldeActuel = 0;
        $historique = $historiqueTrie->map(function ($item) use (&$soldeActuel) {
            if ($item['type'] === 'vente' && !$item['annulee']) {
                $soldeActuel += $item['montant']; // Les ventes augmentent la dette
            } elseif ($item['type'] === 'paiement') {
                $soldeActuel -= $item['montant']; // Les paiements réduisent la dette
            }
            $item['solde_apres'] = $soldeActuel;
            return $item;
        });
        
        // Re-trier par date décroissante pour l'affichage
        $historique = $historique->sortByDesc(function ($item) {
            return $item['date'];
        })->values();
        
        return response()->json([
            'client' => $client,
            'historique' => $historique,
            'statistiques' => [
                'total_ventes' => $totalVentes,
                'total_paiements' => $totalPaiements,
                'solde_actuel' => $solde,
                'nombre_ventes' => $ventes->where('annulee', false)->count(),
                'nombre_paiements' => $paiements->count(),
            ]
        ]);
    }
    
    /**
     * Enregistrer un nouveau paiement (acompte)
     */
    public function storePaiement(Request $request, $id)
    {
        $client = Client::findOrFail($id);
        
        $validated = $request->validate([
            'date' => 'required|date',
            'montant' => 'required|numeric|min:0.01',
            'mode_paiement' => 'required|in:especes,carte,cheque,virement',
            'notes' => 'nullable|string|max:500',
        ]);
        
        $paiement = PaiementClient::create([
            'client_id' => $client->id,
            'user_id' => $request->user()->id,
            'date' => $validated['date'],
            'montant' => $validated['montant'],
            'mode_paiement' => $validated['mode_paiement'],
            'notes' => $validated['notes'] ?? null,
        ]);
        
        // Mettre à jour le solde du client
        $totalVentes = $client->ventes()->where('annulee', false)->sum('montant_total');
        $totalPaiements = $client->paiements()->sum('montant');
        $client->solde = $totalVentes - $totalPaiements;
        $client->save();
        
        return response()->json($paiement->load('user'), 201);
    }
    
    /**
     * Supprimer un paiement
     */
    public function destroyPaiement($clientId, $paiementId)
    {
        $paiement = PaiementClient::where('client_id', $clientId)
            ->findOrFail($paiementId);
        
        $paiement->delete();
        
        // Mettre à jour le solde du client
        $client = Client::findOrFail($clientId);
        $totalVentes = $client->ventes()->where('annulee', false)->sum('montant_total');
        $totalPaiements = $client->paiements()->sum('montant');
        $client->solde = $totalVentes - $totalPaiements;
        $client->save();
        
        return response()->json(['message' => 'Paiement supprimé avec succès']);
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

