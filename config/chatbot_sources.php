<?php

declare(strict_types=1);

// Sections des pages que le chatbot lit. Les démonstrations, exemples et libellés de formulaires en sont absents :
// un exemple ne doit jamais passer pour un client ou un prix de l'agence.
// Une section qui mêle vrais textes et démonstration liste les seuls champs lus (jokers acceptés).
return [
    'accueil' => ['services', 'parcours', 'agence', 'methode', 'questions'],
    'agence' => [
        'ouverture' => ['titre', 'introduction'],
        'metiers' => ['titre', 'introduction', '*_phrase'],
        'engagements' => ['titre', 'clients_*', 'avis_titre', 'avis_texte', 'cles_*'],
        'adresse',
    ],
    'services' => [
        'ouverture',
        'besoins',
        'groupe_visible' => ['web_texte', 'web_point_*', 'shop_texte', 'shop_point_*', 'ux_texte', 'ux_point_*', 'titre', 'introduction'],
        'groupe_efficacite' => ['titre', 'introduction', 'app_texte', 'app_point_*', 'mobile_texte', 'mobile_point_*', 'ai_texte', 'ai_point_*'],
        'groupe_duree' => ['titre', 'introduction', 'data_texte', 'data_point_*', 'maint_texte', 'maint_point_*'],
        'progression',
        'questions',
    ],
    'service-web' => [
        'ouverture' => ['titre', 'introduction'],
        'compris' => ['titre', 'introduction', 'tuile_*'],
        'refonte' => ['titre_ligne_*', 'introduction', 'point_*'],
        'tarifs',
        'questions',
    ],
    'service-shop' => ['prete', 'demarche', 'tarifs', 'suivi', 'questions'],
    'service-app' => ['outils', 'compris', 'approche', 'tarifs', 'questions'],
    'service-mobile' => ['besoin', 'compris', 'demarche' => ['titre', 'etape_*'], 'tarifs', 'questions'],
    'service-ux' => ['compris', 'tarifs', 'questions'],
    'service-ai' => ['ouverture' => ['titre', 'introduction'], 'compris', 'tarifs', 'questions'],
    'service-data' => ['compris', 'tarifs', 'questions'],
    'service-maint' => ['compris', 'tarifs', 'questions'],
    'tarifs' => ['services', 'facteurs', 'compris', 'questions'],
    'audit' => ['paliers', 'faq'],
    'contact' => ['suite', 'questions'],
    'simulateur' => ['methode', 'faq'],
    'simulateur-mobile' => ['comparaison', 'prototype', 'faq'],
    'configurateur' => ['methode', 'faq'],
    'realisations' => ['prototypes', 'questions'],
    'carrieres' => ['avantages', 'etapes'],
    'mentions-legales' => ['editeur', 'hebergeur', 'propriete', 'responsabilite'],
    'confidentialite' => [
        'responsable', 'donnees', 'usages', 'newsletter', 'destinataires', 'durees',
        'cookies', 'robots', 'assistant', 'transferts', 'securite', 'droits', 'evolution',
    ],
];
