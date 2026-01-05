<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Liste des utilisateurs (vendeurs)
     */
    public function index(Request $request)
    {
        $query = User::query();

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('fonction', 'like', "%{$search}%")
                  ->orWhere('site', 'like', "%{$search}%");
            });
        }

        if ($request->has('role')) {
            $query->where('role', $request->role);
        }

        $users = $query->orderBy('name')->paginate($request->per_page ?? 50);
        
        // Ajouter les statistiques pour chaque utilisateur
        $users->getCollection()->transform(function ($user) {
            $user->nombre_ventes = $user->ventes()->where('annulee', false)->count();
            $user->total_ventes = $user->ventes()->where('annulee', false)->sum('montant_total');
            return $user;
        });

        return response()->json($users);
    }

    /**
     * Créer un nouvel utilisateur
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => ['required', Rule::in(['admin', 'vendeur'])],
            'fonction' => 'nullable|string|max:255',
            'site' => 'nullable|string|max:255',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'fonction' => $validated['fonction'] ?? null,
            'site' => $validated['site'] ?? null,
        ]);

        return response()->json($user, 201);
    }

    /**
     * Afficher un utilisateur
     */
    public function show($id)
    {
        $user = User::withCount(['ventes' => function($q) {
            $q->where('annulee', false);
        }])->findOrFail($id);
        
        $user->total_ventes = $user->ventes()->where('annulee', false)->sum('montant_total');
        $user->nombre_ventes = $user->ventes()->where('annulee', false)->count();
        
        return response()->json($user);
    }

    /**
     * Mettre à jour un utilisateur
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users')->ignore($id)],
            'password' => 'nullable|string|min:6',
            'role' => ['required', Rule::in(['admin', 'vendeur'])],
            'fonction' => 'nullable|string|max:255',
            'site' => 'nullable|string|max:255',
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->role = $validated['role'];
        $user->fonction = $validated['fonction'] ?? null;
        $user->site = $validated['site'] ?? null;
        
        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        
        $user->save();

        return response()->json($user);
    }

    /**
     * Supprimer un utilisateur
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);
        
        // Vérifier si l'utilisateur a des ventes
        if ($user->ventes()->count() > 0) {
            return response()->json([
                'message' => 'Impossible de supprimer cet utilisateur car il a des ventes associées'
            ], 400);
        }
        
        $user->delete();
        
        return response()->json(['message' => 'Utilisateur supprimé avec succès']);
    }
}

