<?php
// CLI uniquement — Migration vers la nouvelle architecture. Usage, depuis la racine du dépôt :
//   php migrate.php --dry     (simulation)
//   php migrate.php           (exécution)
// À lancer APRÈS avoir dézippé l'archive à la racine du dépôt.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = __DIR__;
$dry = in_array('--dry', $argv ?? [], true);

function mv(string $a, string $b): void {
  global $root, $dry;
  $A = "$root/$a"; $B = "$root/$b";
  if (!file_exists($A)) { echo "  (absent)  $a\n"; return; }
  if (is_dir($A) && is_dir($B)) {
    foreach (scandir($A) as $f) if ($f !== '.' && $f !== '..') mv("$a/$f", "$b/$f");
    if (!$dry) @rmdir($A);
    return;
  }
  if (file_exists($B)) { echo "  (existe)  $b\n"; return; }
  echo "mv $a -> $b\n";
  if ($dry) return;
  if (!is_dir(dirname($B))) mkdir(dirname($B), 0755, true);
  rename($A, $B);
}
function del(string $a): void {
  global $root, $dry;
  if (!file_exists("$root/$a")) return;
  echo "rm $a\n";
  if (!$dry) { is_dir("$root/$a") ? @rmdir("$root/$a") : unlink("$root/$a"); }
}
function patch(string $rel, array $str = [], array $rx = []): void {
  global $root, $dry;
  $f = "$root/$rel";
  if (!is_file($f)) { echo "  (absent)  $rel\n"; return; }
  $s = $o = file_get_contents($f);
  foreach ($str as [$a, $b]) {
    if (!str_contains($s, $a)) { echo "  ! motif introuvable dans $rel : ".substr($a, 0, 50)."\n"; continue; }
    $s = str_replace($a, $b, $s);
  }
  foreach ($rx as [$a, $b]) $s = preg_replace($a, $b, $s);
  if ($s !== $o) { echo "patch $rel\n"; if (!$dry) file_put_contents($f, $s); }
}

// ---- 1. Déplacements
mv('assets', 'public/assets');
foreach (['favicon.ico', 'robots.txt', 'site.webmanifest'] as $f) mv($f, "public/$f");
foreach (glob("$root/admin/*") ?: [] as $p) { $n = basename($p); mv("admin/$n", $n === '_lib.php' ? 'src/Admin/lib.php' : "public/admin/$n"); }
mv('admin/.htaccess', 'public/admin/.htaccess');
@rmdir("$root/admin");
mv('includes/articles', 'content/articles');
mv('includes/services-content.php', 'content/services-content.php');
foreach (['header', 'footer', 'cookies', 'chat', 'chatbot-widget'] as $t) mv("includes/$t.php", "templates/$t.php");
mv('includes/cms.php', 'src/Cms/cms.php');
mv('includes/blog-data.php', 'src/Cms/blog-data.php');
mv('app/Core/Database.php', 'src/Core/Database.php');
foreach (['index','about','services','tarifs','contact','blog','mentions-legales','confidentialite','404','service','article','page','chatbot-lead'] as $p) mv("$p.php", "pages/$p.php");
mv('data', 'storage/data');
foreach (['README.md', 'MIGRATION-IONOS.md', 'SEO-DEPLOIEMENT.md'] as $d) mv($d, "docs/$d");

// ---- 2. Fichiers remplacés par la nouvelle architecture
foreach (['includes/config.php', 'includes/base.php', 'includes/session.php', 'sitemap.php', '.github/workflows/delpoy.yml', 'diagnostic.php'] as $f) del($f);
del('includes'); del('app/Core'); del('app');

if ($dry) { echo "Simulation terminée.\n"; exit; }
if ($dry) { echo "Simulation terminée.\n"; exit; }
// ---- 3. Adaptation des chemins
$rxPages = [
  ["#require_once __DIR__\\.'/includes/services-content\\.php';#", 'require_once CONTENT_PATH.\'/services-content.php\';'],
  ["#require(?:_once)? __DIR__\\.'/includes/(?:config|blog-data|session)\\.php';[ \\t]*#", ''],
  ["#include (?:__DIR__\\.)?'/?includes/([a-z-]+\\.php)'#", 'include TEMPLATES_PATH.\'/$1\''],
];
foreach (glob("$root/pages/*.php") ?: [] as $p) patch('pages/'.basename($p), [], $rxPages);
foreach (['header', 'footer', 'chatbot-widget'] as $t) {
  patch("templates/$t.php",
    $t === 'chatbot-widget' ? [] : [["filemtime(__DIR__.'/../assets/", "filemtime(PUBLIC_PATH.'/assets/"]],
    [["#require_once __DIR__\\.'/(?:session|config)\\.php';[ \\t]*#", '']]);
}
patch('src/Cms/cms.php', [
  ["const DATA_DIR = __DIR__.'/../data';\n", ''],
  ["require_once __DIR__.'/../app/Core/Database.php';\n", ''],
  ["__DIR__.'/../assets/img/clients/'", "PUBLIC_PATH.'/assets/img/clients/'"],
]);
patch('src/Cms/blog-data.php', [["glob(__DIR__.'/articles/*.php')", "glob(CONTENT_PATH.'/articles/*.php')"]]);
patch('src/Admin/lib.php', [
  ["require_once __DIR__.'/../includes/config.php';", "require_once dirname(__DIR__, 2).'/src/bootstrap.php';"],
  ["require_once __DIR__.'/../includes/blog-data.php';", ''],
  ["define('ROOT', dirname(__DIR__));", "define('ROOT', PUBLIC_PATH);"],
  ["session_start();", "pvs_session_path(); ini_set('session.use_strict_mode', '1'); session_start();"],
  ["is_file(ROOT.'/'.\$s.'.php')", "route_reserved(\$s) || is_file(ROOT.'/'.\$s.'.php')"],
]);
foreach (glob("$root/public/admin/*.php") ?: [] as $p) {
  patch('public/admin/'.basename($p), [["require __DIR__.'/_lib.php'", "require dirname(__DIR__, 2).'/src/Admin/lib.php'"]]);
}
patch('public/admin/setup.php', [["require __DIR__.'/../config/app.php'", 'app_config()']]);
patch('scripts/import-json.php', [], [["#require __DIR__\\.'/\\.\\./includes/config\\.php';\\s*require_once __DIR__\\.'/\\.\\./includes/blog-data\\.php';#", 'require __DIR__.\'/../src/bootstrap.php\';']]);
patch('scripts/check-db.php', [["/../app/Core/Database.php", "/../src/Core/Database.php"]]);

// ---- 4. Dossiers d'exécution
foreach (['storage/logs', 'storage/cache', 'storage/sessions'] as $d) if (!$dry && !is_dir("$root/$d")) mkdir("$root/$d", 0755, true);

// ---- 5. Contrôle de syntaxe
if (!$dry) {
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
  $bad = 0;
  foreach ($it as $f) {
    if ($f->getExtension() !== 'php' || str_contains($f->getPathname(), '/.git/')) continue;
    exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($f->getPathname()).' 2>&1', $out, $rc);
    if ($rc !== 0) { $bad++; echo "ERREUR SYNTAXE : ".$f->getPathname()."\n"; }
    $out = [];
  }
  echo $bad ? "$bad fichier(s) en erreur.\n" : "Syntaxe OK.\n";
}
echo $dry ? "Simulation terminée.\n" : "Migration terminée. Domaine à faire pointer sur /public.\n";
