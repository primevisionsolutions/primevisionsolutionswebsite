<?php

declare(strict_types=1);

/**
 * Gabarit texte brut de notification de nouvelle demande.
 * Variables : $intro, $lead, $meta, $footer.
 */
$lines = [
    $intro,
    '',
    'Référence : ' . $lead->reference,
    'Nom : ' . $lead->name,
    'E-mail : ' . $lead->email,
];
if ($lead->phone !== null && $lead->phone !== '') {
    $lines[] = 'Téléphone : ' . $lead->phone;
}
if ($lead->company !== null && $lead->company !== '') {
    $lines[] = 'Entreprise : ' . $lead->company;
}
if (($meta['service'] ?? '') !== '') {
    $lines[] = 'Service : ' . $meta['service'];
}
if (($meta['type'] ?? '') !== '') {
    $lines[] = 'Type : ' . $meta['type'];
}
if (($meta['budget'] ?? '') !== '') {
    $lines[] = 'Budget hors taxes : ' . $meta['budget'];
}
if (($meta['delay'] ?? '') !== '') {
    $lines[] = 'Délai : ' . $meta['delay'];
}
if (($meta['offer'] ?? '') !== '') {
    $lines[] = 'Formule : ' . $meta['offer'];
}
if (($meta['site'] ?? '') !== '') {
    $lines[] = 'Site actuel : ' . $meta['site'];
}
$lines[] = 'Source : ' . ($meta['source'] ?? $lead->source->value);
$lines[] = '';
$lines[] = $lead->message;
$lines[] = '';
$lines[] = $footer;

return implode("\n", $lines);
