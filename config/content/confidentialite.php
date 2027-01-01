<?php

declare(strict_types=1);

return [
    'page' => 'confidentialite',
    'label' => 'Confidentialité',
    'url' => '/confidentialite',
    'sections' => [
        'referencement' => [
            'label' => 'Référencement Google',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre Google', 'max' => 90, 'default' => 'Politique de confidentialité – Prime Vision Solutions'],
                'description' => ['type' => 'textarea', 'label' => 'Description Google', 'max' => 220, 'default' => 'Les données que nous recevons, leur usage, leur durée de conservation, les cookies du site et la manière d’exercer vos droits.'],
            ],
        ],
        'ouverture' => [
            'label' => 'Ouverture',
            'fields' => [
                'fil_accueil' => ['type' => 'text', 'label' => 'Fil d’Ariane : accueil', 'max' => 30, 'default' => 'Accueil'],
                'titre' => ['type' => 'text', 'label' => 'Titre principal', 'max' => 90, 'default' => 'Politique de confidentialité'],
                'mise_a_jour' => ['type' => 'text', 'label' => 'Date de mise à jour', 'max' => 80, 'default' => 'Mise à jour le 1er janvier 2027'],
                'sommaire' => ['type' => 'text', 'label' => 'Titre du sommaire', 'max' => 40, 'default' => 'Sur cette page'],
            ],
        ],
        'responsable' => [
            'label' => 'Responsable',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Qui est responsable de vos données'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 4000, 'default' => '<p>PRIME VISION SOLUTIONS, dont le siège est au 25 rue de Ponthieu, 75008 Paris, est responsable des données décrites ici. L’identité complète de la société figure dans les <a href="/mentions-legales">mentions légales</a>. Contact&nbsp;: <a href="mailto:[contact:email]">[contact:email]</a>.</p>'],
            ],
        ],
        'donnees' => [
            'label' => 'Données reçues',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Les données que nous recevons'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 4000, 'default' => '<p>Nous recevons les informations que vous nous envoyez&nbsp;:</p>'
                    . '<ul><li><strong>Contact, devis, audit et simulateurs</strong>&nbsp;: nom, e-mail, téléphone, entreprise, message et choix faits dans l’outil.</li>'
                    . '<li><strong>Candidature</strong>&nbsp;: civilité, nom, prénom, e-mail, téléphone, message et CV.</li>'
                    . '<li><strong>Newsletter</strong>&nbsp;: adresse e-mail et date de votre accord.</li>'
                    . '<li><strong>Audit gratuit</strong>&nbsp;: adresse du site à analyser. Le résultat est gardé quelques minutes pour éviter de refaire la même analyse.</li></ul>'
                    . '<p>Les champs obligatoires sont signalés dans chaque formulaire. Sans eux, nous ne pouvons pas traiter votre demande. Pour protéger le site, l’hébergement et nos limites d’envoi utilisent aussi des données techniques, comme l’adresse IP et l’heure de la visite.</p>'],
            ],
        ],
        'usages' => [
            'label' => 'Usages et bases légales',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'À quoi elles servent'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 4000, 'default' => '<ul><li><strong>Répondre à vos demandes et préparer un devis</strong>&nbsp;: mesures prises à votre demande avant un contrat, ou intérêt légitime pour une question générale.</li>'
                    . '<li><strong>Réaliser une prestation</strong>&nbsp;: exécution du contrat.</li>'
                    . '<li><strong>Étudier une candidature</strong>&nbsp;: mesures prises à votre demande avant un contrat.</li>'
                    . '<li><strong>Envoyer la newsletter</strong>&nbsp;: votre consentement, confirmé par e-mail.</li>'
                    . '<li><strong>Protéger le site</strong>&nbsp;: intérêt légitime.</li>'
                    . '<li><strong>Tenir les documents comptables</strong>&nbsp;: obligation légale.</li></ul>'],
            ],
        ],
        'newsletter' => [
            'label' => 'Newsletter',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'La newsletter'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 4000, 'default' => '<p>Votre adresse n’est inscrite qu’après votre confirmation, depuis le lien reçu par e-mail. Sans confirmation, l’inscription expire au bout de sept jours. Elle sert uniquement à vous envoyer notre lettre. Pour vous désinscrire, écrivez à <a href="mailto:[contact:email]">[contact:email]</a>.</p>'],
            ],
        ],
        'destinataires' => [
            'label' => 'Destinataires',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Qui peut les voir'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 4000, 'default' => '<p>Les personnes habilitées de PRIME VISION SOLUTIONS et, dans la limite de leur mission, les prestataires qui font fonctionner le site et sa messagerie, dont l’hébergeur IONOS. Nous ne vendons pas vos données.</p>'],
            ],
        ],
        'durees' => [
            'label' => 'Durées de conservation',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Combien de temps nous les gardons'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 4000, 'default' => '<ul><li><strong>Demandes de contact et de devis</strong>&nbsp;: trois ans au plus après votre dernier contact.</li>'
                    . '<li><strong>Candidatures non retenues</strong>&nbsp;: deux ans au plus après notre dernier échange.</li>'
                    . '<li><strong>Newsletter</strong>&nbsp;: jusqu’à votre désinscription.</li>'
                    . '<li><strong>Clients</strong>&nbsp;: pendant la relation commerciale, puis pendant les durées fixées par la loi.</li>'
                    . '<li><strong>Données techniques</strong>&nbsp;: le temps nécessaire à la sécurité du site.</li></ul>'],
            ],
        ],
        'cookies' => [
            'label' => 'Cookies',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Les cookies'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 4000, 'default' => '<p>Le site utilise seulement des cookies nécessaires à son fonctionnement. Ils ne demandent pas d’accord préalable. Il n’y a ni mesure d’audience, ni publicité, ni profilage.</p>'
                    . '<table><thead><tr><th>Cookie</th><th>Rôle</th><th>Durée</th></tr>'
                    . '</thead>'
                    . '<tbody><tr><td>PHPSESSID</td><td>Protège les formulaires et garde votre session</td><td>Jusqu’à la fermeture du navigateur</td></tr>'
                    . '<tr><td>pv_lang</td><td>Retient la langue choisie</td><td>12 mois</td></tr>'
                    . '<tr><td>pv_consent</td><td>Retient que vous avez fermé l’information sur les cookies</td><td>180 jours</td></tr>'
                    . '</tbody></table>'
                    . '<p>Les polices du site sont hébergées avec lui&nbsp;: aucune demande n’est envoyée à un service de polices.</p>'],
            ],
        ],
        'robots' => [
            'label' => 'Protection contre les robots',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'La protection contre les robots'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 4000, 'default' => '<p>Plusieurs formulaires utilisent Cloudflare Turnstile pour distinguer une personne d’un robot. Ce service, fourni par Cloudflare, Inc., reçoit des données techniques de votre navigateur, dont votre adresse IP. Nous l’utilisons sur la base de notre intérêt légitime à protéger le site contre les abus.</p>'],
            ],
        ],
        'assistant' => [
            'label' => 'L’assistant en ligne (affiché quand le chatbot est activé)',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'L’assistant en ligne'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 4000, 'default' => '<p>Le site propose un assistant qui répond à vos questions à l’aide d’une intelligence artificielle. Pour rédiger une réponse, votre question et les derniers échanges de la conversation sont transmis à un prestataire d’intelligence artificielle, qui peut les traiter hors de l’Union européenne. N’y écrivez aucune donnée sensible ni information confidentielle.</p>'
                    . '<p>Les conversations sont conservées 90 jours après le dernier message, puis effacées. Elles nous servent à vous répondre et à vérifier la qualité des réponses, sur la base de notre intérêt légitime. Les coordonnées laissées dans la fenêtre sont traitées comme celles d’une demande de contact. Pendant votre visite, votre navigateur garde la conversation affichée&nbsp;; elle disparaît à la fermeture de l’onglet.</p>'],
            ],
        ],
        'transferts' => [
            'label' => 'Transferts hors d’Europe',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Les transferts hors d’Europe'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 4000, 'default' => '<p>Si un prestataire traite des données hors de l’Espace économique européen, ce transfert doit être encadré par les garanties prévues par le RGPD, comme une décision d’adéquation ou des clauses contractuelles types.</p>'],
            ],
        ],
        'securite' => [
            'label' => 'Sécurité',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'La sécurité'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 4000, 'default' => '<p>L’accès au dashboard est réservé aux comptes autorisés. Les mots de passe ne sont jamais enregistrés en clair. Les CV reçus sont rangés hors de l’espace public du site.</p>'],
            ],
        ],
        'droits' => [
            'label' => 'Vos droits',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Vos droits'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 4000, 'default' => '<p>Vous pouvez demander l’accès à vos données, leur correction, leur suppression, la limitation de leur usage ou leur portabilité. Vous pouvez vous opposer à leur usage, et retirer votre consentement à tout moment.</p>'
                    . '<p>Écrivez à <a href="mailto:[contact:email]">[contact:email]</a>. Nous répondons sous un mois, délai que la réglementation permet de prolonger dans certains cas. Une preuve d’identité peut être demandée en cas de doute.</p>'
                    . '<p>Si notre réponse ne vous convient pas, vous pouvez adresser une réclamation à la <a href="https://www.cnil.fr">CNIL</a>.</p>'],
            ],
        ],
        'evolution' => [
            'label' => 'Mises à jour',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Les mises à jour'],
                'texte' => ['type' => 'richtext', 'label' => 'Texte', 'max' => 4000, 'default' => '<p>Cette page change quand nos services, nos outils ou la loi changent. La date de la dernière mise à jour est indiquée en haut.</p>'],
            ],
        ],
    ],
];
