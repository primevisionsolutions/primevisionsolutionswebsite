<?php

declare(strict_types=1);

return [
    'demande' => [
        'objet' => 'New enquiry: {reference}',
        'introduction' => 'A new enquiry has been submitted on the website.',
        'pied' => 'Prime Vision Solutions',
    ],
    'newsletter' => [
        'objet' => 'Confirm your newsletter subscription',
        'corps' => "Hello,\nA subscription to the Prime Vision Solutions newsletter was requested for this email address.\nTo confirm it, open this link: {lien}\nIf you did not make this request, please ignore this message: you will not receive the newsletter.",
    ],
    'candidature_equipe' => [
        'objet' => 'New application: {reference}',
        'introduction' => 'A new job application has been submitted on the website.',
        'cv_note' => 'The CV is available in the dashboard.',
        'pied' => 'Prime Vision Solutions',
    ],
    'candidature_candidat' => [
        'objet' => 'We have received your application: {reference}',
        'corps' => "Hello {prenom},\nWe have received your application for the role “{poste}”.\nYour reference: {reference}.\nWe will review it and get back to you by email or phone.",
        'pied' => 'Prime Vision Solutions',
    ],
    'audit_resume' => [
        'titre' => 'Audit summary',
        'site' => 'Website',
        'note' => 'Score',
        'domaines' => 'Areas',
        'priorites' => 'Three priorities',
        'aucune_priorite' => 'No urgent issues.',
        'priorite_visiteur' => 'Stated priority',
    ],
    'estimation_resume' => [
        'titre' => 'Budget estimator summary',
        'projet' => 'Project',
        'detail' => 'Details',
        'compris' => 'Included',
        'fourchette' => 'Price range excl. VAT',
        'delai' => 'Timeline',
        'suivi' => 'Ongoing support',
        'sans_forfait' => 'No plan',
        'note_visiteur' => 'Additional details',
    ],
    'application_resume' => [
        'titre' => 'Mobile app estimate',
        'application' => 'App',
        'taille' => 'Size',
        'technique' => 'Tech stack',
        'fonctions' => 'Features',
        'aucune' => 'None',
        'publication' => 'App store publication',
        'apparence' => 'Appearance',
        'clair' => 'light mode',
        'sombre' => 'dark mode',
        'oui' => 'Yes',
        'non' => 'No',
        'fourchette' => 'Price range excl. VAT',
        'delai' => 'Timeline',
        'note_visiteur' => 'Visitor notes',
    ],
    'demo_resume' => [
        'titre' => 'Assistant enquiry, from the AI demo',
        'metier' => 'Business',
        'note_visiteur' => 'Customer questions',
    ],
    'style_resume' => [
        'titre' => 'Style chosen in the configurator',
        'projet' => 'Project type',
        'note_visiteur' => 'Visitor notes',
    ],
];
