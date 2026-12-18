import { CommonModule } from '@angular/common';
import { Component, inject } from '@angular/core';
import { ApiService } from '../core/api.service';

@Component({
  selector: 'app-footer',
  standalone: true,
  imports: [CommonModule],
  template: `
    <footer class="app-footer">
      <div class="container footer-content">
        <p class="footer-quote">
          « La bibliothèque est une sphère dont le centre véritable est un hexagone quelconque, et dont la circonférence est inaccessible. »
          <span class="footer-author">— Jorge Luis Borges</span>
        </p>
        <div class="footer-meta">
          @if (api.infos(); as infos) {
            <span>{{ infos.nom }} ({{ infos.identifiant }})</span>
            <span>•</span>
            <span>Algorithme : {{ infos.algorithme }}</span>
            <span>•</span>
            <span>Contrat : {{ infos.contrat }}</span>
          }
        </div>
      </div>
    </footer>
  `,
  styles: [`
    .app-footer {
      margin-top: auto;
      border-top: 1px solid var(--border-color);
      padding: 32px 0 24px;
      background: var(--bg-card);
      color: var(--text-muted);
      font-size: 0.88rem;
      text-align: center;
    }

    .footer-quote {
      font-style: italic;
      margin-bottom: 12px;
      max-width: 680px;
      margin-left: auto;
      margin-right: auto;
      line-height: 1.5;
    }

    .footer-author {
      font-style: normal;
      font-weight: 600;
      display: inline-block;
      margin-left: 6px;
      color: var(--primary);
    }

    .footer-meta {
      display: flex;
      justify-content: center;
      gap: 8px;
      font-family: var(--font-sans);
      font-size: 0.8rem;
      color: var(--text-light);
    }
  `]
})
export class FooterComponent {
  readonly api = inject(ApiService);
}

