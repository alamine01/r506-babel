<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\MarquePage;
use App\Models\TexteBanni;
use App\Models\Vote;
use Babel\Moteur\Erreur\ErreurMoteur;
use Babel\Moteur\Interne\Adresse;
use Babel\Moteur\Interne\Constantes;
use Babel\Moteur\Moteur;

class BabelService
{
    private ?string $dernierHexagoneCache = null;

    public function __construct(
        public readonly Moteur $moteur,
    ) {}

    /**
     * F3 : Normaliser un texte selon les règles de Babel.
     */
    public function normaliser(string $texte, string $mode): string
    {
        $remplacementsLigatures = [
            'œ' => 'oe',
            'æ' => 'ae',
            'Œ' => 'oe',
            'Æ' => 'ae',
        ];
        $texte = strtr($texte, $remplacementsLigatures);
        $texte = mb_strtolower($texte, 'UTF-8');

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
     * Calcul exact du dernier hexagone avec GMP : (29^3200 - 1) / (4*5*32*410) en base 36.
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
     * F7 : Tirage uniforme aléatoire sur 0 .. 29^3200 - 1 avec GMP et random_bytes().
     */
    public function auHasard(): string
    {
        $constantes = Constantes::get();
        $n = $constantes->n;
        $octets = 1944;

        do {
            $bytes = random_bytes($octets);
            // Masque des deux bits de poids fort (15546 bits au total = 1943 * 8 + 2)
            $bytes[0] = chr(ord($bytes[0]) & 0x03);
            $rand = gmp_import($bytes);
        } while (gmp_cmp($rand, $n) >= 0);

        return Adresse::ecrire($rand);
    }

    /**
     * F5 : Valider une adresse complète de page. Lève ErreurMoteur si invalide.
     *
     * @throws ErreurMoteur
     */
    public function validerAdresse(string $adresse): void
    {
        $this->moteur->lire($adresse);
    }

    /**
     * F1 : Lire le texte d'une page à l'adresse indiquée.
     *
     * @throws ErreurMoteur
     */
    public function lire(string $adresse): string
    {
        return $this->moteur->lire($adresse);
    }

    /**
     * F2 : Chercher un texte dans un mode donné.
     *
     * @throws ErreurMoteur
     */
    public function chercher(string $texte, string $mode): string
    {
        return $this->moteur->chercher($texte, $mode);
    }

    /**
     * F8 : Empreinte de la clé du moteur (64 hex minuscules).
     */
    public function empreinte(): string
    {
        return $this->moteur->empreinte();
    }

    /**
     * Vérifie si un texte contient l'un des textes bannis appliqués.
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
     * Calcule le score anonyme d'une page (votes + marque-pages).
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
