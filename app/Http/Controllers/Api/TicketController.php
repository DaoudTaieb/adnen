<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vente;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $query = Vente::with(['venteArticles.article', 'user', 'client'])
            ->where('annulee', false);

        if ($request->has('date_debut') && $request->has('date_fin')) {
            $query->whereBetween('created_at', [$request->date_debut, $request->date_fin]);
        } elseif ($request->has('date')) {
            $query->whereDate('created_at', $request->date);
        }

        if ($request->has('numero')) {
            $query->where('numero', 'like', "%{$request->numero}%");
        }

        if ($request->has('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        return response()->json($query->orderBy('created_at', 'desc')->paginate($request->per_page ?? 50));
    }

    public function show($id)
    {
        $vente = Vente::with(['venteArticles.article', 'user', 'client'])
            ->findOrFail($id);

        return response()->json($vente);
    }

    public function annuler(Request $request, $id)
    {
        // Utiliser la méthode du CaisseController
        $caisseController = new CaisseController();
        return $caisseController->annulerVente($request, $id);
    }

    public function imprimer($id)
    {
        $vente = Vente::with(['venteArticles.article.categorie', 'user', 'client'])
            ->findOrFail($id);

        return view('ticket-print', compact('vente'));
    }
}
