<?php
// Routes statiques : chemin => fichier de pages/ (sans .php).
// Routes dynamiques (services, /blog/<slug>, pages du CMS) : voir src/Core/Router.php.
return [
  '/'                 => 'index',
  '/services'         => 'services',
  '/tarifs'           => 'tarifs',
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
