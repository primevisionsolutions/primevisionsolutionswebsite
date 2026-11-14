<?php

namespace App\Infrastructure\Security;

require_once \dirname(__DIR__, 3).'/Support/helpers.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Support/helpers.php (les fonctions historiques restent disponibles comme façades).
 */
final class Turnstile
{
  public static function verify(string $token): bool {
    if ($token === '' || strlen($token) > 2048 || TURNSTILE_SECRET === '') return false;
    $url  = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    $data = http_build_query(['secret'=>TURNSTILE_SECRET, 'response'=>$token, 'remoteip'=>$_SERVER['REMOTE_ADDR'] ?? '']);
    $res = false;
    if (function_exists('curl_init')) {
      $c = curl_init($url);
      $opts = [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $data,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
      ];
      if (defined('CURLPROTO_HTTPS')) $opts[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
      curl_setopt_array($c, $opts);
      $res = curl_exec($c); curl_close($c);
    } else {
      $ctx = stream_context_create([
        'http' => ['method'=>'POST', 'header'=>"Content-Type: application/x-www-form-urlencoded\r\n", 'content'=>$data, 'timeout'=>5],
        'ssl'  => ['verify_peer'=>true, 'verify_peer_name'=>true, 'peer_name'=>'challenges.cloudflare.com'],
      ]);
      $res = @file_get_contents($url, false, $ctx);
    }
    $j = is_string($res) ? json_decode($res, true) : null;
    return is_array($j) && !empty($j['success']);
  }
}
