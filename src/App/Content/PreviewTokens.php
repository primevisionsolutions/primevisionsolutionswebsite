<?php

namespace App\Content;

require_once \dirname(__DIR__, 2).'/Cms/cms.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Cms/cms.php (les fonctions historiques restent disponibles comme façades).
 */
final class PreviewTokens
{
  public static function secret(): string {
    static $secret = null;
    if ($secret !== null) return $secret;
    $stored = \App\Cms\CmsStore::json('preview_secret.json');
    if (!empty($stored['secret']) && is_string($stored['secret']) && strlen($stored['secret']) >= 32) {
      return $secret = $stored['secret'];
    }
    $generated = bin2hex(random_bytes(32));
    if (\App\Cms\CmsStore::save('preview_secret.json', ['secret' => $generated, 'created_at' => date('Y-m-d H:i:s')])) {
      return $secret = $generated;
    }
    $cfg = function_exists('app_config') ? \App\Support\AppConfig::all() : [];
    return $secret = hash('sha256', 'pvs-preview-fallback|'.json_encode($cfg).'|'.ROOT_PATH);
  }

  public static function token(string $type, string $slug): string {
    return substr(hash_hmac('sha256', $type.':'.$slug, self::secret()), 0, 32);
  }

  public static function isValid(string $type, string $slug, string $given): bool {
    return $slug !== '' && $given !== '' && hash_equals(self::token($type, $slug), $given);
  }
}
