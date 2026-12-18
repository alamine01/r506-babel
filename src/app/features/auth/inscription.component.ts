import { CommonModule } from '@angular/common';
import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { ApiService } from '../../core/api.service';
import { AuthService } from '../../core/auth.service';

@Component({
  selector: 'app-inscription',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  template: `
    <div class="container auth-container">
      <div class="card auth-card">
        <h1 class="auth-title">Inscription</h1>
        <p class="text-muted text-sm auth-sub">Rejoignez la bibliothèque pour garder et organiser vos lectures.</p>

        @if (erreur()) {
          <div class="alert alert-danger">{{ erreur() }}</div>
        }

        <form (ngSubmit)="sInscrire()">
          <div class="form-group">
            <label for="pseudo">Pseudo (public) :</label>
            <input
              type="text"
              id="pseudo"
              class="form-control"
              [(ngModel)]="pseudo"
              name="pseudo"
              placeholder="Ex : Borges"
              required />
          </div>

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
            <label for="mot_de_passe">Mot de passe (8 caractères minimum) :</label>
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
            {{ enCours() ? 'Inscription en cours...' : 'Créer mon compte' }}
          </button>
        </form>

        <div class="auth-footer">
          <p class="text-muted text-sm">
            Déjà inscrit ?
            <a routerLink="/connexion">Se connecter</a>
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
export class InscriptionComponent {
  private readonly auth = inject(AuthService);
  private readonly api = inject(ApiService);
  private readonly router = inject(Router);

  pseudo = '';
  email = '';
  motDePasse = '';
  enCours = signal(false);
  erreur = signal<string | null>(null);

  async sInscrire(): Promise<void> {
    if (!this.pseudo || !this.email || !this.motDePasse) return;
    this.enCours.set(true);
    this.erreur.set(null);

    try {
      await this.auth.inscription({
        pseudo: this.pseudo.trim(),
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

