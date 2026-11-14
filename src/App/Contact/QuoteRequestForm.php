<?php

declare(strict_types=1);

namespace App\Contact;

use App\Http\Request;
use App\Support\Text;
use App\Support\Translator;

/**
 * Champs du formulaire de devis : pré-remplissage depuis l'URL, lecture de l'envoi et validation.
 *
 * Les valeurs sont un tableau « champ => texte » directement réaffichable par la vue.
 */
final class QuoteRequestForm
{
    private const EMPTY = ['nom' => '', 'email' => '', 'tel' => '', 'entreprise' => '', 'service' => '', 'message' => '', 'site' => '', 'offre' => ''];

    /**
     * @param array<string, mixed> $services catalogue des services (code => fiche)
     */
    public function __construct(
        private readonly QuoteOptions $options,
        private readonly array $services,
        private readonly Translator $t,
    ) {}

    public function options(): QuoteOptions
    {
        return $this->options;
    }

    public function knowsService(string $code): bool
    {
        return isset($this->services[$code]) || $code === 'autre';
    }

    /**
     * Valeurs initiales : service, offre, budget, délai et message peuvent être suggérés par l'URL
     * (liens « Demander un devis » des pages services, tarifs, simulateur…).
     *
     * @return array<string, string>
     */
    public function prefill(Request $request): array
    {
        $v = self::EMPTY + QuoteOptions::DEFAULTS;
        if ($this->knowsService($request->query('service'))) {
            $v['service'] = $request->query('service');
        }
        if ($request->query('offre') !== '') {
            $v['offre'] = self::offer($request->query('offre'));
        }
        foreach (['budget', 'delai'] as $question) {
            if (isset($this->options->choices($question)[$request->query($question)])) {
                $v[$question] = $request->query($question);
            }
        }
        if ($request->query('msg') !== '' && !$request->isMethod('POST')) {
            $v['message'] = mb_substr(Text::body($request->query('msg')), 0, 1500);
        }

        return $v;
    }

    /**
     * Valeurs envoyées (nettoyées) ; une réponse de qualification inconnue reprend sa valeur par défaut.
     *
     * @return array<string, string>
     */
    public function submitted(Request $request): array
    {
        $v = self::EMPTY + QuoteOptions::DEFAULTS;
        foreach (['nom', 'email', 'tel', 'entreprise', 'service', 'site', 'offre'] as $field) {
            $v[$field] = Text::line($request->post($field));
        }
        $v['message'] = Text::body($request->post('message'));
        $v['offre'] = self::offer($v['offre']);
        foreach (QuoteOptions::DEFAULTS as $question => $default) {
            $answer = $request->post($question);
            $v[$question] = isset($this->options->choices($question)[$answer]) ? $answer : $default;
        }
        if ($v['site'] !== '' && !preg_match('#^https?://#i', $v['site'])) {
            $v['site'] = 'https://'.$v['site'];
        }

        return $v;
    }

    /**
     * Erreurs de saisie, dans l'ordre d'affichage du formulaire (hors vérification anti-robot).
     *
     * @param array<string, string> $v
     *
     * @return array<string, string>
     */
    public function validate(array $v, bool $consent): array
    {
        $err = [];
        if ($v['nom'] === '' || mb_strlen($v['nom']) > 190) {
            $err['nom'] = $this->t->get('ct.e.nom');
        }
        if (mb_strlen($v['email']) > 254 || !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
            $err['email'] = $this->t->get('ct.e.email');
        }
        if ($v['tel'] !== '' && !preg_match('/^[0-9 +().\-]{6,25}$/', $v['tel'])) {
            $err['tel'] = $this->t->get('ct.e.tel');
        }
        if (mb_strlen($v['entreprise']) > 190) {
            $err['entreprise'] = '190 max';
        }
        if (!$this->knowsService($v['service'])) {
            $err['service'] = $this->t->get('ct.e.service');
        }
        if (mb_strlen($v['message']) < 10) {
            $err['message'] = $this->t->get('ct.e.msg_min');
        } elseif (mb_strlen($v['message']) > 3000) {
            $err['message'] = $this->t->get('ct.e.msg_max');
        }
        if ($v['site'] !== '' && (mb_strlen($v['site']) > 200 || !preg_match('#^https?://[^\s/]+\.[^\s/]{2,}(/\S*)?$#i', $v['site']))) {
            $err['site'] = $this->t->get('ct.e.site');
        }
        if (!$consent) {
            $err['consent'] = $this->t->get('ct.e.consent');
        }

        return $err;
    }

    /** Nom de l'offre choisie sur la page tarifs (texte court, sans balise). */
    private static function offer(string $value): string
    {
        return mb_substr(trim(strip_tags(Text::line($value))), 0, 60);
    }
}
