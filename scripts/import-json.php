<?php
declare(strict_types=1);
// CLI uniquement. Import idempotent des contenus historiques vers cms_records.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/blog-data.php';
if (!cms_db_enabled()) { fwrite(STDERR,"Configurez d'abord config/app.php avec les accès MySQL.\n"); exit(2); }
$execute=in_array('--execute',$argv,true); $dry=!$execute;
if (!$execute && !in_array('--dry-run',$argv,true)) { echo "Usage: php scripts/import-json.php --dry-run|--execute\n"; exit(2); }
$items=[];
foreach (['settings.json','clients.json','hidden.json'] as $f) { $d=json_decode((string)@file_get_contents(DATA_DIR.'/'.$f),true); if (is_array($d)) $items[$f]=$d; }
foreach (glob(DATA_DIR.'/pages/*.json')?:[] as $f) { $d=json_decode((string)file_get_contents($f),true); if (is_array($d)) $items['pages/'.basename($f)]=$d; }
foreach (glob(DATA_DIR.'/articles/*.json')?:[] as $f) { $d=json_decode((string)file_get_contents($f),true); if (is_array($d)) $items['articles/'.basename($f)]=$d; }
$catalog=cms_json('catalog.json');
if (!$catalog) $items['catalog.json']=['services'=>$services,'slugs'=>$slugs,'tarifs'=>$tarifs,'projects'=>$projects,'faq'=>$faq];
$articleCount=0;
foreach (blog_all() as $slug=>$a) {
  if (($a['_src']??'')!=='code') continue;
  $existing=cms_json('articles/'.$slug.'.json',[]);
  if ($existing) continue;
  $items['articles/'.$slug.'.json']=[
    'slug'=>$slug,'title'=>$a['title'],'h1'=>$a['h1']??$a['title'],'short'=>$a['short']??'',
    'desc'=>$a['desc']??'','date'=>$a['date'],'updated'=>$a['updated']??$a['date'],'cat'=>$a['cat']??'Blog',
    'keywords'=>$a['keywords']??[],'img'=>$a['img']??'','imgAlt'=>$a['imgAlt']??'',
    'draft'=>!empty($a['draft']),'body'=>clean_import_html(blog_html($a,$tarifs,$slugs))
  ]; $articleCount++;
}
function clean_import_html(string $html): string {
  if (!class_exists('DOMDocument')) return strip_tags($html,'<p><h2><h3><h4><ul><ol><li><strong><b><em><i><br><hr><blockquote><code><pre><div><span><table><caption><thead><tbody><tr><td><th><a><img>');
  $d=new DOMDocument(); libxml_use_internal_errors(true); $d->loadHTML('<?xml encoding="utf-8"?><div id="root">'.$html.'</div>'); libxml_clear_errors(); $r=$d->getElementById('root'); if(!$r)return '';
  $allowed=['p','h2','h3','h4','ul','ol','li','strong','b','em','i','br','hr','blockquote','code','pre','div','span','table','caption','thead','tbody','tr','td','th','a','img'];
  $walk=function($n)use(&$walk,$allowed){foreach(iterator_to_array($n->childNodes) as $c){if($c->nodeType!==XML_ELEMENT_NODE)continue;$walk($c);if(!in_array(strtolower($c->nodeName),$allowed,true)){while($c->firstChild)$n->insertBefore($c->firstChild,$c);$n->removeChild($c);continue;}foreach(iterator_to_array($c->attributes) as $a){$k=strtolower($a->name);$v=trim($a->value);if(!in_array($k,['class','href','src','alt','width','height','target','rel','scope'],true)||(($k==='href'||$k==='src')&&!preg_match('#^(https?:|mailto:|tel:|/|#)#i',$v)))$c->removeAttribute($a->name);}if(strtolower($c->nodeName)==='a'&&$c->getAttribute('target')==='_blank')$c->setAttribute('rel','noopener noreferrer');}};
  $walk($r);$out='';foreach($r->childNodes as $c)$out.=$d->saveHTML($c);return trim($out);
}
if ($dry) { echo 'Mode simulation : '.count($items).' enregistrements JSON + articles PHP à préparer. Aucun changement effectué.\n'; foreach($items as $f=>$d)echo ' - '.$f.'\n'; exit(0); }
$db=cms_db(); $db->beginTransaction();
try { foreach($items as $f=>$d) { $key=cms_key($f); $st=$db->prepare('INSERT INTO cms_records(record_key,record_value) VALUES(:k,:v) ON DUPLICATE KEY UPDATE record_value=IF(record_key LIKE \'article:%\' AND record_value <> \'\',record_value,VALUES(record_value)), updated_at=NOW()'); $st->execute(['k'=>$key,'v'=>json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]); } $db->commit(); echo 'Import terminé : '.count($items).' enregistrements.\n'; }
catch(Throwable $e) { if($db->inTransaction())$db->rollBack(); fwrite(STDERR,'Import annulé : '.$e->getMessage().'\n'); exit(1); }
