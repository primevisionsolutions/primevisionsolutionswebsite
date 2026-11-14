<?php

namespace App\Cms;

require_once \dirname(__DIR__, 2).'/Cms/cms.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Cms/cms.php (les fonctions historiques restent disponibles comme façades).
 */
final class TrustSettings
{
  public static function defaultReassuranceText(string $lang = 'fr'): string {
    return match (strtolower(trim($lang))) {
      'en' => 'Technologies: Symfony · Angular · Flutter · React Native · Power BI — French-registered company, SIRET 130 493 273 — Offices: 25 rue de Ponthieu, 75008 Paris',
      'it' => 'Tecnologie: Symfony · Angular · Flutter · React Native · Power BI — Società registrata in Francia, SIRET 130 493 273 — Uffici: 25 rue de Ponthieu, 75008 Paris',
      default => 'Technologies : Symfony · Angular · Flutter · React Native · Power BI — Société française, SIRET 130 493 273 — Bureaux : 25 rue de Ponthieu, 75008 Paris',
    };
  }

  public static function reassuranceText(?string $lang = null): string {
    $l = strtolower(trim($lang ?? (function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr')));
    if ($l === '') $l = 'fr';
    $def = self::defaultReassuranceText($l);
    if (function_exists('pvs_db_texts_for_lang')) {
      $dbTexts = \App\I18n\SiteTexts::storedTexts($l);
      if (isset($dbTexts['home.reassure.text']) && trim($dbTexts['home.reassure.text']) !== '') {
        return trim($dbTexts['home.reassure.text']);
      }
    }
    if (function_exists('t') && (!function_exists('pvs_current_lang') || $l === \App\I18n\Languages::current())) {
      $val = trim((string)\App\I18n\SiteTexts::get('home.reassure.text', $def));
      if ($val !== '') return $val;
    }
    return $def;
  }

  public static function all(): array {
    $s = \App\Cms\CmsStore::json('settings.json');
    $c = \App\Cms\CmsStore::json('clients.json');
    $showClients = array_key_exists('show_clients', $s)
      ? !empty($s['show_clients'])
      : (array_key_exists('enabled', $c) ? !empty($c['enabled']) : false);
    // Activé par défaut même lorsque le setting est encore absent de la base de données.
    $showReassurance = array_key_exists('show_reassurance', $s)
      ? !empty($s['show_reassurance'])
      : true;
    $showProtoNotice = array_key_exists('show_prototype_notice', $s)
      ? !empty($s['show_prototype_notice'])
      : true;
    $showRelatedLinks = array_key_exists('show_related_links', $s)
      ? !empty($s['show_related_links'])
      : true;
    $showAuthors = array_key_exists('show_authors', $s)
      ? !empty($s['show_authors'])
      : false;
    $enablePublicCache = array_key_exists('enable_public_cache', $s)
      ? !empty($s['enable_public_cache'])
      : true;
    $showSeoEditorial = array_key_exists('show_seo_editorial_blocks', $s)
      ? !empty($s['show_seo_editorial_blocks'])
      : true;
    return [
      'show_clients'              => $showClients,
      'show_reassurance'          => $showReassurance,
      'show_prototype_notice'     => $showProtoNotice,
      'show_related_links'        => $showRelatedLinks,
      'show_authors'              => $showAuthors,
      'enable_public_cache'       => $enablePublicCache,
      'show_seo_editorial_blocks' => $showSeoEditorial,
    ];
  }

  public static function save(array $patch): bool {
    $s = \App\Cms\CmsStore::json('settings.json');
    $defaults = require CONFIG_PATH.'/site.php';
    $s += [
      'email'                     => $defaults['email'],
      'phone'                     => $defaults['phone'],
      'street'                    => $defaults['street'],
      'city'                      => $defaults['city'],
      'facebook'                  => $defaults['social']['facebook'][1] ?? '',
      'instagram'                 => $defaults['social']['instagram'][1] ?? '',
      'linkedin'                  => $defaults['social']['linkedin'][1] ?? '',
      'schema_address'            => true,
      'show_reassurance'          => true,
      'show_prototype_notice'     => true,
      'show_related_links'        => true,
      'show_authors'              => false,
      'enable_public_cache'       => true,
      'show_seo_editorial_blocks' => true,
    ];
    foreach (['show_clients', 'show_reassurance', 'show_prototype_notice', 'show_related_links', 'show_authors', 'enable_public_cache', 'show_seo_editorial_blocks'] as $k) {
      if (array_key_exists($k, $patch)) $s[$k] = (bool)$patch[$k];
    }
    $ok = \App\Cms\CmsStore::save('settings.json', $s);
    if (array_key_exists('show_clients', $patch)) {
      $c = \App\Cms\CmsStore::json('clients.json');
      $c['enabled'] = (bool)$patch['show_clients'];
      if (!isset($c['title'])) $c['title'] = 'Ils nous font confiance';
      if (!isset($c['items']) || !is_array($c['items'])) $c['items'] = [];
      \App\Cms\CmsStore::save('clients.json', $c);
    }
    return $ok;
  }
}
