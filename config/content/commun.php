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
                'menu_mobile_open' => ['type' => 'text', 'label' => 'Bouton menu mobile (ouvrir)', 'max' => 30, 'default' => 'Menu'],
                'menu_mobile_close' => ['type' => 'text', 'label' => 'Bouton menu mobile (fermer)', 'max' => 30, 'default' => 'Fermer'],
                'menu_mobile_aria' => ['type' => 'text', 'label' => 'Nom accessible du menu mobile', 'max' => 40, 'default' => 'Menu'],
                'pause_label' => ['type' => 'text', 'label' => 'Bouton mettre en pause', 'max' => 40, 'default' => 'Mettre en pause'],
                'resume_label' => ['type' => 'text', 'label' => 'Bouton relancer le diaporama', 'max' => 40, 'default' => 'Relancer'],
                'resume_animations_label' => ['type' => 'text', 'label' => 'Bouton relancer les animations', 'max' => 50, 'default' => 'Relancer les animations'],
                'fil_accueil' => ['type' => 'text', 'label' => 'Fil d’Ariane des pages ajoutées : accueil', 'max' => 30, 'default' => 'Accueil'],
                'fil_ariane_aria' => ['type' => 'text', 'label' => 'Nom accessible du fil d’Ariane', 'max' => 50, 'default' => 'Fil d’Ariane'],
                'lang_aria' => ['type' => 'text', 'label' => 'Nom accessible du choix de langue', 'max' => 50, 'default' => 'Choisir la langue'],
            ],
        ],
        'menus_services' => [
            'label' => 'Sous-menu Services',
            'fields' => [
                'col_1_titre' => ['type' => 'text', 'label' => 'Titre colonne 1', 'max' => 60, 'default' => 'Être visible'],
                'col_1_liens' => [
                    'type' => 'list', 'label' => 'Liens colonne 1',
                    'of' => ['lien' => ['type' => 'link', 'label' => 'Lien', 'max' => 80]],
                    'default' => [
                        ['lien' => ['label' => 'Création de site web', 'url' => '/creation-site-web']],
                        ['lien' => ['label' => 'Boutique en ligne', 'url' => '/creation-boutique-en-ligne']],
                        ['lien' => ['label' => 'Design UI et UX', 'url' => '/design-ui-ux']],
                    ],
                ],
                'col_2_titre' => ['type' => 'text', 'label' => 'Titre colonne 2', 'max' => 60, 'default' => 'Mieux travailler'],
                'col_2_liens' => [
                    'type' => 'list', 'label' => 'Liens colonne 2',
                    'of' => ['lien' => ['type' => 'link', 'label' => 'Lien', 'max' => 80]],
                    'default' => [
                        ['lien' => ['label' => 'Application sur mesure', 'url' => '/application-sur-mesure']],
                        ['lien' => ['label' => 'Application iOS et Android', 'url' => '/developpement-application-mobile-ios-android']],
                        ['lien' => ['label' => 'Chatbot IA et automatisation', 'url' => '/chatbot-ia-et-automatisation']],
                    ],
                ],
                'col_3_titre' => ['type' => 'text', 'label' => 'Titre colonne 3', 'max' => 60, 'default' => 'Garder le cap'],
                'col_3_liens' => [
                    'type' => 'list', 'label' => 'Liens colonne 3',
                    'of' => ['lien' => ['type' => 'link', 'label' => 'Lien', 'max' => 80]],
                    'default' => [
                        ['lien' => ['label' => 'Analyse de données', 'url' => '/analyse-ingenierie-donnees-data-science']],
                        ['lien' => ['label' => 'Maintenance', 'url' => '/maintenance-site-web']],
                        ['lien' => ['label' => 'Tous les services', 'url' => '/services']],
                    ],
                ],
            ],
        ],
        'menus_essayer' => [
            'label' => 'Sous-menu Essayer',
            'fields' => [
                'col_1_titre' => ['type' => 'text', 'label' => 'Titre colonne 1', 'max' => 60, 'default' => 'Avant de commencer'],
                'col_1_liens' => [
                    'type' => 'list', 'label' => 'Liens colonne 1',
                    'of' => ['lien' => ['type' => 'link', 'label' => 'Lien', 'max' => 80]],
                    'default' => [
                        ['lien' => ['label' => 'Audit gratuit de votre site', 'url' => '/audit-gratuit']],
                        ['lien' => ['label' => 'Simulateur de budget', 'url' => '/simulateur']],
                    ],
                ],
                'col_2_titre' => ['type' => 'text', 'label' => 'Titre colonne 2', 'max' => 60, 'default' => 'Se projeter'],
                'col_2_liens' => [
                    'type' => 'list', 'label' => 'Liens colonne 2',
                    'of' => ['lien' => ['type' => 'link', 'label' => 'Lien', 'max' => 80]],
                    'default' => [
                        ['lien' => ['label' => 'Configurateur de style', 'url' => '/configurateur-style']],
                        ['lien' => ['label' => 'Simulateur d’application mobile', 'url' => '/simulateur-mobile']],
                    ],
                ],
                'col_3_titre' => ['type' => 'text', 'label' => 'Titre colonne 3', 'max' => 60, 'default' => 'Voir en direct'],
                'col_3_liens' => [
                    'type' => 'list', 'label' => 'Liens colonne 3',
                    'of' => ['lien' => ['type' => 'link', 'label' => 'Lien', 'max' => 80]],
                    'default' => [
                        ['lien' => ['label' => 'Démonstration IA', 'url' => '/demo-ia']],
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
                    'type' => 'list', 'label' => 'Liens colonne 3',
                    'of' => ['lien' => ['type' => 'link', 'label' => 'Lien', 'max' => 80]],
                    'default' => [
                        ['lien' => ['label' => 'Blog', 'url' => '/blog']],
                        ['lien' => ['label' => 'Contact', 'url' => '/contact']],
                    ],
                ],
            ],
        ],
        'menu_mobile' => [
            'label' => 'Menu mobile',
            'fields' => [
                'liens' => [
                    'type' => 'list', 'label' => 'Liens du menu mobile',
                    'of' => ['lien' => ['type' => 'link', 'label' => 'Lien', 'max' => 80]],
                    'default' => [
                        ['lien' => ['label' => 'Services', 'url' => '/services']],
                        ['lien' => ['label' => 'Réalisations', 'url' => '/realisations']],
                        ['lien' => ['label' => 'Tarifs', 'url' => '/tarifs']],
                        ['lien' => ['label' => 'Audit gratuit', 'url' => '/audit-gratuit']],
                        ['lien' => ['label' => 'Simulateur de budget', 'url' => '/simulateur']],
                        ['lien' => ['label' => 'Simulateur d’application', 'url' => '/simulateur-mobile']],
                        ['lien' => ['label' => 'Configurateur de style', 'url' => '/configurateur-style']],
                        ['lien' => ['label' => 'Démonstration IA', 'url' => '/demo-ia']],
                        ['lien' => ['label' => 'L’agence', 'url' => '/about']],
                        ['lien' => ['label' => 'Blog', 'url' => '/blog']],
                        ['lien' => ['label' => 'Carrières', 'url' => '/carrieres']],
                        ['lien' => ['label' => 'Contact', 'url' => '/contact']],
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
                'col_services_liens' => [
                    'type' => 'list', 'label' => 'Liens colonne services',
                    'of' => ['lien' => ['type' => 'link', 'label' => 'Lien', 'max' => 80]],
                    'default' => [
                        ['lien' => ['label' => 'Création de site web', 'url' => '/creation-site-web']],
                        ['lien' => ['label' => 'Boutique en ligne', 'url' => '/creation-boutique-en-ligne']],
                        ['lien' => ['label' => 'Application sur mesure', 'url' => '/application-sur-mesure']],
                        ['lien' => ['label' => 'Application mobile', 'url' => '/developpement-application-mobile-ios-android']],
                        ['lien' => ['label' => 'Chatbot IA et automatisation', 'url' => '/chatbot-ia-et-automatisation']],
                        ['lien' => ['label' => 'Analyse de données', 'url' => '/analyse-ingenierie-donnees-data-science']],
                        ['lien' => ['label' => 'Design UI et UX', 'url' => '/design-ui-ux']],
                        ['lien' => ['label' => 'Maintenance de site', 'url' => '/maintenance-site-web']],
                    ],
                ],
                'col_decouvrir' => ['type' => 'text', 'label' => 'Titre colonne découvrir', 'max' => 60, 'default' => 'Découvrir'],
                'col_decouvrir_liens' => [
                    'type' => 'list', 'label' => 'Liens colonne découvrir',
                    'of' => ['lien' => ['type' => 'link', 'label' => 'Lien', 'max' => 80]],
                    'default' => [
                        ['lien' => ['label' => 'Services', 'url' => '/services']],
                        ['lien' => ['label' => 'Réalisations', 'url' => '/realisations']],
                        ['lien' => ['label' => 'Tarifs', 'url' => '/tarifs']],
                        ['lien' => ['label' => 'Blog', 'url' => '/blog']],
                    ],
                ],
                'col_agence' => ['type' => 'text', 'label' => 'Titre colonne agence', 'max' => 60, 'default' => 'L’agence'],
                'col_agence_liens' => [
                    'type' => 'list', 'label' => 'Liens colonne agence',
                    'of' => ['lien' => ['type' => 'link', 'label' => 'Lien', 'max' => 80]],
                    'default' => [
                        ['lien' => ['label' => 'Qui sommes-nous', 'url' => '/about']],
                        ['lien' => ['label' => 'Carrières', 'url' => '/carrieres']],
                        ['lien' => ['label' => 'Contact', 'url' => '/contact']],
                        ['lien' => ['label' => 'Se connecter', 'url' => '/admin']],
                    ],
                ],
                'col_suivre' => ['type' => 'text', 'label' => 'Titre colonne suivre', 'max' => 60, 'default' => 'Suivre'],
                'reseau_facebook' => ['type' => 'text', 'label' => 'Libellé Facebook', 'max' => 40, 'default' => 'Facebook'],
                'reseau_instagram' => ['type' => 'text', 'label' => 'Libellé Instagram', 'max' => 40, 'default' => 'Instagram'],
                'reseau_linkedin' => ['type' => 'text', 'label' => 'Libellé LinkedIn', 'max' => 40, 'default' => 'LinkedIn'],
                'mention_bas' => ['type' => 'text', 'label' => 'Mention en bas de page', 'max' => 200, 'default' => 'Prime Vision Solutions, Paris.'],
                'lien_mentions' => ['type' => 'text', 'label' => 'Lien mentions légales', 'max' => 60, 'default' => 'Mentions légales'],
                'lien_confidentialite' => ['type' => 'text', 'label' => 'Lien confidentialité', 'max' => 60, 'default' => 'Confidentialité'],
            ],
        ],
        'cookies' => [
            'label' => 'Information sur les cookies',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Nom du bandeau', 'max' => 60, 'default' => 'Information sur les cookies'],
                'texte' => ['type' => 'textarea', 'label' => 'Texte', 'max' => 220, 'default' => 'Ce site utilise seulement les cookies nécessaires à son fonctionnement.'],
                'lien' => ['type' => 'text', 'label' => 'Lien vers le détail', 'max' => 40, 'default' => 'Voir le détail'],
                'bouton' => ['type' => 'text', 'label' => 'Bouton', 'max' => 30, 'default' => 'J’ai compris'],
            ],
        ],
        'tarifs' => [
            'label' => 'Affichage des prix',
            'fields' => [
                'ht' => ['type' => 'text', 'label' => 'Mention hors taxes', 'max' => 20, 'default' => 'HT'],
                'par_mois' => ['type' => 'text', 'label' => 'Suffixe mensuel', 'max' => 20, 'default' => '/ mois'],
                'a_partir_de' => ['type' => 'text', 'label' => 'Préfixe prix de départ', 'max' => 30, 'default' => 'À partir de'],
            ],
        ],
    ],
];
