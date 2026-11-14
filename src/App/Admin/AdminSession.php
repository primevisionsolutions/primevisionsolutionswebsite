<?php

declare(strict_types=1);

namespace App\Admin;

/**
 * Session de l'administration, distincte de la session publique (PHPSESSID).
 */
final class AdminSession
{
    /** Nom du cookie de session de l'administration. Sa présence désactive le cache public des pages. */
    public const COOKIE = 'pvs_auth';
}
