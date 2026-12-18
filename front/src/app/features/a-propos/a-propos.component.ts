import { CommonModule } from '@angular/common';
import { Component, inject } from '@angular/core';
import { ApiService } from '../../core/api.service';

@Component({
  selector: 'app-a-propos',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="container a-propos-page">
      <div class="card">
        <h1>À propos de la Bibliothèque</h1>
        <p class="intro">
          Inspirée de la nouvelle de Jorge Luis Borges (1941), cette application est l'une des 10 bibliothèques interconnectées de la fédération.
        </p>

        @if (api.infos(); as infos) {
          <div class="info-section">
            <h2>Identité</h2>
            <ul class="info-list">
              <li><strong>Nom :</strong> {{ infos.nom }}</li>
              <li><strong>Identifiant réseau :</strong> <code>{{ infos.identifiant }}</code></li>
              <li><strong>Description :</strong> {{ infos.description || '—' }}</li>
              <li><strong>Empreinte de la clé :</strong> <code class="break-all">{{ infos.empreinte_cle }}</code></li>
              <li><strong>Algorithme :</strong> {{ infos.algorithme }}</li>
              <li><strong>Version du contrat d'API :</strong> {{ infos.contrat }}</li>
              <li><strong>Inscriptions :</strong> {{ infos.inscriptions_ouvertes ? 'Ouvertes' : 'Fermées' }}</li>
            </ul>
          </div>

          <div class="info-section">
            <h2>Constantes du Moteur</h2>
            <ul class="info-list">
              <li><strong>Alphabet ({{ infos.constantes.alphabet.length }} symboles) :</strong> <code>{{ infos.constantes.alphabet }}</code></li>
              <li><strong>Longueur d'une page :</strong> {{ infos.constantes.longueur_page }} caractères</li>
              <li><strong>Architecture d'un hexagone :</strong> {{ infos.constantes.murs }} murs × {{ infos.constantes.etageres }} étagères × {{ infos.constantes.volumes }} volumes × {{ infos.constantes.pages }} pages (soit 262 400 pages par hexagone)</li>
              <li><strong>Dernier hexagone (base 36) :</strong> <code class="break-all">{{ infos.constantes.dernier_hexagone }}</code></li>
            </ul>
          </div>

          <div class="info-section">
            <h2>Limites du Serveur</h2>
            <ul class="info-list">
              <li><strong>Longueur max d'une annotation :</strong> {{ infos.limites.annotation_max }} caractères</li>
              <li><strong>Durée d'un lien court visiteur :</strong> {{ infos.limites.duree_lien_visiteur_jours }} jour(s)</li>
              <li><strong>Taille maximale d'un lot :</strong> {{ infos.limites.taille_lot_max }} éléments</li>
              <li><strong>Délai accordé à un pair :</strong> {{ infos.reseau.delai_pair_ms }} ms</li>
            </ul>
          </div>
        }
      </div>
    </div>
  `,
  styles: [`
    .a-propos-page {
      padding: 32px 20px;
    }
    .intro {
      font-size: 1.1rem;
      color: var(--text-muted);
      margin-bottom: 24px;
    }
    .info-section {
      margin-top: 24px;
      padding-top: 16px;
      border-top: 1px solid var(--border-color);
    }
    .info-section h2 {
      color: var(--primary);
      font-size: 1.3rem;
      margin-bottom: 12px;
    }
    .info-list {
      list-style: none;
      display: flex;
      flex-direction: column;
      gap: 8px;
      font-family: var(--font-sans);
      font-size: 0.95rem;
    }
    .break-all {
      word-break: break-all;
    }
  `]
})
export class AProposComponent {
  readonly api = inject(ApiService);
}

