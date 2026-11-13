<?php

declare(strict_types=1);

namespace App\Infrastructure\Mail;

use App\Support\Text;

/**
 * Envoi via la fonction mail() de PHP (hébergement mutualisé). Tous les en-têtes sont nettoyés.
 */
final class NativeMailer implements Mailer
{
    public function send(Message $message): bool
    {
        $to = Text::headerSafe($message->to);
        $from = Text::headerSafe($message->fromEmail);
        $fromName = Text::headerSafe($message->fromName);
        $subject = Text::headerSafe($message->subject);
        if (function_exists('mb_encode_mimeheader')) {
            $subject = mb_encode_mimeheader($subject, 'UTF-8');
        }

        $headers = 'From: '.($fromName !== '' ? $fromName.' <'.$from.'>' : $from);
        if ($message->replyTo !== '') {
            $headers .= "\r\nReply-To: ".Text::headerSafe($message->replyTo);
        }
        $headers .= "\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8";

        return @mail($to, $subject, $message->body, $headers);
    }
}
