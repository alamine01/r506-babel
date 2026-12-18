import { CommonModule } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { PagePopulaire, ResumeCollection } from '../../api/types';
import { ApiService } from '../../core/api.service';

@Component({
  selector: 'app-bibliotheque-detail',
  standalone: true,
  imports: [CommonModule, RouterLink],
  template: `
    <div class="container biblio-detail-page">
      <div class="header-nav">
        <a routerLink="/bibliotheques" class="btn btn-sm btn-outline">← Toutes les bibliothèques</a>
      </div>

      <div class="card">
        <h1>Bibliothèque : <code>{{ identifiant() }}</code></h1>
      </div>

      <!-- Section Pages Populaires -->
      <div class="card">
        <h2>Pages populaires</h2>
        @if (chargementPages()) {
          <p class="text-muted">Chargement...</p>
        } @else if (pagesPopulaires().length === 0) {
          <p class="text-muted">Aucune page populaire pour l'instant.</p>
        } @else {
          <div class="pages-grid">
            @for (p of pagesPopulaires(); track p.adresse) {
              <div class="page-pop-item">
                <span class="score-badge">Score : {{ p.score }}</span>
                <code class="adresse-code">{{ p.adresse }}</code>
                <a [routerLink]="['/page', p.adresse]" [queryParams]="{ bibliotheque: p.bibliotheque }" class="btn btn-sm btn-outline">
                  Lire →
                </a>
              </div>
            }
          </div>
        }
      </div>

      <!-- Section Collections Publiques -->
      <div class="card">
        <h2>Collections publiques</h2>
        @if (chargementCollections()) {
          <p class="text-muted">Chargement...</p>
        } @else if (collections().length === 0) {
          <p class="text-muted">Aucune collection publique pour l'instant.</p>
        } @else {
          <div class="collections-list">
            @for (c of collections(); track c.id) {
              <div class="collection-item">
                <div class="col-main">
                  <h3>{{ c.nom }}</h3>
                  <p class="text-muted">{{ c.description || 'Sans description.' }}</p>
                  <span class="badge badge-public">{{ c.nombre_pages }} pages</span>
                </div>
              </div>
            }
          </div>
        }
      </div>
    </div>
  `,
  styles: [`
    .biblio-detail-page {
      padding: 32px 20px;
    }
    .header-nav {
      margin-bottom: 16px;
    }
    .pages-grid {
      display: flex;
      flex-direction: column;
      gap: 10px;
      margin-top: 16px;
    }
    .page-pop-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 10px 14px;
      background: var(--bg-card-subtle);
      border-radius: var(--radius-sm);
      gap: 12px;
    }
    .collections-list {
      display: flex;
      flex-direction: column;
      gap: 16px;
      margin-top: 16px;
    }
    .collection-item {
      padding: 14px;
      border: 1px solid var(--border-color);
      border-radius: var(--radius-sm);
      background: var(--bg-card-subtle);
    }
  `]
})
export class BibliothequeDetailComponent implements OnInit {
  private readonly route = inject(ActivatedRoute);
  private readonly api = inject(ApiService);

  identifiant = signal<string>('');
  pagesPopulaires = signal<PagePopulaire[]>([]);
  collections = signal<ResumeCollection[]>([]);

  chargementPages = signal(true);
  chargementCollections = signal(true);

  ngOnInit(): void {
    this.route.paramMap.subscribe(params => {
      const id = params.get('identifiant');
      if (id) {
        this.identifiant.set(id);
        this.chargerDonnees(id);
      }
    });
  }

  private chargerDonnees(id: string): void {
    this.api.pagesPopulairesBibliotheque(id).subscribe({
      next: (res) => {
        this.pagesPopulaires.set(res.elements);
        this.chargementPages.set(false);
      },
      error: () => this.chargementPages.set(false)
    });

    this.api.collectionsBibliotheque(id).subscribe({
      next: (res) => {
        this.collections.set(res.elements);
        this.chargementCollections.set(false);
      },
      error: () => this.chargementCollections.set(false)
    });
  }
}

