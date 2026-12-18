import { CommonModule } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { LienCourt, RechercheEnregistree } from '../../api/types';
import { ApiService } from '../../core/api.service';
import { AuthService } from '../../core/auth.service';

@Component({
  selector: 'app-mon-compte',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  template: `
    <div class="container compte-page">
      <div class="card header-card">
        <h1>Mon Compte</h1>
        <p class="text-muted">
          Connecté en tant que <strong>{{ auth.utilisateur()?.pseudo }}</strong> ({{ auth.utilisateur()?.email }})
        </p>
      </div>

      @if (message()) {
        <div class="alert alert-success">{{ message() }}</div>
      }
      @if (erreur()) {
        <div class="alert alert-danger">{{ erreur() }}</div>
      }

      <!-- Modification du profil -->
      <div class="card">
        <h2>Modifier mes informations</h2>
        <form (ngSubmit)="mettreAJourProfil()">
          <div class="form-group">
            <label for="modPseudo">Pseudo :</label>
            <input type="text" id="modPseudo" class="form-control" [(ngModel)]="nouveauPseudo" name="nouveauPseudo" />
          </div>

          <div class="form-group">
            <label for="modEmail">Adresse email :</label>
            <input type="email" id="modEmail" class="form-control" [(ngModel)]="nouvelEmail" name="nouvelEmail" />
          </div>

          <div class="form-group">
            <label for="modPsw">Nouveau mot de passe (optionnel) :</label>
            <input type="password" id="modPsw" class="form-control" [(ngModel)]="nouveauMotDePasse" name="nouveauMotDePasse" placeholder="Laisser vide pour ne pas changer" />
          </div>

          <div class="form-group">
            <label for="actuelPsw">Mot de passe actuel (requis pour confirmer) :</label>
            <input type="password" id="actuelPsw" class="form-control" [(ngModel)]="motDePasseActuel" name="motDePasseActuel" placeholder="••••••••" required />
          </div>

          <button type="submit" class="btn btn-primary" [disabled]="enMiseAJour() || !motDePasseActuel">
            {{ enMiseAJour() ? 'Enregistrement...' : 'Enregistrer les modifications' }}
          </button>
        </form>
      </div>

      <!-- Export & Import (M11, M12) -->
      <div class="card">
        <h2>Sauvegarde & Migration de compte (M11, M12)</h2>
        <p class="text-muted">
          Exportez toutes vos données (marque-pages, collections, annotations, votes, historique) au format standard <code>babel-export/v1</code> pour les sauvegarder ou les transférer vers une autre bibliothèque.
        </p>

        <div class="export-import-actions">
          <button (click)="telechargerExport()" class="btn btn-outline" [disabled]="enExport()">
            {{ enExport() ? 'Téléchargement...' : 'Exporter mon compte (JSON)' }}
          </button>

          <label class="btn btn-outline btn-upload">
            {{ enImport() ? 'Import en cours...' : 'Importer un fichier d\\'export' }}
            <input type="file" (change)="surFichierSelectionne($event)" accept=".json" style="display: none;" [disabled]="enImport()" />
          </label>
        </div>

        @if (resultatImport(); as res) {
          <div class="alert alert-info mt-3">
            <strong>Import terminé :</strong>
            {{ res.importes.marque_pages }} marque-pages, {{ res.importes.collections }} collections, {{ res.importes.annotations }} annotations importés.
            ({{ res.fusionnes }} fusionnés, {{ res.a_convertir }} à convertir).
          </div>
        }
      </div>

      <!-- Historique des recherches -->
      <div class="card">
        <h2>Historique de mes recherches</h2>
        @if (recherches().length === 0) {
          <p class="text-muted">Aucune recherche enregistrée.</p>
        } @else {
          <div class="table-container">
            <table class="table-app">
              <thead>
                <tr>
                  <th>Texte</th>
                  <th>Mode</th>
                  <th>Portée</th>
                  <th>Date</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @for (r of recherches(); track r.id) {
                  <tr>
                    <td><code>{{ r.texte }}</code></td>
                    <td>{{ r.mode }}</td>
                    <td><span class="badge" [class.badge-public]="r.portee === 'reseau'">{{ r.portee }}</span></td>
                    <td class="text-sm text-muted">{{ r.cree_le | date:'short' }}</td>
                    <td>
                      <button (click)="supprimerRecherche(r.id)" class="btn btn-sm btn-outline text-danger">
                        Supprimer
                      </button>
                    </td>
                  </tr>
                }
              </tbody>
            </table>
          </div>
        }
      </div>

      <!-- Liens courts créés -->
      <div class="card">
        <h2>Mes liens courts partagés</h2>
        @if (liensCourts().length === 0) {
          <p class="text-muted">Aucun lien court créé.</p>
        } @else {
          <div class="table-container">
            <table class="table-app">
              <thead>
                <tr>
                  <th>Slug</th>
                  <th>Type</th>
                  <th>Visites</th>
                  <th>Date</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @for (l of liensCourts(); track l.slug) {
                  <tr>
                    <td>
                      <a [routerLink]="['/l', l.slug]" target="_blank">
                        <code>/l/{{ l.slug }}</code>
                      </a>
                    </td>
                    <td>{{ l.cible.type }}</td>
                    <td>{{ l.visites }}</td>
                    <td class="text-sm text-muted">{{ l.cree_le | date:'short' }}</td>
                    <td>
                      <button (click)="supprimerLienCourt(l.slug)" class="btn btn-sm btn-outline text-danger">
                        Supprimer
                      </button>
                    </td>
                  </tr>
                }
              </tbody>
            </table>
          </div>
        }
      </div>

      <!-- Zone Danger : Suppression de compte -->
      <div class="card danger-card">
        <h2 class="text-danger">Supprimer définitivement mon compte</h2>
        <p class="text-muted text-sm">
          Cette action est irréversible. Toutes vos données privées seront supprimées.
        </p>
        <button (click)="confirmerSuppressionCompte()" class="btn btn-danger">
          Supprimer mon compte
        </button>
      </div>
    </div>
  `,
  styles: [`
    .compte-page {
      padding: 32px 20px;
    }
    .header-card {
      margin-bottom: 24px;
    }
    .export-import-actions {
      display: flex;
      gap: 16px;
      margin-top: 16px;
      flex-wrap: wrap;
    }
    .btn-upload {
      cursor: pointer;
    }
    .table-container {
      overflow-x: auto;
      margin-top: 12px;
    }
    .table-app {
      width: 100%;
      border-collapse: collapse;
      font-family: var(--font-sans);
      font-size: 0.9rem;
    }
    .table-app th, .table-app td {
      padding: 8px 12px;
      text-align: left;
      border-bottom: 1px solid var(--border-color);
    }
    .table-app th {
      background: var(--bg-card-subtle);
    }
    .danger-card {
      border-color: #fca5a5;
    }
  `]
})
export class MonCompteComponent implements OnInit {
  readonly auth = inject(AuthService);
  private readonly api = inject(ApiService);

  nouveauPseudo = '';
  nouvelEmail = '';
  nouveauMotDePasse = '';
  motDePasseActuel = '';

  enMiseAJour = signal(false);
  enExport = signal(false);
  enImport = signal(false);
  message = signal<string | null>(null);
  erreur = signal<string | null>(null);

  resultatImport = signal<any | null>(null);
  recherches = signal<RechercheEnregistree[]>([]);
  liensCourts = signal<LienCourt[]>([]);

  ngOnInit(): void {
    const user = this.auth.utilisateur();
    if (user) {
      this.nouveauPseudo = user.pseudo;
      this.nouvelEmail = user.email;
    }

    this.chargerDonnees();
  }

  chargerDonnees(): void {
    this.api.listerMesRecherches().subscribe({
      next: (res) => this.recherches.set(res.elements),
      error: () => {}
    });

    this.api.listerMesLiensCourts().subscribe({
      next: (res) => this.liensCourts.set(res.elements),
      error: () => {}
    });
  }

  async mettreAJourProfil(): Promise<void> {
    if (!this.motDePasseActuel) return;
    this.enMiseAJour.set(true);
    this.message.set(null);
    this.erreur.set(null);

    try {
      const payload: any = {
        mot_de_passe_actuel: this.motDePasseActuel
      };
      if (this.nouveauPseudo !== this.auth.utilisateur()?.pseudo) {
        payload.pseudo = this.nouveauPseudo;
      }
      if (this.nouvelEmail !== this.auth.utilisateur()?.email) {
        payload.email = this.nouvelEmail;
      }
      if (this.nouveauMotDePasse) {
        payload.mot_de_passe = this.nouveauMotDePasse;
      }

      await this.auth.modifierMoi(payload);
      this.enMiseAJour.set(false);
      this.motDePasseActuel = '';
      this.nouveauMotDePasse = '';
      this.message.set('Profil mis à jour avec succès.');
    } catch (err) {
      this.enMiseAJour.set(false);
      this.erreur.set(this.api.extraireMessageErreur(err));
    }
  }

  telechargerExport(): void {
    this.enExport.set(true);
    this.api.exporterCompte().subscribe({
      next: (blob) => {
        this.enExport.set(false);
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `babel-export-${this.auth.utilisateur()?.pseudo}-${new Date().toISOString().slice(0, 10)}.json`;
        a.click();
        window.URL.revokeObjectURL(url);
      },
      error: (err) => {
        this.enExport.set(false);
        this.erreur.set(this.api.extraireMessageErreur(err));
      }
    });
  }

  surFichierSelectionne(event: Event): void {
    const input = event.target as HTMLInputElement;
    if (!input.files || input.files.length === 0) return;

    const file = input.files[0];
    const reader = new FileReader();

    reader.onload = () => {
      try {
        const donnees = JSON.parse(reader.result as string);
        this.enImport.set(true);
        this.api.importerCompte(donnees).subscribe({
          next: (res) => {
            this.enImport.set(false);
            this.resultatImport.set(res);
            this.message.set('Importation réussie.');
            this.chargerDonnees();
          },
          error: (err) => {
            this.enImport.set(false);
            this.erreur.set(this.api.extraireMessageErreur(err));
          }
        });
      } catch {
        this.erreur.set('Fichier JSON invalide.');
      }
    };

    reader.readAsText(file);
  }

  supprimerRecherche(id: string): void {
    this.api.supprimerMaRecherche(id).subscribe({
      next: () => {
        this.recherches.set(this.recherches().filter(r => r.id !== id));
      }
    });
  }

  supprimerLienCourt(slug: string): void {
    this.api.supprimerMonLienCourt(slug).subscribe({
      next: () => {
        this.liensCourts.set(this.liensCourts().filter(l => l.slug !== slug));
      }
    });
  }

  confirmerSuppressionCompte(): void {
    const mdp = prompt('Pour confirmer la suppression de votre compte, entrez votre mot de passe :');
    if (!mdp) return;

    this.auth.supprimerMoi(mdp).catch(err => {
      alert(this.api.extraireMessageErreur(err));
    });
  }
}

