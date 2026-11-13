<?php
// Valeurs par défaut du site. Les coordonnées modifiées depuis /admin (cms « settings ») les remplacent.
return [
  'name'   => 'Prime Vision Solutions',
  'email'  => 'contact@primevisionsolutions.fr',
  'phone'  => '',
  'street' => '25 rue de Ponthieu',
  'city'   => '75008 Paris, France',
  // Mentions légales (LCEN) : à compléter ici ou dans /admin « Coordonnées et accès ».
  'legal_form'      => '', // ex. « SAS » ou « SARL »
  'legal_capital'   => '', // ex. « 1 000 € »
  'legal_rcs'       => '', // ex. « RCS Paris 130 493 273 »
  'legal_publisher' => '', // directeur ou directrice de la publication (nom et prénom)
  // Réglages de transparence et réassurance (modifiables depuis /admin).
  'show_clients'          => false,
  'show_reassurance'      => true,
  'show_prototype_notice' => true,
  // Une valeur vide masque l'icône correspondante.
  'social' => [
    'facebook'  => ['Facebook',  'https://www.facebook.com/primevisionsolutions.fr'],
    'instagram' => ['Instagram', 'https://www.instagram.com/prime_vision_solutions'],
    'linkedin'  => ['LinkedIn',  'https://www.linkedin.com/company/prime-vision-solutions-france'],
  ],
];
