<?php

declare(strict_types=1);

return [
    'page' => 'blog',
    'label' => 'Blog',
    'url' => '/blog',
    'sections' => [
        'referencement' => [
            'label' => 'Référencement Google',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre Google', 'max' => 90, 'default' => 'Blog web, e-commerce et IA pour TPE et PME'],
                'description' => ['type' => 'textarea', 'label' => 'Description Google', 'max' => 220, 'default' => 'Blog web, e-commerce et IA pour TPE et PME : des articles courts et sans jargon pour choisir, chiffrer et suivre votre projet. Devis gratuit.'],
            ],
        ],
        'ouverture' => [
            'label' => 'Ouverture',
            'fields' => [
                'fil_accueil' => ['type' => 'text', 'label' => 'Fil d’Ariane : accueil', 'max' => 30, 'default' => 'Accueil'],
                'fil_courant' => ['type' => 'text', 'label' => 'Fil d’Ariane : page courante', 'max' => 30, 'default' => 'Blog'],
                'titre' => ['type' => 'text', 'label' => 'Titre principal', 'max' => 90, 'default' => 'À lire avant de se lancer'],
                'introduction' => ['type' => 'textarea', 'label' => 'Introduction', 'max' => 220, 'default' => 'Des articles courts et sans jargon, pour choisir, chiffrer et suivre votre projet web.'],
            ],
        ],
        'dernier' => [
            'label' => 'Dernier article',
            'fields' => [
                'etiquette' => ['type' => 'text', 'label' => 'Étiquette au-dessus du titre', 'max' => 40, 'default' => 'Dernier article'],
                'lire' => ['type' => 'text', 'label' => 'Bouton de lecture', 'max' => 40, 'default' => 'Lire l’article'],
            ],
        ],
        'sujets' => [
            'label' => 'Sujets des articles',
            'fields' => [
                'web' => ['type' => 'text', 'label' => 'Sujet : Site web', 'max' => 40, 'default' => 'Site web'],
                'shop' => ['type' => 'text', 'label' => 'Sujet : Boutique en ligne', 'max' => 40, 'default' => 'Boutique en ligne'],
                'app' => ['type' => 'text', 'label' => 'Sujet : Application sur mesure', 'max' => 40, 'default' => 'Application sur mesure'],
                'mobile' => ['type' => 'text', 'label' => 'Sujet : Application mobile', 'max' => 40, 'default' => 'Application mobile'],
                'ai' => ['type' => 'text', 'label' => 'Sujet : Assistant IA', 'max' => 40, 'default' => 'Assistant IA'],
                'data' => ['type' => 'text', 'label' => 'Sujet : Données', 'max' => 40, 'default' => 'Données'],
                'ux' => ['type' => 'text', 'label' => 'Sujet : Design UI/UX', 'max' => 40, 'default' => 'Design UI/UX'],
                'maint' => ['type' => 'text', 'label' => 'Sujet : Maintenance', 'max' => 40, 'default' => 'Maintenance'],
                'seo' => ['type' => 'text', 'label' => 'Sujet : Référencement', 'max' => 40, 'default' => 'Référencement'],
            ],
        ],
        'filtres' => [
            'label' => 'Recherche, filtres et compteur',
            'fields' => [
                'recherche_label' => ['type' => 'text', 'label' => 'Recherche : libellé', 'max' => 40, 'default' => 'Rechercher'],
                'recherche_exemple' => ['type' => 'text', 'label' => 'Recherche : exemple', 'max' => 60, 'default' => 'Prix, référencement, chatbot'],
                'sujet_label' => ['type' => 'text', 'label' => 'Sujet : libellé', 'max' => 40, 'default' => 'Sujet'],
                'sujet_tous' => ['type' => 'text', 'label' => 'Sujet : premier choix', 'max' => 30, 'default' => 'Tous'],
                'tri_label' => ['type' => 'text', 'label' => 'Tri : libellé', 'max' => 40, 'default' => 'Trier par'],
                'tri_recents' => ['type' => 'text', 'label' => 'Tri : plus récents', 'max' => 40, 'default' => 'Plus récents'],
                'tri_anciens' => ['type' => 'text', 'label' => 'Tri : plus anciens', 'max' => 40, 'default' => 'Plus anciens'],
                'tri_alphabetique' => ['type' => 'text', 'label' => 'Tri : alphabétique', 'max' => 40, 'default' => 'Ordre alphabétique'],
                'compteur_un' => ['type' => 'text', 'label' => 'Compteur : un article', 'max' => 30, 'default' => 'article'],
                'compteur_plusieurs' => ['type' => 'text', 'label' => 'Compteur : plusieurs articles', 'max' => 30, 'default' => 'articles'],
                'tout_afficher' => ['type' => 'text', 'label' => 'Bouton : tout afficher', 'max' => 40, 'default' => 'Tout afficher'],
                'vide_titre' => ['type' => 'text', 'label' => 'Aucun résultat : titre', 'max' => 80, 'default' => 'Aucun article ne correspond.'],
                'vide_texte' => ['type' => 'textarea', 'label' => 'Aucun résultat : texte', 'max' => 160, 'default' => 'Essayez un autre mot, ou posez-nous directement la question.'],
                'vide_bouton' => ['type' => 'text', 'label' => 'Aucun résultat : bouton', 'max' => 40, 'default' => 'Nous écrire'],
            ],
        ],
        'cartes' => [
            'label' => 'Cartes et bouton « Voir les autres »',
            'fields' => [
                'duree_unite' => ['type' => 'text', 'label' => 'Unité de durée de lecture', 'max' => 20, 'default' => 'min'],
                'voir_un' => ['type' => 'text', 'label' => 'Bouton : un autre article', 'max' => 60, 'default' => 'Voir l’autre article'],
                'voir_plusieurs' => ['type' => 'text', 'label' => 'Bouton : plusieurs autres articles ({n} remplacé)', 'max' => 80, 'default' => 'Voir les {n} autres articles'],
                'nombre_2' => ['type' => 'text', 'label' => 'Nombre en lettres : 2', 'max' => 20, 'default' => 'deux'],
                'nombre_3' => ['type' => 'text', 'label' => 'Nombre en lettres : 3', 'max' => 20, 'default' => 'trois'],
                'nombre_4' => ['type' => 'text', 'label' => 'Nombre en lettres : 4', 'max' => 20, 'default' => 'quatre'],
                'nombre_5' => ['type' => 'text', 'label' => 'Nombre en lettres : 5', 'max' => 20, 'default' => 'cinq'],
                'nombre_6' => ['type' => 'text', 'label' => 'Nombre en lettres : 6', 'max' => 20, 'default' => 'six'],
                'nombre_7' => ['type' => 'text', 'label' => 'Nombre en lettres : 7', 'max' => 20, 'default' => 'sept'],
                'nombre_8' => ['type' => 'text', 'label' => 'Nombre en lettres : 8', 'max' => 20, 'default' => 'huit'],
                'nombre_9' => ['type' => 'text', 'label' => 'Nombre en lettres : 9', 'max' => 20, 'default' => 'neuf'],
            ],
        ],
        'suite' => [
            'label' => 'Et votre site',
            'fields' => [
                'carte_lien' => ['type' => 'link', 'label' => 'Carte : titre et lien', 'max' => 80, 'default' => ['label' => "Et votre site, où en est-il\u{00A0}?", 'url' => '/audit-gratuit']],
                'carte_texte' => ['type' => 'text', 'label' => 'Carte : texte', 'max' => 90, 'default' => 'Un audit gratuit, un résultat tout de suite.'],
                'liens_label' => ['type' => 'text', 'label' => 'Liens : libellé', 'max' => 40, 'default' => 'Pour aller plus loin'],
                'lien_1' => ['type' => 'link', 'label' => 'Lien 1', 'max' => 40, 'default' => ['label' => 'Tous les tarifs', 'url' => '/tarifs']],
                'lien_2' => ['type' => 'link', 'label' => 'Lien 2', 'max' => 40, 'default' => ['label' => 'Nos réalisations', 'url' => '/realisations']],
                'lien_3' => ['type' => 'link', 'label' => 'Lien 3', 'max' => 40, 'default' => ['label' => 'Estimer mon budget', 'url' => '/simulateur']],
            ],
        ],
        'contact' => [
            'label' => 'Bloc de demande',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 60, 'default' => "Parlons de\u{00A0}votre projet."],
                'introduction' => ['type' => 'textarea', 'label' => 'Introduction', 'max' => 220, 'default' => "Une question après votre lecture\u{00A0}? Écrivez-nous, même si votre projet n’est pas encore clair."],
            ],
        ],
    ],
];
