<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\CaisseController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\CategorieController;
use App\Http\Controllers\Api\FournisseurController;
use App\Http\Controllers\Api\BonReceptionController;
use App\Http\Controllers\Api\ClotureCaisseController;
use App\Http\Controllers\Api\DepenseVendeurController;
use App\Http\Controllers\Api\StatistiqueController;
use Illuminate\Support\Facades\Route;

// Routes publiques
Route::post('/login', [AuthController::class, 'login']);

    // Routes protégées
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);

        // Utilisateurs/Vendeurs
        Route::apiResource('users', \App\Http\Controllers\Api\UserController::class);

    // Articles
    Route::apiResource('articles', ArticleController::class);
    Route::get('/articles/{id}/imprimer-code-barre', [ArticleController::class, 'imprimerCodeBarre']);

    // Caisse
    Route::prefix('caisse')->group(function () {
        Route::get('/rechercher-article', [CaisseController::class, 'rechercherArticle']);
        Route::post('/vente', [CaisseController::class, 'creerVente']);
        Route::post('/vente/{id}/annuler', [CaisseController::class, 'annulerVente']);
    });

    // Clients
    Route::apiResource('clients', ClientController::class);
    
    // Archive des clients
    Route::prefix('clients/{id}/archive')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\ClientArchiveController::class, 'index']);
        Route::post('/paiements', [\App\Http\Controllers\Api\ClientArchiveController::class, 'storePaiement']);
        Route::delete('/paiements/{paiementId}', [\App\Http\Controllers\Api\ClientArchiveController::class, 'destroyPaiement']);
    });

    // Catégories
    Route::apiResource('categories', CategorieController::class);

    // Fournisseurs
    Route::apiResource('fournisseurs', FournisseurController::class);
    
    // Archive des fournisseurs
    Route::prefix('fournisseurs/{id}/archive')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\FournisseurArchiveController::class, 'index']);
    });

    // Stock
    Route::prefix('stock')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\StockController::class, 'index']);
        Route::post('/{id}/ajuster', [\App\Http\Controllers\Api\StockController::class, 'ajusterStock']);
        Route::get('/mouvements', [\App\Http\Controllers\Api\StockController::class, 'mouvements']);
        Route::get('/mouvements/{id}', [\App\Http\Controllers\Api\StockController::class, 'mouvements']);
        Route::get('/alertes', [\App\Http\Controllers\Api\StockController::class, 'alertesStockFaible']);
    });

    // Bons de réception
    Route::apiResource('bon-receptions', BonReceptionController::class);

    // Tickets
    Route::prefix('tickets')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\TicketController::class, 'index']);
        Route::get('/{id}', [\App\Http\Controllers\Api\TicketController::class, 'show']);
        Route::post('/{id}/annuler', [\App\Http\Controllers\Api\TicketController::class, 'annuler']);
        Route::get('/{id}/imprimer', [\App\Http\Controllers\Api\TicketController::class, 'imprimer']);
    });

    // Clôture de caisse
    Route::prefix('cloture-caisse')->group(function () {
        Route::get('/', [ClotureCaisseController::class, 'index']);
        Route::get('/preparer', [ClotureCaisseController::class, 'preparerCloture']);
        Route::post('/', [ClotureCaisseController::class, 'store']);
        Route::get('/{id}', [ClotureCaisseController::class, 'show']);
    });

    // Dépenses vendeur
    Route::apiResource('depense-vendeurs', DepenseVendeurController::class);

    // Configuration
    Route::prefix('configuration')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\ConfigurationController::class, 'index']);
        Route::get('/{cle}', [\App\Http\Controllers\Api\ConfigurationController::class, 'get']);
        Route::post('/', [\App\Http\Controllers\Api\ConfigurationController::class, 'set']);
        Route::put('/{cle}', [\App\Http\Controllers\Api\ConfigurationController::class, 'update']);
    });

    // Statistiques
    Route::prefix('statistiques')->group(function () {
        Route::get('/journee', [StatistiqueController::class, 'journee']);
        Route::get('/journal-caisse', [StatistiqueController::class, 'journalCaisse']);
        Route::get('/journal-produits', [StatistiqueController::class, 'journalProduits']);
    });
});
