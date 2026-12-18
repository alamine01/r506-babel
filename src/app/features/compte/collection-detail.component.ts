import { CommonModule } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { MaCollection } from '../../api/types';
import { ApiService } from '../../core/api.service';

@Component({
  selector: 'app-collection-detail',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  template: `
    <div class="container col-detail-page">
      <div class="nav-back">
        <a routerLink="/collections" class="btn btn-sm btn-outline">← Mes collections</a>
      </div>

      @if (chargement()) {
        <div class="card text-center"><p>Chargement de la collection...</p></div>
      } @else if (erreur()) {
        <div class="alert alert-danger">{{ erreur() }}</div>
      } @else if (collection(); as c) {
        <div class="card col-header-card">
          <div class="col-title-zone">
            <div>
              <h1>{{ c.nom }}</h1>
              <p class="text-muted">{{ c.description || 'Sans description.' }}</p>
            </div>
            <div class="col-status">
              <span class="badge" [class.badge-public]="c.est_publique" [class.badge-private]="!c.est_publique">
                {{ c.est_publique ? 'Publique' : 'Privée' }}
              </span>
              @if (c.masquee) {
                <span class="badge badge-offline">Masquée par la modération</span>
              }
            </div>
          </div>

          <div class="col-toolbar">
            <span class="text-muted">{{ c.pages.length }} pages dans cette collection</span>
            <button (click)="modalAjoutPage.set(true)" class="btn btn-sm btn-primary">
              + Ajouter une page
            </button>
          </div>
        </div>

        @if (c.pages.length === 0) {
          <div class="card text-center">
            <p class="text-muted">Cette collection ne contient aucune page pour le moment.</p>
          </div>
        } @else {
          <div class="card pages-table-card">
            <div class="table-container">
              <table class="table-pages">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Bibliothèque</th>
                    <th>Adresse</th>
                    <th>Ordre</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  @for (p of c.pages; track p.position; let idx = $index) {
                    <tr>
                      <td><strong>{{ p.position }}</strong></td>
                      <td><span class="badge badge-public">{{ p.bibliotheque }}</span></td>
                      <td>
                        <a [routerLink]="['/page', p.adresse]" [queryParams]="{ bibliotheque: p.bibliotheque }" class="adresse-link">
                          <code>{{ p.adresse }}</code>
                        </a>
                      </td>
                      <td class="reorder-cell">
                        <button
                          class="btn btn-sm btn-outline btn-arrow"
                          [disabled]="idx === 0"
                          (click)="deplacer(idx, -1)"
                          title="Monter">
                          ▲
                        </button>
                        <button
                          class="btn btn-sm btn-outline btn-arrow"
                          [disabled]="idx === c.pages.length - 1"
                          (click)="deplacer(idx, 1)"
                          title="Descendre">
                          ▼
                        </button>
                      </td>
                      <td>
                        <button (click)="retirer(p.position)" class="btn btn-sm btn-outline text-danger">
                          Retirer
                        </button>
                      </td>
                    </tr>
                  }
                </tbody>
              </table>
            </div>
          </div>
        }

        <!-- Modal Ajout Page -->
        @if (modalAjoutPage()) {
          <div class="modal-backdrop" (click)="modalAjoutPage.set(false)">
            <div class="modal-box" (click)="$event.stopPropagation()">
              <h3>Ajouter une page à la collection</h3>
              <div class="form-group">
                <label>Adresse de page :</label>
                <input
                  type="text"
                  class="form-control"
                  [(ngModel)]="nouvelleAdresse"
                  placeholder="0-w1-s1-v1:1" />
              </div>
              <div class="form-group">
                <label>Bibliothèque (optionnel) :</label>
                <input
                  type="text"
                  class="form-control"
                  [(ngModel)]="nouvelleBibliotheque"
                  [placeholder]="api.infos()?.identifiant || 'locale'" />
              </div>
              <div class="modal-footer">
                <button (click)="ajouterPage()" class="btn btn-primary" [disabled]="!nouvelleAdresse.trim()">
                  Ajouter
                </button>
                <button (click)="modalAjoutPage.set(false)" class="btn btn-outline">Annuler</button>
              </div>
            </div>
          </div>
        }
      }
    </div>
  `,
  styles: [`
    .col-detail-page {
      padding: 32px 20px;
    }
    .nav-back {
      margin-bottom: 16px;
    }
    .col-header-card {
      margin-bottom: 24px;
    }
    .col-title-zone {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      margin-bottom: 16px;
      gap: 16px;
    }
    .col-toolbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      border-top: 1px solid var(--border-color);
      padding-top: 14px;
    }
    .pages-table-card {
      padding: 0;
      overflow: hidden;
    }
    .table-container {
      overflow-x: auto;
    }
    .table-pages {
      width: 100%;
      border-collapse: collapse;
      font-family: var(--font-sans);
      font-size: 0.92rem;
    }
    .table-pages th, .table-pages td {
      padding: 10px 14px;
      text-align: left;
      border-bottom: 1px solid var(--border-color);
    }
    .table-pages th {
      background: var(--bg-card-subtle);
      color: var(--text-muted);
    }
    .reorder-cell {
      display: flex;
      gap: 4px;
    }
    .btn-arrow {
      padding: 2px 6px;
      font-size: 0.75rem;
    }
    .adresse-link code {
      background: #f1ede4;
      padding: 2px 6px;
      border-radius: 3px;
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
      max-width: 440px;
      box-shadow: var(--shadow-md);
    }
    .modal-footer {
      display: flex;
      justify-content: flex-end;
      gap: 10px;
      margin-top: 20px;
    }
  `]
})
export class CollectionDetailComponent implements OnInit {
  private readonly route = inject(ActivatedRoute);
  readonly api = inject(ApiService);

  collectionId = signal<string>('');
  collection = signal<MaCollection | null>(null);
  chargement = signal(true);
  erreur = signal<string | null>(null);

  modalAjoutPage = signal(false);
  nouvelleAdresse = '';
  nouvelleBibliotheque = '';

  ngOnInit(): void {
    this.route.paramMap.subscribe(params => {
      const id = params.get('id');
      if (id) {
        this.collectionId.set(id);
        this.chargerCollection(id);
      }
    });
  }

  chargerCollection(id: string): void {
    this.api.afficherMaCollection(id).subscribe({
      next: (col) => {
        this.collection.set(col);
        this.chargement.set(false);
      },
      error: (err) => {
        this.chargement.set(false);
        this.erreur.set(this.api.extraireMessageErreur(err));
      }
    });
  }

  ajouterPage(): void {
    if (!this.nouvelleAdresse.trim()) return;

    this.api.ajouterPageCollection(this.collectionId(), {
      adresse: this.nouvelleAdresse.trim(),
      bibliotheque: this.nouvelleBibliotheque.trim() || undefined
    }).subscribe({
      next: (col) => {
        this.modalAjoutPage.set(false);
        this.nouvelleAdresse = '';
        this.nouvelleBibliotheque = '';
        this.collection.set(col);
      },
      error: (err) => {
        alert(this.api.extraireMessageErreur(err));
      }
    });
  }

  retirer(position: number): void {
    if (!confirm(`Retirer la page en position ${position} de la collection ?`)) return;

    this.api.retirerPageCollection(this.collectionId(), position).subscribe({
      next: (col) => {
        this.collection.set(col);
      }
    });
  }

  deplacer(index: number, direction: -1 | 1): void {
    const col = this.collection();
    if (!col) return;

    const pages = [...col.pages];
    const targetIdx = index + direction;
    if (targetIdx < 0 || targetIdx >= pages.length) return;

    // Échanger
    const temp = pages[index];
    pages[index] = pages[targetIdx];
    pages[targetIdx] = temp;

    const pagesPayload = pages.map(p => ({
      bibliotheque: p.bibliotheque,
      adresse: p.adresse
    }));

    this.api.ordonnerPagesCollection(this.collectionId(), { pages: pagesPayload }).subscribe({
      next: (updated) => {
        this.collection.set(updated);
      }
    });
  }
}

