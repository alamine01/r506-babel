import { CommonModule } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { ResumeMaCollection } from '../../api/types';
import { ApiService } from '../../core/api.service';

@Component({
  selector: 'app-collections',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  template: `
    <div class="container collections-page">
      <div class="card header-card">
        <div class="header-content">
          <div>
            <h1>Mes Collections</h1>
            <p class="text-muted">Assemblez des anthologies de pages et organisez vos parcours de lecture.</p>
          </div>
          <button (click)="modalNouvelleCollection.set(true)" class="btn btn-primary">
            + Nouvelle collection
          </button>
        </div>
      </div>

      @if (chargement()) {
        <div class="card text-center"><p>Chargement des collections...</p></div>
      } @else if (collections().length === 0) {
        <div class="card text-center">
          <p class="text-muted">Vous n'avez pas encore de collection.</p>
          <button (click)="modalNouvelleCollection.set(true)" class="btn btn-primary mt-2">
            Créer ma première collection
          </button>
        </div>
      } @else {
        <div class="collections-grid">
          @for (c of collections(); track c.id) {
            <div class="card collection-card">
              <div class="col-header">
                <h3>{{ c.nom }}</h3>
                <span class="badge" [class.badge-public]="c.est_publique" [class.badge-private]="!c.est_publique">
                  {{ c.est_publique ? 'Publique' : 'Privée' }}
                </span>
              </div>

              <p class="col-desc">{{ c.description || 'Sans description.' }}</p>

              <div class="col-meta">
                <span class="badge badge-online">{{ c.nombre_pages }} pages</span>
                <span class="text-muted text-sm">MàJ le {{ c.maj_le | date:'shortDate' }}</span>
              </div>

              <div class="col-actions">
                <a [routerLink]="['/collections', c.id]" class="btn btn-sm btn-secondary">
                  Gérer les pages →
                </a>
                <button (click)="supprimer(c.id)" class="btn btn-sm btn-outline text-danger">
                  Supprimer
                </button>
              </div>
            </div>
          }
        </div>
      }

      <!-- Modal Nouvelle Collection -->
      @if (modalNouvelleCollection()) {
        <div class="modal-backdrop" (click)="modalNouvelleCollection.set(false)">
          <div class="modal-box" (click)="$event.stopPropagation()">
            <h3>Créer une nouvelle collection</h3>
            <div class="form-group">
              <label for="nomCol">Nom :</label>
              <input type="text" id="nomCol" class="form-control" [(ngModel)]="nouveauNom" placeholder="Titre de la collection" />
            </div>

            <div class="form-group">
              <label for="descCol">Description :</label>
              <textarea id="descCol" class="form-control" rows="3" [(ngModel)]="nouvelleDescription" placeholder="Description..."></textarea>
            </div>

            <div class="form-group">
              <label class="radio-label">
                <input type="checkbox" [(ngModel)]="nouvelleEstPublique" />
                Rendre cette collection publique sur le réseau
              </label>
            </div>

            <div class="modal-footer">
              <button (click)="creerCollection()" class="btn btn-primary" [disabled]="!nouveauNom.trim()">
                Créer
              </button>
              <button (click)="modalNouvelleCollection.set(false)" class="btn btn-outline">Annuler</button>
            </div>
          </div>
        </div>
      }
    </div>
  `,
  styles: [`
    .collections-page {
      padding: 32px 20px;
    }
    .header-card {
      margin-bottom: 24px;
    }
    .header-content {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 16px;
    }
    .collections-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
      gap: 20px;
    }
    .collection-card {
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      height: 100%;
      margin-bottom: 0;
    }
    .col-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      margin-bottom: 8px;
    }
    .col-header h3 {
      font-size: 1.2rem;
      color: var(--primary);
    }
    .col-desc {
      font-size: 0.95rem;
      color: var(--text-muted);
      margin-bottom: 16px;
      flex-grow: 1;
    }
    .col-meta {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 16px;
    }
    .col-actions {
      display: flex;
      justify-content: space-between;
      border-top: 1px solid var(--border-color);
      padding-top: 12px;
    }
    .modal-backdrop {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.4);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 1000;
    }
    .modal-box {
      background: #fff;
      border-radius: var(--radius-md);
      padding: 24px;
      width: 90%;
      max-width: 460px;
      box-shadow: var(--shadow-md);
    }
    .modal-footer {
      display: flex;
      justify-content: flex-end;
      gap: 10px;
      margin-top: 20px;
    }
    .radio-label {
      display: flex;
      align-items: center;
      gap: 8px;
      cursor: pointer;
      font-family: var(--font-sans);
    }
  `]
})
export class MesCollectionsComponent implements OnInit {
  private readonly api = inject(ApiService);

  collections = signal<ResumeMaCollection[]>([]);
  chargement = signal(true);

  modalNouvelleCollection = signal(false);
  nouveauNom = '';
  nouvelleDescription = '';
  nouvelleEstPublique = false;

  ngOnInit(): void {
    this.chargerCollections();
  }

  chargerCollections(): void {
    this.api.listerMesCollections().subscribe({
      next: (res) => {
        this.collections.set(res.elements);
        this.chargement.set(false);
      },
      error: () => this.chargement.set(false)
    });
  }

  creerCollection(): void {
    if (!this.nouveauNom.trim()) return;

    this.api.creerCollection({
      nom: this.nouveauNom.trim(),
      description: this.nouvelleDescription.trim(),
      est_publique: this.nouvelleEstPublique
    }).subscribe({
      next: (res) => {
        this.modalNouvelleCollection.set(false);
        this.nouveauNom = '';
        this.nouvelleDescription = '';
        this.nouvelleEstPublique = false;
        this.collections.set([res, ...this.collections()]);
      }
    });
  }

  supprimer(id: string): void {
    if (!confirm('Supprimer cette collection et toutes ses pages ?')) return;

    this.api.supprimerMaCollection(id).subscribe({
      next: () => {
        this.collections.set(this.collections().filter(c => c.id !== id));
      }
    });
  }
}

