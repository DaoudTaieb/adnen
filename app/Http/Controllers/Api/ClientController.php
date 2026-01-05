<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $query = Client::query();

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('nom', 'like', "%{$search}%")
                  ->orWhere('raison_social', 'like', "%{$search}%")
                  ->orWhere('prenom', 'like', "%{$search}%")
                  ->orWhere('telephone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->has('actif') && $request->actif !== '') {
            $query->where('actif', $request->actif);
        }

        $clients = $query->orderBy('nom')->paginate($request->per_page ?? 50);
        
        // S'assurer que solde est défini (par défaut 0)
        $clients->getCollection()->transform(function ($client) {
            if (is_null($client->solde)) {
                $client->solde = 0;
            }
            return $client;
        });

        return response()->json($clients);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'nullable|unique:clients,code',
            'nom' => 'required',
            'raison_social' => 'nullable|string',
            'prenom' => 'nullable',
            'telephone' => 'nullable',
            'fax' => 'nullable',
            'email' => 'nullable|email',
            'adresse' => 'nullable',
            'ville' => 'nullable|string',
            'adresse_facturation' => 'nullable|string',
            'adresse_livraison' => 'nullable|string',
            'en_cours' => 'nullable|numeric',
            'solde_dep' => 'nullable|numeric',
            'tarif' => 'nullable|string',
            'famille' => 'nullable|string',
            'bloquer' => 'boolean',
            'pourcentage_rcm' => 'nullable|numeric|min:0|max:100',
            'fidelite' => 'nullable|integer|min:0',
            'cumul_fidelite' => 'nullable|integer|min:0',
            'code_tva' => 'nullable|string',
            'date_sd' => 'nullable|date',
            'registre_commerce' => 'nullable|string',
            'actif' => 'boolean',
        ]);

        $client = Client::create($validated);
        return response()->json($client, 201);
    }

    public function show($id)
    {
        $client = Client::with(['ventes', 'paiements'])->findOrFail($id);
        return response()->json($client);
    }

    public function update(Request $request, $id)
    {
        $client = Client::findOrFail($id);

        $validated = $request->validate([
            'code' => 'nullable|unique:clients,code,' . $id,
            'nom' => 'required',
            'raison_social' => 'nullable|string',
            'prenom' => 'nullable',
            'telephone' => 'nullable',
            'fax' => 'nullable',
            'email' => 'nullable|email',
            'adresse' => 'nullable',
            'ville' => 'nullable|string',
            'adresse_facturation' => 'nullable|string',
            'adresse_livraison' => 'nullable|string',
            'en_cours' => 'nullable|numeric',
            'solde_dep' => 'nullable|numeric',
            'tarif' => 'nullable|string',
            'famille' => 'nullable|string',
            'bloquer' => 'boolean',
            'pourcentage_rcm' => 'nullable|numeric|min:0|max:100',
            'fidelite' => 'nullable|integer|min:0',
            'cumul_fidelite' => 'nullable|integer|min:0',
            'code_tva' => 'nullable|string',
            'date_sd' => 'nullable|date',
            'registre_commerce' => 'nullable|string',
            'actif' => 'boolean',
        ]);

        $client->update($validated);
        return response()->json($client);
    }

    public function destroy($id)
    {
        $client = Client::findOrFail($id);
        $client->delete();
        return response()->json(['message' => 'Client supprimé avec succès']);
    }
}
