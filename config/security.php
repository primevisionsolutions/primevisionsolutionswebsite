<?php
// Politique de sécurité HTTP appliquée à toutes les pages (voir src/Core/Security.php).
return [
  'hsts' => true,
  'csp'  => [
    'default-src'     => ["'self'"],
    'script-src'      => ["'self'", "'unsafe-inline'", 'https://challenges.cloudflare.com'],
    'style-src'       => ["'self'", "'unsafe-inline'", 'https://fonts.googleapis.com'],
    'font-src'        => ["'self'", 'https://fonts.gstatic.com'],
    'img-src'         => ["'self'", 'data:', 'https:'],
    'connect-src'     => ["'self'", 'https://challenges.cloudflare.com'],
    'frame-src'       => ['https://challenges.cloudflare.com'],
    'object-src'      => ["'none'"],
    'base-uri'        => ["'self'"],
    'form-action'     => ["'self'"],
    'frame-ancestors' => ["'self'"],
  ],
  'permissions' => 'camera=(), microphone=(), geolocation=(), payment=()',
];
