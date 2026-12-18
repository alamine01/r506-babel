<?php

/**
 * Point d'entrée central de la configuration Laravel 13 (routage, middlewares globaux et gestion centralisée des exceptions).
 * Garantit le respect du contrat OpenAPI 1.1.0 : réponses strictement JSON sur `api/*` et format unique `{"erreurs": [...]}`.
 * Point clé oral : désactive `TrimStrings` sur les textes/mots de passe, désactive `ConvertEmptyStringsToNull` sur `api/*` et distingue `404` vs `422` pour `ErreurMoteur`.
 */

use App\Http\Middleware\ForceJsonResponse;
use Babel\Moteur\Erreur\CodeErreur;
use Babel\Moteur\Erreur\ErreurMoteur;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Exclut ces champs de `TrimStrings` : le mode `page` exige exactement 3 200 caractères (espaces en bord compris),
        // les passages de liens courts peuvent commencer/finir par une espace, et un mot de passe ne doit jamais être altéré.
        $middleware->trimStrings(except: [
            'texte',
            'passage',
            'mot_de_passe',
            'mot_de_passe_actuel',
        ]);

        // Désactive la conversion `"" -> null` sur l'API afin de conserver `description: ""` et de déclencher `ERR_EMPTY_QUERY` sur `texte: ""`.
        $middleware->convertEmptyStringsToNull(except: [
            fn (Request $request) => $request->is('api/*'),
        ]);

        // Force `Accept: application/json` sur tout le groupe `api` pour éviter les redirections/erreurs HTML.
        $middleware->prependToGroup('api', ForceJsonResponse::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Garantit que toute exception non prévue sur `/api/*` est rendue en JSON (et non en page HTML).
        // Remarque : `CleInvalide` du moteur n'est volontairement pas interceptée et remonte en HTTP 500 (erreur d'installation).
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Traduit les erreurs du moteur Babel : 404 si la liste ne contient QUE des `ERR_OUT_OF_BOUNDS`, sinon 422 (erreur de forme).
        $exceptions->render(function (ErreurMoteur $e, Request $request) {
            $tousHorsLimites = true;
            foreach ($e->erreurs() as $err) {
                if ($err->code !== CodeErreur::HorsLimites) {
                    $tousHorsLimites = false;
                    break;
                }
            }
            $status = $tousHorsLimites ? 404 : 422;

            return response()->json(['erreurs' => $e->versTableau()], $status);
        });

        // Convertit les erreurs de validation Laravel standard vers le format contractuel `ERR_INVALID_PARAMETER` (422).
        $exceptions->render(function (ValidationException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $erreurs = [];
            foreach ($e->errors() as $champ => $messages) {
                foreach ($messages as $message) {
                    $erreurs[] = [
                        'code' => 'ERR_INVALID_PARAMETER',
                        'champ' => $champ,
                        'message' => $message,
                    ];
                }
            }

            return response()->json(['erreurs' => $erreurs], 422);
        });

        // Convertit l'absence ou l'invalidité du jeton Bearer Sanctum en 401 `ERR_UNAUTHENTICATED`.
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_UNAUTHENTICATED',
                        'champ' => null,
                        'message' => 'Connectez-vous pour continuer.',
                    ],
                ],
            ], 401);
        });

        // Normalise le dépassement de quota (60 req/min) en 429 `ERR_TOO_MANY_REQUESTS` tout en préservant l'en-tête `Retry-After`.
        $exceptions->render(function (TooManyRequestsHttpException $e, Request $request) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_TOO_MANY_REQUESTS',
                        'champ' => null,
                        'message' => 'Trop de requêtes, réessayez plus tard.',
                    ],
                ],
            ], 429, $e->getHeaders());
        });

        // Uniformise toute route ou ressource introuvable sur `/api/*` en 404 `ERR_NOT_FOUND` (évite de révéler l'existence d'une ressource privée).
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_NOT_FOUND',
                        'champ' => null,
                        'message' => 'Cette ressource n\'existe pas ou n\'est pas visible.',
                    ],
                ],
            ], 404);
        });
    })->create();
