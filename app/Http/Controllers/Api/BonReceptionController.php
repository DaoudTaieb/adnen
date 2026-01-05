<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BonReception;
use App\Models\BonReceptionArticle;
use App\Models\Article;
use App\Models\MouvementStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BonReceptionController extends Controller
{
    public function index(Request $request)
    {
        $query = BonReception::with(['fournisseur', 'user', 'bonReceptionArticles.article']);

        if ($request->has('fournisseur_id')) {
            $query->where('fournisseur_id', $request->fournisseur_id);
        }

        if ($request->has('date_debut') && $request->has('date_fin')) {
            $query->whereBetween('date_reception', [$request->date_debut, $request->date_fin]);
        }

        return response()->json($query->orderBy('date_reception', 'desc')->paginate($request->per_page ?? 50));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'fournisseur_id' => 'required|exists:fournisseurs,id',
            'date_reception' => 'required|date',
            'articles' => 'required|array|min:1',
            'articles.*.article_id' => 'required|exists:articles,id',
            'articles.*.quantite' => 'required|integer|min:1',
            'articles.*.prix_unitaire' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();

        try {
            $montant_total = 0;
            $articles_data = [];

            foreach ($validated['articles'] as $item) {
                $montant_ligne = $item['quantite'] * $item['prix_unitaire'];
                $montant_total += $montant_ligne;

                $articles_data[] = [
                    'article_id' => $item['article_id'],
                    'quantite' => $item['quantite'],
                    'prix_unitaire' => $item['prix_unitaire'],
                    'montant_total' => $montant_ligne,
                ];
            }

            $bonReception = BonReception::create([
                'fournisseur_id' => $validated['fournisseur_id'],
                'user_id' => $request->user()->id,
                'date_reception' => $validated['date_reception'],
                'montant_total' => $montant_total,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($articles_data as $item) {
                $bonReceptionArticle = BonReceptionArticle::create([
                    'bon_reception_id' => $bonReception->id,
                    'article_id' => $item['article_id'],
                    'quantite' => $item['quantite'],
                    'prix_unitaire' => $item['prix_unitaire'],
                    'montant_total' => $item['montant_total'],
                ]);

                $article = Article::find($item['article_id']);
                $stock_avant = $article->stock_actuel;
                $article->stock_actuel += $item['quantite'];
                $article->prix_achat = $item['prix_unitaire']; // Mettre à jour le prix d'achat
                $article->save();

                MouvementStock::create([
                    'article_id' => $article->id,
                    'type' => 'entree',
                    'quantite' => $item['quantite'],
                    'stock_avant' => $stock_avant,
                    'stock_apres' => $article->stock_actuel,
                    'reference_type' => BonReception::class,
                    'reference_id' => $bonReception->id,
                    'motif' => 'Bon de réception',
                    'user_id' => $request->user()->id,
                ]);
            }

            // Mettre à jour le solde du fournisseur
            $fournisseur = \App\Models\Fournisseur::find($validated['fournisseur_id']);
            $fournisseur->solde += $montant_total;
            $fournisseur->save();

            DB::commit();

            return response()->json($bonReception->load(['fournisseur', 'user', 'bonReceptionArticles.article']), 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function show($id)
    {
        $bonReception = BonReception::with(['fournisseur', 'user', 'bonReceptionArticles.article'])
            ->findOrFail($id);
        return response()->json($bonReception);
    }

    public function update(Request $request, $id)
    {
        // Les bons de réception ne sont généralement pas modifiables après création
        return response()->json(['message' => 'Les bons de réception ne peuvent pas être modifiés'], 400);
    }

    public function destroy($id)
    {
        // Les bons de réception ne sont généralement pas supprimables
        return response()->json(['message' => 'Les bons de réception ne peuvent pas être supprimés'], 400);
    }
}
