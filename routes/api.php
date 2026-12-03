<?php

/**
 * Définition de toutes les routes REST de l'API (préfixe global `/api/v1`) selon le contrat OpenAPI 1.1.0.
 * Sépare strictement la Porte réseau (`/api/v1/...`, inter-bibliothèques) et la Porte application (`/api/v1/app/...`, front-end Angular).
 * Point clé oral : aucune regex `->where('adresse', ...)` sur `{adresse}` et déclaration de `/hasard` avant `/pages/{adresse}` pour éviter les 404 HTML.
 */

use App\Http\Controllers\App\AnnotationController;
use App\Http\Controllers\App\AuthController;
use App\Http\Controllers\App\BibliothequeController;
use App\Http\Controllers\App\CollectionAppController;
use App\Http\Controllers\App\ExportImportController;
use App\Http\Controllers\App\InfosController;
use App\Http\Controllers\App\LienCourtController;
use App\Http\Controllers\App\MarquePageController;
use App\Http\Controllers\App\PageAppController;
use App\Http\Controllers\App\RechercheAppController;
use App\Http\Controllers\App\SignalementController;
use App\Http\Controllers\App\VoteController;
use App\Http\Controllers\PorteReseau\CollectionReseauController;
use App\Http\Controllers\PorteReseau\IdentiteController;
use App\Http\Controllers\PorteReseau\PagePopulaireReseauController;
use App\Http\Controllers\PorteReseau\PageReseauController;
use App\Http\Controllers\PorteReseau\RechercheReseauController;
use App\Http\Controllers\PorteReseau\TexteBanniController;
use Illuminate\Support\Facades\Route;

// Toutes les routes sont préfixées `/api/v1` et protégées par le RateLimiter `api` (60 req/min par IP, HTTP 429 contractuel)
Route::prefix('v1')->middleware('throttle:api')->group(function () {
    // ==========================================
    // PORTE RÉSEAU (/api/v1/...)
    // Ouverte en lecture aux pairs du réseau (sans compte). Seule `/textes-bannis` exige le jeton réseau Bearer.
    // ==========================================
    Route::get('/identite', IdentiteController::class);
    Route::get('/pages/{adresse}', [PageReseauController::class, 'lire']);
    Route::post('/lectures', [PageReseauController::class, 'lectures']);
    Route::post('/recherches', [RechercheReseauController::class, 'chercher']);
    Route::get('/collections', [CollectionReseauController::class, 'lister']);
    Route::get('/collections/{id}', [CollectionReseauController::class, 'afficher']);
    Route::get('/pages-populaires', [PagePopulaireReseauController::class, 'lister']);
    Route::get('/textes-bannis', [TexteBanniController::class, 'lister']);

    // ==========================================
    // PORTE APPLICATION (/api/v1/app/...)
    // Consommée par le front-end Angular : routes publiques (acceptant un jeton Sanctum optionnel) et routes membres (`auth:sanctum`).
    // ==========================================
    Route::prefix('app')->group(function () {
        Route::get('/infos', InfosController::class);

        // Bibliothèques du réseau
        Route::get('/bibliotheques', [BibliothequeController::class, 'lister']);
        Route::get('/bibliotheques/{identifiant}/collections', [BibliothequeController::class, 'collections']);
        Route::get('/bibliotheques/{identifiant}/collections/{id}', [BibliothequeController::class, 'afficherCollection']);
        Route::get('/bibliotheques/{identifiant}/pages-populaires', [BibliothequeController::class, 'pagesPopulaires']);

        // Authentification
        Route::post('/auth/inscription', [AuthController::class, 'inscription']);
        Route::post('/auth/connexion', [AuthController::class, 'connexion']);
        Route::post('/auth/deconnexion', [AuthController::class, 'deconnexion'])->middleware('auth:sanctum');

        // Mon profil
        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/moi', [AuthController::class, 'moi']);
            Route::patch('/moi', [AuthController::class, 'modifierMoi']);
            Route::delete('/moi', [AuthController::class, 'supprimerMoi']);
        });

        // Pages : `/hasard` est déclaré AVANT `/pages/{adresse}` pour ne jamais être capturé comme paramètre `{adresse}`.
        // Aucune contrainte regex sur `{adresse}` afin que toute adresse mal formée atteigne le contrôleur et renvoie un JSON 422/404 conforme.
        Route::get('/hasard', [PageAppController::class, 'hasard']);
        Route::get('/pages/{adresse}', [PageAppController::class, 'lirePage']);
        Route::put('/pages/{adresse}/vote', [PageAppController::class, 'voter'])->middleware('auth:sanctum');
        Route::delete('/pages/{adresse}/vote', [PageAppController::class, 'annulerVote'])->middleware('auth:sanctum');

        // Recherches
        Route::post('/recherches', [RechercheAppController::class, 'chercher']);
        Route::post('/recherches-reseau', [RechercheAppController::class, 'lancerRechercheReseau']);
        Route::get('/recherches-reseau/{identifiant}', [RechercheAppController::class, 'etatRechercheReseau']);

        // Liens courts publics
        Route::post('/liens-courts', [LienCourtController::class, 'creer']);
        Route::get('/liens-courts/{slug}', [LienCourtController::class, 'ouvrir']);

        // Signalements publics (avec token optionnel)
        Route::post('/signalements', [SignalementController::class, 'creer']);

        // Espace membre connecté
        Route::middleware('auth:sanctum')->group(function () {
            // Liens courts du membre
            Route::get('/moi/liens-courts', [LienCourtController::class, 'listerMesLiens']);
            Route::delete('/moi/liens-courts/{slug}', [LienCourtController::class, 'supprimerMonLien']);

            // Marque-pages
            Route::get('/moi/marque-pages', [MarquePageController::class, 'lister']);
            Route::post('/moi/marque-pages', [MarquePageController::class, 'creer']);
            Route::patch('/moi/marque-pages/{id}', [MarquePageController::class, 'modifier']);
            Route::delete('/moi/marque-pages/{id}', [MarquePageController::class, 'supprimer']);

            // Collections
            Route::get('/moi/collections', [CollectionAppController::class, 'lister']);
            Route::post('/moi/collections', [CollectionAppController::class, 'creer']);
            Route::get('/moi/collections/{id}', [CollectionAppController::class, 'afficher']);
            Route::patch('/moi/collections/{id}', [CollectionAppController::class, 'modifier']);
            Route::delete('/moi/collections/{id}', [CollectionAppController::class, 'supprimer']);
            Route::post('/moi/collections/{id}/pages', [CollectionAppController::class, 'ajouterPage']);
            Route::put('/moi/collections/{id}/pages', [CollectionAppController::class, 'ordonnerPages']);
            Route::delete('/moi/collections/{id}/pages/{position}', [CollectionAppController::class, 'retirerPage']);

            // Annotations
            Route::get('/moi/annotations', [AnnotationController::class, 'lister']);
            Route::post('/moi/annotations', [AnnotationController::class, 'creer']);
            Route::patch('/moi/annotations/{id}', [AnnotationController::class, 'modifier']);
            Route::delete('/moi/annotations/{id}', [AnnotationController::class, 'supprimer']);

            // Signalements
            Route::get('/moi/signalements', [SignalementController::class, 'listerMesSignalements']);

            // Recherches enregistrées
            Route::get('/moi/recherches', [RechercheAppController::class, 'listerHistorique']);
            Route::delete('/moi/recherches/{id}', [RechercheAppController::class, 'supprimerHistorique']);

            // Votes
            Route::get('/moi/votes', [VoteController::class, 'listerMesVotes']);

            // Export / Import
            Route::get('/moi/export', [ExportImportController::class, 'exporter']);
            Route::post('/moi/import', [ExportImportController::class, 'importer']);
            Route::get('/moi/import', [ExportImportController::class, 'etatImport']);
        });
    });
});
