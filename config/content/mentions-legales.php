<?php

declare(strict_types=1);

return [
    'page' => 'mentions-legales',
    'label' => 'Mentions légales',
    'url' => '/mentions-legales',
    'sections' => [
        'referencement' => [
            'label' => 'Référencement Google',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre Google', 'max' => 90, 'default' => 'Mentions légales – Prime Vision Solutions'],
                'description' => ['type' => 'textarea', 'label' => 'Description Google', 'max' => 220, 'default' => 'Éditeur, hébergeur, propriété intellectuelle et contact du site de Prime Vision Solutions, agence web à Paris.'],
            ],
        ],
        'ouverture' => [
            'label' => 'Ouverture',
            'fields' => [
                'fil_accueil' => ['type' => 'text', 'label' => 'Fil d’Ariane : accueil', 'max' => 30, 'default' => 'Accueil'],
                'titre' => ['type' => 'text', 'label' => 'Titre principal', 'max' => 90, 'default' => 'Mentions légales'],
                'mise_a_jour' => ['type' => 'text', 'label' => 'Date de mise à jour', 'max' => 80, 'default' => 'Mises à jour le 1er janvier 2027'],
                'sommaire' => ['type' => 'text', 'label' => 'Titre du sommaire', 'max' => 40, 'default' => 'Sur cette page'],
            ],
        ],
        'editeur' => [
            'label' => 'Éditeur du site',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Éditeur du site'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 4000, 'default' => '<p>Ce site est édité par <strong>PRIME VISION SOLUTIONS</strong>, société par actions simplifiée à associé unique (SASU) au capital social de 300&nbsp;€.</p>'
                    . '<ul><li>Siège social&nbsp;: 25 rue de Ponthieu, 75008 Paris, France</li>'
                    . '<li>SIREN&nbsp;: 130&nbsp;493&nbsp;570</li>'
                    . '<li>SIRET du siège&nbsp;: 130&nbsp;493&nbsp;570&nbsp;00019</li>'
                    . '<li>RCS&nbsp;: Paris 130&nbsp;493&nbsp;570</li>'
                    . '<li>TVA intracommunautaire&nbsp;: FR71&nbsp;130493570</li>'
                    . '<li>Directeur de la publication&nbsp;: Ahmed Mokadem, président</li>'
                    . '<li>Téléphone&nbsp;: [contact:telephone]</li>'
                    . '<li>E-mail&nbsp;: <a href="mailto:[contact:email]">[contact:email]</a></li></ul>'],
            ],
        ],
        'hebergeur' => [
            'label' => 'Hébergeur',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Hébergement'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 2000, 'default' => '<p>Le site est hébergé par <strong>IONOS SARL</strong>.</p>'
                    . '<ul><li>Adresse&nbsp;: 7 place de la Gare, 57200 Sarreguemines, France</li>'
                    . '<li>Téléphone&nbsp;: 09&nbsp;70&nbsp;80&nbsp;89&nbsp;11</li>'
                    . '<li>Site&nbsp;: <a href="https://www.ionos.fr">www.ionos.fr</a></li></ul>'],
            ],
        ],
        'propriete' => [
            'label' => 'Propriété intellectuelle',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Propriété intellectuelle'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 4000, 'default' => '<p>Les textes, les images, le logo, le design et le code de ce site appartiennent à PRIME VISION SOLUTIONS ou sont utilisés avec les droits nécessaires. Leur reproduction, totale ou partielle, demande un accord écrit, sauf exception prévue par la loi.</p>'
                    . '<p>Les noms d’entreprises montrés dans nos exemples et nos prototypes servent à la démonstration.</p>'],
            ],
        ],
        'responsabilite' => [
            'label' => 'Informations et liens',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Informations publiées et liens'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 4000, 'default' => '<p>Nous veillons à l’exactitude des informations publiées ici, sans pouvoir garantir qu’elles soient toujours complètes ou à jour. Les prix affichés et les résultats des simulateurs sont indicatifs&nbsp;: seul un devis accepté nous engage.</p>'
                    . '<p>Certains liens mènent vers d’autres sites. Nous ne maîtrisons pas leur contenu et n’en sommes pas responsables.</p>'],
            ],
        ],
        'donnees' => [
            'label' => 'Données personnelles',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Données personnelles et cookies'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 4000, 'default' => '<p>Les données que nous recevons, leur usage et vos droits sont décrits dans la <a href="/confidentialite">politique de confidentialité</a>. Le site ne dépose que des cookies nécessaires à son fonctionnement.</p>'],
            ],
        ],
        'droit' => [
            'label' => 'Droit applicable',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Droit applicable'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 4000, 'default' => '<p>Ce site est soumis au droit français. En cas de désaccord, écrivez-nous d’abord&nbsp;: nous cherchons une solution amiable avant toute démarche devant les tribunaux français compétents.</p>'],
            ],
        ],
        'contact' => [
            'label' => 'Contact',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Nous écrire'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 2000, 'default' => '<p>Une question sur ces mentions&nbsp;? Écrivez à <a href="mailto:[contact:email]">[contact:email]</a> ou passez par la <a href="/contact">page de contact</a>.</p>'],
            ],
        ],
    ],
];
