<?php

declare(strict_types=1);

return [
    'page' => 'article',
    'label' => 'Modèle d’un article',
    'url' => '',
    'sections' => [
        'sommaire' => [
            'label' => 'Sommaire',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre du sommaire', 'max' => 40, 'default' => 'Dans cet article'],
                'nav_aria' => ['type' => 'text', 'label' => 'Nom du sommaire pour les lecteurs d’écran', 'max' => 40, 'default' => 'Sommaire'],
            ],
        ],
        'corps' => [
            'label' => 'Corps de l’article',
            'fields' => [
                'tableau_aria' => ['type' => 'text', 'label' => 'Nom d’un tableau pour les lecteurs d’écran', 'max' => 40, 'default' => 'Tableau'],
            ],
        ],
        'service' => [
            'label' => 'Encadré de service',
            'fields' => [
                'a_partir_de' => ['type' => 'text', 'label' => 'Texte avant le prix', 'max' => 30, 'default' => 'À partir de'],
                'suffixe_ht' => ['type' => 'text', 'label' => 'Texte après un prix ponctuel', 'max' => 20, 'default' => 'HT'],
                'suffixe_mois' => ['type' => 'text', 'label' => 'Texte après un prix mensuel', 'max' => 30, 'default' => 'HT par mois'],
                'bouton_devis' => ['type' => 'text', 'label' => 'Bouton principal', 'max' => 40, 'default' => 'Demander un devis'],
                'lien_service' => ['type' => 'text', 'label' => 'Lien secondaire', 'max' => 40, 'default' => 'Voir le service'],
            ],
        ],
        'partage' => [
            'label' => 'Partage',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 50, 'default' => 'Partager cet article'],
                'linkedin' => ['type' => 'text', 'label' => 'Bouton LinkedIn', 'max' => 30, 'default' => 'LinkedIn'],
                'facebook' => ['type' => 'text', 'label' => 'Bouton Facebook', 'max' => 30, 'default' => 'Facebook'],
                'x' => ['type' => 'text', 'label' => 'Bouton X', 'max' => 20, 'default' => 'X'],
                'whatsapp' => ['type' => 'text', 'label' => 'Bouton WhatsApp', 'max' => 30, 'default' => 'WhatsApp'],
                'email' => ['type' => 'text', 'label' => 'Bouton E-mail', 'max' => 30, 'default' => 'E-mail'],
                'copier' => ['type' => 'text', 'label' => 'Bouton Copier le lien', 'max' => 40, 'default' => 'Copier le lien'],
                'autres' => ['type' => 'text', 'label' => 'Bouton Autres options', 'max' => 40, 'default' => 'Autres options'],
                'copie_ok' => ['type' => 'text', 'label' => 'Message après copie', 'max' => 60, 'default' => 'Lien copié.'],
                'copie_erreur' => ['type' => 'text', 'label' => 'Message si copie impossible', 'max' => 80, 'default' => "Copie impossible ici. Adresse\u{00A0}:"],
            ],
        ],
        'pied' => [
            'label' => 'Date et auteur',
            'fields' => [
                'publie_le' => ['type' => 'text', 'label' => 'Texte avant la date', 'max' => 30, 'default' => 'Publié le'],
                'par' => ['type' => 'text', 'label' => 'Texte avant l’auteur', 'max' => 20, 'default' => 'par'],
                'equipe' => ['type' => 'text', 'label' => 'Auteur par défaut', 'max' => 60, 'default' => 'l’équipe Prime Vision Solutions'],
            ],
        ],
        'suite' => [
            'label' => 'À lire aussi',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 50, 'default' => 'À lire aussi'],
                'tous' => ['type' => 'text', 'label' => 'Lien vers tous les articles', 'max' => 40, 'default' => 'Tous les articles'],
            ],
        ],
        'carte_audit' => [
            'label' => 'Carte de fin (sujets Maintenance et Référencement)',
            'fields' => [
                'carte_lien' => ['type' => 'link', 'label' => 'Carte : titre et lien', 'max' => 80, 'default' => ['label' => "Et votre site, où en est-il\u{00A0}?", 'url' => '/audit-gratuit']],
                'carte_texte' => ['type' => 'text', 'label' => 'Carte : texte', 'max' => 90, 'default' => 'Un audit gratuit, un résultat tout de suite.'],
                'liens_label' => ['type' => 'text', 'label' => 'Liens : libellé', 'max' => 40, 'default' => 'Pour aller plus loin'],
                'lien_1' => ['type' => 'link', 'label' => 'Lien 1', 'max' => 40, 'default' => ['label' => 'Tous les tarifs', 'url' => '/tarifs']],
                'lien_2' => ['type' => 'link', 'label' => 'Lien 2', 'max' => 40, 'default' => ['label' => 'Nos réalisations', 'url' => '/realisations']],
                'lien_3' => ['type' => 'link', 'label' => 'Lien 3', 'max' => 40, 'default' => ['label' => 'Estimer mon budget', 'url' => '/simulateur']],
            ],
        ],
        'carte_simulateur' => [
            'label' => 'Carte de fin (autres sujets)',
            'fields' => [
                'carte_lien' => ['type' => 'link', 'label' => 'Carte : titre et lien', 'max' => 80, 'default' => ['label' => "Et pour votre projet\u{00A0}?", 'url' => '/simulateur']],
                'carte_texte' => ['type' => 'text', 'label' => 'Carte : texte', 'max' => 90, 'default' => 'Estimez votre budget en quelques questions.'],
                'liens_label' => ['type' => 'text', 'label' => 'Liens : libellé', 'max' => 40, 'default' => 'Pour aller plus loin'],
                'lien_1' => ['type' => 'link', 'label' => 'Lien 1', 'max' => 40, 'default' => ['label' => 'Tous les tarifs', 'url' => '/tarifs']],
                'lien_2' => ['type' => 'link', 'label' => 'Lien 2', 'max' => 40, 'default' => ['label' => 'Nos réalisations', 'url' => '/realisations']],
                'lien_3' => ['type' => 'link', 'label' => 'Lien 3', 'max' => 40, 'default' => ['label' => 'Tester mon site', 'url' => '/audit-gratuit']],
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
