<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\MouvementStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $query = Article::with(['categorie', 'sousCategorie', 'venteArticles', 'bonReceptionArticles']);

        if ($request->has('stock_faible')) {
            $query->whereRaw('stock_actuel <= stock_minimum');
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('reference', 'like', "%{$search}%")
                  ->orWhere('designation', 'like', "%{$search}%");
            });
        }

        if ($request->has('categorie_id')) {
            $query->where('categorie_id', $request->categorie_id);
        }

        // Tri par défaut sur Q.Stk (stock_actuel) ascendant
        $sortBy = $request->get('sort_by', 'stock_actuel');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        $articles = $query->paginate($request->per_page ?? 50);

        // Ajouter les valeurs calculées pour chaque article
        $articles->getCollection()->transform(function ($article) {
            $article->makeVisible([
                'ven_ttc', 'ach_ttc', 'marge', 'valeur_achat_ht', 
                'stock_ht', 'stock_ttc', 'valeur_achat_ttc', 
                'vente_globale_ttc', 'quantite_vendue', 'quantite_achetee'
            ]);
            return $article;
        });

        return response()->json($articles);
    }

    public function ajusterStock(Request $request, $id)
    {
        $validated = $request->validate([
            'quantite' => 'required|integer',
            'type' => 'required|in:entree,sortie,ajustement',
            'motif' => 'required|string',
        ]);

        DB::beginTransaction();

        try {
            $article = Article::findOrFail($id);
            $stock_avant = $article->stock_actuel;

            if ($validated['type'] === 'entree') {
                $article->stock_actuel += $validated['quantite'];
            } elseif ($validated['type'] === 'sortie') {
                if ($article->stock_actuel < $validated['quantite']) {
                    throw new \Exception('Stock insuffisant');
                }
                $article->stock_actuel -= $validated['quantite'];
            } else {
                $article->stock_actuel = $validated['quantite'];
            }

            $article->save();

            MouvementStock::create([
                'article_id' => $article->id,
                'type' => $validated['type'],
                'quantite' => $validated['quantite'],
                'stock_avant' => $stock_avant,
                'stock_apres' => $article->stock_actuel,
                'motif' => $validated['motif'],
                'user_id' => $request->user()->id,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Stock ajusté avec succès',
                'article' => $article->load('categorie')
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function mouvements(Request $request, $id = null)
    {
        $query = MouvementStock::with(['article', 'user']);

        if ($id) {
            $query->where('article_id', $id);
        }

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('date_debut') && $request->has('date_fin')) {
            $query->whereBetween('created_at', [$request->date_debut, $request->date_fin]);
        }

        return response()->json($query->orderBy('created_at', 'desc')->paginate($request->per_page ?? 50));
    }

    public function alertesStockFaible()
    {
        $articles = Article::with('categorie')
            ->whereRaw('stock_actuel <= stock_minimum')
            ->where('actif', true)
            ->get();

        return response()->json($articles);
    }
}
