<?php

declare(strict_types=1);

return [
    'page' => 'offre',
    'label' => 'Offre d’emploi',
    'url' => '/carrieres/{slug}',
    'sections' => [
        'encadre' => [
            'label' => 'L’essentiel du poste',
            'fields' => [
                'aria' => ['type' => 'text', 'label' => 'Nom accessible de l’encadré', 'max' => 60, 'default' => 'L’essentiel du poste'],
                'contrat' => ['type' => 'text', 'label' => 'Libellé : contrat', 'max' => 30, 'default' => 'Contrat'],
                'par_semaine' => ['type' => 'text', 'label' => 'Complément d’horaires', 'max' => 30, 'default' => 'par semaine'],
                'lieu' => ['type' => 'text', 'label' => 'Libellé : lieu', 'max' => 30, 'default' => 'Lieu'],
                'teletravail' => ['type' => 'text', 'label' => 'Libellé : télétravail', 'max' => 30, 'default' => 'Télétravail'],
                'experience' => ['type' => 'text', 'label' => 'Libellé : expérience', 'max' => 30, 'default' => 'Expérience'],
                'remuneration' => ['type' => 'text', 'label' => 'Libellé : rémunération', 'max' => 30, 'default' => 'Rémunération'],
                'reference' => ['type' => 'text', 'label' => 'Libellé : référence', 'max' => 30, 'default' => 'Référence'],
                'bouton_postuler' => ['type' => 'text', 'label' => 'Bouton : postuler', 'max' => 30, 'default' => 'Postuler'],
                'lien_toutes' => ['type' => 'text', 'label' => 'Lien : toutes les offres', 'max' => 40, 'default' => 'Toutes les offres'],
            ],
        ],
        'corps' => [
            'label' => 'Corps de l’offre',
            'fields' => [
                'le_poste' => ['type' => 'text', 'label' => 'Titre : présentation', 'max' => 60, 'default' => 'Le poste'],
                'missions' => ['type' => 'text', 'label' => 'Titre : missions', 'max' => 60, 'default' => 'Vos missions'],
                'profil' => ['type' => 'text', 'label' => 'Titre : profil', 'max' => 60, 'default' => 'Votre profil'],
                'outils' => ['type' => 'text', 'label' => 'Titre : outils et savoir-faire', 'max' => 80, 'default' => 'Les outils et les savoir-faire du poste'],
                'avantages' => ['type' => 'text', 'label' => 'Titre : avantages', 'max' => 60, 'default' => 'Ce que nous vous offrons'],
            ],
        ],
        'formulaire' => [
            'label' => 'Formulaire de candidature',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 40, 'default' => 'Postuler'],
                'sous_titre_paris' => ['type' => 'text', 'label' => 'Lieu après le contrat', 'max' => 40, 'default' => 'à Paris'],
                'sous_titre_ref' => ['type' => 'text', 'label' => 'Préfixe de référence', 'max' => 20, 'default' => 'réf.'],
                'introduction' => ['type' => 'textarea', 'label' => 'Introduction', 'max' => 220, 'default' => 'Le formulaire prend deux minutes. Un e-mail confirme aussitôt la réception de votre candidature.'],
                'civilite_legende' => ['type' => 'text', 'label' => 'Civilité : libellé', 'max' => 40, 'default' => 'Civilité, facultatif'],
                'civilite_mme' => ['type' => 'text', 'label' => 'Civilité : Madame', 'max' => 20, 'default' => 'Mme'],
                'civilite_m' => ['type' => 'text', 'label' => 'Civilité : Monsieur', 'max' => 20, 'default' => 'M.'],
                'prenom' => ['type' => 'text', 'label' => 'Prénom : libellé', 'max' => 30, 'default' => 'Prénom'],
                'nom' => ['type' => 'text', 'label' => 'Nom : libellé', 'max' => 30, 'default' => 'Nom'],
                'email' => ['type' => 'text', 'label' => 'E-mail : libellé', 'max' => 30, 'default' => 'E-mail'],
                'telephone' => ['type' => 'text', 'label' => 'Téléphone : libellé', 'max' => 30, 'default' => 'Téléphone'],
                'cv_label' => ['type' => 'text', 'label' => 'CV : libellé', 'max' => 40, 'default' => 'Votre CV'],
                'cv_invite' => ['type' => 'text', 'label' => 'CV : invitation', 'max' => 80, 'default' => 'Choisissez votre CV ou déposez-le ici'],
                'cv_aide' => ['type' => 'text', 'label' => 'CV : formats et taille', 'max' => 80, 'default' => 'PDF, DOC ou DOCX, 5 Mo au plus'],
                'cv_retirer' => ['type' => 'text', 'label' => 'CV : bouton retirer', 'max' => 40, 'default' => 'Retirer ce fichier'],
                'message' => ['type' => 'text', 'label' => 'Message : libellé', 'max' => 60, 'default' => 'Un message ou un lien, facultatif'],
                'message_placeholder' => ['type' => 'text', 'label' => 'Message : exemple', 'max' => 100, 'default' => 'Votre portfolio, votre profil LinkedIn, vos disponibilités'],
                'consentement_texte' => ['type' => 'textarea', 'label' => 'Consentement : texte', 'max' => 220, 'default' => 'J’accepte que mes informations et mon CV servent à étudier ma candidature.'],
                'consentement_lien' => ['type' => 'text', 'label' => 'Consentement : lien confidentialité', 'max' => 60, 'default' => 'Politique de confidentialité'],
                'bouton_envoyer' => ['type' => 'text', 'label' => 'Bouton d’envoi', 'max' => 40, 'default' => 'Envoyer ma candidature'],
            ],
        ],
        'autres' => [
            'label' => 'D’autres postes',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre de section', 'max' => 60, 'default' => 'D’autres postes'],
            ],
        ],
    ],
];
