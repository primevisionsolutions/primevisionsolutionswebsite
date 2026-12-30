<?php

declare(strict_types=1);

return [
    'page' => 'commun',
    'label' => 'Commun au site',
    'url' => '',
    'sections' => [
        'entete' => [
            'label' => 'En-tête et navigation',
            'fields' => [
                'logo_aria' => ['type' => 'text', 'label' => 'Libellé accessible du logo', 'max' => 80, 'default' => 'Prime Vision Solutions, accueil'],
                'menu_aria' => ['type' => 'text', 'label' => 'Nom de la navigation principale', 'max' => 60, 'default' => 'Principal'],
                'menu_services' => ['type' => 'text', 'label' => 'Onglet Services', 'max' => 40, 'default' => 'Services'],
                'menu_realisations' => ['type' => 'text', 'label' => 'Onglet Réalisations', 'max' => 40, 'default' => 'Réalisations'],
                'menu_tarifs' => ['type' => 'text', 'label' => 'Onglet Tarifs', 'max' => 40, 'default' => 'Tarifs'],
                'menu_essayer' => ['type' => 'text', 'label' => 'Onglet Essayer', 'max' => 40, 'default' => 'Essayer'],
                'menu_agence' => ['type' => 'text', 'label' => 'Onglet L’agence', 'max' => 40, 'default' => 'L’agence'],
                'cta_devis' => ['type' => 'text', 'label' => 'Bouton principal', 'max' => 40, 'default' => 'Demander un devis'],
                'pause_label' => ['type' => 'text', 'label' => 'Bouton mettre en pause', 'max' => 40, 'default' => 'Mettre en pause'],
                'resume_label' => ['type' => 'text', 'label' => 'Bouton relancer', 'max' => 40, 'default' => 'Relancer'],
            ],
        ],
        'menus_services' => [
            'label' => 'Sous-menu Services',
            'fields' => [
                'col_1_titre' => ['type' => 'text', 'label' => 'Titre colonne 1', 'max' => 60, 'default' => 'Être visible'],
                'col_1_liens' => [
                    'type' => 'list',
                    'label' => 'Liens colonne 1',
                    'of' => [
                        'label' => ['type' => 'text', 'label' => 'Libellé', 'max' => 80],
                        'url' => ['type' => 'text', 'label' => 'Adresse', 'max' => 160],
                    ],
                    'default' => [
                        ['label' => 'Création de site web', 'url' => '/creation-site-web'],
                        ['label' => 'Boutique en ligne', 'url' => '/creation-boutique-en-ligne'],
                        ['label' => 'Design UI et UX', 'url' => '/design-ui-ux'],
                    ],
                ],
                'col_2_titre' => ['type' => 'text', 'label' => 'Titre colonne 2', 'max' => 60, 'default' => 'Mieux travailler'],
                'col_2_liens' => [
                    'type' => 'list',
                    'label' => 'Liens colonne 2',
                    'of' => [
                        'label' => ['type' => 'text', 'label' => 'Libellé', 'max' => 80],
                        'url' => ['type' => 'text', 'label' => 'Adresse', 'max' => 160],
                    ],
                    'default' => [
                        ['label' => 'Application sur mesure', 'url' => '/application-sur-mesure'],
                        ['label' => 'Application iOS et Android', 'url' => '/developpement-application-mobile-ios-android'],
                        ['label' => 'Chatbot IA et automatisation', 'url' => '/chatbot-ia-et-automatisation'],
                    ],
                ],
                'col_3_titre' => ['type' => 'text', 'label' => 'Titre colonne 3', 'max' => 60, 'default' => 'Garder le cap'],
                'col_3_liens' => [
                    'type' => 'list',
                    'label' => 'Liens colonne 3',
                    'of' => [
                        'label' => ['type' => 'text', 'label' => 'Libellé', 'max' => 80],
                        'url' => ['type' => 'text', 'label' => 'Adresse', 'max' => 160],
                    ],
                    'default' => [
                        ['label' => 'Analyse de données', 'url' => '/analyse-ingenierie-donnees-data-science'],
                        ['label' => 'Maintenance', 'url' => '/maintenance-site-web'],
                        ['label' => 'Tous les services', 'url' => '/services'],
                    ],
                ],
            ],
        ],
        'menus_essayer' => [
            'label' => 'Sous-menu Essayer',
            'fields' => [
                'col_1_titre' => ['type' => 'text', 'label' => 'Titre colonne 1', 'max' => 60, 'default' => 'Avant de commencer'],
                'col_1_liens' => [
                    'type' => 'list',
                    'label' => 'Liens colonne 1',
                    'of' => [
                        'label' => ['type' => 'text', 'label' => 'Libellé', 'max' => 80],
                        'url' => ['type' => 'text', 'label' => 'Adresse', 'max' => 160],
                    ],
                    'default' => [
                        ['label' => 'Audit gratuit de votre site', 'url' => '/audit-gratuit'],
                        ['label' => 'Simulateur de budget', 'url' => '/simulateur'],
                    ],
                ],
                'col_2_titre' => ['type' => 'text', 'label' => 'Titre colonne 2', 'max' => 60, 'default' => 'Se projeter'],
                'col_2_liens' => [
                    'type' => 'list',
                    'label' => 'Liens colonne 2',
                    'of' => [
                        'label' => ['type' => 'text', 'label' => 'Libellé', 'max' => 80],
                        'url' => ['type' => 'text', 'label' => 'Adresse', 'max' => 160],
                    ],
                    'default' => [
                        ['label' => 'Configurateur de style', 'url' => '/configurateur-style'],
                        ['label' => 'Simulateur d’application mobile', 'url' => '/simulateur-mobile'],
                    ],
                ],
                'col_3_titre' => ['type' => 'text', 'label' => 'Titre colonne 3', 'max' => 60, 'default' => 'Voir en direct'],
                'col_3_liens' => [
                    'type' => 'list',
                    'label' => 'Liens colonne 3',
                    'of' => [
                        'label' => ['type' => 'text', 'label' => 'Libellé', 'max' => 80],
                        'url' => ['type' => 'text', 'label' => 'Adresse', 'max' => 160],
                    ],
                    'default' => [
                        ['label' => 'Démonstration IA', 'url' => '/demo-ia'],
                    ],
                ],
            ],
        ],
        'menus_agence' => [
            'label' => 'Sous-menu L’agence',
            'fields' => [
                'col_1_titre' => ['type' => 'text', 'label' => 'Titre colonne 1', 'max' => 60, 'default' => 'L’agence'],
                'col_1_lien' => ['type' => 'link', 'label' => 'Lien colonne 1', 'max' => 80, 'default' => ['label' => 'Qui sommes-nous', 'url' => '/about']],
                'col_2_titre' => ['type' => 'text', 'label' => 'Titre colonne 2', 'max' => 60, 'default' => 'Nous rejoindre'],
                'col_2_lien' => ['type' => 'link', 'label' => 'Lien colonne 2', 'max' => 80, 'default' => ['label' => 'Carrières', 'url' => '/carrieres']],
                'col_3_titre' => ['type' => 'text', 'label' => 'Titre colonne 3', 'max' => 60, 'default' => 'Nous lire'],
                'col_3_liens' => [
                    'type' => 'list',
                    'label' => 'Liens colonne 3',
                    'of' => [
                        'label' => ['type' => 'text', 'label' => 'Libellé', 'max' => 80],
                        'url' => ['type' => 'text', 'label' => 'Adresse', 'max' => 160],
                    ],
                    'default' => [
                        ['label' => 'Blog', 'url' => '/blog'],
                        ['label' => 'Contact', 'url' => '/contact'],
                    ],
                ],
            ],
        ],
        'pied' => [
            'label' => 'Pied de page',
            'fields' => [
                'newsletter_label' => ['type' => 'text', 'label' => 'Libellé newsletter', 'max' => 80, 'default' => 'Recevoir notre lettre'],
                'newsletter_placeholder' => ['type' => 'text', 'label' => 'Indication champ e-mail', 'max' => 80, 'default' => 'vous@entreprise.fr'],
                'newsletter_button' => ['type' => 'text', 'label' => 'Bouton d’inscription', 'max' => 40, 'default' => 'S’inscrire'],
                'col_services' => ['type' => 'text', 'label' => 'Titre colonne services', 'max' => 60, 'default' => 'Nos services'],
                'col_decouvrir' => ['type' => 'text', 'label' => 'Titre colonne découvrir', 'max' => 60, 'default' => 'Découvrir'],
                'col_agence' => ['type' => 'text', 'label' => 'Titre colonne agence', 'max' => 60, 'default' => 'L’agence'],
                'col_suivre' => ['type' => 'text', 'label' => 'Titre colonne suivre', 'max' => 60, 'default' => 'Suivre'],
                'lien_connexion' => ['type' => 'text', 'label' => 'Lien de connexion', 'max' => 40, 'default' => 'Se connecter'],
                'mention_bas' => ['type' => 'text', 'label' => 'Mention en bas de page', 'max' => 200, 'default' => 'Prime Vision Solutions, Paris.'],
                'lien_mentions' => ['type' => 'text', 'label' => 'Lien mentions légales', 'max' => 60, 'default' => 'Mentions légales'],
                'lien_confidentialite' => ['type' => 'text', 'label' => 'Lien confidentialité', 'max' => 60, 'default' => 'Confidentialité'],
            ],
        ],
    ],
];
