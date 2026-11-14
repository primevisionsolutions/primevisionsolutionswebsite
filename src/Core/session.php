<?php
// Sessions durcies : dossier privé (storage/sessions), mode strict, cookies HttpOnly + SameSite.
/** @deprecated Utiliser \App\Http\Session\PhpSession::isHttps(). */
function pvs_is_https(): bool  { return \App\Http\Session\PhpSession::isHttps(); }
/** @deprecated Utiliser \App\Http\Session\PhpSession::useProjectSavePath(). */
function pvs_session_path(): void  { \App\Http\Session\PhpSession::useProjectSavePath(); }
/** @deprecated Utiliser \App\Http\Session\PhpSession::start(). */
function pvs_session_start(): void  { \App\Http\Session\PhpSession::start(); }
