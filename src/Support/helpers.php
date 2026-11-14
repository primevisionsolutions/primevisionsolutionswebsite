<?php
// Fonctions utilitaires partagées (affichage, images, anti-spam, configuration privée).

// Configuration privée (config/app.php ; config/app.local.php en local). Jamais publique.
/** @deprecated Utiliser \App\Support\AppConfig::all(). */
function app_config(): array  { return \App\Support\AppConfig::all(); }

// Adresses déjà prises par les routes du site : une page créée dans /admin ne peut pas les utiliser.
/** @deprecated Utiliser \App\Support\AppConfig::isReservedRoute(). */
function route_reserved(string $s): bool  { return \App\Support\AppConfig::isReservedRoute($s); }

// Échappement HTML
if (!function_exists('e')) {
  function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
}
/** @deprecated Utiliser \App\View\Html::svg(). */
function svg(string $n, string $cls = ''): string  { return \App\View\Html::svg($n, $cls); }
// Dimensions intrinsèques d'une image publique (mises en cache en mémoire pour éviter tout CLS).
/** @deprecated Utiliser \App\View\Html::imgDims(). */
function img_dims(string $relPath): string  { return \App\View\Html::imgDims($relPath); }
/** @deprecated Utiliser \App\View\Html::photo(). */
function photo(string $n, string $alt = '', string $cls = '', bool $lazy = true): string  { return \App\View\Html::photo($n, $alt, $cls, $lazy); }
/** @deprecated Utiliser \App\View\Html::vis(). */
function vis(string $k, string $cls = '', string $alt = ''): string  { return \App\View\Html::vis($k, $cls, $alt); }
/** @deprecated Utiliser \App\View\Html::parallaxImg(). */
function parallax_img(string $n, string $par = '-.05'): string  { return \App\View\Html::parallaxImg($n, $par); }
/** @deprecated Utiliser \App\View\Html::icon(). */
function icon(string $n): string  { return \App\View\Html::icon($n); }
/** @deprecated Utiliser \App\View\Html::socialIcon(). */
function social_icon(string $k): string  { return \App\View\Html::socialIcon($k); }
/** @deprecated Utiliser \App\Support\Format::seoTrim(). */
function seo_trim(string $s, int $max, string $ellipsis = '…'): string  { return \App\Support\Format::seoTrim($s, $max, $ellipsis); }
/** @deprecated Utiliser \App\Support\Format::euro(). */
function euro(int $n): string  { return \App\Support\Format::euro($n); }

/** @deprecated Utiliser \App\Support\Format::stripMarkdownFences(). */
function pvs_strip_markdown_fences(string $html): string  { return \App\Support\Format::stripMarkdownFences($html); }

/** @deprecated Utiliser \App\Infrastructure\Security\Turnstile::verify(). */
function turnstile_verify(string $token): bool  { return \App\Infrastructure\Security\Turnstile::verify($token); }
