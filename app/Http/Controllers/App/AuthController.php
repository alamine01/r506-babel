<?php

declare(strict_types=1);

/**
 * Contrôleur de la Porte application gérant l'authentification par jetons Bearer Sanctum et le profil membre (`/api/v1/app/auth/*` et `/moi`, stories V19, M1, M9, M10).
 * Remplace les cookies de session par des jetons stateless (`createToken()`) transmis dans `Authorization: Bearer ...`.
 * Point clé oral : applique le blocage des inscriptions fermées (`403 ERR_REGISTRATION_CLOSED`) et des comptes suspendus (`403 ERR_ACCOUNT_SUSPENDED`), et retourne les `id` en chaîne.
 */

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ParametresBibliothequeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * Gère le cycle de vie des comptes membres (inscription, connexion, déconnexion, consultation, édition et suppression).
 */
class AuthController extends Controller
{
    /**
     * Crée un compte membre et délivre immédiatement un jeton Bearer Sanctum (`HTTP 201`).
     * Choix technique : vérifie d'abord l'interrupteur dynamique `inscriptionsOuvertes()` (A8) et renvoie 409 `ERR_ALREADY_EXISTS` sur doublon d'e-mail.
     */
    public function inscription(Request $request, ParametresBibliothequeService $parametres): JsonResponse
    {
        if (! $parametres->inscriptionsOuvertes()) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_REGISTRATION_CLOSED',
                        'champ' => null,
                        'message' => 'Les inscriptions sont fermées.',
                    ],
                ],
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'pseudo' => ['required', 'string', 'min:1', 'max:30'],
            'email' => ['required', 'string', 'email'],
            'mot_de_passe' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            $erreurs = [];
            foreach ($validator->errors()->messages() as $champ => $messages) {
                foreach ($messages as $msg) {
                    $erreurs[] = [
                        'code' => 'ERR_INVALID_PARAMETER',
                        'champ' => $champ,
                        'message' => $msg,
                    ];
                }
            }

            return response()->json(['erreurs' => $erreurs], 422);
        }

        $email = (string) $request->input('email');
        if (User::where('email', $email)->exists()) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_ALREADY_EXISTS',
                        'champ' => 'email',
                        'message' => 'Un compte utilise déjà cet email.',
                    ],
                ],
            ], 409);
        }

        $pseudo = (string) $request->input('pseudo');
        $user = User::create([
            'pseudo' => $pseudo,
            'name' => $pseudo,
            'email' => $email,
            'password' => Hash::make((string) $request->input('mot_de_passe')),
            'role' => 'membre',
            'suspendu' => false,
        ]);

        $token = $user->createToken('session')->plainTextToken;

        return response()->json([
            'jeton' => $token,
            'utilisateur' => [
                'id' => (string) $user->id,
                'pseudo' => $user->pseudo,
                'email' => $user->email,
                'role' => $user->role,
                'cree_le' => $user->created_at->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * Authentifie un membre par e-mail/mot de passe et émet un jeton Bearer Sanctum (`HTTP 200`).
     * Choix technique : distingue identifiants invalides (`401 ERR_INVALID_CREDENTIALS`) et compte suspendu par un admin (`403 ERR_ACCOUNT_SUSPENDED`).
     */
    public function connexion(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string'],
            'mot_de_passe' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            $erreurs = [];
            foreach ($validator->errors()->messages() as $champ => $messages) {
                foreach ($messages as $msg) {
                    $erreurs[] = [
                        'code' => 'ERR_INVALID_PARAMETER',
                        'champ' => $champ,
                        'message' => $msg,
                    ];
                }
            }

            return response()->json(['erreurs' => $erreurs], 422);
        }

        $user = User::where('email', $request->input('email'))->first();

        if ($user === null || ! Hash::check((string) $request->input('mot_de_passe'), $user->password)) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_INVALID_CREDENTIALS',
                        'champ' => null,
                        'message' => 'Email ou mot de passe incorrect.',
                    ],
                ],
            ], 401);
        }

        if ($user->suspendu) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_ACCOUNT_SUSPENDED',
                        'champ' => null,
                        'message' => 'Ce compte est suspendu.',
                    ],
                ],
            ], 403);
        }

        $token = $user->createToken('session')->plainTextToken;

        return response()->json([
            'jeton' => $token,
            'utilisateur' => [
                'id' => (string) $user->id,
                'pseudo' => $user->pseudo,
                'email' => $user->email,
                'role' => $user->role,
                'cree_le' => $user->created_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * Révoque uniquement le jeton Bearer courant de la session (`HTTP 204`) sans déconnecter les autres appareils du membre.
     */
    public function deconnexion(Request $request): Response
    {
        $user = $request->user();
        if ($user !== null) {
            $user->currentAccessToken()?->delete();
        }

        return response()->noContent();
    }

    /**
     * Retourne les informations du membre authentifié (avec `id` typé en chaîne conformément au contrat OpenAPI).
     */
    public function moi(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'id' => (string) $user->id,
            'pseudo' => $user->pseudo,
            'email' => $user->email,
            'role' => $user->role,
            'cree_le' => $user->created_at->toIso8601String(),
        ]);
    }

    /**
     * Met à jour le pseudo, l'e-mail ou le mot de passe du membre connecté (`PATCH /api/v1/app/moi`, story M9).
     * Choix technique : exige `mot_de_passe_actuel` dès qu'un champ sensible (`email` ou `mot_de_passe`) est modifié pour sécuriser le compte.
     */
    public function modifierMoi(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'pseudo' => ['sometimes', 'string', 'min:1', 'max:30'],
            'email' => ['sometimes', 'string', 'email'],
            'mot_de_passe' => ['sometimes', 'string', 'min:8'],
            'mot_de_passe_actuel' => ['sometimes', 'string'],
        ]);

        if ($validator->fails()) {
            $erreurs = [];
            foreach ($validator->errors()->messages() as $champ => $messages) {
                foreach ($messages as $msg) {
                    $erreurs[] = [
                        'code' => 'ERR_INVALID_PARAMETER',
                        'champ' => $champ,
                        'message' => $msg,
                    ];
                }
            }

            return response()->json(['erreurs' => $erreurs], 422);
        }

        if ($request->has('email') && $request->input('email') !== $user->email) {
            $nouveauEmail = (string) $request->input('email');
            if (User::where('email', $nouveauEmail)->where('id', '!=', $user->id)->exists()) {
                return response()->json([
                    'erreurs' => [
                        [
                            'code' => 'ERR_ALREADY_EXISTS',
                            'champ' => 'email',
                            'message' => 'Un compte utilise déjà cet email.',
                        ],
                    ],
                ], 409);
            }
        }

        if ($request->has('mot_de_passe') || $request->has('email')) {
            $actuel = (string) $request->input('mot_de_passe_actuel', '');
            if (! Hash::check($actuel, $user->password)) {
                return response()->json([
                    'erreurs' => [
                        [
                            'code' => 'ERR_INVALID_CREDENTIALS',
                            'champ' => 'mot_de_passe_actuel',
                            'message' => 'Le mot de passe actuel est incorrect.',
                        ],
                    ],
                ], 401);
            }
        }

        if ($request->has('pseudo')) {
            $user->pseudo = (string) $request->input('pseudo');
            $user->name = $user->pseudo;
        }
        if ($request->has('email')) {
            $user->email = (string) $request->input('email');
        }
        if ($request->has('mot_de_passe')) {
            $user->password = Hash::make((string) $request->input('mot_de_passe'));
        }

        $user->save();

        return response()->json([
            'id' => (string) $user->id,
            'pseudo' => $user->pseudo,
            'email' => $user->email,
            'role' => $user->role,
            'cree_le' => $user->created_at->toIso8601String(),
        ]);
    }

    /**
     * Supprime définitivement le compte du membre et révoque tous ses jetons Sanctum après confirmation du mot de passe (story M10).
     */
    public function supprimerMoi(Request $request): Response|JsonResponse
    {
        $user = $request->user();

        $motDePasse = (string) $request->input('mot_de_passe', '');
        if (! Hash::check($motDePasse, $user->password)) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_INVALID_CREDENTIALS',
                        'champ' => 'mot_de_passe',
                        'message' => 'Le mot de passe est incorrect.',
                    ],
                ],
            ], 401);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->noContent();
    }
}
