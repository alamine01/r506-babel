<?php

declare(strict_types=1);

/**
 * Service métier central encapsulant le moteur mathématique `but-mmi-beziers/babel-moteur` (F1 à F8).
 * Centralise la normalisation des textes, la génération uniforme de pages aléatoires, la modération et le calcul des scores.
 * Point clé oral : utilise l'extension PHP `gmp` car la bibliothèque contient 29^3200 pages, bien au-delà des entiers 64 bits.
 */

namespace App\Services;

use App\Models\MarquePage;
use App\Models\TexteBanni;
use App\Models\Vote;
use Babel\Moteur\Erreur\ErreurMoteur;
use Babel\Moteur\Interne\Adresse;
use Babel\Moteur\Interne\Constantes;
use Babel\Moteur\Moteur;

/**
 * Façade métier autour du moteur cryptographique de la Bibliothèque de Babel.
 * Injecte `Moteur` en propriété readonly pour garantir une instance immuable configurée avec `BABEL_KEY`.
 */
class BabelService
{
    /** Cache mémoire local pour éviter de recalculer la conversion base 36 du dernier hexagone à chaque appel. */
    private ?string $dernierHexagoneCache = null;

    /**
     * Injecte le moteur Babel (résolu automatiquement par le conteneur Laravel à partir de `config/babel.php`).
     */
    public function __construct(
        public readonly Moteur $moteur,
    ) {
    }

    /**
     * F3 : Normalise un texte utilisateur vers l'alphabet strict de Babel (29 caractères : a-z, espace, virgule, point).
     * Choix technique : en mode `page`, on conserve les espaces multiples et de bord pour ne pas altérer les 3 200 caractères exacts.
     */
    public function normaliser(string $texte, string $mode): string
    {
        // Développe d'abord les ligatures françaises avant le passage en minuscules UTF-8
        $remplacementsLigatures = [
            'œ' => 'oe',
            'æ' => 'ae',
            'Œ' => 'oe',
            'Æ' => 'ae',
        ];
        $texte = strtr($texte, $remplacementsLigatures);
        $texte = mb_strtolower($texte, 'UTF-8');

        // Supprime les accents et cédilles via ICU (Transliterator) avec repli iconv si l'extension intl manque
        $transliterator = \Transliterator::create('NFD; [:Nonspacing Mark:] Remove; NFC');
        if ($transliterator !== null) {
            $translit = $transliterator->transliterate($texte);
            if ($translit !== false) {
                $texte = $translit;
            }
        } else {
            // Repli iconv si le transliterator n'est pas disponible
            $converted = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texte);
            if ($converted !== false) {
                $texte = $converted;
            }
        }

        // Remplacement de tout caractère hors alphabet par un espace
        $texte = preg_replace('/[^a-z ,.]/', ' ', $texte) ?? '';

        if ($mode === 'page') {
            return $texte;
        }

        // En modes 'exact' et 'bruit', réduire les espaces multiples à une seule et trim
        $texte = preg_replace('/ +/', ' ', $texte) ?? '';

        return trim($texte);
    }

    /**
     * Retourne l'identifiant en base 36 du dernier hexagone existant : floor((29^3200 - 1) / (4*5*32*410)).
     * Choix technique : calcul en précision arbitraire via GMP et mémoïsé en mémoire (chaîne de 3 004 caractères).
     */
    public function dernierHexagone(): string
    {
        if ($this->dernierHexagoneCache !== null) {
            return $this->dernierHexagoneCache;
        }

        $constantes = Constantes::get();
        $this->dernierHexagoneCache = gmp_strval($constantes->hexagoneMax, 36);

        return $this->dernierHexagoneCache;
    }

    /**
     * F7 : Tire uniformément au hasard une adresse valide parmi les 29^3200 pages possibles de la bibliothèque.
     * Choix technique : méthode de rejet avec `random_bytes()` (CSPRNG) + GMP pour éviter tout biais modulo.
     */
    public function auHasard(): string
    {
        $constantes = Constantes::get();
        $n = $constantes->n;
        $octets = 1944;

        // Tirage par rejet sur 15 546 bits jusqu'à obtenir un entier strictement inférieur à 29^3200
        do {
            $bytes = random_bytes($octets);
            // Masque des deux bits de poids fort (15546 bits au total = 1943 * 8 + 2)
            $bytes[0] = chr(ord($bytes[0]) & 0x03);
            $rand = gmp_import($bytes);
        } while (gmp_cmp($rand, $n) >= 0);

        return Adresse::ecrire($rand);
    }

    /**
     * F5 : Valide la syntaxe et les bornes d'une adresse complète de page.
     * Choix technique : délègue au moteur afin de lever `ErreurMoteur`, automatiquement traduite en 404 ou 422 dans `bootstrap/app.php`.
     *
     * @throws ErreurMoteur
     */
    public function validerAdresse(string $adresse): void
    {
        $this->moteur->lire($adresse);
    }

    /**
     * F1 : Génère déterministement le texte de 3 200 caractères d'une page à partir de son adresse et de `BABEL_KEY`.
     *
     * @throws ErreurMoteur
     */
    public function lire(string $adresse): string
    {
        return $this->moteur->lire($adresse);
    }

    /**
     * F2 : Calcule l'adresse d'une page contenant le texte normalisé selon le mode (`exact`, `bruit` ou `page`).
     * Choix technique : opération inverse cryptographique (bijection), aucun stockage des pages en base de données.
     *
     * @throws ErreurMoteur
     */
    public function chercher(string $texte, string $mode): string
    {
        return $this->moteur->chercher($texte, $mode);
    }

    /**
     * F8 : Retourne l'empreinte SHA-256 (64 hexadécimaux) de `BABEL_KEY` sans jamais exposer la clé secrète.
     * Sert aux pairs du réseau pour détecter si la clé d'une bibliothèque a changé (story A9).
     */
    public function empreinte(): string
    {
        return $this->moteur->empreinte();
    }

    /**
     * Vérifie si un texte de page contient au moins un texte banni au statut `applique` (stories A6/A7).
     * Utilisé pour filtrer les pages populaires, collections publiques et liens courts sans bloquer la lecture directe.
     */
    public function estBannie(string $texte): bool
    {
        $textesBannis = TexteBanni::where('statut', 'applique')->pluck('texte');
        foreach ($textesBannis as $banni) {
            if ($banni !== '' && str_contains($texte, $banni)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Calcule le score de popularité anonyme d'une page (somme des votes +1/-1 et nombre de marque-pages).
     * Choix technique : agrégation côté SQL (`sum` et `count`) pour limiter les données chargées en mémoire.
     */
    public function scorePage(string $bibliotheque, string $adresse): int
    {
        $votes = (int) Vote::where('bibliotheque', $bibliotheque)
            ->where('adresse', $adresse)
            ->sum('valeur');

        $marquePages = MarquePage::where('bibliotheque', $bibliotheque)
            ->where('adresse', $adresse)
            ->count();

        return $votes + $marquePages;
    }
}
