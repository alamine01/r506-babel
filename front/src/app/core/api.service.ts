import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { inject, Injectable, signal } from '@angular/core';
import { firstValueFrom, Observable } from 'rxjs';
import {
  Annotation,
  BibliothequeReseau,
  DemandeAjoutPage,
  DemandeAnnotation,
  DemandeCollection,
  DemandeLienCourt,
  DemandeMarquePage,
  DemandeOrdrePages,
  DemandeRecherche,
  DemandeRechercheReseau,
  DemandeSignalement,
  EtatRechercheReseau,
  EtatVote,
  ExportCompte,
  Infos,
  LienCourt,
  LienCourtOuvert,
  ListeBibliotheques,
  ListePagesPopulaires,
  ListeReponse,
  MaCollection,
  MarquePage,
  ModificationAnnotation,
  ModificationCollection,
  ModificationMarquePage,
  PageLue,
  PagePopulaire,
  RechercheEnregistree,
  RechercheReseauLancee,
  ReponseErreur,
  ResultatImport,
  ResultatRecherche,
  ResumeCollection,
  ResumeMaCollection,
  Signalement
} from '../api/types';

@Injectable({
  providedIn: 'root'
})
export class ApiService {
  private readonly http = inject(HttpClient);
  public readonly baseUrl = 'http://127.0.0.1:8000/api/v1';

  public readonly infos = signal<Infos | null>(null);

  /**
   * Charger les informations de la bibliothèque au démarrage.
   */
  async chargerInfos(): Promise<Infos> {
    try {
      const data = await firstValueFrom(this.http.get<Infos>(`${this.baseUrl}/app/infos`));
      this.infos.set(data);
      return data;
    } catch (e) {
      console.error('Erreur chargement infos:', e);
      throw e;
    }
  }

  // ==========================================
  // Pages & Lecture
  // ==========================================

  lirePage(adresse: string, bibliotheque?: string): Observable<PageLue> {
    const params: Record<string, string> = {};
    if (bibliotheque) {
      params['bibliotheque'] = bibliotheque;
    }
    return this.http.get<PageLue>(`${this.baseUrl}/app/pages/${adresse}`, { params });
  }

  hasard(): Observable<PageLue> {
    return this.http.get<PageLue>(`${this.baseUrl}/app/hasard`);
  }

  voter(adresse: string, valeur: 1 | -1): Observable<EtatVote> {
    return this.http.put<EtatVote>(`${this.baseUrl}/app/pages/${adresse}/vote`, { valeur });
  }

  annulerVote(adresse: string): Observable<EtatVote> {
    return this.http.delete<EtatVote>(`${this.baseUrl}/app/pages/${adresse}/vote`);
  }

  // ==========================================
  // Recherche
  // ==========================================

  chercher(texte: string, mode: 'exact' | 'bruit'): Observable<ResultatRecherche> {
    const payload: DemandeRecherche = { texte, mode };
    return this.http.post<ResultatRecherche>(`${this.baseUrl}/app/recherches`, payload);
  }

  lancerRechercheReseau(demande: DemandeRechercheReseau): Observable<RechercheReseauLancee> {
    return this.http.post<RechercheReseauLancee>(`${this.baseUrl}/app/recherches-reseau`, demande);
  }

  etatRechercheReseau(identifiant: string): Observable<EtatRechercheReseau> {
    return this.http.get<EtatRechercheReseau>(`${this.baseUrl}/app/recherches-reseau/${identifiant}`);
  }

  // ==========================================
  // Bibliothèques du réseau
  // ==========================================

  listerBibliotheques(): Observable<ListeBibliotheques> {
    return this.http.get<ListeBibliotheques>(`${this.baseUrl}/app/bibliotheques`);
  }

  collectionsBibliotheque(identifiant: string, lot = 1, taille = 20): Observable<ListeReponse<ResumeCollection>> {
    return this.http.get<ListeReponse<ResumeCollection>>(
      `${this.baseUrl}/app/bibliotheques/${identifiant}/collections`,
      { params: { lot: lot.toString(), taille: taille.toString() } }
    );
  }

  afficherCollectionBibliotheque(identifiant: string, id: string): Observable<ResumeCollection> {
    return this.http.get<ResumeCollection>(`${this.baseUrl}/app/bibliotheques/${identifiant}/collections/${id}`);
  }

  pagesPopulairesBibliotheque(identifiant: string, taille = 20): Observable<ListePagesPopulaires> {
    return this.http.get<ListePagesPopulaires>(
      `${this.baseUrl}/app/bibliotheques/${identifiant}/pages-populaires`,
      { params: { taille: taille.toString() } }
    );
  }

  // ==========================================
  // Liens courts
  // ==========================================

  creerLienCourt(demande: DemandeLienCourt): Observable<LienCourt> {
    return this.http.post<LienCourt>(`${this.baseUrl}/app/liens-courts`, demande);
  }

  ouvrirLienCourt(slug: string): Observable<LienCourtOuvert> {
    return this.http.get<LienCourtOuvert>(`${this.baseUrl}/app/liens-courts/${slug}`);
  }

  listerMesLiensCourts(lot = 1, taille = 20): Observable<ListeReponse<LienCourt>> {
    return this.http.get<ListeReponse<LienCourt>>(`${this.baseUrl}/app/moi/liens-courts`, {
      params: { lot: lot.toString(), taille: taille.toString() }
    });
  }

  supprimerMonLienCourt(slug: string): Observable<void> {
    return this.http.delete<void>(`${this.baseUrl}/app/moi/liens-courts/${slug}`);
  }

  // ==========================================
  // Marque-pages
  // ==========================================

  listerMesMarquePages(lot = 1, taille = 20): Observable<ListeReponse<MarquePage>> {
    return this.http.get<ListeReponse<MarquePage>>(`${this.baseUrl}/app/moi/marque-pages`, {
      params: { lot: lot.toString(), taille: taille.toString() }
    });
  }

  creerMarquePage(demande: DemandeMarquePage): Observable<MarquePage> {
    return this.http.post<MarquePage>(`${this.baseUrl}/app/moi/marque-pages`, demande);
  }

  modifierMarquePage(id: string, demande: ModificationMarquePage): Observable<MarquePage> {
    return this.http.patch<MarquePage>(`${this.baseUrl}/app/moi/marque-pages/${id}`, demande);
  }

  supprimerMarquePage(id: string): Observable<void> {
    return this.http.delete<void>(`${this.baseUrl}/app/moi/marque-pages/${id}`);
  }

  // ==========================================
  // Collections
  // ==========================================

  listerMesCollections(lot = 1, taille = 20): Observable<ListeReponse<ResumeMaCollection>> {
    return this.http.get<ListeReponse<ResumeMaCollection>>(`${this.baseUrl}/app/moi/collections`, {
      params: { lot: lot.toString(), taille: taille.toString() }
    });
  }

  creerCollection(demande: DemandeCollection): Observable<ResumeMaCollection> {
    return this.http.post<ResumeMaCollection>(`${this.baseUrl}/app/moi/collections`, demande);
  }

  afficherMaCollection(id: string): Observable<MaCollection> {
    return this.http.get<MaCollection>(`${this.baseUrl}/app/moi/collections/${id}`);
  }

  modifierMaCollection(id: string, demande: ModificationCollection): Observable<ResumeMaCollection> {
    return this.http.patch<ResumeMaCollection>(`${this.baseUrl}/app/moi/collections/${id}`, demande);
  }

  supprimerMaCollection(id: string): Observable<void> {
    return this.http.delete<void>(`${this.baseUrl}/app/moi/collections/${id}`);
  }

  ajouterPageCollection(id: string, demande: DemandeAjoutPage): Observable<MaCollection> {
    return this.http.post<MaCollection>(`${this.baseUrl}/app/moi/collections/${id}/pages`, demande);
  }

  ordonnerPagesCollection(id: string, demande: DemandeOrdrePages): Observable<MaCollection> {
    return this.http.put<MaCollection>(`${this.baseUrl}/app/moi/collections/${id}/pages`, demande);
  }

  retirerPageCollection(id: string, position: number): Observable<MaCollection> {
    return this.http.delete<MaCollection>(`${this.baseUrl}/app/moi/collections/${id}/pages/${position}`);
  }

  // ==========================================
  // Annotations
  // ==========================================

  listerMesAnnotations(lot = 1, taille = 20): Observable<ListeReponse<Annotation>> {
    return this.http.get<ListeReponse<Annotation>>(`${this.baseUrl}/app/moi/annotations`, {
      params: { lot: lot.toString(), taille: taille.toString() }
    });
  }

  creerAnnotation(demande: DemandeAnnotation): Observable<Annotation> {
    return this.http.post<Annotation>(`${this.baseUrl}/app/moi/annotations`, demande);
  }

  modifierAnnotation(id: string, demande: ModificationAnnotation): Observable<Annotation> {
    return this.http.patch<Annotation>(`${this.baseUrl}/app/moi/annotations/${id}`, demande);
  }

  supprimerAnnotation(id: string): Observable<void> {
    return this.http.delete<void>(`${this.baseUrl}/app/moi/annotations/${id}`);
  }

  // ==========================================
  // Signalements
  // ==========================================

  creerSignalement(demande: DemandeSignalement): Observable<Signalement> {
    return this.http.post<Signalement>(`${this.baseUrl}/app/signalements`, demande);
  }

  listerMesSignalements(lot = 1, taille = 20): Observable<ListeReponse<Signalement>> {
    return this.http.get<ListeReponse<Signalement>>(`${this.baseUrl}/app/moi/signalements`, {
      params: { lot: lot.toString(), taille: taille.toString() }
    });
  }

  // ==========================================
  // Recherches & Votes
  // ==========================================

  listerMesRecherches(lot = 1, taille = 20): Observable<ListeReponse<RechercheEnregistree>> {
    return this.http.get<ListeReponse<RechercheEnregistree>>(`${this.baseUrl}/app/moi/recherches`, {
      params: { lot: lot.toString(), taille: taille.toString() }
    });
  }

  supprimerMaRecherche(id: string): Observable<void> {
    return this.http.delete<void>(`${this.baseUrl}/app/moi/recherches/${id}`);
  }

  listerMesVotes(lot = 1, taille = 20): Observable<ListeReponse<{ bibliotheque: string; adresse: string; valeur: number; cree_le: string }>> {
    return this.http.get<ListeReponse<{ bibliotheque: string; adresse: string; valeur: number; cree_le: string }>>(`${this.baseUrl}/app/moi/votes`, {
      params: { lot: lot.toString(), taille: taille.toString() }
    });
  }

  // ==========================================
  // Export & Import
  // ==========================================

  exporterCompte(): Observable<Blob> {
    return this.http.get(`${this.baseUrl}/app/moi/export`, { responseType: 'blob' });
  }

  importerCompte(donnees: ExportCompte): Observable<ResultatImport> {
    return this.http.post<ResultatImport>(`${this.baseUrl}/app/moi/import`, donnees);
  }

  // ==========================================
  // Utilitaire d'erreur
  // ==========================================

  extraireMessageErreur(err: unknown): string {
    if (err instanceof HttpErrorResponse && err.error) {
      const data = err.error as ReponseErreur;
      if (Array.isArray(data.erreurs) && data.erreurs.length > 0) {
        return data.erreurs.map(e => e.message).join(' | ');
      }
      if (typeof err.error === 'string') {
        return err.error;
      }
    }
    if (err instanceof Error) {
      return err.message;
    }
    return 'Une erreur inattendue est survenue.';
  }
}

