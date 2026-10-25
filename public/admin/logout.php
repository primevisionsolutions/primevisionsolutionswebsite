<?php
require dirname(__DIR__, 2).'/src/Admin/lib.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
  if (!empty($_SESSION['uid'])) {
    $u = admin_user_find((int)$_SESSION['uid']);
    if ($u !== null) {
      $GLOBALS['__adm_user'] = $u;
      admin_audit('user.logout', (string)$u['id'], ['email' => $u['email']]);
    }
  }
  $_SESSION = [];
  if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [
      'expires'  => time() - 42000,
      'path'     => $p['path'] ?: (PVS_BASE.'/admin'),
      'domain'   => $p['domain'] ?: '',
      'secure'   => (bool)$p['secure'],
      'httponly' => (bool)$p['httponly'],
      'samesite' => $p['samesite'] ?: 'Strict',
    ]);
  }
  session_destroy();
  session_start();
  session_regenerate_id(true);
  flash('Vous êtes bien déconnecté.');
}
go('/admin/login.php');
