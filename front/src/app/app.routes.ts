import { Routes } from '@angular/router';
import { authGuard } from './core/auth.guard';
import { RechercheComponent } from './features/recherche/recherche.component';
import { LecteurPageComponent } from './features/lecteur/lecteur-page.component';
import { LienCourtRedirectComponent } from './features/lien-court/lien-court-redirect.component';
import { BibliothequesComponent } from './features/bibliotheques/bibliotheques.component';
import { BibliothequeDetailComponent } from './features/bibliotheques/bibliotheque-detail.component';
import { ConnexionComponent } from './features/auth/connexion.component';
import { InscriptionComponent } from './features/auth/inscription.component';
import { MonCompteComponent } from './features/compte/mon-compte.component';
import { MesMarquePagesComponent } from './features/compte/marque-pages.component';
import { MesCollectionsComponent } from './features/compte/collections.component';
import { CollectionDetailComponent } from './features/compte/collection-detail.component';
import { AProposComponent } from './features/a-propos/a-propos.component';

export const routes: Routes = [
  { path: '', component: RechercheComponent },
  { path: 'recherche', component: RechercheComponent },
  { path: 'page/:adresse', component: LecteurPageComponent },
  { path: 'l/:slug', component: LienCourtRedirectComponent },
  { path: 'bibliotheques', component: BibliothequesComponent },
  { path: 'bibliotheques/:identifiant', component: BibliothequeDetailComponent },
  { path: 'connexion', component: ConnexionComponent },
  { path: 'inscription', component: InscriptionComponent },
  { path: 'a-propos', component: AProposComponent },
  { path: 'moi', component: MonCompteComponent, canActivate: [authGuard] },
  { path: 'marque-pages', component: MesMarquePagesComponent, canActivate: [authGuard] },
  { path: 'collections', component: MesCollectionsComponent, canActivate: [authGuard] },
  { path: 'collections/:id', component: CollectionDetailComponent, canActivate: [authGuard] },
  { path: '**', redirectTo: '' }
];
