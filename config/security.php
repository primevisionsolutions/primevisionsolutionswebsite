<?php
// Politique de sécurité HTTP appliquée à toutes les pages (voir src/Core/Security.php).
return [
  'hsts' => true,
  // 2 ans + preload : le domaine peut ensuite être inscrit sur https://hstspreload.org
  // (à faire seulement quand TOUS les sous-domaines sont servis en HTTPS).
  'hsts_value' => 'max-age=63072000; includeSubDomains; preload',
  'csp'  => [
    'default-src'     => ["'self'"],
    // Pas de 'unsafe-inline' : les rares scripts inline portent un nonce (Security::nonceAttr()), ajouté automatiquement ici.
    'script-src'      => ["'self'", 'https://challenges.cloudflare.com'],
    'style-src'       => ["'self'", "'unsafe-inline'"],
    'font-src'        => ["'self'"],
    'img-src'         => ["'self'", 'data:', 'https:'],
    'connect-src'     => ["'self'", 'https://challenges.cloudflare.com'],
    'frame-src'       => ['https://challenges.cloudflare.com'],
    'object-src'      => ["'none'"],
    'base-uri'        => ["'self'"],
    'form-action'     => ["'self'"],
    'frame-ancestors' => ["'self'"],
    'upgrade-insecure-requests' => [],
  ],
  'permissions' => 'camera=(), microphone=(), geolocation=(), payment=()',
];
