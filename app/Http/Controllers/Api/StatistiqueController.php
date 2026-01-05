<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vente;
use App\Models\VenteArticle;
use App\Models\DepenseVendeur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StatistiqueController extends Controller
{
    public function journee(Request $request)
    {
        $date = $request->date ?? today();

        $ventes = Vente::whereDate('created_at', $date)
            ->where('annulee', false)
            ->get();

        $chiffreAffaires = $ventes->sum('montant_total');
        $nombreVentes = $ventes->count();
        $depenses = DepenseVendeur::whereDate('date', $date)->sum('montant');

        return response()->json([
            'date' => $date,
            'chiffre_affaires' => $chiffreAffaires,
            'nombre_ventes' => $nombreVentes,
            'depenses' => $depenses,
            'benefice' => $chiffreAffaires - $depenses,
        ]);
    }

    public function journalCaisse(Request $request)
    {
        $dateDebut = $request->date_debut ?? today()->startOfMonth();
        $dateFin = $request->date_fin ?? today();

        $ventes = Vente::whereBetween('created_at', [$dateDebut, $dateFin])
            ->where('annulee', false)
            ->with(['user', 'client'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($ventes);
    }

    public function journalProduits(Request $request)
    {
        $dateDebut = $request->date_debut ?? today()->startOfMonth();
        $dateFin = $request->date_fin ?? today();

        $ventesProduits = VenteArticle::whereHas('vente', function($q) use ($dateDebut, $dateFin) {
                $q->whereBetween('created_at', [$dateDebut, $dateFin])
                  ->where('annulee', false);
            })
            ->select('article_id', DB::raw('SUM(quantite) as quantite_vendue'), DB::raw('SUM(montant_total) as chiffre_affaires'))
            ->with('article')
            ->groupBy('article_id')
            ->orderBy('quantite_vendue', 'desc')
            ->get();

        return response()->json($ventesProduits);
    }
}
