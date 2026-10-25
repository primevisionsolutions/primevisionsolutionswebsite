<?php
// Routes statiques : chemin => fichier de pages/ (sans .php).
// Routes dynamiques (services, /blog/<slug>, pages du CMS) : voir src/Core/Router.php.
return [
  '/'                 => 'index',
  '/services'         => 'services',
  '/tarifs'           => 'tarifs',
  '/simulateur'       => 'simulateur',
  '/simulateur-lead'  => 'simulateur-lead',
  '/simulateur-pdf'   => 'simulateur-pdf',
  '/audit-gratuit'       => 'audit-gratuit',
  '/audit-run'           => 'audit-run',
  '/audit-pdf'           => 'audit-pdf',
  '/audit-lead'          => 'audit-lead',
  '/demo-ia'             => 'demo-ia',
  '/configurateur-style' => 'configurateur-style',
  '/simulateur-mobile'   => 'simulateur-mobile',
  '/atelier-lead'        => 'atelier-lead',
  '/blog'             => 'blog',
  '/about'            => 'about',
  '/contact'          => 'contact',
  '/mentions-legales' => 'mentions-legales',
  '/confidentialite'  => 'confidentialite',
  '/chatbot-lead'     => 'chatbot-lead',
  '/chatbot-ask'      => 'chatbot-ask',
  '/newsletter'       => 'newsletter',
  '/sitemap.xml'      => 'sitemap',
  '/realisations'     => 'realisations',
];
