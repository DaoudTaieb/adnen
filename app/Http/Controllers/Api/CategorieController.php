<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Categorie;
use Illuminate\Http\Request;

class CategorieController extends Controller
{
    public function index()
    {
        return response()->json(Categorie::where('actif', true)->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nom' => 'required',
            'description' => 'nullable',
            'actif' => 'boolean',
        ]);

        $categorie = Categorie::create($validated);
        return response()->json($categorie, 201);
    }

    public function show($id)
    {
        $categorie = Categorie::with('articles')->findOrFail($id);
        return response()->json($categorie);
    }

    public function update(Request $request, $id)
    {
        $categorie = Categorie::findOrFail($id);

        $validated = $request->validate([
            'nom' => 'required',
            'description' => 'nullable',
            'actif' => 'boolean',
        ]);

        $categorie->update($validated);
        return response()->json($categorie);
    }

    public function destroy($id)
    {
        $categorie = Categorie::findOrFail($id);
        $categorie->delete();
        return response()->json(['message' => 'Catégorie supprimée avec succès']);
    }
}
