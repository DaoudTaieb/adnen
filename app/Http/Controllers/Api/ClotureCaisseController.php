<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClotureCaisse;
use App\Models\Vente;
use App\Models\DepenseVendeur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClotureCaisseController extends Controller
{
    public function index(Request $request)
    {
        $query = ClotureCaisse::with('user');

        if ($request->has('date_debut') && $request->has('date_fin')) {
            $query->whereBetween('date', [$request->date_debut, $request->date_fin]);
        }

        return response()->json($query->orderBy('date', 'desc')->paginate($request->per_page ?? 50));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'date_ouverture' => 'nullable|date',
            'font_caisse' => 'nullable|numeric|min:0',
            'montant_reel_especes' => 'nullable|numeric|min:0',
            'montant_reel_carte' => 'nullable|numeric|min:0',
            'montant_reel_cheque' => 'nullable|numeric|min:0',
            'montant_reel_cheque_cadeaux' => 'nullable|numeric|min:0',
            'montant_reel_ticket_resto' => 'nullable|numeric|min:0',
            'montant_reel_avoir' => 'nullable|numeric|min:0',
            'observations' => 'nullable|string',
        ]);

        // Vérifier si une clôture existe déjà pour cette date
        $existing = ClotureCaisse::where('date', $validated['date'])->first();
        if ($existing) {
            return response()->json(['message' => 'Une clôture existe déjà pour cette date'], 400);
        }

        DB::beginTransaction();

        try {
            // Calculer les montants théoriques
            $ventes = Vente::whereDate('created_at', $validated['date'])
                ->where('annulee', false)
                ->get();

            $montant_theorique_especes = $ventes->sum('montant_especes') ?? 0;
            $montant_theorique_carte = $ventes->sum('montant_carte') ?? 0;
            // Pour les autres modes, on peut les calculer depuis les ventes si nécessaire
            $montant_theorique_cheque = 0; // À implémenter si les ventes supportent ce mode
            $montant_theorique_cheque_cadeaux = 0;
            $montant_theorique_ticket_resto = 0;
            $montant_theorique_avoir = 0;
            
            $total_depenses = DepenseVendeur::whereDate('date', $validated['date'])->sum('montant');

            // Calculer les écarts
            $ecart_especes = ($validated['montant_reel_especes'] ?? 0) - $montant_theorique_especes;
            $ecart_carte = ($validated['montant_reel_carte'] ?? 0) - $montant_theorique_carte;
            $ecart_cheque = ($validated['montant_reel_cheque'] ?? 0) - $montant_theorique_cheque;
            $ecart_cheque_cadeaux = ($validated['montant_reel_cheque_cadeaux'] ?? 0) - $montant_theorique_cheque_cadeaux;
            $ecart_ticket_resto = ($validated['montant_reel_ticket_resto'] ?? 0) - $montant_theorique_ticket_resto;
            $ecart_avoir = ($validated['montant_reel_avoir'] ?? 0) - $montant_theorique_avoir;

            $cloture = ClotureCaisse::create([
                'date' => $validated['date'],
                'date_ouverture' => $validated['date_ouverture'] ?? null,
                'user_id' => $request->user()->id,
                'font_caisse' => $validated['font_caisse'] ?? 0,
                'montant_theorique_especes' => $montant_theorique_especes,
                'montant_theorique_carte' => $montant_theorique_carte,
                'montant_theorique_cheque' => $montant_theorique_cheque,
                'montant_theorique_cheque_cadeaux' => $montant_theorique_cheque_cadeaux,
                'montant_theorique_ticket_resto' => $montant_theorique_ticket_resto,
                'montant_theorique_avoir' => $montant_theorique_avoir,
                'montant_reel_especes' => $validated['montant_reel_especes'] ?? 0,
                'montant_reel_carte' => $validated['montant_reel_carte'] ?? 0,
                'montant_reel_cheque' => $validated['montant_reel_cheque'] ?? 0,
                'montant_reel_cheque_cadeaux' => $validated['montant_reel_cheque_cadeaux'] ?? 0,
                'montant_reel_ticket_resto' => $validated['montant_reel_ticket_resto'] ?? 0,
                'montant_reel_avoir' => $validated['montant_reel_avoir'] ?? 0,
                'ecart_especes' => $ecart_especes,
                'ecart_carte' => $ecart_carte,
                'ecart_cheque' => $ecart_cheque,
                'ecart_cheque_cadeaux' => $ecart_cheque_cadeaux,
                'ecart_ticket_resto' => $ecart_ticket_resto,
                'ecart_avoir' => $ecart_avoir,
                'nombre_ventes' => $ventes->count(),
                'total_depenses' => $total_depenses,
                'observations' => $validated['observations'] ?? null,
            ]);

            DB::commit();

            return response()->json($cloture->load('user'), 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function show($id)
    {
        $cloture = ClotureCaisse::with('user')->findOrFail($id);
        return response()->json($cloture);
    }

    public function preparerCloture(Request $request)
    {
        $date = $request->date ?? today();

        $ventes = Vente::whereDate('created_at', $date)
            ->where('annulee', false)
            ->get();

        $depenses = DepenseVendeur::whereDate('date', $date)->get();

        return response()->json([
            'date' => $date,
            'montant_theorique_especes' => $ventes->sum('montant_especes') ?? 0,
            'montant_theorique_carte' => $ventes->sum('montant_carte') ?? 0,
            'montant_theorique_cheque' => 0,
            'montant_theorique_cheque_cadeaux' => 0,
            'montant_theorique_ticket_resto' => 0,
            'montant_theorique_avoir' => 0,
            'nombre_ventes' => $ventes->count(),
            'total_depenses' => $depenses->sum('montant'),
            'ventes' => $ventes,
            'depenses' => $depenses,
        ]);
    }
}
