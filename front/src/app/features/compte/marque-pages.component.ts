import { CommonModule } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { MarquePage } from '../../api/types';
import { ApiService } from '../../core/api.service';

@Component({
  selector: 'app-marque-pages',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  template: `
    <div class="container mp-page">
      <div class="card header-card">
        <h1>Mes Marque-pages</h1>
        <p class="text-muted">Retrouvez toutes les pages que vous avez marquées au fil de vos lectures.</p>
      </div>

      @if (chargement()) {
        <div class="card text-center"><p>Chargement des marque-pages...</p></div>
      } @else if (marquePages().length === 0) {
        <div class="card text-center">
          <p class="text-muted">Vous n'avez pas encore de marque-page.</p>
          <a routerLink="/" class="btn btn-primary mt-2">Explorer la bibliothèque</a>
        </div>
      } @else {
        <div class="mp-list">
          @for (mp of marquePages(); track mp.id) {
            <div class="card mp-card">
              <div class="mp-main">
                <div class="mp-title-zone">
                  @if (editionId() === mp.id) {
                    <div class="edit-box">
                      <input type="text" class="form-control input-sm" [(ngModel)]="titreEnCours" placeholder="Titre..." />
                      <button (click)="sauvegarderTitre(mp.id)" class="btn btn-sm btn-primary">OK</button>
                      <button (click)="annulerEdition()" class="btn btn-sm btn-outline">Annuler</button>
                    </div>
                  } @else {
                    <h3 class="mp-title">{{ mp.titre || 'Sans titre' }}</h3>
                    <button (click)="commencerEdition(mp)" class="btn-text" title="Modifier le titre">✏️</button>
                  }
                </div>

                <div class="mp-meta">
                  <span class="badge badge-public">{{ mp.bibliotheque }}</span>
                  <code class="adresse-code">{{ mp.adresse }}</code>
                  <span class="text-muted text-sm">Ajouté le {{ mp.cree_le | date:'shortDate' }}</span>
                </div>
              </div>

              <div class="mp-actions">
                <a [routerLink]="['/page', mp.adresse]" [queryParams]="{ bibliotheque: mp.bibliotheque }" class="btn btn-sm btn-secondary">
                  Lire la page →
                </a>
                <button (click)="supprimer(mp.id)" class="btn btn-sm btn-outline text-danger">
                  Supprimer
                </button>
              </div>
            </div>
          }
        </div>
      }
    </div>
  `,
  styles: [`
    .mp-page {
      padding: 32px 20px;
    }
    .header-card {
      margin-bottom: 24px;
    }
    .mp-list {
      display: flex;
      flex-direction: column;
      gap: 16px;
    }
    .mp-card {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 16px;
      margin-bottom: 0;
    }
    .mp-main {
      flex: 1;
      min-width: 280px;
    }
    .mp-title-zone {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 8px;
    }
    .mp-title {
      font-size: 1.15rem;
      color: var(--primary);
    }
    .btn-text {
      background: none;
      border: none;
      cursor: pointer;
      font-size: 0.9rem;
    }
    .edit-box {
      display: flex;
      gap: 8px;
    }
    .input-sm {
      padding: 4px 8px;
      font-size: 0.9rem;
    }
    .mp-meta {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
    }
    .adresse-code {
      font-size: 0.85rem;
      background: #f1ede4;
      padding: 2px 6px;
      border-radius: 3px;
    }
    .mp-actions {
      display: flex;
      gap: 10px;
      align-items: center;
    }
  `]
})
export class MesMarquePagesComponent implements OnInit {
  private readonly api = inject(ApiService);

  marquePages = signal<MarquePage[]>([]);
  chargement = signal(true);

  editionId = signal<string | null>(null);
  titreEnCours = '';

  ngOnInit(): void {
    this.chargerMarquePages();
  }

  chargerMarquePages(): void {
    this.api.listerMesMarquePages().subscribe({
      next: (res) => {
        this.marquePages.set(res.elements);
        this.chargement.set(false);
      },
      error: () => this.chargement.set(false)
    });
  }

  commencerEdition(mp: MarquePage): void {
    this.editionId.set(mp.id);
    this.titreEnCours = mp.titre || '';
  }

  annulerEdition(): void {
    this.editionId.set(null);
  }

  sauvegarderTitre(id: string): void {
    this.api.modifierMarquePage(id, { titre: this.titreEnCours.trim() || null }).subscribe({
      next: (updated) => {
        this.editionId.set(null);
        this.marquePages.set(this.marquePages().map(m => m.id === id ? updated : m));
      }
    });
  }

  supprimer(id: string): void {
    if (!confirm('Supprimer ce marque-page ?')) return;

    this.api.supprimerMarquePage(id).subscribe({
      next: () => {
        this.marquePages.set(this.marquePages().filter(m => m.id !== id));
      }
    });
  }
}