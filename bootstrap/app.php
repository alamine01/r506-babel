<?php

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
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trimStrings(except: [
            'texte',
            'passage',
            'mot_de_passe',
            'mot_de_passe_actuel',
        ]);

        $middleware->convertEmptyStringsToNull(except: [
            fn (Request $request) => $request->is('api/*'),
        ]);

        $middleware->prependToGroup('api', ForceJsonResponse::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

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
