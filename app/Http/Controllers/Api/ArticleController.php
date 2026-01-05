<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $query = Article::with('categorie');

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('code_barre', 'like', "%{$search}%")
                  ->orWhere('designation', 'like', "%{$search}%");
            });
        }

        if ($request->has('categorie_id')) {
            $query->where('categorie_id', $request->categorie_id);
        }

        if ($request->has('actif')) {
            $query->where('actif', $request->actif);
        }

        if ($request->has('stock_faible')) {
            $query->whereRaw('stock_actuel <= stock_minimum');
        }

        return response()->json($query->paginate($request->per_page ?? 50));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|unique:articles,code',
            'code_barre' => 'nullable|unique:articles,code_barre',
            'reference' => 'nullable|string',
            'site' => 'nullable|string',
            'designation' => 'required',
            'description' => 'nullable',
            'categorie_id' => 'nullable|exists:categories,id',
            'sous_categorie_id' => 'nullable|exists:categories,id',
            'prix_achat' => 'required|numeric|min:0',
            'prix_vente' => 'required|numeric|min:0',
            'stock_actuel' => 'nullable|integer|min:0',
            'stock_minimum' => 'nullable|integer|min:0',
            'date_depart' => 'nullable|date',
            'unite' => 'nullable',
            'tva' => 'nullable|numeric|min:0|max:100',
            'actif' => 'boolean',
        ]);

        $article = Article::create($validated);

        return response()->json($article->load(['categorie', 'sousCategorie']), 201);
    }

    public function show($id)
    {
        $article = Article::with(['categorie', 'sousCategorie', 'venteArticles', 'bonReceptionArticles'])->findOrFail($id);
        return response()->json($article);
    }

    public function update(Request $request, $id)
    {
        $article = Article::findOrFail($id);

        $validated = $request->validate([
            'code' => 'required|unique:articles,code,' . $id,
            'code_barre' => 'nullable|unique:articles,code_barre,' . $id,
            'reference' => 'nullable|string',
            'site' => 'nullable|string',
            'designation' => 'required',
            'description' => 'nullable',
            'categorie_id' => 'nullable|exists:categories,id',
            'sous_categorie_id' => 'nullable|exists:categories,id',
            'prix_achat' => 'required|numeric|min:0',
            'prix_vente' => 'required|numeric|min:0',
            'stock_actuel' => 'nullable|integer|min:0',
            'stock_minimum' => 'nullable|integer|min:0',
            'date_depart' => 'nullable|date',
            'unite' => 'nullable',
            'tva' => 'nullable|numeric|min:0|max:100',
            'actif' => 'boolean',
        ]);

        $article->update($validated);

        return response()->json($article->load(['categorie', 'sousCategorie']));
    }

    public function destroy($id)
    {
        $article = Article::findOrFail($id);
        $article->delete();

        return response()->json(['message' => 'Article supprimé avec succès']);
    }

    public function imprimerCodeBarre($id)
    {
        $article = Article::with('categorie')->findOrFail($id);
        
        if (!$article->code_barre) {
            return response()->json(['message' => 'Cet article n\'a pas de code-barres'], 400);
        }

        return view('barcode-print', compact('article'));
    }
}
