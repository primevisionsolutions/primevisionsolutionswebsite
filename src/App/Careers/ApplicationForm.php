<?php

declare(strict_types=1);

namespace App\Careers;

use App\Http\Request;
use App\Support\Lang;
use App\Support\Text;

/**
 * Formulaire de candidature : lecture de l'envoi, validation des coordonnées et messages localisés (FR / EN / IT).
 */
final class ApplicationForm
{
    public const EMPTY = ['civility' => '', 'last_name' => '', 'first_name' => '', 'phone' => '', 'email' => '', 'message' => ''];

    /**
     * Messages d'erreur dans la langue de la page.
     *
     * @return array<string, string>
     */
    public static function messages(Lang $lang): array
    {
        return [
            'session' => $lang->pick('Votre session a expiré. Rechargez la page puis renvoyez votre candidature.', 'Your session expired. Please reload the page and submit your application again.', 'La sessione è scaduta. Ricarica la pagina e invia nuovamente la candidatura.'),
            'rate' => $lang->pick('Trop de candidatures envoyées récemment. Veuillez patienter quelques minutes.', 'Too many applications submitted recently. Please wait a few minutes before trying again.', 'Troppe candidature inviate di recente. Attendi qualche minuto prima di riprovare.'),
            'closed' => $lang->pick('Cette offre est actuellement clôturée aux nouvelles candidatures.', 'This position is currently closed to new applications.', 'Questa posizione non accetta più nuove candidature.'),
            'last_name' => $lang->pick('Veuillez indiquer votre nom.', 'Please enter your last name.', 'Inserisci il tuo cognome.'),
            'first_name' => $lang->pick('Veuillez indiquer votre prénom.', 'Please enter your first name.', 'Inserisci il tuo nome.'),
            'phone' => $lang->pick('Veuillez indiquer un numéro de téléphone valide.', 'Please enter a valid phone number.', 'Inserisci un numero di telefono valido.'),
            'email' => $lang->pick('Veuillez indiquer une adresse e-mail valide.', 'Please enter a valid email address.', 'Inserisci un indirizzo email valido.'),
            'cv_missing' => $lang->pick('Veuillez joindre votre CV (format PDF, DOC ou DOCX).', 'Please attach your resume / CV (PDF, DOC or DOCX).', 'Allega il tuo CV (PDF, DOC o DOCX).'),
            'cv_size' => $lang->pick('Votre CV dépasse la taille maximale autorisée (5 Mo).', 'Your CV exceeds the 5 MB maximum size.', 'Il file del CV supera la dimensione massima consentita di 5 MB.'),
            'cv_format' => $lang->pick('Format non accepté. Veuillez déposer un fichier PDF, DOC ou DOCX valide.', 'Unsupported file format. Please upload a valid PDF, DOC or DOCX file.', 'Formato non supportato. Carica un file PDF, DOC o DOCX valido.'),
            'cv_upload' => $lang->pick('Le téléversement du CV a échoué. Veuillez sélectionner à nouveau votre fichier.', 'An error occurred while uploading your CV. Please select the file again.', 'Errore durante il caricamento del CV. Seleziona nuovamente il file.'),
            'captcha' => $lang->pick('Réponse anti-robot incorrecte. Veuillez résoudre le nouveau calcul.', 'Incorrect verification answer. Please solve the new math check.', 'Risposta di verifica non corretta. Risolvi il nuovo calcolo.'),
            'consent' => $lang->pick('Veuillez cocher la case de consentement RGPD pour envoyer votre candidature.', 'Please check the consent box to submit your application.', 'Spunta la casella di consenso per inviare la candidatura.'),
            'save' => $lang->pick('Votre candidature n’a pas pu être enregistrée. Réessayez dans quelques instants.', 'Unable to save your application right now. Please try again shortly.', 'Impossibile registrare la candidatura in questo momento. Riprova tra poco.'),
        ];
    }

    /**
     * Valeurs envoyées, nettoyées.
     *
     * @return array<string, string>
     */
    public static function submitted(Request $request): array
    {
        $civility = $request->post('civility');

        return [
            'civility' => in_array($civility, ['M.', 'Mme'], true) ? $civility : '',
            'last_name' => Text::line($request->post('last_name')),
            'first_name' => Text::line($request->post('first_name')),
            'phone' => Text::line($request->post('phone')),
            'email' => strtolower(Text::line($request->post('email'))),
            'message' => Text::body($request->post('message')),
        ];
    }

    /**
     * Erreurs sur les coordonnées et le consentement, dans l'ordre du formulaire.
     *
     * @param array<string, string> $v
     * @param array<string, string> $messages
     *
     * @return array<string, string>
     */
    public static function validate(array $v, bool $consent, array $messages): array
    {
        $err = [];
        if ($v['last_name'] === '' || mb_strlen($v['last_name']) > 100) {
            $err['last_name'] = $messages['last_name'];
        }
        if ($v['first_name'] === '' || mb_strlen($v['first_name']) > 100) {
            $err['first_name'] = $messages['first_name'];
        }
        if ($v['phone'] === '' || !Text::isPhone($v['phone'])) {
            $err['phone'] = $messages['phone'];
        }
        if ($v['email'] === '' || mb_strlen($v['email']) > 254 || !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
            $err['email'] = $messages['email'];
        }
        if (!$consent) {
            $err['consent'] = $messages['consent'];
        }

        return $err;
    }
}
