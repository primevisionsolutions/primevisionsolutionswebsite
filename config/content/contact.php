<?php

declare(strict_types=1);

return [
    'page' => 'contact',
    'label' => 'Contact et devis',
    'url' => '/contact',
    'sections' => [
        'referencement' => [
            'label' => 'Référencement Google',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre Google', 'max' => 90, 'default' => 'Devis site web, application ou chatbot IA'],
                'description' => ['type' => 'textarea', 'label' => 'Description Google', 'max' => 220, 'default' => 'Devis site web, application ou chatbot IA : quelques lignes suffisent pour recevoir nos questions puis un devis gratuit écrit, sans engagement.'],
            ],
        ],
        'ouverture' => [
            'label' => 'Ouverture',
            'fields' => [
                'fil_accueil' => ['type' => 'text', 'label' => 'Fil d’Ariane : accueil', 'max' => 30, 'default' => 'Accueil'],
                'fil_courant' => ['type' => 'text', 'label' => 'Fil d’Ariane : page courante', 'max' => 30, 'default' => 'Contact et devis'],
                'titre' => ['type' => 'text', 'label' => 'Titre principal', 'max' => 90, 'default' => 'Racontez-nous votre projet'],
                'introduction' => ['type' => 'textarea', 'label' => 'Introduction', 'max' => 220, 'default' => 'Quelques lignes suffisent. Nous revenons vers vous avec les bonnes questions, puis un devis écrit, sans engagement.'],
                'cta_devis' => ['type' => 'link', 'label' => 'Bouton', 'max' => 40, 'default' => ['label' => 'Demander un devis', 'url' => '#demande']],
                'photo' => ['type' => 'image', 'label' => 'Photo', 'default' => ['file' => 'contact/sv70.webp', 'alt' => 'Une cheffe de projet de l’agence prend des notes pendant un appel avec un client']],
                'appeler' => ['type' => 'text', 'label' => 'Coordonnées : téléphone', 'max' => 30, 'default' => 'Appeler'],
                'ecrire' => ['type' => 'text', 'label' => 'Coordonnées : e-mail', 'max' => 30, 'default' => 'Écrire'],
                'venir' => ['type' => 'text', 'label' => 'Coordonnées : adresse', 'max' => 30, 'default' => 'Venir'],
                'venir_pays' => ['type' => 'text', 'label' => 'Coordonnées : pays ajouté au lien de la carte', 'max' => 40, 'default' => 'France'],
            ],
        ],
        'demande' => [
            'label' => 'Formulaire : étapes et boutons',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 60, 'default' => 'Votre demande'],
                'etape_1' => ['type' => 'text', 'label' => 'Étape 1', 'max' => 30, 'default' => 'Le service'],
                'etape_2' => ['type' => 'text', 'label' => 'Étape 2', 'max' => 30, 'default' => 'Le projet'],
                'etape_3' => ['type' => 'text', 'label' => 'Étape 3', 'max' => 30, 'default' => 'Vos coordonnées'],
                'continuer' => ['type' => 'text', 'label' => 'Bouton : continuer', 'max' => 30, 'default' => 'Continuer'],
                'retour' => ['type' => 'text', 'label' => 'Bouton : retour', 'max' => 30, 'default' => 'Retour'],
                'envoyer' => ['type' => 'text', 'label' => 'Bouton : envoyer', 'max' => 40, 'default' => 'Envoyer ma demande'],
            ],
        ],
        'service' => [
            'label' => 'Formulaire : le service',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => "De quoi avez-vous besoin\u{00A0}?"],
                'prefixe_prix' => ['type' => 'text', 'label' => 'Texte avant le prix', 'max' => 30, 'default' => 'à partir de'],
                'suffixe_mois' => ['type' => 'text', 'label' => 'Texte après un prix mensuel', 'max' => 30, 'default' => 'par mois'],
                'service_web' => ['type' => 'text', 'label' => 'Choix : Site internet', 'max' => 50, 'default' => 'Site internet'],
                'service_shop' => ['type' => 'text', 'label' => 'Choix : Boutique en ligne', 'max' => 50, 'default' => 'Boutique en ligne'],
                'service_app' => ['type' => 'text', 'label' => 'Choix : Application sur mesure', 'max' => 50, 'default' => 'Application sur mesure'],
                'service_mobile' => ['type' => 'text', 'label' => 'Choix : Application mobile', 'max' => 50, 'default' => 'Application mobile'],
                'service_ux' => ['type' => 'text', 'label' => 'Choix : Design UI/UX', 'max' => 50, 'default' => 'Design UI/UX'],
                'service_ai' => ['type' => 'text', 'label' => 'Choix : Assistant IA et automatisation', 'max' => 50, 'default' => 'Assistant IA et automatisation'],
                'service_data' => ['type' => 'text', 'label' => 'Choix : Analyse de données', 'max' => 50, 'default' => 'Analyse de données'],
                'service_maint' => ['type' => 'text', 'label' => 'Choix : Maintenance', 'max' => 50, 'default' => 'Maintenance'],
                'service_autre' => ['type' => 'text', 'label' => 'Choix : Je ne sais pas encore', 'max' => 50, 'default' => 'Je ne sais pas encore'],
                'autre_note' => ['type' => 'text', 'label' => 'Choix « Je ne sais pas encore » : note', 'max' => 50, 'default' => 'nous vous conseillons'],
            ],
        ],
        'projet' => [
            'label' => 'Formulaire : le projet',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Parlez-nous de votre projet'],
                'message_label' => ['type' => 'text', 'label' => 'Projet : libellé', 'max' => 50, 'default' => 'Votre projet'],
                'message_exemple' => ['type' => 'textarea', 'label' => 'Projet : exemple', 'max' => 160, 'default' => 'Votre activité, ce que vous voulez obtenir, ce qui existe déjà'],
                'type_label' => ['type' => 'text', 'label' => 'Type : libellé', 'max' => 60, 'default' => 'Type de projet, facultatif'],
                'type_nsp' => ['type' => 'text', 'label' => 'Type : À préciser', 'max' => 50, 'default' => 'À préciser'],
                'type_new' => ['type' => 'text', 'label' => 'Type : Nouveau projet', 'max' => 50, 'default' => 'Nouveau projet'],
                'type_refonte' => ['type' => 'text', 'label' => 'Type : Refonte', 'max' => 50, 'default' => 'Refonte'],
                'type_evol' => ['type' => 'text', 'label' => 'Type : Évolution ou maintenance', 'max' => 50, 'default' => 'Évolution ou maintenance'],
                'budget_label' => ['type' => 'text', 'label' => 'Budget : libellé', 'max' => 60, 'default' => 'Budget hors taxes, facultatif'],
                'budget_nsp' => ['type' => 'text', 'label' => 'Budget : choix « nsp »', 'max' => 50, 'default' => 'Pas encore défini'],
                'budget_s' => ['type' => 'text', 'label' => 'Budget : choix « s »', 'max' => 50, 'default' => "Moins de 1\u{00A0}500\u{00A0}€"],
                'budget_m' => ['type' => 'text', 'label' => 'Budget : choix « m »', 'max' => 50, 'default' => "De 1\u{00A0}500 à 4\u{00A0}000\u{00A0}€"],
                'budget_l' => ['type' => 'text', 'label' => 'Budget : choix « l »', 'max' => 50, 'default' => "De 4\u{00A0}000 à 10\u{00A0}000\u{00A0}€"],
                'budget_xl' => ['type' => 'text', 'label' => 'Budget : choix « xl »', 'max' => 50, 'default' => "Plus de 10\u{00A0}000\u{00A0}€"],
                'delai_label' => ['type' => 'text', 'label' => 'Délai : libellé', 'max' => 60, 'default' => 'Délai, facultatif'],
                'delai_flex' => ['type' => 'text', 'label' => 'Délai : Pas de date précise', 'max' => 50, 'default' => 'Pas de date précise'],
                'delai_asap' => ['type' => 'text', 'label' => 'Délai : Dès que possible', 'max' => 50, 'default' => 'Dès que possible'],
                'delai_court' => ['type' => 'text', 'label' => 'Délai : Sous 1 à 2 mois', 'max' => 50, 'default' => 'Sous 1 à 2 mois'],
                'delai_long' => ['type' => 'text', 'label' => 'Délai : Dans 3 mois ou plus', 'max' => 50, 'default' => 'Dans 3 mois ou plus'],
                'site_label' => ['type' => 'text', 'label' => 'Site : libellé', 'max' => 60, 'default' => 'Site actuel, facultatif'],
                'site_exemple' => ['type' => 'text', 'label' => 'Site : exemple', 'max' => 60, 'default' => 'www.votre-site.fr'],
            ],
        ],
        'coordonnees' => [
            'label' => 'Formulaire : les coordonnées',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => "À qui devons-nous répondre\u{00A0}?"],
                'nom_label' => ['type' => 'text', 'label' => 'Nom : libellé', 'max' => 50, 'default' => 'Nom complet'],
                'entreprise_label' => ['type' => 'text', 'label' => 'Entreprise : libellé', 'max' => 50, 'default' => 'Entreprise, facultatif'],
                'email_label' => ['type' => 'text', 'label' => 'E-mail : libellé', 'max' => 50, 'default' => 'E-mail'],
                'tel_label' => ['type' => 'text', 'label' => 'Téléphone : libellé', 'max' => 50, 'default' => 'Téléphone, facultatif'],
                'consentement' => ['type' => 'textarea', 'label' => 'Texte de consentement', 'max' => 240, 'default' => 'J’accepte que mes informations servent à répondre à ma demande.'],
                'confidentialite' => ['type' => 'link', 'label' => 'Lien de confidentialité', 'max' => 50, 'default' => ['label' => 'Politique de confidentialité', 'url' => '/confidentialite']],
            ],
        ],
        'recapitulatif' => [
            'label' => 'Récapitulatif en direct',
            'fields' => [
                'aria' => ['type' => 'text', 'label' => 'Nom pour les lecteurs d’écran', 'max' => 60, 'default' => 'Votre demande, au fur et à mesure'],
                'salutation' => ['type' => 'text', 'label' => 'Salutation', 'max' => 50, 'default' => 'Bonjour Prime Vision,'],
                'service_label' => ['type' => 'text', 'label' => 'Service : libellé', 'max' => 40, 'default' => 'J’ai besoin de'],
                'service_vide' => ['type' => 'text', 'label' => 'Service : avant la réponse', 'max' => 40, 'default' => 'Étape 1'],
                'service_conseil' => ['type' => 'text', 'label' => 'Service : choix « Je ne sais pas encore »', 'max' => 50, 'default' => 'Un conseil pour choisir'],
                'projet_label' => ['type' => 'text', 'label' => 'Projet : libellé', 'max' => 40, 'default' => 'Mon projet'],
                'projet_vide' => ['type' => 'text', 'label' => 'Projet : avant la réponse', 'max' => 40, 'default' => 'Étape 2'],
                'budget_label' => ['type' => 'text', 'label' => 'Budget et délai : libellé', 'max' => 40, 'default' => 'Budget et délai'],
                'budget_vide' => ['type' => 'text', 'label' => 'Budget et délai : avant la réponse', 'max' => 40, 'default' => 'Étape 2, facultatif'],
                'reponse_label' => ['type' => 'text', 'label' => 'Coordonnées : libellé', 'max' => 40, 'default' => 'Pour me répondre'],
                'reponse_vide' => ['type' => 'text', 'label' => 'Coordonnées : avant la réponse', 'max' => 40, 'default' => 'Étape 3'],
            ],
        ],
        'suite' => [
            'label' => 'Et ensuite',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 60, 'default' => "Et ensuite\u{00A0}?"],
                'etape_1_titre' => ['type' => 'text', 'label' => 'Étape 1 : titre', 'max' => 50, 'default' => 'Nous lisons votre demande'],
                'etape_1_texte' => ['type' => 'textarea', 'label' => 'Étape 1 : texte', 'max' => 160, 'default' => 'Puis nous vous rappelons ou vous écrivons, avec les questions qui comptent.'],
                'etape_2_titre' => ['type' => 'text', 'label' => 'Étape 2 : titre', 'max' => 50, 'default' => 'Vous recevez un devis écrit'],
                'etape_2_texte' => ['type' => 'textarea', 'label' => 'Étape 2 : texte', 'max' => 160, 'default' => 'Le prix exact, ce qui est compris et le planning, noir sur blanc.'],
                'etape_3_titre' => ['type' => 'text', 'label' => 'Étape 3 : titre', 'max' => 50, 'default' => 'Vous décidez'],
                'etape_3_texte' => ['type' => 'textarea', 'label' => 'Étape 3 : texte', 'max' => 160, 'default' => 'Rien ne démarre sans votre accord. Prenez le temps qu’il vous faut.'],
            ],
        ],
        'questions' => [
            'label' => 'Avant d’écrire',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 60, 'default' => 'Avant d’écrire'],
                'liste' => [
                    'type' => 'list',
                    'label' => 'Questions et réponses',
                    'of' => [
                        'question' => ['type' => 'text', 'label' => 'Question', 'max' => 160],
                        'reponse' => ['type' => 'textarea', 'label' => 'Réponse', 'max' => 500],
                    ],
                    'default' => [
                        [
                            'question' => "Les prix affichés sont-ils définitifs\u{00A0}?",
                            'reponse' => 'Ce sont des prix de départ, hors taxes. Le devis écrit fixe le prix exact, après un premier échange.',
                        ],
                        [
                            'question' => "Combien de temps prend un projet\u{00A0}?",
                            'reponse' => 'Cela dépend de son contenu. Le planning précis est inscrit dans le devis.',
                        ],
                        [
                            'question' => "À qui appartiennent le site et le code\u{00A0}?",
                            'reponse' => 'À vous. Le code, les contenus et les accès vous sont remis à la livraison.',
                        ],
                        [
                            'question' => "Pouvez-vous reprendre un site existant\u{00A0}?",
                            'reponse' => 'Oui. Nous commençons par un état des lieux, pour décider s’il vaut mieux l’améliorer ou le refaire.',
                        ],
                    ],
                ],
            ],
        ],
        'reflexion' => [
            'label' => 'Encore en réflexion',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 60, 'default' => "Encore en réflexion\u{00A0}?"],
                'texte' => ['type' => 'textarea', 'label' => 'Texte', 'max' => 200, 'default' => 'Obtenez une première idée du prix, ou faites le point sur votre site actuel. C’est gratuit.'],
                'cta_simulateur' => ['type' => 'link', 'label' => 'Bouton', 'max' => 40, 'default' => ['label' => 'Estimer mon budget', 'url' => '/simulateur']],
                'cta_audit' => ['type' => 'link', 'label' => 'Lien', 'max' => 40, 'default' => ['label' => 'Auditer mon site', 'url' => '/audit-gratuit']],
            ],
        ],
    ],
];
