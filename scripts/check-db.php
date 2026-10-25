<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../src/Core/Database.php';
if (!Database::configured()) { fwrite(STDERR, "Base non configuree : completez config/app.php.\n"); exit(2); }
try {
  $db=Database::connection();
  $v=$db->query('SELECT VERSION()')->fetchColumn();
  $n=(int)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('cms_records','contact_requests','admin_users')")->fetchColumn();
  echo "Connexion PDO OK. MySQL/MariaDB: {$v}\n";
  if($n!==3){fwrite(STDERR,"Attention: importez database/pvs_site.sql (tables cms_records, contact_requests et admin_users).\n");exit(3);}
  echo "Schema requis OK.\n";
} catch(Throwable $e) { fwrite(STDERR,"Echec connexion/schema: ".$e->getMessage()."\n"); exit(1); }
