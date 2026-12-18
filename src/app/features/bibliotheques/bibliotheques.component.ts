import { CommonModule } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { BibliothequeReseau } from '../../api/types';
import { ApiService } from '../../core/api.service';

@Component({
  selector: 'app-bibliotheques',
  standalone: true,
  imports: [CommonModule, RouterLink],
  template: `
    <div class="container biblios-page">
      <div class="card intro-card">
        <h1>Les Bibliothèques du Réseau</h1>
        <p class="text-muted">
          Les 10 bibliothèques de la fédération Babel partagent le même contrat et le même algorithme.
          Chacune possède sa propre clé cryptographique et ses hexagones uniques.
        </p>
      </div>

      @if (chargement()) {
        <div class="card text-center"><p>Chargement des bibliothèques...</p></div>
      } @else if (erreur()) {
        <div class="alert alert-danger">{{ erreur() }}</div>
      } @else {
        <div class="biblios-grid">
          @for (b of bibliotheques(); track b.identifiant) {
            <div class="card biblio-card" [class.biblio-locale]="b.est_locale">
              <div class="biblio-card-header">
                <div>
                  <h3 class="biblio-nom">{{ b.nom }}</h3>
                  <code class="biblio-id">{{ b.identifiant }}</code>
                </div>
                <span class="badge" [ngClass]="b.etat === 'en_ligne' ? 'badge-online' : (b.etat === 'hors_ligne' ? 'badge-offline' : 'badge-unknown')">
                  {{ b.etat }}
                </span>
              </div>

              <p class="biblio-desc">{{ b.description || 'Aucune description fournie.' }}</p>

              <div class="biblio-meta">
                @if (b.est_locale) {
                  <span class="badge badge-public">Votre bibliothèque</span>
                }
                @if (b.application_web) {
                  <a [href]="b.application_web" target="_blank" rel="noopener noreferrer" class="link-web">
                    Application web ↗
                  </a>
                }
              </div>

              <div class="biblio-card-footer">
                <a [routerLink]="['/bibliotheques', b.identifiant]" class="btn btn-sm btn-outline">
                  Collections & Pages populaires →
                </a>
              </div>
            </div>
          }
        </div>
      }
    </div>
  `,
  styles: [`
    .biblios-page {
      padding: 32px 20px;
    }
    .intro-card {
      text-align: center;
      margin-bottom: 24px;
    }
    .biblios-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
      gap: 20px;
    }
    .biblio-card {
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      height: 100%;
      margin-bottom: 0;
    }
    .biblio-card.biblio-locale {
      border-color: var(--primary);
      box-shadow: 0 0 0 1px var(--primary-light);
    }
    .biblio-card-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      margin-bottom: 12px;
    }
    .biblio-nom {
      font-size: 1.2rem;
      color: var(--primary);
    }
    .biblio-id {
      font-size: 0.8rem;
      background: #f1ede4;
      padding: 2px 6px;
      border-radius: 3px;
    }
    .biblio-desc {
      font-size: 0.92rem;
      color: var(--text-muted);
      margin-bottom: 16px;
      flex-grow: 1;
    }
    .biblio-meta {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 16px;
      font-size: 0.85rem;
    }
    .link-web {
      color: var(--secondary);
    }
    .biblio-card-footer {
      border-top: 1px solid var(--border-color);
      padding-top: 12px;
    }
  `]
})
export class BibliothequesComponent implements OnInit {
  private readonly api = inject(ApiService);

  bibliotheques = signal<BibliothequeReseau[]>([]);
  chargement = signal(true);
  erreur = signal<string | null>(null);

  ngOnInit(): void {
    this.api.listerBibliotheques().subscribe({
      next: (res) => {
        this.bibliotheques.set(res.elements);
        this.chargement.set(false);
      },
      error: (err) => {
        this.chargement.set(false);
        this.erreur.set(this.api.extraireMessageErreur(err));
      }
    });
  }
}

