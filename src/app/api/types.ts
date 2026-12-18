import { components } from './schema';

export type Schemas = components['schemas'];
export type Infos = Schemas['Infos'];
export type PageLue = Schemas['PageLue'];
export type Page = Schemas['Page'];
export type Utilisateur = Schemas['Utilisateur'];
export type Session = Schemas['Session'];
export type DemandeInscription = Schemas['DemandeInscription'];
export type DemandeConnexion = Schemas['DemandeConnexion'];
export type ModificationProfil = Schemas['ModificationProfil'];
export type DemandeRecherche = Schemas['DemandeRecherche'];
export type ResultatRecherche = Schemas['ResultatRecherche'];
export type DemandeRechercheReseau = Schemas['DemandeRechercheReseau'];
export type RechercheReseauLancee = Schemas['RechercheReseauLancee'];
export type EtatRechercheReseau = Schemas['EtatRechercheReseau'];
export type ResultatPair = Schemas['ResultatPair'];
export type BibliothequeReseau = Schemas['BibliothequeReseau'];
export type Collection = Schemas['Collection'];
export type ResumeCollection = Schemas['ResumeCollection'];
export type ResumeMaCollection = Schemas['ResumeMaCollection'];
export type MaCollection = Schemas['MaCollection'];
export type DemandeCollection = Schemas['DemandeCollection'];
export type ModificationCollection = Schemas['ModificationCollection'];
export type DemandeAjoutPage = Schemas['DemandeAjoutPage'];
export type DemandeOrdrePages = Schemas['DemandeOrdrePages'];
export type MarquePage = Schemas['MarquePage'];
export type DemandeMarquePage = Schemas['DemandeMarquePage'];
export type ModificationMarquePage = Schemas['ModificationMarquePage'];
export type Annotation = Schemas['Annotation'];
export type DemandeAnnotation = Schemas['DemandeAnnotation'];
export type ModificationAnnotation = Schemas['ModificationAnnotation'];
export type Signalement = Schemas['Signalement'];
export type DemandeSignalement = Schemas['DemandeSignalement'];
export type RechercheEnregistree = Schemas['RechercheEnregistree'];
export type PagePopulaire = Schemas['PagePopulaire'];
export type LienCourt = Schemas['LienCourt'];
export type LienCourtOuvert = Schemas['LienCourtOuvert'];
export type DemandeLienCourt = Schemas['DemandeLienCourt'];
export type ReponseErreur = Schemas['ReponseErreur'];
export type Erreur = Schemas['Erreur'];
export type ResultatImport = Schemas['ResultatImport'];
export type EtatImport = Schemas['EtatImport'];
export type ExportCompte = Schemas['ExportCompte'];
export type EtatVote = Schemas['EtatVote'];

export interface ListeReponse<T> {
  lot: number;
  taille: number;
  total: number;
  elements: T[];
}

export interface ListePagesPopulaires {
  elements: PagePopulaire[];
}

export interface ListeBibliotheques {
  elements: BibliothequeReseau[];
}

