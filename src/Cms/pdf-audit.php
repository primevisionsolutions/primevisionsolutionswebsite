<?php
declare(strict_types=1);

/**
 * Générateur natif PDF 1.4 — Rapport d'Audit de Site Web Prime Vision Solutions.
 * 100 % autonome en PHP 8+ (aucune dépendance externe), réutilisant les primitives
 * WinAnsi CP1252 et logo PNG RGBA (/SMask) de pdf-quote.php.
 */

require_once __DIR__.'/pdf-quote.php';

/** @deprecated Utiliser \App\Audit\AuditPdf::wrapUtf8(). */
function pvs_pdf_wrap_utf8(string $text, int $maxChars, int $maxLines = 2): array  { return \App\Audit\AuditPdf::wrapUtf8($text, $maxChars, $maxLines); }

/** @deprecated Utiliser \App\Audit\AuditPdf::build(). */
function pvs_pdf_build_audit(array $report, array $client = []): string  { return \App\Audit\AuditPdf::build($report, $client); }
