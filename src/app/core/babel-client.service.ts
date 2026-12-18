import { Injectable } from '@angular/core';

export interface SegmentTexte {
  texte: string;
  surligne: boolean;
}

export interface ResultatVoisine {
  adresse: string | null;
  limiteAtteinte: boolean;
}

const B36_CHARS = '0123456789abcdefghijklmnopqrstuvwxyz';

export function base36ToBigInt(str: string): bigint {
  let res = 0n;
  const s = str.toLowerCase();
  for (let i = 0; i < s.length; i++) {
    const code = s.charCodeAt(i);
    let val: bigint;
    if (code >= 48 && code <= 57) {
      val = BigInt(code - 48);
    } else if (code >= 97 && code <= 122) {
      val = BigInt(code - 97 + 10);
    } else {
      throw new Error(`Caractère base 36 invalide: ${s[i]}`);
    }
    res = res * 36n + val;
  }
  return res;
}

export function bigIntToBase36(num: bigint): string {
  if (num === 0n) return '0';
  let n = num;
  let res = '';
  while (n > 0n) {
    const rem = Number(n % 36n);
    res = B36_CHARS[rem] + res;
    n = n / 36n;
  }
  return res;
}

@Injectable({
  providedIn: 'root'
})
export class BabelClientService {
  private readonly CLE_SIGNALEMENTS = 'babel_signalements_visiteur';

  /**
   * F4 : Localiser les occurrences exactes de `texteCherche` dans `textePage` (3 200 car.)
   * et découper en segments pour affichage avec surlignage.
   */
  localiser(textePage: string, texteCherche: string | null | undefined): SegmentTexte[] {
    if (!texteCherche || texteCherche.trim() === '') {
      return [{ texte: textePage, surligne: false }];
    }

    const segments: SegmentTexte[] = [];
    const longueur = texteCherche.length;
    let pos = 0;

    while (pos < textePage.length) {
      const idx = textePage.indexOf(texteCherche, pos);
      if (idx === -1) {
        segments.push({
          texte: textePage.slice(pos),
          surligne: false
        });
        break;
      }

      if (idx > pos) {
        segments.push({
          texte: textePage.slice(pos, idx),
          surligne: false
        });
      }

      segments.push({
        texte: textePage.slice(idx, idx + longueur),
        surligne: true
      });

      pos = idx + longueur;
    }

    return segments;
  }

  /**
   * F6 : Calculer la page voisine (précédente -1 ou suivante +1) selon le contrat.
   * Manipule l'hexagone en base 36 exclusivement avec BigInt.
   */
  voisine(adresse: string, delta: -1 | 1, dernierHexagone: string): ResultatVoisine {
    const match = adresse.match(
      /^([0-9a-z]+)-w([1-4])-s([1-5])-v([1-9]|[12][0-9]|3[0-2]):([1-9]|[1-9][0-9]|[1-3][0-9]{2}|40[0-9]|410)$/i
    );

    if (!match) {
      return { adresse: null, limiteAtteinte: true };
    }

    const brutHex = match[1].toLowerCase();
    let mur = parseInt(match[2], 10);
    let etagere = parseInt(match[3], 10);
    let volume = parseInt(match[4], 10);
    let page = parseInt(match[5], 10);

    let hexBigInt: bigint;
    let dernierHexBigInt: bigint;

    try {
      hexBigInt = base36ToBigInt(brutHex);
      dernierHexBigInt = base36ToBigInt(dernierHexagone);
    } catch {
      return { adresse: null, limiteAtteinte: true };
    }

    // Contrôle des limites de la bibliothèque avant déplacement
    if (delta === -1) {
      if (hexBigInt === 0n && mur === 1 && etagere === 1 && volume === 1 && page === 1) {
        return { adresse: null, limiteAtteinte: true };
      }
    } else {
      // delta === 1
      // Le dernier hexagone ne contient QUE la page w1-s1-v1:1
      if (hexBigInt === dernierHexBigInt && mur === 1 && etagere === 1 && volume === 1 && page === 1) {
        return { adresse: null, limiteAtteinte: true };
      }
      if (hexBigInt > dernierHexBigInt) {
        return { adresse: null, limiteAtteinte: true };
      }
    }

    if (delta === 1) {
      page++;
      if (page > 410) {
        page = 1;
        volume++;
        if (volume > 32) {
          volume = 1;
          etagere++;
          if (etagere > 5) {
            etagere = 1;
            mur++;
            if (mur > 4) {
              mur = 1;
              hexBigInt++;
            }
          }
        }
      }

      // Vérifier si après incrémentation on dépasse la bibliothèque
      if (hexBigInt > dernierHexBigInt) {
        return { adresse: null, limiteAtteinte: true };
      }
      if (hexBigInt === dernierHexBigInt && (mur > 1 || etagere > 1 || volume > 1 || page > 1)) {
        return { adresse: null, limiteAtteinte: true };
      }
    } else {
      // delta === -1
      page--;
      if (page < 1) {
        page = 410;
        volume--;
        if (volume < 1) {
          volume = 32;
          etagere--;
          if (etagere < 1) {
            etagere = 5;
            mur--;
            if (mur < 1) {
              mur = 4;
              if (hexBigInt === 0n) {
                return { adresse: null, limiteAtteinte: true };
              }
              hexBigInt--;
            }
          }
        }
      }

      if (hexBigInt < 0n) {
        return { adresse: null, limiteAtteinte: true };
      }
    }

    const hexStr = bigIntToBase36(hexBigInt);
    const nouvelleAdresse = `${hexStr}-w${mur}-s${etagere}-v${volume}:${page}`;

    return { adresse: nouvelleAdresse, limiteAtteinte: false };
  }

  // ==========================================
  // Signalements locaux (V18 pour visiteur)
  // ==========================================

  getSignalementsLocaux(): string[] {
    try {
      const data = localStorage.getItem(this.CLE_SIGNALEMENTS);
      return data ? JSON.parse(data) : [];
    } catch {
      return [];
    }
  }

  ajouterSignalementLocal(id: string): void {
    const liste = this.getSignalementsLocaux();
    if (!liste.includes(id)) {
      liste.push(id);
      try {
        localStorage.setItem(this.CLE_SIGNALEMENTS, JSON.stringify(liste));
      } catch {
        // Ignorer si stockage indisponible
      }
    }
  }

  estSignaleLocalement(id: string): boolean {
    return this.getSignalementsLocaux().includes(id);
  }
}

