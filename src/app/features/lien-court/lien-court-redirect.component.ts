import { CommonModule } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { LienCourtOuvert } from '../../api/types';
import { ApiService } from '../../core/api.service';

@Component({
  selector: 'app-lien-court-redirect',
  standalone: true,
  imports: [CommonModule, RouterLink],
  template: `
    <div class="container lien-court-container">
      @if (chargement()) {
        <div class="card text-center">
          <h2>Résolution du lien court...</h2>
          <p class="text-muted">Vous allez être redirigé vers la page désignée.</p>
        </div>
      } @else if (erreur()) {
        <div class="card text-center">
          <h2 class="text-danger">Impossible d'ouvrir ce lien</h2>
          <p class="alert alert-danger">{{ erreur() }}</p>
          <a routerLink="/" class="btn btn-primary mt-2">Retour à l'accueil</a>
        </div>
      } @else if (lien(); as l) {
        @if (l.cible.type === 'collection') {
          <div class="card">
            <h2>Collection : {{ l.cible.collection.nom }}</h2>
            <p>{{ l.cible.collection.description }}</p>
            <p class="text-muted text-sm">Contient {{ l.cible.collection.nombre_pages }} pages.</p>
            <div class="pages-list mt-3">
              @for (p of l.cible.collection.pages; track p.position) {
                <div class="page-item">
                  <span>#{{ p.position }} - {{ p.bibliotheque }}</span>
                  <a [routerLink]="['/page', p.adresse]" class="btn btn-sm btn-outline">
                    {{ p.adresse }}
                  </a>
                </div>
              }
            </div>
          </div>
        }
      }
    </div>
  `,
  styles: [`
    .lien-court-container {
      padding: 48px 20px;
      max-width: 600px;
    }
    .text-center {
      text-align: center;
    }
    .pages-list {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .page-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 8px 12px;
      background: var(--bg-card-subtle);
      border-radius: var(--radius-sm);
    }
  `]
})
export class LienCourtRedirectComponent implements OnInit {
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  private readonly api = inject(ApiService);

  chargement = signal(true);
  erreur = signal<string | null>(null);
  lien = signal<LienCourtOuvert | null>(null);

  ngOnInit(): void {
    const slug = this.route.snapshot.paramMap.get('slug');
    if (!slug) {
      this.erreur.set('Identifiant de lien absent.');
      this.chargement.set(false);
      return;
    }

    this.api.ouvrirLienCourt(slug).subscribe({
      next: (res) => {
        this.lien.set(res);
        this.chargement.set(false);

        if (res.cible.type === 'adresse') {
          this.router.navigate(['/page', res.cible.adresse_a_ouvrir], {
            queryParams: {
              bibliotheque: res.cible.bibliotheque,
              surligner: res.passage || undefined
            }
          });
        }
      },
      error: (err) => {
        this.chargement.set(false);
        this.erreur.set(this.api.extraireMessageErreur(err));
      }
    });
  }
}

