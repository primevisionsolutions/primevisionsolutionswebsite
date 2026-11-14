<?php

namespace App\Support;

require_once \dirname(__DIR__, 2).'/Support/helpers.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Support/helpers.php (les fonctions historiques restent disponibles comme façades).
 */
final class Format
{
  /** Coupe un texte au dernier mot entier pour tenir dans $max caractères (titres et méta-descriptions). */
  public static function seoTrim(string $s, int $max, string $ellipsis = '…'): string {
    $s = trim((string)preg_replace('/\s+/u', ' ', $s));
    if (mb_strlen($s) <= $max) return $s;
    $cut = mb_substr($s, 0, $max - mb_strlen($ellipsis) + 1);
    $sp = mb_strrpos($cut, ' ');
    if ($sp !== false && $sp > $max * 0.6) $cut = mb_substr($cut, 0, $sp);
    else $cut = mb_substr($cut, 0, $max - mb_strlen($ellipsis));
    // Pas de titre qui se termine par « pour un », « de la »… : on retire les petits mots en fin de coupe.
    $cut = (string)preg_replace('/(?:\s+(?:un|une|des?|du|la|le|les|pour|et|ou|à|au|aux|en|par|sur|avec|d’|l’|d\'|l\'))+$/iu', '', rtrim($cut, " ,;:–—-·|"));
    return rtrim($cut, " ,;:–—-·|").$ellipsis;
  }

  public static function euro(int $n): string { return number_format($n, 0, ',', "\u{202F}").' €'; }

  /**
   * Supprime les délimiteurs de blocs de code Markdown bruts (ex. ```html, ```)
   * qu'ils soient sur une ligne seule (^\s*```[a-z]*\s*$) ou encapsulés dans un <p>/<div> Quill.
   */
  public static function stripMarkdownFences(string $html): string {
    if ($html === '' || !str_contains($html, '```')) return $html;
    // 1. Paragraphes / blocs HTML ne contenant qu'un délimiteur ```lang ou ```
    $html = (string)preg_replace(
      '~<(p|div|span|pre|code)\b[^>]*>(?:\s|&nbsp;|&#160;|&#xA0;|<br\s*/?>)*```[a-zA-Z0-9_-]*(?:\s|&nbsp;|&#160;|&#xA0;|<br\s*/?>)*</\1>~iu',
      '',
      $html
    );
    // 2. Délimiteur en début ou fin immédiate d'un bloc HTML suivi/précédé d'un <br> ou saut de ligne
    $html = (string)preg_replace(
      '~(<(?:p|div)\b[^>]*>)(?:\s|&nbsp;|&#160;)*```[a-zA-Z0-9_-]*(?:\s|&nbsp;|&#160;)*(?:<br\s*/?>|\R)+~iu',
      '$1',
      $html
    );
    $html = (string)preg_replace(
      '~(?:<br\s*/?>|\R)+(?:\s|&nbsp;|&#160;)*```[a-zA-Z0-9_-]*(?:\s|&nbsp;|&#160;)*(</(?:p|div)>)~iu',
      '$1',
      $html
    );
    // 3. Filtre ligne par ligne : retire toute ligne correspondant à ^\s*```[a-z]*\s*$ (et variantes alphanumériques)
    $lines = preg_split('/\r\n|\r|\n/', $html);
    if (is_array($lines)) {
      $kept = [];
      foreach ($lines as $line) {
        $plain = str_replace(["\u{00A0}", '&nbsp;', '&#160;'], ' ', $line);
        if (preg_match('/^\s*```[a-zA-Z0-9_-]*\s*$/u', $plain)) continue;
        $kept[] = $line;
      }
      $html = implode("\n", $kept);
    }
    return trim($html);
  }
}
