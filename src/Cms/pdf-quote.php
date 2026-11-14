<?php
declare(strict_types=1);

/** @deprecated Utiliser \App\Simulator\QuotePdf::winansi(). */
function pvs_pdf_winansi(string $s): string  { return \App\Simulator\QuotePdf::winansi($s); }

/** @deprecated Utiliser \App\Simulator\QuotePdf::truncate(). */
function pvs_pdf_truncate(string $s, int $max): string  { return \App\Simulator\QuotePdf::truncate($s, $max); }

/** @deprecated Utiliser \App\Simulator\QuotePdf::loadLogo(). */
function pvs_pdf_load_logo(string $pngPath): ?array  { return \App\Simulator\QuotePdf::loadLogo($pngPath); }

/** @deprecated Utiliser \App\Simulator\QuotePdf::build(). */
function pvs_pdf_build_quote(array $calc, array $client, array $company, string $ref): string  { return \App\Simulator\QuotePdf::build($calc, $client, $company, $ref); }
