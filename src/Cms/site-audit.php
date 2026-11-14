<?php
declare(strict_types=1);

/** @deprecated Utiliser \App\Audit\AuditEngine::secret(). */
function pvs_audit_secret(): string  { return \App\Audit\AuditEngine::secret(); }

/** @deprecated Utiliser \App\Audit\AuditEngine::sign(). */
function pvs_audit_sign(array $report): string  { return \App\Audit\AuditEngine::sign($report); }

/** @deprecated Utiliser \App\Audit\AuditEngine::verify(). */
function pvs_audit_verify(array $report, string $sig): bool  { return \App\Audit\AuditEngine::verify($report, $sig); }

/** @deprecated Utiliser \App\Audit\AuditEngine::isPublicIp(). */
function pvs_audit_is_public_ip(string $ip): bool  { return \App\Audit\AuditEngine::isPublicIp($ip); }

/** @deprecated Utiliser \App\Audit\AuditEngine::resolvePublicIp(). */
function pvs_audit_resolve_public_ip(string $host): ?string  { return \App\Audit\AuditEngine::resolvePublicIp($host); }

/** @deprecated Utiliser \App\Audit\AuditEngine::normalizeUrl(). */
function pvs_audit_normalize_url(string $raw, ?string $lang = null): array  { return \App\Audit\AuditEngine::normalizeUrl($raw, $lang); }

/** @deprecated Utiliser \App\Audit\AuditEngine::httpGet(). */
function pvs_audit_http_get(string $url, int $timeoutSec = 7, int $maxBytes = 1572864, int $maxRedirects = 4, ?string $lang = null): array  { return \App\Audit\AuditEngine::httpGet($url, $timeoutSec, $maxBytes, $maxRedirects, $lang); }

/** @deprecated Utiliser \App\Audit\AuditEngine::toUtf8(). */
function pvs_audit_to_utf8(string $html, string $contentTypeHeader = ''): string  { return \App\Audit\AuditEngine::toUtf8($html, $contentTypeHeader); }

/** @deprecated Utiliser \App\Audit\AuditEngine::detectTech(). */
function pvs_audit_detect_tech(string $html, array $headers, ?string $lang = null): array  { return \App\Audit\AuditEngine::detectTech($html, $headers, $lang); }

/** @deprecated Utiliser \App\Audit\AuditEngine::recommendations(). */
function pvs_audit_recommendations(
  array $pillars,
  bool $hasChatbot,
  bool $isEcommerce,
  array $services = [],
  array $tarifs = [],
  array $slugs = [],
  ?string $lang = null
): array  { return \App\Audit\AuditEngine::recommendations($pillars, $hasChatbot, $isEcommerce, $services, $tarifs, $slugs, $lang); }

/** @deprecated Utiliser \App\Audit\AuditEngine::evaluate(). */
function pvs_audit_evaluate(
  array $probe,
  array $services = [],
  array $tarifs = [],
  array $slugs = [],
  ?string $lang = null
): array  { return \App\Audit\AuditEngine::evaluate($probe, $services, $tarifs, $slugs, $lang); }

/** @deprecated Utiliser \App\Audit\AuditEngine::demoProbe(). */
function pvs_audit_demo_probe(string $preset): array  { return \App\Audit\AuditEngine::demoProbe($preset); }

/** @deprecated Utiliser \App\Audit\AuditEngine::cacheDir(). */
function pvs_audit_cache_dir(): string  { return \App\Audit\AuditEngine::cacheDir(); }

/** @deprecated Utiliser \App\Audit\AuditEngine::rateAllow(). */
function pvs_audit_rate_allow(string $clientIp, int $limit = 15, int $windowSec = 300): bool  { return \App\Audit\AuditEngine::rateAllow($clientIp, $limit, $windowSec); }

/** @deprecated Utiliser \App\Audit\AuditEngine::cacheGet(). */
function pvs_audit_cache_get(string $targetUrl, string $catalogHash, int $ttlSec = 300): ?array  { return \App\Audit\AuditEngine::cacheGet($targetUrl, $catalogHash, $ttlSec); }

/** @deprecated Utiliser \App\Audit\AuditEngine::cachePut(). */
function pvs_audit_cache_put(string $targetUrl, string $catalogHash, array $report, int $ttlSec = 300): void  { \App\Audit\AuditEngine::cachePut($targetUrl, $catalogHash, $report, $ttlSec); }

/** @deprecated Utiliser \App\Audit\AuditEngine::analyze(). */
function pvs_audit_analyze(
  string $rawInput,
  array $services = [],
  array $tarifs = [],
  array $slugs = [],
  int $cacheTtl = 300,
  ?string $lang = null
): array  { return \App\Audit\AuditEngine::analyze($rawInput, $services, $tarifs, $slugs, $cacheTtl, $lang); }

/** @deprecated Utiliser \App\Audit\AuditEngine::textSummary(). */
function pvs_audit_text_summary(array $report, string $clientNote = ''): string  { return \App\Audit\AuditEngine::textSummary($report, $clientNote); }
