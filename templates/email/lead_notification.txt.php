<?php

declare(strict_types=1);

/**
 * Gabarit texte brut de notification de nouvelle demande.
 * Variables : $intro, $lead, $footer.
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
if ($lead->serviceCode !== null && $lead->serviceCode !== '') {
    $lines[] = 'Service : ' . $lead->serviceCode;
}
$lines[] = 'Source : ' . $lead->source->value;
$lines[] = '';
$lines[] = $lead->message;
$lines[] = '';
$lines[] = $footer;

return implode("\n", $lines);
