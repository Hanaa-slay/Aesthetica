<?php

declare(strict_types=1);

namespace App\Utils;

/** Stores simulated verification emails outside the public web root. */
class EmailVerificationMailer
{
    public function __construct(private string $mailboxPath) {}

    public function send(string $email, string $url): void
    {
        $message = sprintf("[%s]\nTo: %s\nSubject: Vérification de votre adresse e-mail\nLien: %s\n\n", date('Y-m-d H:i:s'), $email, $url);
        if (file_put_contents($this->mailboxPath, $message, FILE_APPEND | LOCK_EX) === false) {
            throw new \RuntimeException('Impossible d’écrire le message simulé de vérification.');
        }
    }
}
