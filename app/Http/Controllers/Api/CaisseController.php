<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Vente;
use App\Models\VenteArticle;
use App\Models\MouvementStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CaisseController extends Controller
{
    public function rechercherArticle(Request $request)
    {
        $search = $request->search;

        $query = Article::where('actif', true);

        // Si la recherche est un code-barres exact, chercher uniquement par code-barres
        if (strlen($search) >= 8 && is_numeric($search)) {
            $query->where('code_barre', $search);
        } else {
            $query->where(function($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('code_barre', 'like', "%{$search}%")
                  ->orWhere('designation', 'like', "%{$search}%");
            });
        }

        $articles = $query->with('categorie')
            ->limit(20)
            ->get();

        return response()->json($articles);
    }

    public function creerVente(Request $request)
    {
        $validated = $request->validate([
            'client_id' => 'nullable|exists:clients,id',
            'articles' => 'required|array|min:1',
            'articles.*.article_id' => 'required|exists:articles,id',
            'articles.*.quantite' => 'required|integer|min:1',
            'articles.*.remise' => 'nullable|numeric|min:0',
            'remise_globale' => 'nullable|numeric|min:0',
            'mode_paiement' => 'required|in:especes,carte,mixte',
            'montant_especes' => 'nullable|numeric|min:0',
            'montant_carte' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();

        try {
            $montant_ht = 0;
            $tva_total = 0;
            $articles_data = [];

            foreach ($validated['articles'] as $item) {
                $article = Article::findOrFail($item['article_id']);

                if ($article->stock_actuel < $item['quantite']) {
                    throw new \Exception("Stock insuffisant pour l'article {$article->designation}");
                }

                $prix_unitaire = $article->prix_vente;
                $remise = $item['remise'] ?? 0;
                $quantite = $item['quantite'];
                $tva = $article->tva;

                $montant_ht_ligne = ($prix_unitaire * $quantite) - $remise;
                $montant_tva_ligne = ($montant_ht_ligne * $tva) / 100;

                $articles_data[] = [
                    'article_id' => $article->id,
                    'quantite' => $quantite,
                    'prix_unitaire' => $prix_unitaire,
                    'remise' => $remise,
                    'tva' => $tva,
                    'montant_total' => $montant_ht_ligne + $montant_tva_ligne,
                ];

                $montant_ht += $montant_ht_ligne;
                $tva_total += $montant_tva_ligne;
            }

            $remise_globale = $validated['remise_globale'] ?? 0;
            $montant_ht -= $remise_globale;
            $montant_total = $montant_ht + $tva_total;

            $vente = Vente::create([
                'user_id' => $request->user()->id,
                'client_id' => $validated['client_id'] ?? null,
                'montant_total' => $montant_total,
                'remise' => $remise_globale,
                'tva_total' => $tva_total,
                'montant_ht' => $montant_ht,
                'mode_paiement' => $validated['mode_paiement'],
                'montant_especes' => $validated['montant_especes'] ?? null,
                'montant_carte' => $validated['montant_carte'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($articles_data as $item) {
                $venteArticle = VenteArticle::create([
                    'vente_id' => $vente->id,
                    'article_id' => $item['article_id'],
                    'quantite' => $item['quantite'],
                    'prix_unitaire' => $item['prix_unitaire'],
                    'remise' => $item['remise'],
                    'tva' => $item['tva'],
                    'montant_total' => $item['montant_total'],
                ]);

                $article = Article::find($item['article_id']);
                $stock_avant = $article->stock_actuel;
                $article->stock_actuel -= $item['quantite'];
                $article->save();

                MouvementStock::create([
                    'article_id' => $article->id,
                    'type' => 'sortie',
                    'quantite' => $item['quantite'],
                    'stock_avant' => $stock_avant,
                    'stock_apres' => $article->stock_actuel,
                    'reference_type' => Vente::class,
                    'reference_id' => $vente->id,
                    'motif' => 'Vente',
                    'user_id' => $request->user()->id,
                ]);
            }

            if ($validated['client_id']) {
                $client = \App\Models\Client::find($validated['client_id']);
                $client->solde += $montant_total;
                $client->save();
            }

            DB::commit();

            return response()->json($vente->load(['venteArticles.article', 'client', 'user']), 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function annulerVente(Request $request, $id)
    {
        $vente = Vente::with('venteArticles.article')->findOrFail($id);

        if ($vente->annulee) {
            return response()->json(['message' => 'Cette vente est déjà annulée'], 400);
        }

        DB::beginTransaction();

        try {
            foreach ($vente->venteArticles as $venteArticle) {
                $article = $venteArticle->article;
                $stock_avant = $article->stock_actuel;
                $article->stock_actuel += $venteArticle->quantite;
                $article->save();

                MouvementStock::create([
                    'article_id' => $article->id,
                    'type' => 'entree',
                    'quantite' => $venteArticle->quantite,
                    'stock_avant' => $stock_avant,
                    'stock_apres' => $article->stock_actuel,
                    'reference_type' => Vente::class,
                    'reference_id' => $vente->id,
                    'motif' => 'Annulation de vente',
                    'user_id' => $request->user()->id,
                ]);
            }

            if ($vente->client_id) {
                $client = \App\Models\Client::find($vente->client_id);
                $client->solde -= $vente->montant_total;
                $client->save();
            }

            $vente->update([
                'annulee' => true,
                'annulee_par' => $request->user()->id,
                'date_annulation' => now(),
            ]);

            DB::commit();

            return response()->json(['message' => 'Vente annulée avec succès']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
