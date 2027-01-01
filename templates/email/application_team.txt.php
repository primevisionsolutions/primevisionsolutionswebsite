<?php

declare(strict_types=1);

/**
 * Gabarit texte brut de notification interne pour une nouvelle candidature.
 * Variables : $intro, $application, $civilityLabel, $cvNote, $adminUrl, $footer.
 */
$lines = [
    $intro,
    '',
    'Référence : ' . $application->reference,
    'Poste : ' . $application->offerTitle,
];
if ($application->offerRef !== null && $application->offerRef !== '') {
    $lines[] = 'Référence de l’offre : ' . $application->offerRef;
}
if ($civilityLabel !== '') {
    $lines[] = 'Civilité : ' . $civilityLabel;
}
$lines[] = 'Nom : ' . trim($application->firstName . ' ' . $application->lastName);
$lines[] = 'E-mail : ' . $application->email;
$lines[] = 'Téléphone : ' . $application->phone;
if ($application->message !== null && $application->message !== '') {
    $lines[] = '';
    $lines[] = $application->message;
}
$lines[] = '';
$lines[] = $cvNote;
if ($adminUrl !== '') {
    $lines[] = $adminUrl;
}
$lines[] = '';
$lines[] = $footer;

return implode("\n", $lines);
