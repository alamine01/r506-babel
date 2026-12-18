import { CommonModule } from '@angular/common';
import { Component, inject, OnDestroy, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { EtatRechercheReseau, ResultatRecherche } from '../../api/types';
import { ApiService } from '../../core/api.service';
import { AuthService } from '../../core/auth.service';

@Component({
  selector: 'app-recherche',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  template: `
    <div class="container recherche-page">
      <div class="card intro-card">
        <h1 class="page-title">Explorer la Bibliothèque</h1>
        <p class="intro-p">
          Chaque page contient 3 200 caractères de l'alphabet borgesien (25 lettres minuscules, l'espace, la virgule et le point).
          Toutes les combinaisons possibles existent quelque part dans les hexagones.
        </p>

        <div class="tabs">
          <button
            class="tab-btn"
            [class.active]="onglet() === 'locale'"
            (click)="changerOnglet('locale')">
            Recherche dans cette bibliothèque
          </button>
          <button
            class="tab-btn"
            [class.active]="onglet() === 'reseau'"
            (click)="changerOnglet('reseau')">
            Recherche sur tout le réseau
          </button>
        </div>
      </div>

      @if (erreur()) {
        <div class="alert alert-danger">{{ erreur() }}</div>
      }

      <!-- Onglet Recherche Locale -->
      @if (onglet() === 'locale') {
        <div class="card">
          <form (ngSubmit)="lancerRechercheLocale()">
            <div class="form-group">
              <label for="texteLocal">Texte à chercher :</label>
              <textarea
                id="texteLocal"
                class="form-control"
                rows="4"
                placeholder="Entrez une phrase, un poème ou quelques mots..."
                [(ngModel)]="texteLocal"
                name="texteLocal"
                required></textarea>
            </div>

            <div class="form-group mode-selection">
              <label>Mode de composition :</label>
              <div class="radio-options">
                <label class="radio-label">
                  <input
                    type="radio"
                    name="modeLocal"
                    value="exact"
                    [(ngModel)]="modeLocal" />
                  <strong>Exact</strong> (votre texte suivi d'espaces jusqu'à la fin de la page)
                </label>
                <label class="radio-label">
                  <input
                    type="radio"
                    name="modeLocal"
                    value="bruit"
                    [(ngModel)]="modeLocal" />
                  <strong>Bruit</strong> (votre texte entouré de caractères aléatoires)
                </label>
              </div>
            </div>

            <button type="submit" class="btn btn-primary" [disabled]="enCours() || !texteLocal.trim()">
              {{ enCours() ? 'Recherche en cours...' : 'Chercher dans la bibliothèque' }}
            </button>
          </form>

          @if (dernierResultatLocal(); as res) {
            <div class="resultat-box">
              <h3>Résultat trouvé</h3>
              <p>
                <strong>Texte normalisé cherché :</strong>
                <code class="texte-normalise">{{ res.texte_normalise }}</code>
              </p>
              <p>
                <strong>Adresse :</strong>
                <code>{{ res.adresse }}</code>
              </p>
              <div class="resultat-actions">
                <a
                  [routerLink]="['/page', res.adresse]"
                  [queryParams]="{ surligner: res.texte_normalise }"
                  class="btn btn-secondary">
                  Ouvrir et lire la page
                </a>
              </div>
            </div>
          }
        </div>
      }

      <!-- Onglet Recherche Réseau -->
      @if (onglet() === 'reseau') {
        <div class="card">
          <form (ngSubmit)="lancerRechercheReseau()">
            <div class="form-group">
              <label for="texteReseau">Texte à chercher sur le réseau :</label>
              <textarea
                id="texteReseau"
                class="form-control"
                rows="4"
                placeholder="Entrez le texte à chercher simultanément chez tous les pairs..."
                [(ngModel)]="texteReseau"
                name="texteReseau"
                required></textarea>
            </div>

            <div class="form-group mode-selection">
              <label>Mode de composition :</label>
              <div class="radio-options">
                <label class="radio-label">
                  <input
                    type="radio"
                    name="modeReseau"
                    value="exact"
                    [(ngModel)]="modeReseau" />
                  <strong>Exact</strong>
                </label>
                <label class="radio-label">
                  <input
                    type="radio"
                    name="modeReseau"
                    value="bruit"
                    [(ngModel)]="modeReseau" />
                  <strong>Bruit</strong>
                </label>
              </div>
            </div>

            <button type="submit" class="btn btn-primary" [disabled]="enCours() || !texteReseau.trim()">
              {{ enCours() ? 'Recherche réseau lancée...' : 'Lancer la recherche réseau' }}
            </button>
          </form>

          @if (etatReseau(); as etat) {
            <div class="resultat-box">
              <div class="reseau-header">
                <h3>État de la recherche réseau</h3>
                <span class="badge" [class.badge-online]="etat.etat === 'terminee'" [class.badge-unknown]="etat.etat !== 'terminee'">
                  {{ etat.etat === 'terminee' ? 'Terminée' : 'En cours...' }}
                </span>
              </div>

              <p>
                <strong>Texte normalisé :</strong>
                <code>{{ etat.texte_normalise }}</code>
              </p>

              <!-- Résultat local immédiat -->
              <div class="locale-result">
                <h4>Chez vous ({{ etat.locale.bibliotheque }}) :</h4>
                <a
                  [routerLink]="['/page', etat.locale.adresse]"
                  [queryParams]="{ surligner: etat.texte_normalise }"
                  class="btn btn-sm btn-outline">
                  {{ etat.locale.adresse }}
                </a>
              </div>

              @if (etat.resultats.length > 0) {
                <div class="pairs-resultats">
                  <h4>Résultats des pairs :</h4>
                  <table class="table-reseau">
                    <thead>
                      <tr>
                        <th>Bibliothèque</th>
                        <th>Statut</th>
                        <th>Adresse trouvée</th>
                      </tr>
                    </thead>
                    <tbody>
                      @for (p of etat.resultats; track p.bibliotheque) {
                        <tr>
                          <td><strong>{{ p.bibliotheque }}</strong></td>
                          <td>
                            <span class="badge" [ngClass]="p.statut === 'trouve' ? 'badge-online' : (p.statut === 'occupe' ? 'badge-unknown' : 'badge-offline')">
                              {{ p.statut }}
                            </span>
                          </td>
                          <td>
                            @if (p.adresse) {
                              <a
                                [routerLink]="['/page', p.adresse]"
                                [queryParams]="{ bibliotheque: p.bibliotheque, surligner: p.texte_normalise }"
                                class="btn btn-sm btn-outline">
                                {{ p.adresse }}
                              </a>
                            } @else {
                              <span class="text-muted">—</span>
                            }
                          </td>
                        </tr>
                      }
                    </tbody>
                  </table>
                </div>
              } @else if (etat.etat === 'terminee' && etat.interroges.length === 0) {
                <p class="text-muted mt-2">Aucun autre pair n'est disponible sur le réseau actuellement.</p>
              }
            </div>
          }
        </div>
      }
    </div>
  `,
  styles: [`
    .recherche-page {
      padding: 32px 20px;
    }

    .intro-card {
      text-align: center;
      margin-bottom: 24px;
    }

    .page-title {
      font-size: 2.1rem;
      color: var(--primary);
      margin-bottom: 12px;
    }

    .intro-p {
      max-width: 680px;
      margin: 0 auto 20px;
      color: var(--text-muted);
      font-size: 1.05rem;
    }

    .tabs {
      display: flex;
      justify-content: center;
      gap: 12px;
      border-bottom: 1px solid var(--border-color);
      padding-bottom: 12px;
    }

    .tab-btn {
      background: none;
      border: 1px solid var(--border-color-dark);
      padding: 8px 18px;
      border-radius: var(--radius-sm);
      font-family: var(--font-sans);
      font-size: 0.95rem;
      cursor: pointer;
      color: var(--text-muted);
      transition: all 0.15s ease;
    }

    .tab-btn.active, .tab-btn:hover {
      background: var(--primary);
      color: #fff;
      border-color: var(--primary);
    }

    .mode-selection {
      margin: 16px 0 24px;
    }

    .radio-options {
      display: flex;
      flex-direction: column;
      gap: 10px;
      margin-top: 8px;
      font-family: var(--font-sans);
    }

    .radio-label {
      display: flex;
      align-items: center;
      gap: 8px;
      cursor: pointer;
    }

    .resultat-box {
      margin-top: 24px;
      padding: 20px;
      background: var(--bg-card-subtle);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-sm);
    }

    .resultat-box h3 {
      color: var(--primary);
      margin-bottom: 12px;
    }

    .texte-normalise {
      background: #f1ede4;
      padding: 2px 6px;
      border-radius: 3px;
    }

    .resultat-actions {
      margin-top: 16px;
    }

    .reseau-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 12px;
    }

    .locale-result {
      margin: 16px 0;
      padding: 12px;
      background: #fff;
      border: 1px solid var(--border-color);
      border-radius: var(--radius-sm);
    }

    .table-reseau {
      width: 100%;
      border-collapse: collapse;
      margin-top: 12px;
      font-family: var(--font-sans);
      font-size: 0.9rem;
    }

    .table-reseau th, .table-reseau td {
      padding: 8px 12px;
      text-align: left;
      border-bottom: 1px solid var(--border-color);
    }

    .table-reseau th {
      background: #f1ede4;
      color: var(--text-muted);
    }
  `]
})
export class RechercheComponent implements OnDestroy {
  private readonly api = inject(ApiService);
  private readonly router = inject(Router);

  onglet = signal<'locale' | 'reseau'>('locale');
  enCours = signal(false);
  erreur = signal<string | null>(null);

  texteLocal = '';
  modeLocal: 'exact' | 'bruit' = 'exact';
  dernierResultatLocal = signal<ResultatRecherche | null>(null);

  texteReseau = '';
  modeReseau: 'exact' | 'bruit' = 'exact';
  etatReseau = signal<EtatRechercheReseau | null>(null);

  private pollingInterval: any = null;

  ngOnDestroy(): void {
    this.arreterPolling();
  }

  changerOnglet(o: 'locale' | 'reseau'): void {
    this.onglet.set(o);
    this.erreur.set(null);
  }

  lancerRechercheLocale(): void {
    if (!this.texteLocal.trim()) return;
    this.enCours.set(true);
    this.erreur.set(null);

    this.api.chercher(this.texteLocal, this.modeLocal).subscribe({
      next: (res) => {
        this.enCours.set(false);
        this.dernierResultatLocal.set(res);
      },
      error: (err) => {
        this.enCours.set(false);
        this.erreur.set(this.api.extraireMessageErreur(err));
      }
    });
  }

  lancerRechercheReseau(): void {
    if (!this.texteReseau.trim()) return;
    this.enCours.set(true);
    this.erreur.set(null);
    this.arreterPolling();

    const identifiant = crypto.randomUUID();

    this.api.lancerRechercheReseau({
      identifiant,
      texte: this.texteReseau,
      mode: this.modeReseau
    }).subscribe({
      next: (res) => {
        // Initialiser l'état local
        this.etatReseau.set({
          identifiant: res.identifiant,
          texte_normalise: res.texte_normalise,
          mode: res.mode,
          etat: 'en_cours',
          locale: res.locale,
          interroges: res.interroges,
          absents: res.absents,
          resultats: [],
          lancee_le: new Date().toISOString()
        });

        // Polling toutes les 500 ms jusqu'à fin
        this.demarrerPolling(identifiant);
      },
      error: (err) => {
        this.enCours.set(false);
        this.erreur.set(this.api.extraireMessageErreur(err));
      }
    });
  }

  private demarrerPolling(identifiant: string): void {
    this.pollingInterval = setInterval(() => {
      this.api.etatRechercheReseau(identifiant).subscribe({
        next: (etat) => {
          this.etatReseau.set(etat);
          if (etat.etat === 'terminee') {
            this.enCours.set(false);
            this.arreterPolling();
          }
        },
        error: () => {
          this.arreterPolling();
          this.enCours.set(false);
        }
      });
    }, 500);
  }

  private arreterPolling(): void {
    if (this.pollingInterval) {
      clearInterval(this.pollingInterval);
      this.pollingInterval = null;
    }
  }
}

