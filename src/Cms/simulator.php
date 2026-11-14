<?php
declare(strict_types=1);

/** @deprecated Utiliser \App\Simulator\Pricing::round10(). */
function pvs_sim_round10(float $n): int  { return \App\Simulator\Pricing::round10($n); }

/** @deprecated Utiliser \App\Simulator\Pricing::offerPrice(). */
function pvs_sim_offer_price(array $tarifs, string $code, int $idx, int $fallback): int  { return \App\Simulator\Pricing::offerPrice($tarifs, $code, $idx, $fallback); }

/** @deprecated Utiliser \App\Simulator\Pricing::schema(). */
function pvs_sim_schema(array $services, array $tarifs, array $slugs, ?string $lang = null): array  { return \App\Simulator\Pricing::schema($services, $tarifs, $slugs, $lang); }

/** @deprecated Utiliser \App\Simulator\Pricing::formatDelay(). */
function pvs_sim_format_delay(int $wMin, int $wMax, ?string $lang = null): string  { return \App\Simulator\Pricing::formatDelay($wMin, $wMax, $lang); }

/** @deprecated Utiliser \App\Simulator\Pricing::compute(). */
function pvs_sim_compute(array $input, array $services, array $tarifs, array $slugs, ?string $lang = null): array  { return \App\Simulator\Pricing::compute($input, $services, $tarifs, $slugs, $lang); }

/** @deprecated Utiliser \App\Simulator\Pricing::textSummary(). */
function pvs_sim_text_summary(array $calc, string $ref, string $note = ''): string  { return \App\Simulator\Pricing::textSummary($calc, $ref, $note); }
