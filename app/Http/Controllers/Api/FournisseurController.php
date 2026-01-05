<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Fournisseur;
use Illuminate\Http\Request;

class FournisseurController extends Controller
{
    public function index(Request $request)
    {
        $query = Fournisseur::query();

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('nom', 'like', "%{$search}%")
                  ->orWhere('contact', 'like', "%{$search}%")
                  ->orWhere('telephone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->has('actif') && $request->actif !== '') {
            $query->where('actif', $request->actif);
        }

        $fournisseurs = $query->orderBy('nom')->paginate($request->per_page ?? 50);
        
        // S'assurer que solde est défini (par défaut 0)
        $fournisseurs->getCollection()->transform(function ($fournisseur) {
            if (is_null($fournisseur->solde)) {
                $fournisseur->solde = 0;
            }
            return $fournisseur;
        });

        return response()->json($fournisseurs);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'nullable|unique:fournisseurs,code',
            'nom' => 'required',
            'contact' => 'nullable',
            'telephone' => 'nullable',
            'email' => 'nullable|email',
            'adresse' => 'nullable',
            'code_tva' => 'nullable|string',
            'registre_commerce' => 'nullable|string',
            'actif' => 'boolean',
        ]);

        $fournisseur = Fournisseur::create($validated);
        return response()->json($fournisseur, 201);
    }

    public function show($id)
    {
        $fournisseur = Fournisseur::with('bonReceptions')->findOrFail($id);
        return response()->json($fournisseur);
    }

    public function update(Request $request, $id)
    {
        $fournisseur = Fournisseur::findOrFail($id);

        $validated = $request->validate([
            'code' => 'nullable|unique:fournisseurs,code,' . $id,
            'nom' => 'required',
            'contact' => 'nullable',
            'telephone' => 'nullable',
            'email' => 'nullable|email',
            'adresse' => 'nullable',
            'code_tva' => 'nullable|string',
            'registre_commerce' => 'nullable|string',
            'actif' => 'boolean',
        ]);

        $fournisseur->update($validated);
        return response()->json($fournisseur);
    }

    public function destroy($id)
    {
        $fournisseur = Fournisseur::findOrFail($id);
        $fournisseur->delete();
        return response()->json(['message' => 'Fournisseur supprimé avec succès']);
    }
}
