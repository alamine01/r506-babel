<?php

return [
    'identifiant' => env('BABEL_IDENTIFIANT', 'mabibliotheque'),
    'nom' => env('BABEL_NOM', 'Ma Bibliothèque de Babel'),
    'description' => env('BABEL_DESCRIPTION', 'Bibliothèque de Babel - BUT MMI Béziers'),
    'application_web' => env('BABEL_APPLICATION_WEB', 'http://localhost:4200'),
    'network_token' => env('BABEL_NETWORK_TOKEN', 'jeton_reseau_fourni_par_la_plateforme'),
    'inscriptions_ouvertes' => filter_var(env('BABEL_INSCRIPTIONS_OUVERTES', true), FILTER_VALIDATE_BOOLEAN),
    'duree_lien_visiteur_jours' => (int) env('BABEL_DUREE_LIEN_VISITEUR_JOURS', 1),
    'contrat' => '1.1.0',
];
