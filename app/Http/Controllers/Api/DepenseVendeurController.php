<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DepenseVendeur;
use Illuminate\Http\Request;

class DepenseVendeurController extends Controller
{
    public function index(Request $request)
    {
        $query = DepenseVendeur::with('user');

        if ($request->has('date_debut') && $request->has('date_fin')) {
            $query->whereBetween('date', [$request->date_debut, $request->date_fin]);
        } elseif ($request->has('date')) {
            $query->whereDate('date', $request->date);
        }

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        return response()->json($query->orderBy('date', 'desc')->paginate($request->per_page ?? 50));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'montant' => 'required|numeric|min:0',
            'motif' => 'required|string',
            'justification' => 'nullable|string',
            'piece_jointe' => 'nullable|string',
        ]);

        $depense = DepenseVendeur::create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]);

        return response()->json($depense->load('user'), 201);
    }

    public function show($id)
    {
        $depense = DepenseVendeur::with('user')->findOrFail($id);
        return response()->json($depense);
    }

    public function update(Request $request, $id)
    {
        $depense = DepenseVendeur::findOrFail($id);

        // Vérifier que l'utilisateur peut modifier cette dépense
        if ($depense->user_id !== $request->user()->id && $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Non autorisé'], 403);
        }

        $validated = $request->validate([
            'date' => 'required|date',
            'montant' => 'required|numeric|min:0',
            'motif' => 'required|string',
            'justification' => 'nullable|string',
            'piece_jointe' => 'nullable|string',
        ]);

        $depense->update($validated);

        return response()->json($depense->load('user'));
    }

    public function destroy(Request $request, $id)
    {
        $depense = DepenseVendeur::findOrFail($id);

        // Vérifier que l'utilisateur peut supprimer cette dépense
        if ($depense->user_id !== $request->user()->id && $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Non autorisé'], 403);
        }

        $depense->delete();

        return response()->json(['message' => 'Dépense supprimée avec succès']);
    }
}
