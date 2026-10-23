<?php
require dirname(__DIR__, 2).'/src/Admin/lib.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) { $_SESSION = []; session_destroy(); }
go('/admin/login.php');
