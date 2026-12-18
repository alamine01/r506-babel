import { CommonModule } from '@angular/common';
import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';
import { Annotation, BibliothequeReseau, PageLue, ResumeMaCollection } from '../../api/types';
import { ApiService } from '../../core/api.service';
import { AuthService } from '../../core/auth.service';
import { BabelClientService, SegmentTexte } from '../../core/babel-client.service';

@Component({
  selector: 'app-lecteur-page',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="container lecteur-page">
      @if (chargement()) {
        <div class="card chargement-box">
          <p>Lecture de la page dans la bibliothèque...</p>
        </div>
      } @else if (erreur()) {
        <div class="card">
          <div class="alert alert-danger">{{ erreur() }}</div>
          <button (click)="recharger()" class="btn btn-outline">Réessayer</button>
        </div>
      } @else if (page(); as p) {
        <div class="card page-card-header">
          <div class="adresse-barre">
            <span class="adresse-label">Adresse de la page :</span>
            <code class="adresse-code">{{ p.adresse }}</code>
            <button (click)="copierAdresse(p.adresse)" class="btn btn-sm btn-outline" title="Copier l'adresse">
              {{ adresseCopiee() ? 'Copié !' : 'Copier' }}
            </button>
          </div>

          <div class="actions-rapides">
            <!-- Navigation précédente / suivante F6 -->
            <div class="nav-voisine">
              <button
                class="btn btn-sm btn-outline"
                [disabled]="!voisinePrec() || voisinePrec()?.limiteAtteinte"
                (click)="allerVoisine(voisinePrec()?.adresse)"
                title="Page précédente dans la bibliothèque">
                ← Page précédente
              </button>
              <button
                class="btn btn-sm btn-outline"
                [disabled]="!voisineSuiv() || voisineSuiv()?.limiteAtteinte"
                (click)="allerVoisine(voisineSuiv()?.adresse)"
                title="Page suivante dans la bibliothèque">
                Page suivante →
              </button>
            </div>

            <!-- Bibliothèque sélecteur V16 -->
            <div class="selecteur-biblio">
              <label for="biblioSelect">Bibliothèque :</label>
              <select
                id="biblioSelect"
                class="form-control select-sm"
                [ngModel]="bibliothequeActuelle()"
                (ngModelChange)="changerBibliotheque($event)">
                @for (b of bibliotheques(); track b.identifiant) {
                  <option [value]="b.identifiant">
                    {{ b.nom }} {{ b.est_locale ? '(locale)' : '' }}
                  </option>
                }
              </select>
            </div>

            <!-- Créer un lien court V10/V11 -->
            <button (click)="modalLienCourt.set(true)" class="btn btn-sm btn-secondary">
              Partager / Lien court
            </button>
          </div>
        </div>

        <!-- Bloc Monospace de la page -->
        <div class="page-container">
          <div class="page-meta-top">
            <span>Volume {{ extraireVolume(p.adresse) }}</span>
            <span>•</span>
            <span>Page {{ extrairePage(p.adresse) }} / 410</span>
          </div>

          <div class="page-babel-wrapper">
            @for (seg of segmentsTexte(); track $index) {
              @if (seg.surligne) {
                <mark class="surligne">{{ seg.texte }}</mark>
              } @else {
                <span>{{ seg.texte }}</span>
              }
            }
          </div>
        </div>

        <!-- Espace Interaction : Votes, Marque-page, Collections, Annotations -->
        <div class="card interaction-card">
          <div class="interaction-bar">
            <!-- Score & Vote -->
            <div class="vote-zone">
              <span class="score-badge" title="Score populaire de la page">
                Score : <strong>{{ p.score }}</strong>
              </span>

              @if (auth.estConnecte()) {
                <button
                  class="btn btn-sm"
                  [class.btn-primary]="p.mon_vote === 1"
                  [class.btn-outline]="p.mon_vote !== 1"
                  (click)="voter(1)">
                  ▲ +1
                </button>
                <button
                  class="btn btn-sm"
                  [class.btn-primary]="p.mon_vote === -1"
                  [class.btn-outline]="p.mon_vote !== -1"
                  (click)="voter(-1)">
                  ▼ -1
                </button>
                @if (p.mon_vote !== null) {
                  <button (click)="annulerVote()" class="btn btn-sm btn-outline btn-annuler-vote">
                    Retirer vote
                  </button>
                }
              } @else {
                <span class="text-muted text-sm">(Connectez-vous pour voter)</span>
              }
            </div>

            <!-- Marque-page & Collection pour membres -->
            @if (auth.estConnecte()) {
              <div class="marquage-zone">
                @if (p.marque_page) {
                  <span class="badge badge-online">
                    Marque-page : {{ p.marque_page.titre || 'Sans titre' }}
                  </span>
                } @else {
                  <button (click)="ouvrirModalMarquePage()" class="btn btn-sm btn-outline">
                    Ajouter aux marque-pages
                  </button>
                }

                <button (click)="ouvrirModalAjoutCollection()" class="btn btn-sm btn-outline">
                  Ajouter à une collection
                </button>
              </div>
            }
          </div>

          <!-- Section Annotations -->
          <div class="annotations-section">
            <div class="annotations-header">
              <h3>Annotations ({{ annotationsVisibles().length }})</h3>
              @if (auth.estConnecte()) {
                <button (click)="modalNouvelleAnnotation.set(true)" class="btn btn-sm btn-primary">
                  Nouvelle annotation
                </button>
              }
            </div>

            @if (annotationsVisibles().length === 0) {
              <p class="text-muted">Aucune annotation sur cette page.</p>
            } @else {
              <div class="annotations-liste">
                @for (a of annotationsVisibles(); track a.id) {
                  <div class="annotation-item" [class.ma-annotation]="a.est_a_moi">
                    <div class="annotation-meta">
                      <strong>{{ a.auteur.pseudo }}</strong>
                      <span class="text-muted text-sm">{{ a.maj_le | date:'short' }}</span>
                      @if (a.est_a_moi) {
                        <span class="badge badge-public">{{ a.est_publique ? 'Publique' : 'Privée' }}</span>
                      }
                      @if (a.masquee) {
                        <span class="badge badge-offline">Masquée</span>
                      }
                    </div>
                    <p class="annotation-corps">{{ a.contenu }}</p>
                    <div class="annotation-actions">
                      @if (!a.est_a_moi) {
                        <button (click)="signalerAnnotation(a)" class="btn-action-text btn-signaler">
                          Signaler
                        </button>
                      } @else {
                        <button (click)="supprimerAnnotation(a.id)" class="btn-action-text text-danger">
                          Supprimer
                        </button>
                      }
                    </div>
                  </div>
                }
              </div>
            }
          </div>
        </div>

        <!-- Modal Création Lien Court -->
        @if (modalLienCourt()) {
          <div class="modal-backdrop" (click)="modalLienCourt.set(false)">
            <div class="modal-box" (click)="$event.stopPropagation()">
              <h3>Partager cette page</h3>
              <p class="text-muted text-sm">Créez un lien court public pour inviter à la lecture.</p>

              <div class="form-group">
                <label>Niveau :</label>
                <select class="form-control" [(ngModel)]="lienCourtNiveau">
                  <option value="page">Cette page précise</option>
                  <option value="livre">Le livre entier ({{ p.adresse_livre }})</option>
                </select>
              </div>

              @if (lienCourtNiveau === 'page') {
                <div class="form-group">
                  <label>Passage à surligner (facultatif) :</label>
                  <input
                    type="text"
                    class="form-control"
                    [(ngModel)]="lienCourtPassage"
                    placeholder="Extrait de texte à mettre en valeur" />
                </div>
              }

              @if (lienGenere()) {
                <div class="alert alert-success mt-2">
                  Lien créé : <strong>{{ lienGenere() }}</strong>
                  <button (click)="copierLien(lienGenere()!)" class="btn btn-sm btn-outline mt-1">
                    Copier le lien
                  </button>
                </div>
              }

              <div class="modal-footer">
                <button (click)="creerLienCourt()" class="btn btn-primary" [disabled]="enCreationLien()">
                  {{ enCreationLien() ? 'Création...' : 'Générer le lien' }}
                </button>
                <button (click)="modalLienCourt.set(false)" class="btn btn-outline">Fermer</button>
              </div>
            </div>
          </div>
        }

        <!-- Modal Marque-Page -->
        @if (modalMarquePage()) {
          <div class="modal-backdrop" (click)="modalMarquePage.set(false)">
            <div class="modal-box" (click)="$event.stopPropagation()">
              <h3>Ajouter aux marque-pages</h3>
              <div class="form-group">
                <label>Titre / Note (facultatif) :</label>
                <input
                  type="text"
                  class="form-control"
                  [(ngModel)]="titreMarquePage"
                  placeholder="Ex : Découverte poétique..." />
              </div>
              <div class="modal-footer">
                <button (click)="sauvegarderMarquePage()" class="btn btn-primary">Enregistrer</button>
                <button (click)="modalMarquePage.set(false)" class="btn btn-outline">Annuler</button>
              </div>
            </div>
          </div>
        }

        <!-- Modal Ajout Collection -->
        @if (modalAjoutCollection()) {
          <div class="modal-backdrop" (click)="modalAjoutCollection.set(false)">
            <div class="modal-box" (click)="$event.stopPropagation()">
              <h3>Ajouter à une collection</h3>
              @if (mesCollections().length === 0) {
                <p class="text-muted">Vous n'avez pas encore de collection. Créez-en une dans la section Collections.</p>
              } @else {
                <div class="form-group">
                  <label>Choisir la collection :</label>
                  <select class="form-control" [(ngModel)]="collectionSelectionneeId">
                    @for (c of mesCollections(); track c.id) {
                      <option [value]="c.id">{{ c.nom }} ({{ c.nombre_pages }} pages)</option>
                    }
                  </select>
                </div>
              }
              <div class="modal-footer">
                <button
                  (click)="ajouterALaCollection()"
                  class="btn btn-primary"
                  [disabled]="!collectionSelectionneeId">
                  Ajouter
                </button>
                <button (click)="modalAjoutCollection.set(false)" class="btn btn-outline">Annuler</button>
              </div>
            </div>
          </div>
        }

        <!-- Modal Nouvelle Annotation -->
        @if (modalNouvelleAnnotation()) {
          <div class="modal-backdrop" (click)="modalNouvelleAnnotation.set(false)">
            <div class="modal-box" (click)="$event.stopPropagation()">
              <h3>Nouvelle annotation</h3>
              <div class="form-group">
                <label>Votre texte (max 2 000 car.) :</label>
                <textarea
                  class="form-control"
                  rows="4"
                  [(ngModel)]="contenuAnnotation"
                  placeholder="Note, critique ou réflexion sur cette page..."></textarea>
              </div>
              <div class="form-group">
                <label class="radio-label">
                  <input type="checkbox" [(ngModel)]="annotationPublique" />
                  Rendre cette annotation publique
                </label>
              </div>
              <div class="modal-footer">
                <button
                  (click)="sauvegarderAnnotation()"
                  class="btn btn-primary"
                  [disabled]="!contenuAnnotation.trim()">
                  Publier
                </button>
                <button (click)="modalNouvelleAnnotation.set(false)" class="btn btn-outline">Annuler</button>
              </div>
            </div>
          </div>
        }
      }
    </div>
  `,
  styles: [`
    .lecteur-page {
      padding: 24px 20px 48px;
    }

    .chargement-box {
      text-align: center;
      padding: 48px;
      color: var(--text-muted);
    }

    .page-card-header {
      padding: 16px 20px;
      margin-bottom: 16px;
    }

    .adresse-barre {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 12px;
      padding-bottom: 12px;
      border-bottom: 1px solid var(--border-color);
    }

    .adresse-label {
      font-family: var(--font-sans);
      font-weight: 600;
      color: var(--text-muted);
    }

    .adresse-code {
      font-size: 1rem;
      background: #f1ede4;
      padding: 4px 8px;
      border-radius: var(--radius-sm);
      word-break: break-all;
    }

    .actions-rapides {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 12px;
    }

    .nav-voisine {
      display: flex;
      gap: 8px;
    }

    .selecteur-biblio {
      display: flex;
      align-items: center;
      gap: 8px;
      font-family: var(--font-sans);
      font-size: 0.9rem;
    }

    .select-sm {
      padding: 4px 8px;
      font-size: 0.85rem;
      width: auto;
    }

    .page-container {
      margin-bottom: 24px;
    }

    .page-meta-top {
      display: flex;
      justify-content: center;
      gap: 10px;
      font-family: var(--font-sans);
      font-size: 0.85rem;
      color: var(--text-muted);
      margin-bottom: 8px;
    }

    .interaction-card {
      padding: 20px;
    }

    .interaction-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 16px;
      padding-bottom: 16px;
      border-bottom: 1px solid var(--border-color);
      margin-bottom: 20px;
    }

    .vote-zone {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .score-badge {
      font-family: var(--font-sans);
      font-size: 0.95rem;
      padding: 4px 10px;
      background: #f1ede4;
      border-radius: var(--radius-sm);
      margin-right: 4px;
    }

    .btn-annuler-vote {
      font-size: 0.75rem;
      padding: 2px 6px;
    }

    .marquage-zone {
      display: flex;
      gap: 8px;
    }

    .annotations-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 16px;
    }

    .annotations-liste {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .annotation-item {
      padding: 14px;
      background: #faf8f5;
      border: 1px solid var(--border-color);
      border-radius: var(--radius-sm);
    }

    .annotation-item.ma-annotation {
      background: #fdfaf6;
      border-color: #e5ccbe;
    }

    .annotation-meta {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 6px;
      font-family: var(--font-sans);
    }

    .annotation-corps {
      white-space: pre-wrap;
      font-size: 0.95rem;
      line-height: 1.5;
    }

    .annotation-actions {
      margin-top: 8px;
      display: flex;
      justify-content: flex-end;
    }

    .btn-action-text {
      background: none;
      border: none;
      font-family: var(--font-sans);
      font-size: 0.8rem;
      cursor: pointer;
      color: var(--text-muted);
    }

    .btn-signaler:hover {
      color: var(--danger);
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
      max-width: 480px;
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
export class LecteurPageComponent implements OnInit {
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  readonly api = inject(ApiService);
  readonly auth = inject(AuthService);
  private readonly babel = inject(BabelClientService);

  adresseActuelle = signal<string>('');
  bibliothequeActuelle = signal<string>('');
  surligner = signal<string | null>(null);

  page = signal<PageLue | null>(null);
  chargement = signal(true);
  erreur = signal<string | null>(null);
  adresseCopiee = signal(false);

  bibliotheques = signal<BibliothequeReseau[]>([]);
  mesCollections = signal<ResumeMaCollection[]>([]);

  // Modales
  modalLienCourt = signal(false);
  lienCourtNiveau: 'page' | 'livre' = 'page';
  lienCourtPassage = '';
  lienGenere = signal<string | null>(null);
  enCreationLien = signal(false);

  modalMarquePage = signal(false);
  titreMarquePage = '';

  modalAjoutCollection = signal(false);
  collectionSelectionneeId = '';

  modalNouvelleAnnotation = signal(false);
  contenuAnnotation = '';
  annotationPublique = false;

  // F4 Surlignage
  segmentsTexte = computed<SegmentTexte[]>(() => {
    const p = this.page();
    if (!p) return [];
    return this.babel.localiser(p.texte, this.surligner());
  });

  // F6 Voisines
  voisinePrec = computed(() => {
    const adr = this.adresseActuelle();
    const infos = this.api.infos();
    if (!adr || !infos) return null;
    return this.babel.voisine(adr, -1, infos.constantes.dernier_hexagone);
  });

  voisineSuiv = computed(() => {
    const adr = this.adresseActuelle();
    const infos = this.api.infos();
    if (!adr || !infos) return null;
    return this.babel.voisine(adr, 1, infos.constantes.dernier_hexagone);
  });

  // Filtrage V18 : masquer localement les annotations signalées
  annotationsVisibles = computed<Annotation[]>(() => {
    const p = this.page();
    if (!p) return [];
    return p.annotations.filter(a => !this.babel.estSignaleLocalement(a.id));
  });

  ngOnInit(): void {
    // Charger la liste des bibliothèques pour le sélecteur
    this.api.listerBibliotheques().subscribe({
      next: (res) => this.bibliotheques.set(res.elements),
      error: () => {}
    });

    this.route.paramMap.subscribe(params => {
      const adr = params.get('adresse');
      if (adr) {
        this.adresseActuelle.set(adr);
        this.chargerPage();
      }
    });

    this.route.queryParamMap.subscribe(q => {
      this.surligner.set(q.get('surligner'));
      const bib = q.get('bibliotheque');
      if (bib) {
        this.bibliothequeActuelle.set(bib);
      } else {
        this.bibliothequeActuelle.set(this.api.infos()?.identifiant || 'locale');
      }
    });
  }

  chargerPage(): void {
    this.chargement.set(true);
    this.erreur.set(null);

    const bib = this.bibliothequeActuelle();
    const isLocale = !bib || bib === this.api.infos()?.identifiant;

    this.api.lirePage(this.adresseActuelle(), isLocale ? undefined : bib).subscribe({
      next: (res) => {
        this.page.set(res);
        this.chargement.set(false);
      },
      error: (err) => {
        this.chargement.set(false);
        this.erreur.set(this.api.extraireMessageErreur(err));
      }
    });
  }

  recharger(): void {
    this.chargerPage();
  }

  allerVoisine(nouvelleAdresse: string | null | undefined): void {
    if (!nouvelleAdresse) return;
    this.router.navigate(['/page', nouvelleAdresse], {
      queryParams: {
        bibliotheque: this.bibliothequeActuelle() || undefined,
        surligner: this.surligner() || undefined
      }
    });
  }

  changerBibliotheque(nouvelleBiblio: string): void {
    this.bibliothequeActuelle.set(nouvelleBiblio);
    this.router.navigate(['/page', this.adresseActuelle()], {
      queryParams: {
        bibliotheque: nouvelleBiblio,
        surligner: this.surligner() || undefined
      }
    });
    this.chargerPage();
  }

  copierAdresse(adresse: string): void {
    navigator.clipboard.writeText(adresse).then(() => {
      this.adresseCopiee.set(true);
      setTimeout(() => this.adresseCopiee.set(false), 2000);
    });
  }

  extraireVolume(adresse: string): string {
    const match = adresse.match(/-v(\d+):/);
    return match ? match[1] : '';
  }

  extrairePage(adresse: string): string {
    const match = adresse.match(/:(\d+)$/);
    return match ? match[1] : '';
  }

  // Votes
  voter(valeur: 1 | -1): void {
    this.api.voter(this.adresseActuelle(), valeur).subscribe({
      next: (etat) => {
        const p = this.page();
        if (p) {
          this.page.set({ ...p, score: etat.score, mon_vote: etat.mon_vote });
        }
      }
    });
  }

  annulerVote(): void {
    this.api.annulerVote(this.adresseActuelle()).subscribe({
      next: (etat) => {
        const p = this.page();
        if (p) {
          this.page.set({ ...p, score: etat.score, mon_vote: etat.mon_vote });
        }
      }
    });
  }

  // Marque-page
  ouvrirModalMarquePage(): void {
    this.titreMarquePage = '';
    this.modalMarquePage.set(true);
  }

  sauvegarderMarquePage(): void {
    this.api.creerMarquePage({
      bibliotheque: this.bibliothequeActuelle() || this.api.infos()?.identifiant || 'locale',
      adresse: this.adresseActuelle(),
      titre: this.titreMarquePage.trim() || undefined
    }).subscribe({
      next: (mp) => {
        this.modalMarquePage.set(false);
        const p = this.page();
        if (p) {
          this.page.set({
            ...p,
            marque_page: { id: mp.id, titre: mp.titre }
          });
        }
      }
    });
  }

  // Collections
  ouvrirModalAjoutCollection(): void {
    this.api.listerMesCollections().subscribe({
      next: (res) => {
        this.mesCollections.set(res.elements);
        if (res.elements.length > 0) {
          this.collectionSelectionneeId = res.elements[0].id;
        }
        this.modalAjoutCollection.set(true);
      }
    });
  }

  ajouterALaCollection(): void {
    if (!this.collectionSelectionneeId) return;

    this.api.ajouterPageCollection(this.collectionSelectionneeId, {
      bibliotheque: this.bibliothequeActuelle() || this.api.infos()?.identifiant || 'locale',
      adresse: this.adresseActuelle()
    }).subscribe({
      next: () => {
        this.modalAjoutCollection.set(false);
        alert('Page ajoutée à la collection avec succès !');
      }
    });
  }

  // Annotations
  sauvegarderAnnotation(): void {
    if (!this.contenuAnnotation.trim()) return;

    this.api.creerAnnotation({
      bibliotheque: this.bibliothequeActuelle() || this.api.infos()?.identifiant || 'locale',
      adresse: this.adresseActuelle(),
      contenu: this.contenuAnnotation.trim(),
      est_publique: this.annotationPublique
    }).subscribe({
      next: (ann) => {
        this.modalNouvelleAnnotation.set(false);
        this.contenuAnnotation = '';
        const p = this.page();
        if (p) {
          this.page.set({
            ...p,
            annotations: [ann, ...p.annotations]
          });
        }
      }
    });
  }

  supprimerAnnotation(id: string): void {
    if (!confirm('Supprimer cette annotation ?')) return;

    this.api.supprimerAnnotation(id).subscribe({
      next: () => {
        const p = this.page();
        if (p) {
          this.page.set({
            ...p,
            annotations: p.annotations.filter(a => a.id !== id)
          });
        }
      }
    });
  }

  signalerAnnotation(ann: Annotation): void {
    const motif = prompt('Motif du signalement :');
    if (!motif || !motif.trim()) return;

    this.api.creerSignalement({
      cible: {
        type: 'annotation',
        id: ann.id
      },
      motif: motif.trim()
    }).subscribe({
      next: () => {
        // Enregistrer dans le localStorage visiteur pour masquer localement V18
        this.babel.ajouterSignalementLocal(ann.id);
        const p = this.page();
        if (p) {
          this.page.set({ ...p });
        }
        alert('Contenu signalé. Il a été masqué de votre affichage.');
      }
    });
  }

  // Liens courts
  creerLienCourt(): void {
    this.enCreationLien.set(true);
    const p = this.page();
    if (!p) return;

    const cible = {
      type: 'adresse' as const,
      bibliotheque: this.bibliothequeActuelle() || this.api.infos()?.identifiant || 'locale',
      adresse: this.lienCourtNiveau === 'livre' ? p.adresse_livre : p.adresse,
      niveau: this.lienCourtNiveau
    };

    this.api.creerLienCourt({
      cible,
      passage: this.lienCourtNiveau === 'page' && this.lienCourtPassage.trim() ? this.lienCourtPassage.trim() : undefined
    }).subscribe({
      next: (lc) => {
        this.enCreationLien.set(false);
        const urlCourte = `${window.location.origin}/l/${lc.slug}`;
        this.lienGenere.set(urlCourte);
      },
      error: (err) => {
        this.enCreationLien.set(false);
        alert(this.api.extraireMessageErreur(err));
      }
    });
  }

  copierLien(lien: string): void {
    navigator.clipboard.writeText(lien).then(() => {
      alert('Lien copié dans le presse-papiers !');
    });
  }
}