import { CommonModule } from '@angular/common';
import { Component, inject } from '@angular/core';
import { Router, RouterLink, RouterLinkActive } from '@angular/router';
import { ApiService } from '../core/api.service';
import { AuthService } from '../core/auth.service';

@Component({
  selector: 'app-navbar',
  standalone: true,
  imports: [CommonModule, RouterLink, RouterLinkActive],
  template: `
    <header class="navbar-header">
      <div class="container navbar-container">
        <div class="navbar-brand">
          <a routerLink="/" class="brand-link">
            <span class="brand-title">La Bibliothèque de Babel</span>
            @if (api.infos(); as infos) {
              <span class="brand-subtitle">{{ infos.nom }}</span>
            }
          </a>
        </div>

        <nav class="navbar-nav">
          <a routerLink="/" routerLinkActive="active" [routerLinkActiveOptions]="{ exact: true }" class="nav-link">
            Recherche
          </a>
          <button (click)="tirerHasard()" class="nav-link btn-link" [disabled]="chargementHasard">
            {{ chargementHasard ? 'Tirage...' : 'Hasard' }}
          </button>
          <a routerLink="/bibliotheques" routerLinkActive="active" class="nav-link">
            Réseau
          </a>
          <a routerLink="/a-propos" routerLinkActive="active" class="nav-link">
            À propos
          </a>

          @if (auth.estConnecte()) {
            <span class="nav-separator">|</span>
            <a routerLink="/marque-pages" routerLinkActive="active" class="nav-link">
              Marque-pages
            </a>
            <a routerLink="/collections" routerLinkActive="active" class="nav-link">
              Collections
            </a>
            <a routerLink="/moi" routerLinkActive="active" class="nav-link nav-user">
              <strong>{{ auth.utilisateur()?.pseudo }}</strong>
            </a>
            <button (click)="deconnecter()" class="nav-link btn-link btn-deconnexion">
              Quitter
            </button>
          } @else {
            <span class="nav-separator">|</span>
            <a routerLink="/connexion" routerLinkActive="active" class="nav-link">
              Connexion
            </a>
            @if (api.infos()?.inscriptions_ouvertes) {
              <a routerLink="/inscription" routerLinkActive="active" class="btn btn-primary btn-sm">
                Inscription
              </a>
            }
          }
        </nav>
      </div>
    </header>
  `,
  styles: [`
    .navbar-header {
      background-color: var(--bg-card);
      border-bottom: 1px solid var(--border-color);
      box-shadow: var(--shadow-sm);
      position: sticky;
      top: 0;
      z-index: 100;
    }

    .navbar-container {
      display: flex;
      align-items: center;
      justify-content: space-between;
      height: 64px;
      gap: 16px;
    }

    .navbar-brand .brand-link {
      display: flex;
      flex-direction: column;
      text-decoration: none;
    }

    .brand-title {
      font-size: 1.15rem;
      font-weight: 700;
      color: var(--primary);
      letter-spacing: -0.2px;
    }

    .brand-subtitle {
      font-size: 0.75rem;
      color: var(--text-muted);
      font-family: var(--font-sans);
    }

    .navbar-nav {
      display: flex;
      align-items: center;
      gap: 14px;
      font-family: var(--font-sans);
      font-size: 0.92rem;
    }

    .nav-link {
      color: var(--text-main);
      padding: 6px 10px;
      border-radius: var(--radius-sm);
      text-decoration: none;
      transition: all 0.15s ease;
    }

    .nav-link:hover, .nav-link.active {
      color: var(--primary);
      background-color: var(--bg-card-subtle);
    }

    .btn-link {
      background: none;
      border: none;
      cursor: pointer;
      font: inherit;
    }

    .nav-separator {
      color: var(--border-color-dark);
      margin: 0 4px;
    }

    .btn-deconnexion {
      color: var(--danger);
    }

    .btn-deconnexion:hover {
      color: var(--danger);
      background-color: #fee2e2;
    }

    @media (max-width: 768px) {
      .navbar-container {
        flex-direction: column;
        height: auto;
        padding: 12px 20px;
        gap: 8px;
      }
      .navbar-nav {
        flex-wrap: wrap;
        justify-content: center;
      }
    }
  `]
})
export class NavbarComponent {
  readonly api = inject(ApiService);
  readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  chargementHasard = false;

  async tirerHasard(): Promise<void> {
    if (this.chargementHasard) return;
    this.chargementHasard = true;
    try {
      this.api.hasard().subscribe({
        next: (res) => {
          this.chargementHasard = false;
          this.router.navigate(['/page', res.adresse]);
        },
        error: () => {
          this.chargementHasard = false;
        }
      });
    } catch {
      this.chargementHasard = false;
    }
  }

  deconnecter(): void {
    this.auth.deconnexion();
  }
}

