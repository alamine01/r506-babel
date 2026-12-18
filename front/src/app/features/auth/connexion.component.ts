import { CommonModule } from '@angular/common';
import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { ApiService } from '../../core/api.service';
import { AuthService } from '../../core/auth.service';

@Component({
  selector: 'app-connexion',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  template: `
    <div class="container auth-container">
      <div class="card auth-card">
        <h1 class="auth-title">Connexion</h1>
        <p class="text-muted text-sm auth-sub">Accédez à vos marque-pages, collections et annotations.</p>

        @if (erreur()) {
          <div class="alert alert-danger">{{ erreur() }}</div>
        }

        <form (ngSubmit)="seConnecter()">
          <div class="form-group">
            <label for="email">Adresse email :</label>
            <input
              type="email"
              id="email"
              class="form-control"
              [(ngModel)]="email"
              name="email"
              placeholder="votre.email@domaine.org"
              required />
          </div>

          <div class="form-group">
            <label for="mot_de_passe">Mot de passe :</label>
            <input
              type="password"
              id="mot_de_passe"
              class="form-control"
              [(ngModel)]="motDePasse"
              name="motDePasse"
              placeholder="••••••••"
              required />
          </div>

          <button type="submit" class="btn btn-primary btn-block" [disabled]="enCours()">
            {{ enCours() ? 'Connexion en cours...' : 'Se connecter' }}
          </button>
        </form>

        <div class="auth-footer">
          <p class="text-muted text-sm">
            Pas encore de compte ?
            <a routerLink="/inscription">Créer un compte membre</a>
          </p>
        </div>
      </div>
    </div>
  `,
  styles: [`
    .auth-container {
      padding: 48px 20px;
      display: flex;
      justify-content: center;
    }
    .auth-card {
      width: 100%;
      max-width: 420px;
    }
    .auth-title {
      color: var(--primary);
      margin-bottom: 4px;
    }
    .auth-sub {
      margin-bottom: 20px;
    }
    .btn-block {
      width: 100%;
      margin-top: 12px;
    }
    .auth-footer {
      margin-top: 20px;
      text-align: center;
      border-top: 1px solid var(--border-color);
      padding-top: 16px;
    }
  `]
})
export class ConnexionComponent {
  private readonly auth = inject(AuthService);
  private readonly api = inject(ApiService);
  private readonly router = inject(Router);

  email = '';
  motDePasse = '';
  enCours = signal(false);
  erreur = signal<string | null>(null);

  async seConnecter(): Promise<void> {
    if (!this.email || !this.motDePasse) return;
    this.enCours.set(true);
    this.erreur.set(null);

    try {
      await this.auth.connexion({
        email: this.email.trim(),
        mot_de_passe: this.motDePasse
      });
      this.enCours.set(false);
      this.router.navigate(['/']);
    } catch (err) {
      this.enCours.set(false);
      this.erreur.set(this.api.extraireMessageErreur(err));
    }
  }
}

