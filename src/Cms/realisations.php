<?php
// Réalisations : données (CMS) et petites fonctions d'affichage.
// Stockage : MySQL (clé « realisation:<slug> ») ou JSON de transition (storage/data/realisations/<slug>.json).

/** @deprecated Utiliser \App\Content\Portfolio::all(). */
function real_all(): array  { return \App\Content\Portfolio::all(); }
/** @deprecated Utiliser \App\Content\Portfolio::published(). */
function real_public(): array  { return \App\Content\Portfolio::published(); }
/** @deprecated Utiliser \App\Content\Portfolio::isPrototype(). */
function real_is_prototype(array $r): bool  { return \App\Content\Portfolio::isPrototype($r); }

/** @deprecated Utiliser \App\Content\Portfolio::shortWords(). */
function real_short_words(string $text, int $max): string  { return \App\Content\Portfolio::shortWords($text, $max); }

/** @deprecated Utiliser \App\Content\Portfolio::seoTitle(). */
function real_seo_title(array $r, ?string $lang = null): string  { return \App\Content\Portfolio::seoTitle($r, $lang); }

/** @deprecated Utiliser \App\Content\Portfolio::seoDesc(). */
function real_seo_desc(array $r, string $svcName = ''): string  { return \App\Content\Portfolio::seoDesc($r, $svcName); }

/** @deprecated Utiliser \App\Content\Portfolio::imgAlt(). */
function real_img_alt(array $r, string $file, int $pos = 1, ?string $lang = null): string  { return \App\Content\Portfolio::imgAlt($r, $file, $pos, $lang); }

/** @deprecated Utiliser \App\Content\Portfolio::imgOk(). */
function real_img_ok(string $f): bool  { return \App\Content\Portfolio::imgOk($f); }
/** @deprecated Utiliser \App\Content\Portfolio::imgUrl(). */
function real_img_url(string $f): string  { return \App\Content\Portfolio::imgUrl($f); }
/** @deprecated Utiliser \App\Content\Portfolio::img(). */
function real_img(string $f, string $alt = '', string $cls = '', bool $lazy = true): string  { return \App\Content\Portfolio::img($f, $alt, $cls, $lazy); }

/** @deprecated Utiliser \App\Content\Portfolio::ogImageMeta(). */
function real_og_image_meta(string $f): array  { return \App\Content\Portfolio::ogImageMeta($f); }

/** @deprecated Utiliser \App\Content\Portfolio::bodyWithWebp(). */
function real_body_with_webp(string $html): string  { return \App\Content\Portfolio::bodyWithWebp($html); }

// Carte cliquable (page /realisations, accueil, réalisations liées).
/** @deprecated Utiliser \App\Content\Portfolio::card(). */
function real_card(array $r, array $services, $i = 0): string  { return \App\Content\Portfolio::card($r, $services, $i); }