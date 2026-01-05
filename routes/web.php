<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ArticleController;

// Route principale pour l'application Vue.js
Route::get('/', function () {
    return view('welcome');
});

// Route pour l'impression du code-barres (accessible sans authentification pour l'impression)
Route::get('/articles/{id}/imprimer-code-barre', [ArticleController::class, 'imprimerCodeBarre'])
    ->name('articles.imprimer-code-barre');

// Route pour l'impression des tickets
Route::get('/tickets/{id}/imprimer', [\App\Http\Controllers\Api\TicketController::class, 'imprimer'])
    ->name('tickets.imprimer');

// Route catch-all pour les routes SPA Vue.js
// Cette route doit être la dernière et capture toutes les routes
// qui ne sont pas des routes API, storage, build, etc.
Route::get('/{any}', function () {
    return view('welcome');
})->where('any', '^(?!api|storage|build|_debugbar|sanctum|articles|tickets).*$');
