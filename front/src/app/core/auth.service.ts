import { HttpClient } from '@angular/common/http';
import { computed, inject, Injectable, signal } from '@angular/core';
import { Router } from '@angular/router';
import { firstValueFrom, Observable } from 'rxjs';
import {
  DemandeConnexion,
  DemandeInscription,
  ModificationProfil,
  Session,
  Utilisateur
} from '../api/types';

@Injectable({
  providedIn: 'root'
})
export class AuthService {
  private readonly http = inject(HttpClient);
  private readonly router = inject(Router);
  private readonly baseUrl = 'http://127.0.0.1:8000/api/v1';
  private readonly CLE_JETON = 'babel_token';

  public readonly jeton = signal<string | null>(localStorage.getItem(this.CLE_JETON));
  public readonly utilisateur = signal<Utilisateur | null>(null);
  public readonly estConnecte = computed(() => !!this.utilisateur());

  /**
   * Initialisation au démarrage : restaurer la session si un jeton est stocké.
   */
  async init(): Promise<void> {
    const token = this.jeton();
    if (!token) return;

    try {
      const user = await firstValueFrom(
        this.http.get<Utilisateur>(`${this.baseUrl}/app/moi`)
      );
      this.utilisateur.set(user);
    } catch {
      // Jeton expiré ou invalide
      this.nettoyerSession();
    }
  }

  async inscription(demande: DemandeInscription): Promise<Session> {
    const session = await firstValueFrom(
      this.http.post<Session>(`${this.baseUrl}/app/auth/inscription`, demande)
    );
    this.definirSession(session);
    return session;
  }

  async connexion(demande: DemandeConnexion): Promise<Session> {
    const session = await firstValueFrom(
      this.http.post<Session>(`${this.baseUrl}/app/auth/connexion`, demande)
    );
    this.definirSession(session);
    return session;
  }

  async deconnexion(): Promise<void> {
    try {
      await firstValueFrom(this.http.post<void>(`${this.baseUrl}/app/auth/deconnexion`, {}));
    } catch {
      // Ignorer l'erreur réseau éventuelle
    } finally {
      this.nettoyerSession();
      this.router.navigate(['/']);
    }
  }

  async modifierMoi(donnees: ModificationProfil): Promise<Utilisateur> {
    const user = await firstValueFrom(
      this.http.patch<Utilisateur>(`${this.baseUrl}/app/moi`, donnees)
    );
    this.utilisateur.set(user);
    return user;
  }

  async supprimerMoi(motDePasse: string): Promise<void> {
    await firstValueFrom(
      this.http.delete<void>(`${this.baseUrl}/app/moi`, {
        body: { mot_de_passe: motDePasse }
      })
    );
    this.nettoyerSession();
    this.router.navigate(['/']);
  }

  private definirSession(session: Session): void {
    this.jeton.set(session.jeton);
    this.utilisateur.set(session.utilisateur);
    try {
      localStorage.setItem(this.CLE_JETON, session.jeton);
    } catch {
      // Stockage indisponible
    }
  }

  private nettoyerSession(): void {
    this.jeton.set(null);
    this.utilisateur.set(null);
    try {
      localStorage.removeItem(this.CLE_JETON);
    } catch {
      // Stockage indisponible
    }
  }
}

