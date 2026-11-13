<?php

declare(strict_types=1);

namespace App\Infrastructure\Mail;

/**
 * Service d'envoi d'e-mails. Une implémentation SMTP (PHPMailer, Brevo…) peut remplacer l'envoi natif
 * sans modifier le code métier : il suffit de changer la déclaration dans config/services.php.
 */
interface Mailer
{
    /** @return bool true si le message a été accepté pour livraison */
    public function send(Message $message): bool;
}
