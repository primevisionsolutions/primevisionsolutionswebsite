<?php
// Session publique durcie : à utiliser à la place de session_start() sur le site public.
// (L'administration garde sa propre configuration, plus stricte, dans admin/_lib.php.)
function pvs_session_start(): void {
  if (session_status() === PHP_SESSION_ACTIVE) return;
  session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax',
  ]);
  session_start();
}
