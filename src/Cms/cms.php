<?php
// Couche CMS : MySQL est la source de vérité lorsque config/app.php est configuré.
// Mode JSON conservé uniquement pour prévisualisation et transition sans interruption.

function cms_db_enabled(): bool { return Database::configured(); }
function cms_db(): PDO { return Database::connection(); }
function cms_key(string $f): string {
  $f = str_replace('\\', '/', ltrim($f, '/'));
  if ($f === 'settings.json') return 'settings';
  if ($f === 'clients.json') return 'clients';
  if ($f === 'admin.json') return 'admin';
  if ($f === 'attempts.json') return 'attempts';
  if ($f === 'hidden.json') return 'hidden';
  if (preg_match('#^pages/([a-z0-9-]+)\.json$#', $f, $m)) return 'page:'.$m[1];
  if (preg_match('#^articles/([a-z0-9-]+)\.json$#', $f, $m)) return 'article:'.$m[1];
  if (preg_match('#^realisations/([a-z0-9-]+)\.json$#', $f, $m)) return 'realisation:'.$m[1];
  return 'legacy:'.$f;
}
function cms_json(string $f, array $default = []): array {
  if (cms_db_enabled()) {
    $st = cms_db()->prepare('SELECT record_value FROM cms_records WHERE record_key = :k LIMIT 1');
    $st->execute(['k'=>cms_key($f)]); $v = $st->fetchColumn();
    if ($v !== false) { $d = json_decode((string)$v, true); return is_array($d) ? $d : $default; }
    return $default;
  }
  $s = @file_get_contents(DATA_DIR.'/'.$f); $j = $s === false ? null : json_decode($s, true);
  return is_array($j) ? $j : $default;
}
function cms_save(string $f, array $d): bool {
  if (cms_db_enabled()) {
    try {
      $key = cms_key($f); $json = json_encode($d, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
      $st = cms_db()->prepare('INSERT INTO cms_records (record_key, record_value, updated_at) VALUES (:k, :v, NOW()) ON DUPLICATE KEY UPDATE record_value = VALUES(record_value), updated_at = NOW()');
      return $st->execute(['k'=>$key, 'v'=>$json]);
    } catch (Throwable $e) { error_log('CMS save failed: '.$e->getMessage()); return false; }
  }
  $p = DATA_DIR.'/'.$f;
  if (!is_dir(dirname($p)) && !@mkdir(dirname($p), 0755, true)) return false;
  $tmp = $p.'.'.bin2hex(random_bytes(4)).'.tmp';
  if (@file_put_contents($tmp, json_encode($d, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT), LOCK_EX) === false) return false;
  return @rename($tmp, $p);
}
function cms_delete(string $f): bool {
  if (cms_db_enabled()) {
    try { $st = cms_db()->prepare('DELETE FROM cms_records WHERE record_key = :k'); return $st->execute(['k'=>cms_key($f)]); }
    catch (Throwable $e) { error_log('CMS delete failed: '.$e->getMessage()); return false; }
  }
  $p = DATA_DIR.'/'.$f; return !is_file($p) || @unlink($p);
}
function cms_records(string $prefix): array {
  if (cms_db_enabled()) {
    $st = cms_db()->prepare('SELECT record_key, record_value FROM cms_records WHERE record_key LIKE :p ORDER BY record_key');
    $st->execute(['p'=>$prefix.'%']); $out=[];
    foreach ($st->fetchAll() as $r) { $v=json_decode($r['record_value'],true); if (is_array($v)) $out[substr($r['record_key'],strlen($prefix))]=$v; }
    return $out;
  }
  $out=[]; $dir=DATA_DIR.'/'.rtrim(str_replace(':','/',$prefix),'/');
  foreach (glob($dir.'/*.json') ?: [] as $f) { $v=json_decode((string)file_get_contents($f),true); if (is_array($v)) $out[basename($f,'.json')]=$v; }
  return $out;
}
function cms_pages(bool $all = false): array {
  if (cms_db_enabled()) {
    $out=[]; foreach (cms_records('page:') as $slug=>$p) { if (!isset($p['slug'],$p['title'],$p['body'])) continue; if (!$all && ($p['status']??'published')!=='published') continue; $out[$p['slug']]=$p; } ksort($out); return $out;
  }
  $out=[]; foreach (glob(DATA_DIR.'/pages/*.json') ?: [] as $f) { $p=cms_json('pages/'.basename($f)); if (!isset($p['slug'],$p['title'],$p['body'])) continue; if (!$all && ($p['status']??'published')!=='published') continue; $out[$p['slug']]=$p; } ksort($out); return $out;
}
function cms_clients(): array {
  $d=cms_json('clients.json'); $items=[];
  foreach ($d['items']??[] as $c) {
    if (!isset($c['id'],$c['name'],$c['logo']) || !preg_match('/^c-[a-f0-9]{8}\.(jpg|png|webp)$/',$c['logo'])) continue;
    if (!is_file(PUBLIC_PATH.'/assets/img/clients/'.$c['logo'])) continue; $items[]=$c;
  }
  return ['title'=>($d['title']??'')?:'Ils nous font confiance','items'=>$items];
}
